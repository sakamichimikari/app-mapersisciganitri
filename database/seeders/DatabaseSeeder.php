<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // Akun demo HANYA untuk lokal/testing. Data sintetis, password "password".
        // Jangan pernah dijalankan di produksi (docs 06 §7: semua akun default dihapus).
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        foreach (Roles::labels() as $role => $label) {
            $user = User::firstOrCreate(
                ['email' => str_replace('_', '.', $role).'@sdn110.test'],
                ['name' => "Demo {$label}", 'password' => 'password'],
            );

            $user->syncRoles([$role]);
        }
    }
}
