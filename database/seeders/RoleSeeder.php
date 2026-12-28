<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => RoleName::Owner->value,
                'display_name' => 'Owner',
                'description' => 'Akses penuh ke seluruh sistem, keuangan, laporan, pengaturan website, dan manajemen akun.',
            ],
            [
                'name' => RoleName::Admin->value,
                'display_name' => 'Admin & Operasional',
                'description' => 'Mengelola pesanan, kasir POS, dapur (KDS), kurir & pengiriman, menu, kategori, dan laporan transaksi.',
            ],
        ];

        Role::query()->whereIn('name', ['kitchen', 'packing', 'courier'])->delete();

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
