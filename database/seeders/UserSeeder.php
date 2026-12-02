<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@fielddoc.test'],
            [
                'username' => 'admin',
                'nama_lengkap' => 'Admin FieldDoc',
                'password' => Hash::make('password'),
                'role' => 'ADMIN',
            ]
        );
        $admin->syncRoles(['admin']);

        $supervisor = User::updateOrCreate(
            ['email' => 'supervisor@fielddoc.test'],
            [
                'username' => 'supervisor',
                'nama_lengkap' => 'Supervisor FieldDoc',
                'password' => Hash::make('password'),
                'role' => 'SUPERVISOR',
            ]
        );
        $supervisor->syncRoles(['supervisor']);

        $worker = User::updateOrCreate(
            ['email' => 'worker@fielddoc.test'],
            [
                'username' => 'worker',
                'nama_lengkap' => 'Worker FieldDoc',
                'password' => Hash::make('password'),
                'role' => 'WORKER',
            ]
        );
        $worker->syncRoles(['worker']);
    }
}
