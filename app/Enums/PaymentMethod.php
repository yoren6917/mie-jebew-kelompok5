<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';
    case Cod = 'cod';
    case Platform = 'platform';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Transfer => 'Transfer Bank / QRIS',
            self::Cod => 'COD (Bayar di Tempat)',
            self::Platform => 'Pembayaran via Platform',
        };
    }
}
