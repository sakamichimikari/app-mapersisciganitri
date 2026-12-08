<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Seeder;

/**
 * Event model sengaja TIDAK dimatikan: slug otomatis & pembersihan HTML berjalan lewat event.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, SchoolProfileSeeder::class]);

        // Akun & konten demo HANYA untuk lokal/testing. Data sintetis, password "password".
        // Jangan pernah dijalankan di produksi (docs 06 §7: semua akun default dihapus).
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        foreach (Roles::labels() as $role => $label) {
            $user = User::firstOrCreate(
                ['email' => str_replace('_', '.', $role).'@mapersis.test'],
                ['name' => "Demo {$label}", 'password' => 'password'],
            );

            $user->syncRoles([$role]);
        }

        $this->call([DemoContentSeeder::class, DemoAcademicSeeder::class]);
    }
}
