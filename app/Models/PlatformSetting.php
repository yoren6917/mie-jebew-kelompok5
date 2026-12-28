<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = [
        'channel',
        'display_name',
        'commission_percentage',
        'fixed_fee',
        'store_url',
        'is_active',
        'api_ready',
        'integration_notes',
    ];

    protected function casts(): array
    {
        return [
            'commission_percentage' => 'decimal:2',
            'fixed_fee' => 'decimal:2',
            'is_active' => 'boolean',
            'api_ready' => 'boolean',
        ];
    }

    public static function forChannel(string $channel): ?self
    {
        return self::query()->where('channel', $channel)->first();
    }
}
