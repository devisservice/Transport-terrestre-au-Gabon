<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\User\SaveStaffUser;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\CurrentUser;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Ajouter un utilisateur')->createAnother(false)
                ->using(fn (array $data): User => app(SaveStaffUser::class)->create((int) ($data['company_id'] ?? CurrentUser::get()->company_id), $data)),
        ];
    }
}
