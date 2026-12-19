<?php

namespace App\Filament\Resources\TransportLines\Pages;

use App\Filament\Resources\TransportLines\TransportLineResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTransportLines extends ManageRecords
{
    protected static string $resource = TransportLineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Ajouter une ligne')->createAnother(false),
        ];
    }
}
