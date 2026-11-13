<?php

namespace Database\Seeders;

use App\Models\SchoolProfile;
use Illuminate\Database\Seeder;

/**
 * Profil sekolah awal dari data publik Dapodik Kota Bandung & Data Referensi Kemdikbud
 * (docs 00-INDEX, dicek 14 Nov 2026). Hanya mengisi bila belum ada; selanjutnya diubah
 * dari panel (Website → Profil sekolah). Data yang belum pasti dibiarkan kosong.
 */
class SchoolProfileSeeder extends Seeder
{
    public function run(): void
    {
        if (SchoolProfile::query()->exists()) {
            return;
        }

        SchoolProfile::create([
            'name' => 'SDN 110 Pasirkaliki Komarabudi',
            'short_name' => 'SDN 110 Pasirkaliki',
            'npsn' => '20245736',
            'status' => 'Negeri',
            'accreditation' => 'A',
            'founded_year' => 1962,
            'address' => 'Jl. Gunung Batu No. 30A',
            'village' => 'Sukaraja',
            'district' => 'Cicendo',
            'city' => 'Kota Bandung',
            'province' => 'Jawa Barat',
            'postal_code' => '40175',
            'latitude' => -6.8908,
            'longitude' => 107.5619,
            'phone' => '(022) 6613553',
            'email' => 'sdn110komarabudipasirkaliki@gmail.com',
            'students_count' => 446,
            'teachers_count' => 23,
            'classes_count' => 17,
        ]);
    }
}
