<?php

namespace App\Filament\Pages;

use App\Actions\Reports\BuildOccupancyReport;
use App\Actions\Reports\BuildSalesReport;
use App\Actions\Reports\Export\ExportOccupancyReport;
use App\Actions\Reports\Export\ExportSalesReport;
use App\Actions\Reports\ResolveReportHeader;
use App\Enums\Permission;
use App\Filament\Support\CurrentUser;
use App\Filament\Support\DashboardFilters;
use App\Filament\Support\PanelDownload;
use App\Models\Agency;
use App\Models\Company;
use App\Models\TransportLine;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tableau de bord : chiffres filtrables et exports pour l'encadrement,
 * prochains départs pour tout le personnel.
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Tableau de bord';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                ->visible(fn (): bool => self::canViewReports())
                ->schema([
                    DatePicker::make('from')->label('Du')->default(now()->startOfMonth()->toDateString()),
                    DatePicker::make('to')->label('Au')->default(now()->toDateString()),
                    Select::make('company_id')->label('Transporteur')->placeholder('Tous')
                        ->visible(fn (): bool => CurrentUser::isPlatformAdmin())
                        ->options(fn (): array => Company::query()->orderBy('name')->pluck('name', 'id')->all()),
                    Select::make('transport_line_id')->label('Ligne')->placeholder('Toutes')
                        ->options(fn (): array => TransportLine::query()->with(['originCity', 'destinationCity'])->get()
                            ->mapWithKeys(fn (TransportLine $line): array => [$line->id => $line->label()])->all()),
                    Select::make('agency_id')->label('Agence')->placeholder('Toutes')
                        ->options(fn (): array => Agency::query()->orderBy('name')->pluck('name', 'id')->all()),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Exporter un rapport')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->authorize(fn (): bool => self::canViewReports())
                ->modalDescription('Le rapport reprend les filtres du tableau de bord.')
                ->modalSubmitActionLabel('Télécharger')
                ->schema([
                    Radio::make('report')->label('Rapport')->required()->default('sales')
                        ->options(['sales' => 'Ventes', 'occupancy' => 'Remplissage']),
                    Radio::make('format')->label('Format')->required()->default('pdf')
                        ->options(['pdf' => 'PDF', 'xlsx' => 'Excel']),
                ])
                ->action(fn (array $data): Response => $this->export($data['report'], $data['format'])),
        ];
    }

    public static function canViewReports(): bool
    {
        return CurrentUser::get()->can(Permission::ViewReports->value);
    }

    private function export(string $report, string $format): Response
    {
        $filters = DashboardFilters::toReport($this->filters);
        $header = app(ResolveReportHeader::class);
        $user = CurrentUser::get();

        $response = $report === 'occupancy'
            ? app(ExportOccupancyReport::class)->handle(app(BuildOccupancyReport::class)->handle($filters), $header->handle('Rapport de remplissage', $filters, $user), $format)
            : app(ExportSalesReport::class)->handle(app(BuildSalesReport::class)->handle($filters), $header->handle('Rapport des ventes', $filters, $user), $format);

        $name = $report === 'occupancy' ? 'remplissage' : 'ventes';

        return PanelDownload::from($response, "rapport-{$name}-{$filters->fileSuffix()}.{$format}");
    }
}
