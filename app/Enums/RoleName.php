<?php

namespace App\Enums;

enum RoleName: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Kitchen = 'kitchen';
    case Packing = 'packing';
    case Courier = 'courier';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin / Kasir',
            self::Kitchen => 'Dapur',
            self::Packing => 'Packing',
            self::Courier => 'Kurir',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Owner, self::Admin => 'admin.dashboard',
            self::Kitchen => 'admin.kds.index',
            self::Packing => 'admin.packing.index',
            self::Courier => 'admin.courier.index',
        };
    }
}
