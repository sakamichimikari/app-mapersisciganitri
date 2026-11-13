<?php

namespace Database\Seeders;

use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role bawaan (docs 01 §2). Aman dijalankan berulang (idempoten), termasuk di produksi.
 * Permission per resource dibuat dengan `php artisan shield:generate` setelah resource ada,
 * lalu dicentang per role dari panel (menu Role). Super Admin tidak perlu permission
 * karena diberi akses penuh lewat Gate (config filament-shield.super_admin.define_via_gate).
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(Roles::labels()) as $name) {
            Role::findOrCreate($name, 'web');
        }
    }
}
