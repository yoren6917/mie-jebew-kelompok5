<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('platform_settings')->whereIn('channel', ['gofood', 'shopeefood'])->delete();

        $now = now();
        $targets = [
            [
                'channel' => 'grabfood',
                'display_name' => 'GrabFood',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Link eksternal menuju toko resmi di aplikasi GrabFood.',
            ],
            [
                'channel' => 'instagram',
                'display_name' => 'Instagram',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Link eksternal menuju profil Instagram resmi.',
            ],
            [
                'channel' => 'tiktok',
                'display_name' => 'TikTok',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Link eksternal menuju akun TikTok resmi.',
            ],
        ];

        foreach ($targets as $item) {
            $exists = DB::table('platform_settings')->where('channel', $item['channel'])->exists();
            if (! $exists) {
                DB::table('platform_settings')->insert(array_merge($item, [
                    'store_url' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    public function down(): void
    {
        DB::table('platform_settings')->whereIn('channel', ['instagram', 'tiktok'])->delete();
    }
};
