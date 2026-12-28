<?php

namespace Database\Seeders;

use App\Enums\OrderChannel;
use App\Models\BusinessSetting;
use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $platforms = [
            [
                'channel' => OrderChannel::Website->value,
                'display_name' => 'Website Resmi',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'store_url' => null,
                'is_active' => true,
                'api_ready' => true,
                'integration_notes' => 'Pesanan masuk otomatis langsung ke sistem manajemen pesanan & KDS.',
            ],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'display_name' => 'WhatsApp',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'store_url' => null,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Link langsung menuju WhatsApp admin dari halaman pelanggan.',
            ],
            [
                'channel' => OrderChannel::GrabFood->value,
                'display_name' => 'GrabFood',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'store_url' => env('PLATFORM_GRABFOOD_URL') ?: null,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Link eksternal menuju toko resmi di aplikasi GrabFood.',
            ],
            [
                'channel' => 'instagram',
                'display_name' => 'Instagram',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'store_url' => env('PLATFORM_INSTAGRAM_URL') ?: null,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Link eksternal menuju profil Instagram resmi.',
            ],
            [
                'channel' => 'tiktok',
                'display_name' => 'TikTok',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'store_url' => env('PLATFORM_TIKTOK_URL') ?: null,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Link eksternal menuju akun TikTok resmi.',
            ],
            [
                'channel' => OrderChannel::Direct->value,
                'display_name' => 'Langsung di Tempat',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'store_url' => null,
                'is_active' => true,
                'api_ready' => true,
                'integration_notes' => 'Transaksi takeaway / pesan langsung di outlet melalui halaman POS Kasir.',
            ],
        ];

        PlatformSetting::query()->whereIn('channel', ['gofood', 'shopeefood'])->delete();

        foreach ($platforms as $platform) {
            PlatformSetting::query()->updateOrCreate(
                ['channel' => $platform['channel']],
                $platform
            );
        }

        BusinessSetting::query()->where('key', 'delivery_fee')->delete();

        $settings = [
            ['key' => 'business_name', 'value' => 'Mie Jebew Aulia Subkot', 'type' => 'text', 'group' => 'general', 'label' => 'Nama Bisnis'],
            ['key' => 'tagline', 'value' => 'Pedasnya Nendang, Gurihnya Bikin Nagih', 'type' => 'text', 'group' => 'general', 'label' => 'Tagline'],
            ['key' => 'about_text', 'value' => 'Mie Jebew Aulia Subkot menghadirkan olahan mie pedas racikan chili oil autentik dengan tekstur mie kenyal, topping melimpah, dan cita rasa konsisten untuk dinikmati langsung maupun dipesan online.', 'type' => 'textarea', 'group' => 'general', 'label' => 'Tentang Kami'],
            ['key' => 'logo_path', 'value' => null, 'type' => 'image', 'group' => 'branding', 'label' => 'Logo Bisnis'],
            ['key' => 'hero_banner_path', 'value' => 'images/hero-mie-jebew.jpg', 'type' => 'image', 'group' => 'branding', 'label' => 'Foto Banner Utama'],
            ['key' => 'whatsapp_number', 'value' => env('BUSINESS_WHATSAPP_NUMBER') ?: null, 'type' => 'text', 'group' => 'contact', 'label' => 'Nomor WhatsApp Admin'],
            ['key' => 'address', 'value' => env('BUSINESS_ADDRESS') ?: 'Jl. Otto Iskandardinata, Subang, Jawa Barat', 'type' => 'textarea', 'group' => 'contact', 'label' => 'Alamat Outlet'],
            ['key' => 'operating_hours', 'value' => env('BUSINESS_OPERATING_HOURS') ?: null, 'type' => 'text', 'group' => 'contact', 'label' => 'Jam Operasional'],
            ['key' => 'outlet_latitude', 'value' => (string) env('GOOGLE_MAPS_DEFAULT_LAT', '-6.571589'), 'type' => 'text', 'group' => 'delivery', 'label' => 'Latitude Titik Outlet'],
            ['key' => 'outlet_longitude', 'value' => (string) env('GOOGLE_MAPS_DEFAULT_LNG', '107.758736'), 'type' => 'text', 'group' => 'delivery', 'label' => 'Longitude Titik Outlet'],
            ['key' => 'delivery_base_fee', 'value' => (string) env('DELIVERY_BASE_FEE', '3000'), 'type' => 'number', 'group' => 'delivery', 'label' => 'Biaya Dasar Pengiriman (Rp)'],
            ['key' => 'delivery_rate_per_km', 'value' => (string) env('DELIVERY_RATE_PER_KM', '2500'), 'type' => 'number', 'group' => 'delivery', 'label' => 'Tarif Ongkir per Kilometer (Rp/km)'],
            ['key' => 'delivery_max_radius_km', 'value' => (string) env('DELIVERY_MAX_RADIUS_KM', '15'), 'type' => 'number', 'group' => 'delivery', 'label' => 'Maksimal Radius Pengiriman (km)'],
            ['key' => 'google_maps_api_key', 'value' => env('GOOGLE_MAPS_API_KEY') ?: null, 'type' => 'text', 'group' => 'integrations', 'label' => 'Google Maps JavaScript API Key'],
            ['key' => 'qris_gateway_provider', 'value' => env('QRIS_GATEWAY_PROVIDER', 'midtrans'), 'type' => 'text', 'group' => 'payment', 'label' => 'Provider API Gateway QRIS'],
            ['key' => 'qris_merchant_id', 'value' => env('QRIS_MERCHANT_ID') ?: null, 'type' => 'text', 'group' => 'payment', 'label' => 'Merchant ID QRIS'],
            ['key' => 'qris_api_url', 'value' => env('QRIS_API_URL') ?: null, 'type' => 'text', 'group' => 'payment', 'label' => 'Endpoint API Gateway QRIS'],
            ['key' => 'qris_api_key', 'value' => env('QRIS_API_KEY') ?: null, 'type' => 'text', 'group' => 'payment', 'label' => 'API Key / Server Key QRIS'],
            ['key' => 'qris_webhook_secret', 'value' => env('QRIS_WEBHOOK_SECRET') ?: null, 'type' => 'text', 'group' => 'payment', 'label' => 'Webhook Secret QRIS'],
            ['key' => 'bank_info', 'value' => env('BUSINESS_BANK_INFO') ?: null, 'type' => 'textarea', 'group' => 'payment', 'label' => 'Informasi Rekening / QRIS Pembayaran'],
        ];

        foreach ($settings as $setting) {
            BusinessSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }

        BusinessSetting::forgetCache();
    }
}
