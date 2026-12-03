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
                'description' => 'Akses penuh ke seluruh sistem, laporan keuangan, pengaturan, dan manajemen pengguna.',
            ],
            [
                'name' => RoleName::Admin->value,
                'display_name' => 'Admin / Kasir',
                'description' => 'Mengelola pesanan multi-kanal, input POS kasir, menu, dan pencatatan transaksi.',
            ],
            [
                'name' => RoleName::Kitchen->value,
                'display_name' => 'Dapur',
                'description' => 'Melihat antrean pesanan dapur (KDS) dan memperbarui status persiapan makanan.',
            ],
            [
                'name' => RoleName::Packing->value,
                'display_name' => 'Packing',
                'description' => 'Memeriksa kelengkapan pesanan siap kemas dan menandai siap diambil driver/kurir.',
            ],
            [
                'name' => RoleName::Courier->value,
                'display_name' => 'Kurir',
                'description' => 'Melihat pesanan siap kirim, informasi alamat pelanggan, dan menyelesaikan pengiriman.',
            ],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
