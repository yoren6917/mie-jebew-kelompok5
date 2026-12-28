<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\PlatformSetting;
use App\Services\DeliveryDistanceService;
use App\Support\InputValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(DeliveryDistanceService $deliveryDistanceService): View
    {
        return view('admin.settings.index', [
            'settings' => BusinessSetting::allCached(),
            'mapConfig' => $deliveryDistanceService->config(),
            'platforms' => PlatformSetting::query()
                ->whereIn('channel', ['grabfood', 'instagram', 'tiktok'])
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:80'],
            'tagline' => ['nullable', 'string', 'min:2', 'max:120'],
            'about_text' => ['nullable', 'string', 'min:2', 'max:1500'],
            'whatsapp_number' => InputValidation::whatsappRules(false),
            'address' => ['nullable', 'string', 'min:5', 'max:300'],
            'operating_hours' => ['nullable', 'string', 'min:2', 'max:80'],
            'outlet_latitude' => ['required', 'numeric', 'between:-90,90'],
            'outlet_longitude' => ['required', 'numeric', 'between:-180,180'],
            'delivery_base_fee' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'delivery_rate_per_km' => ['required', 'numeric', 'min:0', 'max:500000'],
            'delivery_max_radius_km' => ['required', 'numeric', 'min:1', 'max:100'],
            'google_maps_api_key' => ['nullable', 'string', 'min:2', 'max:180'],
            'qris_gateway_provider' => ['required', Rule::in(['midtrans', 'xendit', 'duitku', 'custom_qris_api'])],
            'qris_merchant_id' => ['nullable', 'string', 'min:2', 'max:64'],
            'qris_api_url' => ['nullable', 'url', 'max:255'],
            'qris_api_key' => ['nullable', 'string', 'min:2', 'max:180'],
            'qris_webhook_secret' => ['nullable', 'string', 'min:2', 'max:180'],
            'bank_info' => ['nullable', 'string', 'min:2', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hero_banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'platforms' => ['nullable', 'array'],
            'platforms.*.store_url' => ['nullable', 'url', 'max:255'],
            'platforms.*.commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'platforms.*.fixed_fee' => ['nullable', 'numeric', 'min:0'],
            'platforms.*.is_active' => ['nullable', 'boolean'],
        ], [
            'business_name.required' => 'Nama bisnis wajib diisi.',
            'business_name.min' => 'Nama bisnis minimal 2 karakter.',
            'business_name.max' => 'Nama bisnis maksimal 80 karakter.',
            'outlet_latitude.required' => 'Titik koordinat lintang outlet wajib diisi.',
            'outlet_latitude.numeric' => 'Koordinat lintang outlet harus berupa angka.',
            'outlet_latitude.between' => 'Koordinat lintang outlet harus di antara -90 sampai 90.',
            'outlet_longitude.required' => 'Titik koordinat bujur outlet wajib diisi.',
            'outlet_longitude.numeric' => 'Koordinat bujur outlet harus berupa angka.',
            'outlet_longitude.between' => 'Koordinat bujur outlet harus di antara -180 sampai 180.',
            'delivery_base_fee.required' => 'Biaya dasar pengiriman wajib diisi.',
            'delivery_base_fee.numeric' => 'Biaya dasar pengiriman harus berupa angka.',
            'delivery_base_fee.min' => 'Biaya dasar pengiriman tidak boleh minus.',
            'delivery_rate_per_km.required' => 'Tarif ongkir per kilometer wajib diisi.',
            'delivery_rate_per_km.numeric' => 'Tarif ongkir per kilometer harus berupa angka.',
            'delivery_rate_per_km.min' => 'Tarif ongkir per kilometer tidak boleh minus.',
            'delivery_max_radius_km.required' => 'Batas radius pengiriman wajib diisi.',
            'delivery_max_radius_km.numeric' => 'Batas radius pengiriman harus berupa angka.',
            'delivery_max_radius_km.min' => 'Batas radius pengiriman minimal 1 km.',
            'delivery_max_radius_km.max' => 'Batas radius pengiriman maksimal 100 km.',
            'qris_gateway_provider.required' => 'Pilih mode atau provider QRIS Gateway.',
            'qris_gateway_provider.in' => 'Provider QRIS Gateway yang dipilih tidak tersedia.',
            'qris_api_url.url' => 'Endpoint API Gateway QRIS harus berupa alamat URL lengkap (contoh: https://...).',
            'logo.image' => 'Logo bisnis harus berupa file gambar.',
            'logo.mimes' => 'Format logo harus JPG, JPEG, PNG, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'hero_banner.image' => 'Foto banner utama harus berupa file gambar.',
            'hero_banner.mimes' => 'Format banner harus JPG, JPEG, PNG, atau WebP.',
            'hero_banner.max' => 'Ukuran banner maksimal 4 MB.',
            'platforms.*.store_url.url' => 'Tautan platform harus berupa URL lengkap yang valid (contoh: https://...).',
        ]);

        // Ensure deprecated flat delivery_fee setting stays removed
        BusinessSetting::query()->where('key', 'delivery_fee')->delete();

        $textFields = [
            'business_name' => ['Nama Bisnis', 'general', 'text'],
            'tagline' => ['Tagline', 'general', 'text'],
            'about_text' => ['Tentang Kami', 'general', 'textarea'],
            'whatsapp_number' => ['Nomor WhatsApp Admin', 'contact', 'text'],
            'address' => ['Alamat Outlet', 'contact', 'textarea'],
            'operating_hours' => ['Jam Operasional', 'contact', 'text'],
            'outlet_latitude' => ['Latitude Titik Outlet', 'delivery', 'text'],
            'outlet_longitude' => ['Longitude Titik Outlet', 'delivery', 'text'],
            'delivery_base_fee' => ['Biaya Dasar Pengiriman (Rp)', 'delivery', 'number'],
            'delivery_rate_per_km' => ['Tarif Ongkir per Kilometer (Rp/km)', 'delivery', 'number'],
            'delivery_max_radius_km' => ['Maksimal Radius Pengiriman (km)', 'delivery', 'number'],
            'google_maps_api_key' => ['Google Maps JavaScript API Key', 'integrations', 'text'],
            'qris_gateway_provider' => ['Provider API Gateway QRIS', 'payment', 'text'],
            'qris_merchant_id' => ['Merchant ID QRIS', 'payment', 'text'],
            'qris_api_url' => ['Endpoint API Gateway QRIS', 'payment', 'text'],
            'qris_api_key' => ['API Key / Server Key QRIS', 'payment', 'text'],
            'qris_webhook_secret' => ['Webhook Secret QRIS', 'payment', 'text'],
            'bank_info' => ['Informasi Rekening / QRIS Pembayaran', 'payment', 'textarea'],
        ];

        foreach ($textFields as $key => [$label, $group, $type]) {
            $value = $validated[$key] ?? null;
            BusinessSetting::setValue($key, $value !== null ? (string) $value : null, $label, $group, $type);
        }

        if ($request->hasFile('logo')) {
            $oldLogo = BusinessSetting::getValue('logo_path');
            if ($oldLogo && ! Str::startsWith($oldLogo, 'images/')) {
                Storage::disk('public')->delete($oldLogo);
            }
            $logoPath = $request->file('logo')->store('branding', 'public');
            BusinessSetting::setValue('logo_path', $logoPath, 'Logo Bisnis', 'branding', 'image');
        }

        if ($request->hasFile('hero_banner')) {
            $oldBanner = BusinessSetting::getValue('hero_banner_path');
            if ($oldBanner && ! Str::startsWith($oldBanner, 'images/')) {
                Storage::disk('public')->delete($oldBanner);
            }
            $bannerPath = $request->file('hero_banner')->store('branding', 'public');
            BusinessSetting::setValue('hero_banner_path', $bannerPath, 'Foto Banner Utama', 'branding', 'image');
        }

        if (! empty($validated['platforms'])) {
            foreach ($validated['platforms'] as $platformId => $pData) {
                PlatformSetting::query()->where('id', $platformId)->update([
                    'store_url' => $pData['store_url'] ?: null,
                    'commission_percentage' => $pData['commission_percentage'] ?? 0,
                    'fixed_fee' => $pData['fixed_fee'] ?? 0,
                    'is_active' => filter_var($pData['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }

        BusinessSetting::forgetCache();

        return back()->with('success', 'Pengaturan website, tarif pengiriman jarak, dan wadah API berhasil disimpan.');
    }
}
