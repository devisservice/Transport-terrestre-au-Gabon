<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Actions\Booking\CancelBooking;
use App\Actions\Booking\RecordCashPayment;
use App\Actions\Documents\RenderTicketsPdf;
use App\Enums\BookingStatus;
use App\Enums\Permission;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\BusinessAction;
use App\Filament\Support\CurrentUser;
use App\Filament\Support\Money;
use App\Filament\Support\PanelDownload;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\Response;

/**
 * @property Booking $record
 */
class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function getTitle(): string
    {
        return 'Réservation '.$this->record->reference;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tickets')
                ->label('Billets PDF')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->authorize('view')
                ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Confirmed)
                ->action(fn (Booking $record): Response => PanelDownload::from(
                    BusinessAction::run(fn (): Response => app(RenderTicketsPdf::class)->handle($record)),
                    "billet-{$record->reference}.pdf",
                )),
            Action::make('pay')
                ->label('Encaisser en espèces')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription(fn (Booking $record): string => 'Confirmez avoir reçu '.Money::format($record->total_amount).' en espèces.')
                ->authorize(fn (): bool => ! CurrentUser::isPlatformAdmin() && CurrentUser::get()->can(Permission::SellTickets->value))
                ->visible(fn (Booking $record): bool => $record->status === BookingStatus::PendingPayment)
                ->action(function (Booking $record): void {
                    BusinessAction::run(fn (): Booking => app(RecordCashPayment::class)->handle($record, $record->total_amount, CurrentUser::get()));
                    $record->refresh();

                    Notification::make()->success()->title('Paiement enregistré')->send();
                }),
            Action::make('cancelBooking')
                ->label('Annuler')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription(fn (Booking $record): string => $record->status === BookingStatus::Confirmed
                    ? 'Les sièges seront libérés. '.config('booking.cancellation_fee_percent').' % de frais seront retenus sur le remboursement.'
                    : 'Les sièges seront libérés. Rien n\'a été payé : aucun remboursement.')
                ->modalSubmitActionLabel('Annuler la réservation')
                ->modalCancelActionLabel('Retour')
                ->authorize(fn (): bool => CurrentUser::get()->can(Permission::CancelBookings->value))
                ->visible(fn (Booking $record): bool => in_array($record->status, [BookingStatus::PendingPayment, BookingStatus::Confirmed], true))
                ->action(function (Booking $record): void {
                    BusinessAction::run(fn (): Booking => app(CancelBooking::class)->handle($record));
                    $record->refresh();

                    Notification::make()->success()->title('Réservation annulée')->send();
                }),
        ];
    }
}
