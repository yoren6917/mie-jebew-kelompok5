<?php

namespace App\Enums;

enum OrderStatus: string
{
    case BaruMasuk = 'baru_masuk';
    case SedangDisiapkan = 'sedang_disiapkan';
    case SiapDipacking = 'siap_dipacking';
    case SiapDiambilDriver = 'siap_diambil_driver';
    case DalamPengiriman = 'dalam_pengiriman';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::BaruMasuk => 'Baru Masuk',
            self::SedangDisiapkan => 'Sedang Disiapkan',
            self::SiapDipacking => 'Siap Dipacking',
            self::SiapDiambilDriver => 'Siap Diambil Driver',
            self::DalamPengiriman => 'Dalam Pengiriman',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::BaruMasuk => 'bg-amber-100 text-amber-800 border-amber-200',
            self::SedangDisiapkan => 'bg-orange-100 text-orange-800 border-orange-200',
            self::SiapDipacking => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::SiapDiambilDriver => 'bg-sky-100 text-sky-800 border-sky-200',
            self::DalamPengiriman => 'bg-purple-100 text-purple-800 border-purple-200',
            self::Selesai => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Dibatalkan => 'bg-rose-100 text-rose-800 border-rose-200',
        };
    }

    /**
     * @return array<int, self>
     */
    public static function activeOperational(): array
    {
        return [
            self::BaruMasuk,
            self::SedangDisiapkan,
            self::SiapDipacking,
            self::SiapDiambilDriver,
            self::DalamPengiriman,
        ];
    }
}
