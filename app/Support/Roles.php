<?php

namespace App\Support;

/**
 * Role bawaan (seed) sesuai docs 01 §2. Role bersifat dinamis: Super Admin bisa
 * membuat role baru dari panel (Filament Shield), tapi nama di bawah dipakai kode.
 */
final class Roles
{
    public const SUPER_ADMIN = 'super_admin'; // harus sama dengan config('filament-shield.super_admin.name')

    public const KEPALA_SEKOLAH = 'kepala_sekolah';

    public const ADMIN_KONTEN = 'admin_konten';

    public const WALI_KELAS = 'wali_kelas';

    public const GURU_MAPEL = 'guru_mapel';

    public const ORTU = 'ortu';

    /** Role yang boleh masuk panel `admin`. */
    public const STAFF = [
        self::SUPER_ADMIN,
        self::KEPALA_SEKOLAH,
        self::ADMIN_KONTEN,
        self::WALI_KELAS,
        self::GURU_MAPEL,
    ];

    /**
     * Izin awal per role (diberikan RoleSeeder; bisa diubah Super Admin dari menu Role).
     *
     * @return array<string, list<string>>
     */
    public static function defaultPermissions(): array
    {
        $crud = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'];
        $content = ['Category', 'Post', 'Event', 'Announcement', 'Slide', 'Page', 'Staff', 'SpmbInfo', 'Album', 'Achievement', 'Extracurricular', 'Document'];

        $grant = fn (array $actions, array $models): array => collect($models)
            ->flatMap(fn (string $model) => collect($actions)->map(fn (string $action) => "{$action}:{$model}"))
            ->values()
            ->all();

        $academic = ['AcademicYear', 'Subject', 'Classroom', 'Student'];
        // Guru melihat kelas & siswanya sendiri saja (dibatasi visibleTo / Policy).
        $teacher = $grant(['ViewAny', 'View'], ['Classroom', 'Student']);

        return [
            self::KEPALA_SEKOLAH => [
                'ViewAny:AuditLog', 'View:AuditLog',
                ...$grant(['ViewAny', 'View'], [...$content, 'ContactMessage', 'SchoolProfile', ...$academic]),
                'Update:SchoolProfile', // mis. memperbarui kata sambutan
                'ViewAll:Student',      // melihat seluruh siswa, bukan hanya satu kelas
                'ViewAny:Attendance',   // rekap absensi semua kelas
                'ViewAny:ChangeRequest', 'View:ChangeRequest',
            ],
            self::WALI_KELAS => [...$teacher, 'Record:Attendance', 'ViewAny:Attendance', 'Manage:Assessment', 'ViewAny:ChangeRequest', 'View:ChangeRequest', 'Verify:ChangeRequest'],
            self::GURU_MAPEL => [...$teacher, 'Manage:Assessment'],
            self::ADMIN_KONTEN => [
                ...$grant($crud, $content),
                ...$grant(['ViewAny', 'View', 'Update', 'Delete'], ['ContactMessage']),
                ...$grant(['ViewAny', 'View', 'Update'], ['SchoolProfile']),
            ],
        ];
    }

    /** @return array<string, string> nama role => label tampilan */
    public static function labels(): array
    {
        return [
            self::SUPER_ADMIN => 'Super Admin',
            self::KEPALA_SEKOLAH => 'Kepala Sekolah',
            self::ADMIN_KONTEN => 'Admin Konten',
            self::WALI_KELAS => 'Guru Wali Kelas',
            self::GURU_MAPEL => 'Guru Mapel',
            self::ORTU => 'Orang Tua / Wali',
        ];
    }
}
