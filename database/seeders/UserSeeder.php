<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::query()->pluck('id', 'name');

        $users = [
            [
                'role' => RoleName::Owner->value,
                'name' => 'Aulia (Owner)',
                'email' => 'owner@miejebew.local',
                'password' => 'Password123!',
            ],
            [
                'role' => RoleName::Admin->value,
                'name' => 'Kasir Utama',
                'email' => 'admin@miejebew.local',
                'password' => 'Password123!',
            ],
            [
                'role' => RoleName::Kitchen->value,
                'name' => 'Chef Dapur',
                'email' => 'dapur@miejebew.local',
                'password' => 'Password123!',
            ],
            [
                'role' => RoleName::Packing->value,
                'name' => 'Tim Packing',
                'email' => 'packing@miejebew.local',
                'password' => 'Password123!',
            ],
            [
                'role' => RoleName::Courier->value,
                'name' => 'Kurir Internal',
                'email' => 'kurir@miejebew.local',
                'password' => 'Password123!',
            ],
        ];

        foreach ($users as $userData) {
            User::query()->updateOrCreate(
                ['email' => $userData['email']],
                [
                    'role_id' => $roles[$userData['role']] ?? null,
                    'name' => $userData['name'],
                    'password' => Hash::make($userData['password']),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
