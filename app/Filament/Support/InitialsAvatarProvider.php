<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Avatar bawaan berupa inisial, dibuat lokal sebagai SVG data-URI. Bawaan Filament memuat gambar dari
 * ui-avatars.com di setiap halaman panel, sehingga nama guru dan orang tua terkirim ke pihak ketiga
 * (temuan uji browser, privasi; docs 06 §4). Dengan ini tidak ada permintaan gambar keluar dari panel.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $name = trim((string) Filament::getNameForDefaultAvatar($record));

        $initials = collect(preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn (string $part): string => mb_strtoupper(mb_substr(preg_replace('/^[^\p{L}\p{N}]+/u', '', $part) ?? '', 0, 1)))
            ->filter()
            ->take(2)
            ->implode('');

        $initials = e($initials === '' ? '?' : $initials);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#1f7049"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="#ffffff" font-family="Arial,Helvetica,sans-serif" font-size="28" font-weight="700">'.$initials.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
