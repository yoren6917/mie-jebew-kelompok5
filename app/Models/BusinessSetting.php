<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class BusinessSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = self::allCached();

        return $all[$key] ?? $default;
    }

    public static function setValue(string $key, ?string $value, ?string $label = null, string $group = 'general', string $type = 'text'): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            array_filter([
                'value' => $value,
                'label' => $label ?? Str::headline($key),
                'group' => $group,
                'type' => $type,
            ], static fn ($item) => $item !== null)
        );

        Cache::forget('business_settings_map');
    }

    /**
     * @return array<string, string|null>
     */
    public static function allCached(): array
    {
        return Cache::remember('business_settings_map', 300, function () {
            return self::query()->pluck('value', 'key')->toArray();
        });
    }

    public static function forgetCache(): void
    {
        Cache::forget('business_settings_map');
    }

    public static function normalizedWhatsapp(?string $raw = null): ?string
    {
        $number = $raw ?? self::getValue('whatsapp_number');
        if (empty($number)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $number);
        if (empty($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits;
    }
}
