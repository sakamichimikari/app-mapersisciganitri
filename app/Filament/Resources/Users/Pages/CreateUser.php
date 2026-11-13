<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Concerns\RequiresSudoMode;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    use RequiresSudoMode, SyncsStaffRoles;

    protected static string $resource = UserResource::class;

    protected function beforeCreate(): void
    {
        $this->ensureSudoMode();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->pullRoles($data);
    }

    protected function afterCreate(): void
    {
        /** @var User $user */
        $user = $this->record;
        $this->syncStaffRoles($user);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
