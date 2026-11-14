<?php

namespace App\Filament\Pages;

use App\Auth\LoginOtp;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\ChangeRequests\ChangeRequestResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Students\StudentResource;
use App\Models\Attendance;
use App\Models\ChangeRequest;
use App\Models\Classroom;
use App\Models\ContactMessage;
use App\Models\Student;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;

/** Beranda staf: ubin aksi cepat sesuai role (rasa aplikasi di HP). */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Beranda';

    protected static ?string $navigationLabel = 'Beranda';

    protected string $view = 'filament.pages.dashboard';

    /** Peringatan untuk Super Admin selama OTP login mati (keputusan user 14 Nov 2026). */
    public function otpOffWarning(): bool
    {
        return SecuritySettings::canAccess() && ! app(LoginOtp::class)->enabled();
    }

    public function greeting(): string
    {
        $hour = (int) now()->format('G');
        $part = match (true) {
            $hour < 11 => 'pagi',
            $hour < 15 => 'siang',
            $hour < 18 => 'sore',
            default => 'malam',
        };

        return "Selamat {$part}, ".$this->user()->name;
    }

    /** @return list<array{label: string, value: string, hint: string, url: string, icon: string, tone: string}> */
    public function tiles(): array
    {
        $user = $this->user();
        $tiles = [];

        if (RecordAttendance::canAccess()) {
            $classes = Classroom::inActiveYear()
                ->when(! $user->can('ManageAll:Attendance'), fn ($q) => $q->where('homeroom_teacher_id', $user->getKey()))
                ->get();
            $filled = Attendance::where('date', today()->toDateString())->whereIn('classroom_id', $classes->pluck('id'))->distinct()->pluck('classroom_id');
            $pending = $classes->whereNotIn('id', $filled);

            $tiles[] = [
                'label' => 'Absensi hari ini',
                'value' => $classes->isEmpty() ? '-' : ($pending->isEmpty() ? 'Sudah diisi' : ($classes->count() === 1 ? 'Belum diisi' : $pending->count().' kelas belum')),
                'hint' => $classes->count() === 1 ? 'Kelas '.$classes->first()->name : $classes->count().' kelas',
                'url' => RecordAttendance::getUrl(),
                'icon' => 'heroicon-o-clipboard-document-check',
                'tone' => $pending->isEmpty() ? 'success' : 'warning',
            ];
        }

        if (ScoreEntry::canAccess()) {
            $tiles[] = ['label' => 'Input nilai', 'value' => 'Buka', 'hint' => 'Isi dan bagikan nilai ke orang tua', 'url' => ScoreEntry::getUrl(), 'icon' => 'heroicon-o-pencil-square', 'tone' => 'primary'];
        }

        if (ChangeRequestResource::canViewAny()) {
            $status = $user->can('Approve:ChangeRequest') ? 'diverifikasi' : 'menunggu';
            $count = ChangeRequest::visibleTo($user)->where('status', $status)->count();
            $tiles[] = ['label' => 'Pengajuan data', 'value' => $count > 0 ? "{$count} menunggu" : 'Tidak ada', 'hint' => 'Perubahan data dari orang tua', 'url' => ChangeRequestResource::getUrl(), 'icon' => 'heroicon-o-document-check', 'tone' => $count > 0 ? 'warning' : 'gray'];
        }

        if (StudentResource::canViewAny()) {
            $tiles[] = ['label' => 'Siswa', 'value' => (string) Student::visibleToStaff($user)->where('status', 'aktif')->count(), 'hint' => 'Siswa aktif yang bisa Anda lihat', 'url' => StudentResource::getUrl(), 'icon' => 'heroicon-o-users', 'tone' => 'gray'];
        }

        if (ContactMessageResource::canViewAny()) {
            $count = ContactMessage::where('status', 'baru')->count();
            $tiles[] = ['label' => 'Pesan dari website', 'value' => $count > 0 ? "{$count} baru" : 'Tidak ada', 'hint' => 'Formulir Kontak', 'url' => ContactMessageResource::getUrl(), 'icon' => 'heroicon-o-inbox', 'tone' => $count > 0 ? 'warning' : 'gray'];
        }

        if (PostResource::canCreate()) {
            $tiles[] = ['label' => 'Tulis berita', 'value' => 'Baru', 'hint' => 'Kabarkan kegiatan sekolah', 'url' => PostResource::getUrl('create'), 'icon' => 'heroicon-o-newspaper', 'tone' => 'primary'];
        }

        if (AnnouncementResource::canCreate()) {
            $tiles[] = ['label' => 'Pengumuman', 'value' => 'Buat', 'hint' => 'Tampil di website sekolah', 'url' => AnnouncementResource::getUrl(), 'icon' => 'heroicon-o-megaphone', 'tone' => 'primary'];
        }

        return $tiles;
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
