<?php

namespace Database\Seeders;

use App\Models\SchoolProfile;
use Illuminate\Database\Seeder;

/**
 * Profil awal MA Persis Ciganitri (Pesantren Persatuan Islam 84 Ciganitri).
 * NPSN/NSM, alamat lengkap, dan kontak belum dipastikan, jadi dibiarkan kosong. Hanya mengisi bila belum ada; selanjutnya diubah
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
            'name' => 'MA Persis Ciganitri',
            'short_name' => 'MA Persis Ciganitri',
            'status' => 'Swasta',
            'address' => 'Pesantren Persatuan Islam 84 Ciganitri',
            'city' => 'Kabupaten Bandung',
            'province' => 'Jawa Barat',
            'vision' => 'Mencetak generasi tafaqquh fiddin yang berakhlak mulia dan siap berdakwah kepada umat.',
        ]);
    }
}
