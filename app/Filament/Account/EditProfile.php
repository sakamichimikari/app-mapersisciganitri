<?php

namespace App\Filament\Account;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

/**
 * Profil saya (kedua panel). Alamat email DIKUNCI (SEC-06, docs 06 §1, 08 C10): OTP login dikirim ke
 * email ini, jadi siapa pun yang berhasil mengganti email sendiri (mis. lewat phishing real-time satu
 * kali) menguasai akun secara permanen. Penggantian hanya lewat operator (menu Pengguna), dan email
 * lama otomatis diberi tahu (lihat User::booted).
 */
class EditProfile extends BaseEditProfile
{
    /**
     * Bagian "Autentikasi dua faktor" disembunyikan bila tidak ada yang bisa diatur pengguna ini. Untuk
     * Super Admin (OTP email saja, tanpa authenticator) bagian itu sebelumnya tampil sebagai kotak kosong.
     */
    #[Unexposed]
    public function getMultiFactorAuthenticationContentComponent(): ?Component
    {
        $manageable = collect(Filament::getMultiFactorAuthenticationProviders())
            ->contains(fn ($provider): bool => $provider->getActions() !== []);

        return $manageable ? parent::getMultiFactorAuthenticationContentComponent() : null;
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(__('filament-panels::auth/pages/edit-profile.form.email.label'))
            ->email()
            ->disabled()
            ->dehydrated(false)
            ->helperText('Email dipakai untuk kode verifikasi masuk, jadi tidak bisa diganti sendiri. Hubungi operator sekolah bila perlu mengganti email.');
    }

    /**
     * Pertahanan berlapis: walau field email dimanipulasi dari browser, nilainya dibuang di sini.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        unset($data['email']);

        $record->update($data);

        return $record;
    }
}
