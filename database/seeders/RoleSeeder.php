<?php

namespace Database\Seeders;

use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role bawaan (docs 01 §2) + izin awal per role. Idempoten, aman di produksi:
 * izin hanya DITAMBAHKAN (givePermissionTo), tidak menghapus izin yang sudah diatur
 * Super Admin dari panel. Super Admin tidak butuh izin (akses penuh lewat Gate).
 * Format nama izin mengikuti Shield: "Aksi:Model".
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(Roles::labels()) as $name) {
            Role::findOrCreate($name, 'web');
        }

        foreach (Roles::defaultPermissions() as $role => $permissions) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
            }

            Role::findByName($role, 'web')->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
