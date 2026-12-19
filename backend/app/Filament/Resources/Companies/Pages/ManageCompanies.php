<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Actions\Company\SaveCompany;
use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCompanies extends ManageRecords
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Ajouter un transporteur')->createAnother(false)
                ->using(fn (array $data): Company => app(SaveCompany::class)->handle(null, $data, null)),
        ];
    }
}
