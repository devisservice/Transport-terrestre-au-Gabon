<?php

namespace App\Filament\Resources\Departures\Pages;

use App\Actions\Departure\CancelDeparture;
use App\Actions\Departure\ChangeDepartureStatus;
use App\Actions\Departure\UpdateDeparture;
use App\Actions\Documents\RenderManifestPdf;
use App\Enums\DepartureStatus;
use App\Enums\Permission;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Departures\DepartureResource;
use App\Filament\Support\BusinessAction;
use App\Filament\Support\CurrentUser;
use App\Filament\Support\PanelDownload;
use App\Models\Departure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\Response;

/**
 * @property Departure $record
 */
class ViewDeparture extends ViewRecord
{
    protected static string $resource = DepartureResource::class;

    public function getTitle(): string
    {
        return $this->record->transportLine->label().' — '.$this->record->departs_at->format('d/m/Y H:i');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sell')
                ->label('Vendre un billet')
                ->icon(Heroicon::OutlinedTicket)
                ->visible(fn (Departure $record): bool => BookingResource::canCreate() && $record->isOpenForSale())
                ->url(fn (Departure $record): string => BookingResource::getUrl('create', ['departure' => $record->id])),
            Action::make('manifest')
                ->label('Manifeste PDF')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->authorize('view')
                ->action(fn (Departure $record): Response => PanelDownload::from(
                    app(RenderManifestPdf::class)->handle($record),
                    "manifeste-{$record->id}-{$record->departs_at->format('Y-m-d-Hi')}.pdf",
                )),
            ActionGroup::make([
                $this->statusAction(DepartureStatus::Boarding, 'Ouvrir l\'embarquement'),
                $this->statusAction(DepartureStatus::Departed, 'Marquer comme parti'),
                $this->statusAction(DepartureStatus::Arrived, 'Marquer comme arrivé'),
                $this->statusAction(DepartureStatus::Scheduled, 'Revenir à « Programmé »'),
                EditAction::make()
                    ->visible(fn (Departure $record): bool => $record->status === DepartureStatus::Scheduled)
                    ->using(fn (Departure $record, array $data): Departure => BusinessAction::run(
                        fn (): Departure => app(UpdateDeparture::class)->handle($record, $this->onlyCapacityChanges($record, $data)),
                    ))
                    ->after(fn (Departure $record): Departure => $record->refresh()),
                $this->cancelAction(),
            ])->label('Actions')->button()->color('gray'),
        ];
    }

    private function statusAction(DepartureStatus $next, string $label): Action
    {
        return Action::make('to_'.$next->value)
            ->label($label)
            ->icon(Heroicon::OutlinedArrowRightCircle)
            ->requiresConfirmation()
            ->authorize(fn (): bool => CurrentUser::get()->can(Permission::BoardPassengers->value))
            ->visible(fn (Departure $record): bool => $record->status->canTransitionTo($next))
            ->action(function (Departure $record) use ($next): void {
                BusinessAction::run(fn (): Departure => app(ChangeDepartureStatus::class)->handle($record, $next));

                Notification::make()->success()->title('Départ : '.mb_strtolower($next->label()))->send();
            });
    }

    private function cancelAction(): Action
    {
        return Action::make('cancelDeparture')
            ->label('Annuler le départ')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Toutes les réservations seront annulées et les voyageurs remboursés en totalité. Cette action est définitive.')
            ->modalSubmitActionLabel('Annuler le départ')
            ->modalCancelActionLabel('Retour')
            ->authorize('update')
            ->visible(fn (Departure $record): bool => in_array($record->status, [DepartureStatus::Scheduled, DepartureStatus::Boarding], true))
            ->action(function (Departure $record): void {
                $bookings = BusinessAction::run(fn () => app(CancelDeparture::class)->handle($record));
                $record->refresh();

                Notification::make()->success()
                    ->title('Départ annulé')
                    ->body($bookings->count().' réservation(s) annulée(s). Prévenez les voyageurs par téléphone.')
                    ->send();
            });
    }

    /**
     * N'envoie le véhicule et les places que s'ils changent : modifier seulement le prix
     * doit rester possible même si le véhicule affecté est passé en maintenance.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function onlyCapacityChanges(Departure $departure, array $data): array
    {
        $vehicleId = blank($data['vehicle_id'] ?? null) ? null : (int) $data['vehicle_id'];
        $seatCount = (int) ($data['seat_count'] ?? $departure->seat_count);

        if ($vehicleId === $departure->vehicle_id && $seatCount === $departure->seat_count) {
            unset($data['vehicle_id'], $data['seat_count']);
        } else {
            $data['vehicle_id'] = $vehicleId;
        }

        return $data;
    }
}
