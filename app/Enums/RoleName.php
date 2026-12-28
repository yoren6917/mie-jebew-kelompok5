<?php

namespace App\Enums;

enum RoleName: string
{
    case Owner = 'owner';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin & Operasional',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Owner, self::Admin => 'admin.dashboard',
        };
    }
}
