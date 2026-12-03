@extends('layouts.admin')

@section('title', 'Pengaturan Website')
@section('page_title', 'Pengaturan Website & Integrasi Kanal')
@section('page_subtitle', 'Atur identitas bisnis, kontak WhatsApp, jam buka, tautan platform, ongkir, dan komisi')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6 max-w-5xl">
    @csrf
    @method('PUT')

    <!-- Business Profile & Branding -->
    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        <h2 class="font-extrabold text-[#8F1725] border-b border-[#242124]/10 pb-2">Identitas Bisnis &amp; Branding</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold mb-1">Nama Bisnis *</label>
                <input type="text" name="business_name" required value="{{ old('business_name', $settings['business_name'] ?? 'Mie Jebew Aulia Subkot') }}"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Tagline</label>
                <input type="text" name="tagline" value="{{ old('tagline', $settings['tagline'] ?? '') }}"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold mb-1">Tentang Kami</label>
            <textarea name="about_text" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">{{ old('about_text', $settings['about_text'] ?? '') }}</textarea>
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

    <!-- Contact, Hours, Delivery & Payment -->
    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        <h2 class="font-extrabold text-[#8F1725] border-b border-[#242124]/10 pb-2">Kontak, Operasional, Ongkir &amp; Pembayaran</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold mb-1">Nomor WhatsApp Admin</label>
                <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number'] ?? '') }}" placeholder="Contoh: 0812xxxxxxxx"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Jam Operasional</label>
                <input type="text" name="operating_hours" value="{{ old('operating_hours', $settings['operating_hours'] ?? '') }}" placeholder="Contoh: Setiap Hari 10.00 - 22.00 WIB"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Biaya Pengiriman Default (Rp) *</label>
                <input type="number" name="delivery_fee" min="0" step="500" required value="{{ old('delivery_fee', $settings['delivery_fee'] ?? 0) }}"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-bold">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold mb-1">Alamat Lengkap Outlet</label>
                <textarea name="address" rows="3" placeholder="Alamat lengkap restoran..." class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">{{ old('address', $settings['address'] ?? '') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Informasi Rekening / Pembayaran</label>
                <textarea name="bank_info" rows="3" placeholder="Bank / No. Rekening / Atas Nama / Info QRIS..." class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">{{ old('bank_info', $settings['bank_info'] ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <!-- External Platform Links & Commissions -->
    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        <h2 class="font-extrabold text-[#8F1725] border-b border-[#242124]/10 pb-2">Tautan Platform Eksternal &amp; Komisi</h2>
        <p class="text-xs text-[#242124]/65">
            Tautan GoFood, GrabFood, dan ShopeeFood akan muncul di halaman pelanggan bila diisi. Integrasi sinkronisasi otomatis disiapkan terpisah dan membutuhkan akses API mitra resmi.
        </p>

        <div class="space-y-3">
            @foreach($platforms as $p)
                <div class="p-4 rounded-2xl bg-[#F8F1E9]/60 border border-[#8F1725]/10 grid grid-cols-1 lg:grid-cols-12 gap-3 items-center">
                    <div class="lg:col-span-3">
                        <p class="font-extrabold text-sm">{{ $p->display_name }}</p>
                        <p class="text-[11px] text-[#242124]/60">{{ $p->integration_notes }}</p>
                    </div>
                    <div class="lg:col-span-5">
                        <label class="block text-[11px] font-bold mb-1">Tautan Toko Resmi (URL)</label>
                        <input type="url" name="platforms[{{ $p->id }}][store_url]" value="{{ old("platforms.{$p->id}.store_url", $p->store_url) }}"
                            placeholder="https://..." class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 bg-white text-xs">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-bold mb-1">Komisi (%)</label>
                        <input type="number" step="0.1" min="0" max="100" name="platforms[{{ $p->id }}][commission_percentage]"
                            value="{{ old("platforms.{$p->id}.commission_percentage", $p->commission_percentage) }}"
                            class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 bg-white text-xs font-bold">
                    </div>
                    <div class="lg:col-span-2 flex items-center gap-2 pt-4 lg:pt-0">
                        <input type="hidden" name="platforms[{{ $p->id }}][fixed_fee]" value="{{ $p->fixed_fee }}">
                        <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
                            <input type="checkbox" name="platforms[{{ $p->id }}][is_active]" value="1" {{ $p->is_active ? 'checked' : '' }} class="rounded text-[#8F1725]">
                            <span>Aktif</span>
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
