<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'manage users',
            'manage profile',
            'view khs',
            'manage khs',
            'view kr',
            'manage kr',
            'view tahap',
            'manage tahap',
            'lock tahap',
            'create pk',
            'edit pk',
            'view pk',
            'view pk details',
            'assign worker',
            'upload foto',
            'delete foto',
            'view foto',
            'verify foto',
            'export zip',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $admin = $this->findOrCreateRole('admin', ['Admin Penagihan']);
        $admin->syncPermissions($permissions);

        $supervisor = $this->findOrCreateRole('supervisor', ['Supervisor']);
        $supervisor->syncPermissions([
            'manage profile',
            'view khs',
            'view kr',
            'view tahap',
            'lock tahap',
            'create pk',
            'edit pk',
            'view pk',
            'view pk details',
            'assign worker',
            'view foto',
            'verify foto',
        ]);

        $worker = $this->findOrCreateRole('worker', ['Worker']);
        $worker->syncPermissions([
            'view pk',
            'view pk details',
            'upload foto',
            'delete foto',
            'view foto',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Rename a previous role in place so existing user assignments keep working.
     *
     * @param  list<string>  $legacyNames
     */
    private function findOrCreateRole(string $name, array $legacyNames): Role
    {
        $roles = Role::where('guard_name', 'web')->get();
        $role = $roles->first(fn (Role $existing): bool => $existing->name === $name);

        foreach ($legacyNames as $legacyName) {
            $legacyRole = $roles->first(fn (Role $existing): bool => $existing->name === $legacyName);

            if ($legacyRole && $legacyRole->isNot($role)) {
                if ($role) {
                    foreach ($legacyRole->users as $user) {
                        $user->assignRole($role);
                    }

                    $legacyRole->delete();
                } else {
                    $legacyRole->name = $name;
                    $legacyRole->save();
                    $role = $legacyRole;
                }
            }
        }

        return $role ?? Role::create(['name' => $name, 'guard_name' => 'web']);
    }
}
