<?php

namespace App\Filament\Support;

use App\Filament\Account\DevicesAndSessions;
use App\Filament\Pages\RecordAttendance;
use App\Filament\Pages\ScoreEntry;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\ChangeRequests\ChangeRequestResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Students\StudentResource;
use Filament\Facades\Filament;

/**
 * Tab bar bawah untuk tampilan HP ("rasa aplikasi"). Isi menyesuaikan role: hanya tujuan yang
 * boleh dibuka user, maksimal 4 + "Lainnya" (membuka menu lengkap).
 */
final class MobileNav
{
    /** @return list<array{label: string, icon: string, url: string, active: bool}> */
    public static function items(): array
    {
        $panel = Filament::getCurrentPanel();
        $path = '/'.trim(request()->path(), '/');

        $candidates = $panel?->getId() === 'ortu'
            ? [
                ['Anak saya', 'heroicon-o-home', $panel->getUrl(), fn () => true],
                ['Perangkat', 'heroicon-o-device-phone-mobile', fn () => DevicesAndSessions::getUrl(), fn () => true],
                ['Akun', 'heroicon-o-user-circle', fn () => Filament::getProfileUrl(), fn () => true],
            ]
            : [
                ['Beranda', 'heroicon-o-home', $panel?->getUrl(), fn () => true],
                ['Absensi', 'heroicon-o-clipboard-document-check', fn () => RecordAttendance::getUrl(), fn () => RecordAttendance::canAccess()],
                ['Nilai', 'heroicon-o-pencil-square', fn () => ScoreEntry::getUrl(), fn () => ScoreEntry::canAccess()],
                ['Siswa', 'heroicon-o-users', fn () => StudentResource::getUrl(), fn () => StudentResource::canViewAny()],
                ['Pengajuan', 'heroicon-o-document-check', fn () => ChangeRequestResource::getUrl(), fn () => ChangeRequestResource::canViewAny()],
                ['Berita', 'heroicon-o-newspaper', fn () => PostResource::getUrl(), fn () => PostResource::canViewAny()],
                ['Pengumuman', 'heroicon-o-megaphone', fn () => AnnouncementResource::getUrl(), fn () => AnnouncementResource::canViewAny()],
                ['Pesan', 'heroicon-o-inbox', fn () => ContactMessageResource::getUrl(), fn () => ContactMessageResource::canViewAny()],
            ];

        $home = '/'.trim(parse_url((string) $panel?->getUrl(), PHP_URL_PATH) ?? '', '/');

        return collect($candidates)
            ->filter(fn (array $item) => rescue($item[3], false, report: false))
            ->take($panel?->getId() === 'ortu' ? 3 : 4)
            ->map(function (array $item) use ($path, $home) {
                $url = is_callable($item[2]) ? ($item[2])() : $item[2];
                $itemPath = '/'.trim(parse_url((string) $url, PHP_URL_PATH) ?? '', '/');
                $active = $itemPath === $home ? $path === $home : str_starts_with($path, $itemPath);

                return ['label' => $item[0], 'icon' => $item[1], 'url' => (string) $url, 'active' => $active];
            })
            ->values()
            ->all();
    }
}
