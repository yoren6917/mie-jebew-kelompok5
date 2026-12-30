@extends('layouts.storefront')

@section('title', ($siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot') . ' — Mie Pedas Chili Oil Autentik')

@section('content')
@php
    $businessName = $siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot';
    $tagline = $siteSettings['tagline'] ?? 'Pedasnya Nendang, Gurihnya Bikin Nagih';
    $heroPath = $siteSettings['hero_banner_path'] ?? 'images/hero-mie-jebew.jpg';
    $heroUrl = \Illuminate\Support\Str::startsWith($heroPath, ['images/', 'http']) ? asset($heroPath) : asset('storage/'.$heroPath);
@endphp

<!-- Hero Section -->
<section class="relative overflow-hidden bg-[#242124] text-white">
    <div class="absolute inset-0 opacity-25 bg-[radial-gradient(circle_at_top_right,#C62836,transparent_60%)]"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-22 relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-6 space-y-6">
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#C62836]/20 border border-[#C62836]/40 text-[#F8F1E9] text-xs font-bold uppercase tracking-wider">
                <span class="w-2 h-2 rounded-full bg-[#C62836] animate-pulse"></span>
                {{ $businessName }}
            </span>

            <h1 class="text-4xl sm:text-5xl lg:text-[3.4rem] font-extrabold leading-[1.12] tracking-tight" style="font-family: var(--font-display);">
                {{ $tagline }}
            </h1>

            <p class="text-base sm:text-lg text-[#F8F1E9]/80 leading-relaxed max-w-xl">
                Nikmati mie kenyal racikan chili oil spesial dengan topping melimpah, dibuat segar setiap pesanan. Pesan langsung lewat website lebih hemat, cepat, dan terpantau dari dapur hingga tangan Anda.
            </p>

            <div class="flex flex-wrap items-center gap-3.5 pt-2">
                <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-2 px-7 py-4 rounded-2xl brand-gradient text-white font-bold text-sm sm:text-base shadow-xl shadow-[#C62836]/30 hover:scale-[1.02] transition">
                    Pesan Sekarang
                    <span>&rarr;</span>
                </a>
                <a href="#kanal-pemesanan" class="inline-flex items-center gap-2 px-6 py-4 rounded-2xl bg-white/10 hover:bg-white/15 border border-white/15 text-white font-semibold text-sm sm:text-base transition">
                    Pilihan Platform Order
                </a>
            </div>

            <div class="grid grid-cols-3 gap-4 pt-4 border-t border-white/10 max-w-lg">
                <div>
                    <p class="text-lg font-extrabold text-white">Fresh</p>
                    <p class="text-xs text-[#F8F1E9]/70">Masak per pesanan</p>
                </div>
                <div>
                    <p class="text-lg font-extrabold text-white">Chili Oil</p>
                    <p class="text-xs text-[#F8F1E9]/70">Racikan khas Subkot</p>
                </div>
                <div>
                    <p class="text-lg font-extrabold text-white">Multi-Kanal</p>
                    <p class="text-xs text-[#F8F1E9]/70">Web, WA, GrabFood &amp; Sosmed</p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-6">
            <div class="relative rounded-3xl overflow-hidden shadow-2xl ring-1 ring-white/15 aspect-[4/3] lg:aspect-[5/4] bg-[#8F1725]/30">
                <img src="{{ $heroUrl }}" alt="Mie Jebew Aulia Subkot" class="w-full h-full object-cover">
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent p-6">
                    <p class="text-xs uppercase tracking-widest text-amber-300 font-bold">Menu Favorit Pelanggan</p>
                    <p class="text-lg font-bold text-white mt-0.5">Mie Jebew Spesial Chili Oil &amp; Pangsit Kriuk</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Produk Unggulan -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-widest text-[#C62836]">Menu Pilihan</span>
            <h2 class="text-3xl font-extrabold text-[#242124] mt-1" style="font-family: var(--font-display);">Produk Unggulan Kami</h2>
        </div>
        <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#8F1725] hover:text-[#C62836] transition">
            Lihat Semua Katalog &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-7">
        @foreach($featuredProducts as $product)
            @php
                $isOrderable = $product->isOrderable();
                $stampText = (! $product->is_active || $product->is_discontinued) ? 'TIDAK TERSEDIA' : 'HABIS';
            @endphp
            <article class="relative rounded-3xl overflow-hidden border border-[#8F1725]/10 shadow-sm card-hover flex flex-col bg-white">
                <div class="relative aspect-[4/3] overflow-hidden bg-[#F8F1E9]">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                    <div class="absolute top-3 left-3 flex flex-wrap gap-2">
                        @if($product->is_featured)
                            <span class="px-3 py-1 rounded-full bg-[#8F1725] text-white text-[11px] font-bold shadow">Unggulan</span>
                        @endif
                        @if($product->spice_level)
                            <span class="px-3 py-1 rounded-full bg-white/95 text-[#C62836] text-[11px] font-bold shadow">{{ $product->spice_level }}</span>
                        @endif
                    </div>
                    <span class="absolute bottom-3 left-3 px-3 py-1 rounded-full text-[11px] font-extrabold border shadow-xs {{ $product->availabilityBadgeClasses() }}">
                        @if($product->isOrderable())
                            Tersedia &bull; {{ $product->stock_portions }} porsi
                        @else
                            {{ $product->availabilityLabel() }}
                        @endif
                    </span>
                </div>
                <div class="p-6 flex-1 flex flex-col">
                    <span class="text-xs font-semibold text-[#8F1725]/70 uppercase tracking-wider">{{ $product->category?->name }}</span>
                    <h3 class="text-xl font-extrabold text-[#242124] mt-1">{{ $product->name }}</h3>
                    <p class="text-sm text-[#242124]/70 mt-2 line-clamp-2 flex-1">{{ $product->description }}</p>

                    <div class="mt-5 pt-4 border-t border-[#242124]/10 flex items-center justify-between gap-3">
                        <div>
                            <span class="block text-[11px] text-[#242124]/55">Harga Website</span>
                            <span class="text-lg font-extrabold text-[#8F1725]">Rp {{ number_format($product->website_price, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if(! $product->is_active || $product->is_discontinued)
                                <button type="button" disabled class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-xs font-bold text-stone-400 bg-stone-100 cursor-not-allowed">
                                    Detail
                                </button>
                            @else
                                <a href="{{ route('catalog.show', $product->slug) }}" class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-xs font-bold text-[#242124] hover:border-[#8F1725] hover:text-[#8F1725] transition">
                                    Detail
                                </a>
                            @endif
                            @if($product->isOrderable())
                                <form method="POST" action="{{ route('cart.add') }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="px-4 py-2.5 rounded-xl brand-gradient text-white text-xs font-bold shadow-sm hover:opacity-95 transition cursor-pointer">
                                        + Keranjang
                                    </button>
                                </form>
                            @else
                                <button type="button" disabled class="px-4 py-2.5 rounded-xl bg-stone-200 text-stone-600 text-xs font-bold cursor-not-allowed">
                                    {{ $product->availabilityLabel() }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
                @if(! $isOrderable)
                    {{-- Layer abu-abu (grayscale penuh) menempel di atas 1 kartu menu saat stok habis/nonaktif, dengan teks merah merona tanpa background --}}
                    <div class="absolute inset-0 z-20 backdrop-grayscale backdrop-contrast-125 bg-stone-700/35 flex items-center justify-center p-4 pointer-events-none select-none">
                        <span class="text-red-600 text-3xl sm:text-4xl font-black uppercase tracking-[0.2em] -rotate-12 drop-shadow-[0_2px_8px_rgba(0,0,0,0.7)] text-center">
                            {{ $stampText }}
                        </span>
                    </div>
                @endif
            </article>
        @endforeach
    </div>
</section>

<!-- Keunggulan Bisnis -->
<section id="tentang-kami" class="bg-white py-16 border-y border-[#8F1725]/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="text-xs font-extrabold uppercase tracking-widest text-[#C62836]">Kenapa Memilih Kami</span>
            <h2 class="text-3xl font-extrabold text-[#242124] mt-1" style="font-family: var(--font-display);">Keunggulan {{ $businessName }}</h2>
            <p class="text-sm text-[#242124]/70 mt-3">{{ $siteSettings['about_text'] ?? '' }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @php
                $advantages = [
                    ['title' => 'Chili Oil Racikan Sendiri', 'desc' => 'Menggunakan cabai pilihan dan rempah autentik yang disangrai untuk aroma dan pedas yang khas.'],
                    ['title' => 'Topping Melimpah & Halal', 'desc' => 'Ayam cincang berbumbu, bakso urat, pangsit renyah, hingga dimsum hangat yang disiapkan higienis.'],
                    ['title' => 'Level Pedas Sesuai Selera', 'desc' => 'Tulis catatan level pedas favorit Anda langsung saat memesan di halaman detail menu.'],
                    ['title' => 'Harga Website Lebih Hemat', 'desc' => 'Pesan langsung melalui website resmi tanpa potongan komisi aplikasi pihak ketiga.'],
                ];
            @endphp
            @foreach($advantages as $adv)
                <div class="p-6 rounded-3xl bg-[#F8F1E9]/70 border border-[#8F1725]/10">
                    <div class="w-11 h-11 rounded-2xl brand-gradient text-white flex items-center justify-center font-extrabold text-lg mb-4">
                        0{{ $loop->iteration }}
                    </div>
                    <h3 class="font-extrabold text-[#242124] text-base">{{ $adv['title'] }}</h3>
                    <p class="text-sm text-[#242124]/70 mt-2 leading-relaxed">{{ $adv['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Cara Pemesanan & Pilihan Layanan -->
<section id="kanal-pemesanan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <!-- Cara Pemesanan -->
        <div class="lg:col-span-6 bg-white rounded-3xl p-8 border border-[#8F1725]/10 shadow-sm">
            <span class="text-xs font-extrabold uppercase tracking-widest text-[#C62836]">Mudah &amp; Cepat</span>
            <h2 class="text-2xl font-extrabold text-[#242124] mt-1 mb-6" style="font-family: var(--font-display);">Cara Pemesanan Online</h2>
            <ol class="space-y-5">
                @foreach([
                    ['Pilih Menu Favorit', 'Jelajahi katalog mie jebew, dimsum, dan minuman segar sesuai selera Anda.'],
                    ['Atur Jumlah & Catatan', 'Tentukan porsi dan tambahkan catatan khusus seperti level pedas atau tanpa daun bawang.'],
                    ['Checkout Website atau WhatsApp', 'Isi nama, nomor WhatsApp, alamat kirim/ambil sendiri, lalu kirim pesanan.'],
                    ['Pesanan Diproses Dapur', 'Tim dapur kami langsung meracik mie segar dan mengirimkannya ke alamat Anda.'],
                ] as $step)
                    <li class="flex items-start gap-4">
                        <span class="shrink-0 w-9 h-9 rounded-full bg-[#8F1725] text-white font-bold text-sm flex items-center justify-center">{{ $loop->iteration }}</span>
                        <div>
                            <h3 class="font-bold text-[#242124]">{{ $step[0] }}</h3>
                            <p class="text-sm text-[#242124]/70 mt-0.5">{{ $step[1] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        <!-- Pilihan Pemesanan & Link Platform Eksternal -->
        <div class="lg:col-span-6 bg-white rounded-3xl p-8 border border-[#8F1725]/10 shadow-sm">
            <span class="text-xs font-extrabold uppercase tracking-widest text-[#C62836]">Website &amp; Link Eksternal</span>
            <h2 class="text-2xl font-extrabold text-[#242124] mt-1 mb-2" style="font-family: var(--font-display);">Pemesanan &amp; Tautan Platform</h2>
            <p class="text-sm text-[#242124]/70 mb-6">Pesan langsung melalui website kami, atau klik tautan menuju platform eksternal berikut:</p>

            <div class="space-y-3">
                <a href="{{ route('catalog.index') }}" class="flex items-center justify-between p-4 rounded-2xl brand-gradient text-white shadow-md hover:opacity-95 transition">
                    <div class="flex items-center gap-3.5">
                        <span class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center font-extrabold">WB</span>
                        <div>
                            <p class="font-bold">Pesan via Website Resmi</p>
                            <p class="text-xs text-white/80">Harga langsung outlet, masuk otomatis ke dapur</p>
                        </div>
                    </div>
                    <span class="font-bold text-sm">Pesan &rarr;</span>
                </a>

                @if($waChatLink)
                    <a href="{{ $waChatLink }}" target="_blank" rel="noopener" class="flex items-center justify-between p-4 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white transition">
                        <div class="flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center font-extrabold">WA</span>
                            <div>
                                <p class="font-bold">WhatsApp Admin</p>
                                <p class="text-xs text-emerald-100">Link langsung menuju chat WhatsApp admin</p>
                            </div>
                        </div>
                        <span class="font-bold text-sm">Menuju WA &nearr;</span>
                    </a>
                @else
                    <div class="flex items-center justify-between p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900">
                        <div class="flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-extrabold">WA</span>
                            <div>
                                <p class="font-bold">WhatsApp Admin</p>
                                <p class="text-xs text-emerald-700">Link WhatsApp belum diatur di Pengaturan Admin</p>
                            </div>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-white/80">Link Eksternal</span>
                    </div>
                @endif

                @foreach([
                    ['key' => 'grabfood', 'name' => 'GrabFood', 'badge' => 'GR', 'bg' => 'bg-green-50 border-green-200 text-green-900', 'iconBg' => 'bg-green-600 text-white', 'desc' => 'Link menuju toko resmi kami di GrabFood'],
                    ['key' => 'instagram', 'name' => 'Instagram', 'badge' => 'IG', 'bg' => 'bg-pink-50 border-pink-200 text-pink-900', 'iconBg' => 'bg-gradient-to-tr from-amber-500 via-pink-600 to-purple-600 text-white', 'desc' => 'Lihat promo & update menu di Instagram resmi kami'],
                    ['key' => 'tiktok', 'name' => 'TikTok', 'badge' => 'TT', 'bg' => 'bg-stone-100 border-stone-300 text-[#242124]', 'iconBg' => 'bg-[#242124] text-white', 'desc' => 'Ikuti konten & info terbaru kami di TikTok'],
                ] as $ext)
                    @php
                        $p = $externalPlatforms->get($ext['key']);
                        $isActive = $p ? (bool) $p->is_active : true;
                        $hasUrl = $p && !empty($p->store_url);
                    @endphp
                    @if($isActive)
                        @if($hasUrl)
                            <a href="{{ $p->store_url }}" target="_blank" rel="noopener" class="flex items-center justify-between p-4 rounded-2xl border {{ $ext['bg'] }} hover:shadow-sm transition">
                                <div class="flex items-center gap-3.5">
                                    <span class="w-10 h-10 rounded-xl {{ $ext['iconBg'] }} flex items-center justify-center font-extrabold text-xs">{{ $ext['badge'] }}</span>
                                    <div>
                                        <p class="font-bold">{{ $ext['name'] }}</p>
                                        <p class="text-xs opacity-75">{{ $ext['desc'] }}</p>
                                    </div>
                                </div>
                                <span class="font-bold text-sm">Menuju &nearr;</span>
                            </a>
                        @else
                            <div class="flex items-center justify-between p-4 rounded-2xl border {{ $ext['bg'] }} opacity-80">
                                <div class="flex items-center gap-3.5">
                                    <span class="w-10 h-10 rounded-xl {{ $ext['iconBg'] }} flex items-center justify-center font-extrabold text-xs">{{ $ext['badge'] }}</span>
                                    <div>
                                        <p class="font-bold">{{ $ext['name'] }}</p>
                                        <p class="text-xs opacity-75">Link menuju {{ $ext['name'] }} belum diisi di Pengaturan</p>
                                    </div>
                                </div>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-white/80">Link Eksternal</span>
                            </div>
                        @endif
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- Lokasi & Kontak -->
<section id="kontak" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16">
    <div class="bg-white rounded-3xl p-8 sm:p-10 border border-[#8F1725]/10 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-8">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-widest text-[#C62836]">Kunjungi Kami</span>
            <h2 class="text-2xl font-extrabold text-[#242124] mt-1" style="font-family: var(--font-display);">Lokasi &amp; Jam Operasional</h2>
            <p class="text-sm text-[#242124]/70 mt-2">Siap melayani ambil sendiri (takeaway) maupun pesan antar online.</p>
        </div>

        <div class="space-y-2">
            <h3 class="text-sm font-bold uppercase tracking-wider text-[#8F1725]">Alamat Outlet</h3>
            <p class="text-sm text-[#242124]/80 leading-relaxed">
                {{ !empty($siteSettings['address']) ? $siteSettings['address'] : 'Alamat outlet belum diisi. Atur melalui Dashboard Admin > Pengaturan Website.' }}
            </p>
        </div>

        <div class="space-y-2">
            <h3 class="text-sm font-bold uppercase tracking-wider text-[#8F1725]">Jam Buka &amp; Kontak</h3>
            <p class="text-sm text-[#242124]/80">
                <strong>Jam Operasional:</strong> {{ !empty($siteSettings['operating_hours']) ? $siteSettings['operating_hours'] : 'Belum diatur di Pengaturan Admin' }}
            </p>
            <p class="text-sm text-[#242124]/80">
                <strong>WhatsApp:</strong> {{ !empty($siteSettings['whatsapp_number']) ? $siteSettings['whatsapp_number'] : 'Belum diatur di Pengaturan Admin' }}
            </p>
        </div>
    </div>
</section>
@endsection
