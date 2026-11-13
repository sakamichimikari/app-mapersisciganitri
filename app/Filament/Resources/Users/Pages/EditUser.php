<?php

namespace App\Filament\Resources\Users\Pages;

use App\Auth\SudoMode;
use App\Filament\Concerns\RequiresSudoMode;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use RequiresSudoMode, SyncsStaffRoles;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UserResource::unlockAction(),
            SudoMode::guard(UserResource::setPasswordAction()),
            SudoMode::guard(UserResource::suspendAction()),
            SudoMode::guard(UserResource::activateAction()),
            SudoMode::guard(UserResource::revokeAccessAction()),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $user */
        $user = $this->record;
        $data['role_names'] = $user->roles->pluck('name')->intersect(array_keys(UserResource::assignableRoles()))->values()->all();

        return $data;
    }

    protected function beforeSave(): void
    {
        $this->ensureSudoMode();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->pullRoles($data);
    }

    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->record;
        $this->syncStaffRoles($user->load('roles'));
    }

    public function getSubheading(): ?string
    {
        return $this->record->is(Filament::auth()->user())
            ? 'Ini akun Anda sendiri: peran tidak bisa diubah dari sini.'
            : null;
    }
}
