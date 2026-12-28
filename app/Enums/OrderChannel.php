<?php

namespace App\Enums;

enum OrderChannel: string
{
    case Website = 'website';
    case WhatsApp = 'whatsapp';
    case GoFood = 'gofood';
    case GrabFood = 'grabfood';
    case ShopeeFood = 'shopeefood';
    case Direct = 'direct';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::WhatsApp => 'WhatsApp',
            self::GoFood => 'GoFood',
            self::GrabFood => 'GrabFood',
            self::ShopeeFood => 'ShopeeFood',
            self::Direct => 'Langsung di Tempat',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Website => 'bg-[#8F1725]/10 text-[#8F1725] border-[#8F1725]/20',
            self::WhatsApp => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::GoFood => 'bg-red-50 text-red-700 border-red-200',
            self::GrabFood => 'bg-green-50 text-green-700 border-green-200',
            self::ShopeeFood => 'bg-orange-50 text-orange-700 border-orange-200',
            self::Direct => 'bg-stone-100 text-stone-700 border-stone-200',
        };
    }

    /**
     * Internal order channels handled directly by the application.
     *
     * @return array<int, self>
     */
    public static function internalChannels(): array
    {
        return [
            self::Direct,
            self::Website,
        ];
    }

    /**
     * Channels that support price syncing in Menu Management.
     *
     * @return array<int, self>
     */
    public static function priceableChannels(): array
    {
        return [
            self::Website,
            self::Direct,
        ];
    }
}
