@extends('layouts.admin')

@section('title', 'Pengaturan Website')
@section('page_title', 'Pengaturan Website, Peta Pengiriman & Wadah API')
@section('page_subtitle', 'Atur identitas bisnis, nomor WhatsApp, titik outlet & tarif ongkir per jarak, wadah API Google Maps JS, dan wadah API QRIS Gateway')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" data-live-validate class="space-y-6 max-w-5xl">
    @csrf
    @method('PUT')

    <!-- Business Profile & Branding -->
    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        <h2 class="font-extrabold text-[#8F1725] border-b border-[#242124]/10 pb-2">Identitas Bisnis &amp; Branding</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Nama Bisnis *</label>
                <input type="text" name="business_name" required minlength="2" maxlength="80" data-label="Nama bisnis"
                    value="{{ old('business_name', $settings['business_name'] ?? 'Mie Jebew Aulia Subkot') }}"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Tagline</label>
                <input type="text" name="tagline" minlength="2" maxlength="120" data-label="Tagline"
                    value="{{ old('tagline', $settings['tagline'] ?? '') }}"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
            </div>
        </div>

        <div data-field-group>
            <label class="block text-xs font-bold mb-1">Tentang Kami</label>
            <textarea name="about_text" rows="3" minlength="2" maxlength="1500" data-label="Tentang kami"
                class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">{{ old('about_text', $settings['about_text'] ?? '') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold mb-1">Unggah Logo Bisnis (Opsional)</label>
                <input type="file" name="logo" accept="image/*" class="text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Unggah Foto Banner Utama (Opsional)</label>
                <input type="file" name="hero_banner" accept="image/*" class="text-xs">
            </div>
        </div>
    </div>

    <!-- Contact & Outlet Coordinates + Dynamic Distance Delivery Rates -->
    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#242124]/10 pb-2">
            <h2 class="font-extrabold text-[#8F1725]">Kontak, Titik Outlet &amp; Tarif Pengiriman Otomatis per Jarak</h2>
            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-[#F8F1E9] text-[#8F1725]">Ongkir Dihitung Otomatis dari Jarak Map</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Nomor WhatsApp Admin</label>
                <input type="text" name="whatsapp_number" data-validate-type="whatsapp" data-label="Nomor WhatsApp admin"
                    value="{{ old('whatsapp_number', $settings['whatsapp_number'] ?? '') }}" placeholder="Contoh: 0812xxxxxxxx"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Jam Operasional</label>
                <input type="text" name="operating_hours" minlength="2" maxlength="80" data-label="Jam operasional"
                    value="{{ old('operating_hours', $settings['operating_hours'] ?? '') }}" placeholder="Contoh: Setiap Hari 10.00 - 22.00 WIB"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
            </div>
        </div>

        <div data-field-group>
            <label class="block text-xs font-bold mb-1">Alamat Lengkap Outlet</label>
            <textarea name="address" rows="2" minlength="5" maxlength="300" data-label="Alamat outlet" placeholder="Alamat lengkap restoran..."
                class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">{{ old('address', $settings['address'] ?? '') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 pt-2">
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Latitude Outlet *</label>
                <input type="number" step="any" min="-90" max="90" name="outlet_latitude" required data-validate-type="number" data-label="Latitude outlet"
                    value="{{ old('outlet_latitude', $settings['outlet_latitude'] ?? $mapConfig['outlet_lat']) }}"
                    class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-mono">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Longitude Outlet *</label>
                <input type="number" step="any" min="-180" max="180" name="outlet_longitude" required data-validate-type="number" data-label="Longitude outlet"
                    value="{{ old('outlet_longitude', $settings['outlet_longitude'] ?? $mapConfig['outlet_lng']) }}"
                    class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-mono">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Biaya Dasar Ongkir (Rp) *</label>
                <input type="number" min="0" step="500" name="delivery_base_fee" required data-validate-type="number" data-label="Biaya dasar ongkir"
                    value="{{ old('delivery_base_fee', $settings['delivery_base_fee'] ?? $mapConfig['base_fee']) }}"
                    class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-bold">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Tarif per Kilometer (Rp/km) *</label>
                <input type="number" min="0" step="500" name="delivery_rate_per_km" required data-validate-type="number" data-label="Tarif per kilometer"
                    value="{{ old('delivery_rate_per_km', $settings['delivery_rate_per_km'] ?? $mapConfig['rate_per_km']) }}"
                    class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-bold">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Radius Maksimal (km) *</label>
                <input type="number" min="1" max="100" step="0.5" name="delivery_max_radius_km" required data-validate-type="number" data-label="Radius maksimal"
                    value="{{ old('delivery_max_radius_km', $settings['delivery_max_radius_km'] ?? $mapConfig['max_radius_km']) }}"
                    class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-bold">
            </div>
        </div>
        <p class="text-xs text-[#242124]/65">
            Rumus otomatis ongkir: <strong>Biaya Dasar + (Jarak Map km &times; Tarif per km)</strong>, dibulatkan ke kelipatan Rp 500 terdekat.
        </p>
    </div>

    <!-- Wadah API Google Maps JavaScript API -->
    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#242124]/10 pb-2">
            <h2 class="font-extrabold text-[#8F1725]">Wadah API Google Maps JavaScript API</h2>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ !empty($settings['google_maps_api_key']) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">
                {{ !empty($settings['google_maps_api_key']) ? 'API Key Terpasang' : 'Mode Saran Area Lokal (Siap Diisi API Key)' }}
            </span>
        </div>
        <div data-field-group>
            <label class="block text-xs font-bold mb-1">Google Maps JavaScript API Key</label>
            <input type="text" name="google_maps_api_key" minlength="2" maxlength="180" data-label="Google Maps API Key"
                value="{{ old('google_maps_api_key', $settings['google_maps_api_key'] ?? '') }}"
                placeholder="Masukkan API Key Google Maps (Places & Maps JavaScript API)..."
                class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-mono">
            <p class="text-[11px] text-[#242124]/60 mt-1">
                Digunakan di halaman Checkout pelanggan dan POS Kasir untuk pencarian saran alamat (autocomplete) dan pemilihan titik lokasi di peta interaktif.
            </p>
        </div>
    </div>

    <!-- Wadah API Gateway QRIS -->
    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#242124]/10 pb-2">
            <h2 class="font-extrabold text-[#8F1725]">Wadah API Gateway QRIS &amp; Info Pembayaran</h2>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#F8F1E9] text-[#8F1725]">Siap Integrasi Gateway</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Provider Gateway QRIS *</label>
                @php
                    $selectedProvider = old('qris_gateway_provider', $settings['qris_gateway_provider'] ?? 'midtrans');
                @endphp
                <select name="qris_gateway_provider" required data-label="Provider QRIS"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
                    <option value="midtrans" {{ $selectedProvider === 'midtrans' ? 'selected' : '' }}>Midtrans QRIS API</option>
                    <option value="xendit" {{ $selectedProvider === 'xendit' ? 'selected' : '' }}>Xendit QRIS API</option>
                    <option value="duitku" {{ $selectedProvider === 'duitku' ? 'selected' : '' }}>Duitku QRIS API</option>
                    <option value="custom_qris_api" {{ $selectedProvider === 'custom_qris_api' ? 'selected' : '' }}>Custom QRIS Gateway API</option>
                </select>
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Merchant ID QRIS</label>
                <input type="text" name="qris_merchant_id" minlength="2" maxlength="64" data-label="Merchant ID QRIS"
                    value="{{ old('qris_merchant_id', $settings['qris_merchant_id'] ?? '') }}" placeholder="Contoh: ID1029384756"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-mono">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Endpoint API Gateway QRIS (Opsional)</label>
                <input type="url" name="qris_api_url" data-validate-type="url" data-label="Endpoint API QRIS"
                    value="{{ old('qris_api_url', $settings['qris_api_url'] ?? '') }}" placeholder="https://api.gateway-qris.com/v1/charge"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-mono">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">API Key / Server Key QRIS (Opsional)</label>
                <input type="text" name="qris_api_key" minlength="2" maxlength="180" data-label="API Key QRIS"
                    value="{{ old('qris_api_key', $settings['qris_api_key'] ?? '') }}" placeholder="Secret / Server Key..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Webhook Secret QRIS (Opsional)</label>
                <input type="text" name="qris_webhook_secret" minlength="2" maxlength="180" data-label="Webhook Secret QRIS"
                    value="{{ old('qris_webhook_secret', $settings['qris_webhook_secret'] ?? '') }}" placeholder="Rahasia validasi callback webhook..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-mono">
                <p class="text-[11px] text-[#242124]/60 mt-1">URL Webhook Callback: <span class="font-mono">{{ route('qris.webhook') }}</span></p>
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Informasi Rekening / Pembayaran Alternatif</label>
                <textarea name="bank_info" rows="3" minlength="2" maxlength="500" data-label="Informasi rekening" placeholder="Bank / No. Rekening / Atas Nama / Info QRIS..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">{{ old('bank_info', $settings['bank_info'] ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <!-- External Platform Links -->
    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        <h2 class="font-extrabold text-[#8F1725] border-b border-[#242124]/10 pb-2">Link Menuju Platform Eksternal (GrabFood, Instagram, TikTok)</h2>
        <p class="text-xs text-[#242124]/65">
            Masukkan tautan akun atau toko resmi Anda di GrabFood, Instagram, dan TikTok.
        </p>

        <div class="space-y-3">
            @foreach($platforms as $p)
                <div class="p-4 rounded-2xl bg-[#F8F1E9]/60 border border-[#8F1725]/10 grid grid-cols-1 lg:grid-cols-12 gap-3 items-center">
                    <div class="lg:col-span-3">
                        <p class="font-extrabold text-sm">{{ $p->display_name }}</p>
                        <p class="text-[11px] text-[#242124]/60">Link eksternal menuju {{ $p->display_name }}</p>
                    </div>
                    <div class="lg:col-span-7" data-field-group>
                        <label class="block text-[11px] font-bold mb-1">Link / URL Toko {{ $p->display_name }}</label>
                        <input type="url" name="platforms[{{ $p->id }}][store_url]" data-validate-type="url" data-label="Tautan {{ $p->display_name }}"
                            value="{{ old("platforms.{$p->id}.store_url", $p->store_url) }}"
                            placeholder="https://..." class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 bg-white text-xs">
                    </div>
                    <div class="lg:col-span-2 flex items-center gap-2 pt-4 lg:pt-0">
                        <input type="hidden" name="platforms[{{ $p->id }}][commission_percentage]" value="{{ $p->commission_percentage }}">
                        <input type="hidden" name="platforms[{{ $p->id }}][fixed_fee]" value="{{ $p->fixed_fee }}">
                        <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
                            <input type="checkbox" name="platforms[{{ $p->id }}][is_active]" value="1" {{ $p->is_active ? 'checked' : '' }} class="rounded text-[#8F1725]">
                            <span>Tampilkan</span>
                        </label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <button type="submit" class="px-8 py-3.5 rounded-xl brand-gradient text-white font-bold text-sm shadow-lg shadow-[#8F1725]/25 cursor-pointer">
        Simpan Semua Pengaturan
    </button>
</form>
@endsection
