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
                'integration_notes' => 'Pelanggan diarahkan ke WhatsApp admin dengan ringkasan keranjang; kasir mencatat transaksi via POS.',
            ],
            [
                'channel' => OrderChannel::GoFood->value,
                'display_name' => 'GoFood',
                'commission_percentage' => 20,
                'fixed_fee' => 0,
                'store_url' => env('PLATFORM_GOFOOD_URL') ?: null,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Tautan outlet eksternal. Sinkronisasi otomatis memerlukan API mitra resmi GoFood; pesanan dicatat melalui POS/Manual.',
            ],
            [
                'channel' => OrderChannel::GrabFood->value,
                'display_name' => 'GrabFood',
                'commission_percentage' => 20,
                'fixed_fee' => 0,
                'store_url' => env('PLATFORM_GRABFOOD_URL') ?: null,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Tautan outlet eksternal. Sinkronisasi otomatis memerlukan API mitra resmi GrabFood; pesanan dicatat melalui POS/Manual.',
            ],
            [
                'channel' => OrderChannel::ShopeeFood->value,
                'display_name' => 'ShopeeFood',
                'commission_percentage' => 20,
                'fixed_fee' => 0,
                'store_url' => env('PLATFORM_SHOPEEFOOD_URL') ?: null,
                'is_active' => true,
                'api_ready' => false,
                'integration_notes' => 'Tautan outlet eksternal. Sinkronisasi otomatis memerlukan API mitra resmi ShopeeFood; pesanan dicatat melalui POS/Manual.',
            ],
            [
                'channel' => OrderChannel::Direct->value,
                'display_name' => 'Langsung di Tempat',
                'commission_percentage' => 0,
                'fixed_fee' => 0,
                'store_url' => null,
                'is_active' => true,
                'api_ready' => true,
                'integration_notes' => 'Transaksi dine-in / takeaway langsung di outlet melalui halaman POS Kasir.',
            ],
        ];

        foreach ($platforms as $platform) {
            PlatformSetting::query()->updateOrCreate(
                ['channel' => $platform['channel']],
                $platform
            );
        }

        $settings = [
            ['key' => 'business_name', 'value' => 'Mie Jebew Aulia Subkot', 'type' => 'text', 'group' => 'general', 'label' => 'Nama Bisnis'],
            ['key' => 'tagline', 'value' => 'Pedasnya Nendang, Gurihnya Bikin Nagih', 'type' => 'text', 'group' => 'general', 'label' => 'Tagline'],
            ['key' => 'about_text', 'value' => 'Mie Jebew Aulia Subkot menghadirkan olahan mie pedas racikan chili oil autentik dengan tekstur mie kenyal, topping melimpah, dan cita rasa konsisten untuk dinikmati langsung maupun dipesan online.', 'type' => 'textarea', 'group' => 'general', 'label' => 'Tentang Kami'],
            ['key' => 'logo_path', 'value' => null, 'type' => 'image', 'group' => 'branding', 'label' => 'Logo Bisnis'],
            ['key' => 'hero_banner_path', 'value' => 'images/hero-mie-jebew.jpg', 'type' => 'image', 'group' => 'branding', 'label' => 'Foto Banner Utama'],
            ['key' => 'whatsapp_number', 'value' => env('BUSINESS_WHATSAPP_NUMBER') ?: null, 'type' => 'text', 'group' => 'contact', 'label' => 'Nomor WhatsApp Admin'],
            ['key' => 'address', 'value' => env('BUSINESS_ADDRESS') ?: null, 'type' => 'textarea', 'group' => 'contact', 'label' => 'Alamat Outlet'],
            ['key' => 'operating_hours', 'value' => env('BUSINESS_OPERATING_HOURS') ?: null, 'type' => 'text', 'group' => 'contact', 'label' => 'Jam Operasional'],
            ['key' => 'delivery_fee', 'value' => (string) env('BUSINESS_DELIVERY_FEE', '0'), 'type' => 'number', 'group' => 'delivery', 'label' => 'Biaya Pengiriman Default (Rp)'],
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
