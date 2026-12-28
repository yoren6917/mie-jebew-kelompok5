<?php

namespace App\Enums;

enum OrderStatus: string
{
    case BaruMasuk = 'baru_masuk';
    case SedangDisiapkan = 'sedang_disiapkan';
    case SiapDiambilDriver = 'siap_diambil_driver';
    case DalamPengiriman = 'dalam_pengiriman';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::BaruMasuk => 'Baru Masuk',
            self::SedangDisiapkan => 'Sedang Disiapkan',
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
            self::SiapDiambilDriver,
            self::DalamPengiriman,
        ];
    }

    /**
     * Five-stage operational status flow displayed to customers and documented in system workflow.
     *
     * @return array<int, self>
     */
    public static function operationalFlow(bool $requiresDelivery = true): array
    {
        $flow = [
            self::BaruMasuk,
            self::SedangDisiapkan,
            self::SiapDiambilDriver,
        ];

        if ($requiresDelivery) {
            $flow[] = self::DalamPengiriman;
        }

        $flow[] = self::Selesai;

        return $flow;
    }
}
