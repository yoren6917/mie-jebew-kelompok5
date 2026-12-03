<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'settings' => BusinessSetting::allCached(),
            'platforms' => PlatformSetting::query()->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'about_text' => ['nullable', 'string', 'max:2000'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'operating_hours' => ['nullable', 'string', 'max:150'],
            'delivery_fee' => ['required', 'numeric', 'min:0'],
            'bank_info' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hero_banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'platforms' => ['nullable', 'array'],
            'platforms.*.store_url' => ['nullable', 'url', 'max:255'],
            'platforms.*.commission_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'platforms.*.fixed_fee' => ['nullable', 'numeric', 'min:0'],
        ], [
            'platforms.*.store_url.url' => 'Tautan platform harus berupa URL lengkap yang valid (contoh: https://...).',
        ]);

        $textFields = [
            'business_name' => ['Nama Bisnis', 'general', 'text'],
            'tagline' => ['Tagline', 'general', 'text'],
            'about_text' => ['Tentang Kami', 'general', 'textarea'],
            'whatsapp_number' => ['Nomor WhatsApp Admin', 'contact', 'text'],
            'address' => ['Alamat Outlet', 'contact', 'textarea'],
            'operating_hours' => ['Jam Operasional', 'contact', 'text'],
            'delivery_fee' => ['Biaya Pengiriman Default (Rp)', 'delivery', 'number'],
            'bank_info' => ['Informasi Rekening / QRIS Pembayaran', 'payment', 'textarea'],
        ];

        foreach ($textFields as $key => [$label, $group, $type]) {
            BusinessSetting::setValue($key, $validated[$key] !== null ? (string) $validated[$key] : null, $label, $group, $type);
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
                    'commission_percentage' => $pData['commission_percentage'],
                    'fixed_fee' => $pData['fixed_fee'] ?? 0,
                    'is_active' => isset($pData['is_active']),
                ]);
            }
        }

        BusinessSetting::forgetCache();

        return back()->with('success', 'Pengaturan website dan kanal pemesanan berhasil disimpan.');
    }
}
