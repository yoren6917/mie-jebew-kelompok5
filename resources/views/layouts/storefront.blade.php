<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8F1E9] text-[#242124] antialiased min-h-screen flex flex-col selection:bg-[#C62836] selection:text-white">
@php
    $businessName = $siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot';
    $logoPath = $siteSettings['logo_path'] ?? null;
    $logoUrl = $logoPath
        ? (\Illuminate\Support\Str::startsWith($logoPath, ['images/', 'http']) ? asset($logoPath) : asset('storage/'.$logoPath))
        : null;
@endphp

<!-- Navbar -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#8F1725]/10 shadow-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-18 py-3">
            <!-- Brand -->
            <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $businessName }}" class="h-11 w-11 rounded-xl object-cover ring-2 ring-[#8F1725]/15">
                @else
                    <div class="h-11 w-11 rounded-xl brand-gradient flex items-center justify-center text-white font-extrabold text-lg shadow-md group-hover:scale-105 transition">
                        MJ
                    </div>
                @endif
                <div>
                    <span class="block text-base sm:text-lg font-extrabold tracking-tight text-[#8F1725] leading-tight">{{ $businessName }}</span>
                    <span class="hidden sm:block text-[11px] font-medium text-[#242124]/60 tracking-wide uppercase">Artisanal Chili Oil Noodle</span>
                </div>
            </a>

            <!-- Desktop Menu -->
            <nav class="hidden md:flex items-center gap-7 text-sm font-semibold">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'text-[#C62836]' : 'text-[#242124]/80 hover:text-[#8F1725]' }} transition">Beranda</a>
                <a href="{{ route('catalog.index') }}" class="{{ request()->routeIs('catalog.*') ? 'text-[#C62836]' : 'text-[#242124]/80 hover:text-[#8F1725]' }} transition">Katalog</a>
                <a href="{{ route('orders.track') }}" class="{{ request()->routeIs('orders.track') ? 'text-[#C62836]' : 'text-[#242124]/80 hover:text-[#8F1725]' }} transition">Tinjauan Pesanan</a>
                <a href="{{ route('home') }}#tentang-kami" class="text-[#242124]/80 hover:text-[#8F1725] transition">Tentang Kami</a>
                <a href="{{ route('home') }}#kontak" class="text-[#242124]/80 hover:text-[#8F1725] transition">Kontak</a>
            </nav>

            <!-- Actions -->
            <div class="flex items-center gap-2.5 sm:gap-3">
                <a href="{{ route('cart.index') }}" class="relative inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#F8F1E9] hover:bg-[#8F1725] text-[#8F1725] hover:text-white font-semibold text-sm transition group">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.5 6h13M10 21a1 1 0 100-2 1 1 0 000 2zm7 0a1 1 0 100-2 1 1 0 000 2z"/>
                    </svg>
                    <span class="hidden sm:inline">Keranjang</span>
                    <span id="nav-cart-badge" class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full text-xs font-bold bg-[#C62836] text-white group-hover:bg-white group-hover:text-[#8F1725] transition">
                        {{ $cartSummary['total_quantity'] ?? 0 }}
                    </span>
                </a>

                @auth
                    <a href="{{ route(auth()->user()->roleName()?->homeRoute() ?? 'admin.dashboard') }}" class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-xl brand-gradient text-white text-sm font-semibold shadow-sm hover:opacity-95 transition">
                        Panel Staff
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-[#242124]/15 text-[#242124]/80 hover:border-[#8F1725] hover:text-[#8F1725] text-sm font-semibold transition">
                        Login Staff
                    </a>
                @endauth

                <button type="button" id="mobile-menu-btn" class="md:hidden p-2 rounded-xl border border-[#242124]/10 text-[#242124]" aria-label="Buka menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Nav -->
        <div id="mobile-menu-panel" class="hidden md:hidden pb-4 border-t border-[#8F1725]/10 pt-3 space-y-2 text-sm font-semibold">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg hover:bg-[#F8F1E9]">Beranda</a>
            <a href="{{ route('catalog.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#F8F1E9]">Katalog Menu</a>
            <a href="{{ route('orders.track') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('orders.track') ? 'bg-[#F8F1E9] text-[#C62836]' : 'hover:bg-[#F8F1E9]' }}">Tinjauan Pesanan</a>
            <a href="{{ route('home') }}#tentang-kami" class="block px-3 py-2 rounded-lg hover:bg-[#F8F1E9]">Tentang Kami</a>
            <a href="{{ route('home') }}#kontak" class="block px-3 py-2 rounded-lg hover:bg-[#F8F1E9]">Kontak & Lokasi</a>
            @auth
                <a href="{{ route(auth()->user()->roleName()?->homeRoute() ?? 'admin.dashboard') }}" class="block px-3 py-2 rounded-lg bg-[#8F1725] text-white">Panel Staff</a>
            @else
                <a href="{{ route('login') }}" class="block px-3 py-2 rounded-lg border border-[#242124]/15 text-center">Login Staff</a>
            @endauth
        </div>
    </div>
</header>

<!-- Flash Alerts -->
@if(session('success') || session('error') || $errors->any())
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-4">
        @if(session('success'))
            <div class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-medium shadow-xs">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-bold">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm font-medium shadow-xs">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950 font-bold">&times;</button>
            </div>
        @endif
        @if($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm">
                <p class="font-bold mb-1">Periksa kembali input Anda:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif

<main class="flex-1">
    @yield('content')
</main>

<!-- Footer -->
<footer class="bg-[#242124] text-[#F8F1E9] mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 grid grid-cols-1 md:grid-cols-3 gap-10">
        <div>
            <div class="flex items-center gap-3 mb-4">
                <div class="h-10 w-10 rounded-xl brand-gradient flex items-center justify-center text-white font-extrabold">MJ</div>
                <span class="text-lg font-extrabold tracking-tight text-white">{{ $businessName }}</span>
            </div>
            <p class="text-sm text-[#F8F1E9]/75 leading-relaxed">
                {{ $siteSettings['about_text'] ?? 'Sajian mie pedas chili oil autentik dengan kualitas rasa terjaga.' }}
            </p>
        </div>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-white mb-4">Navigasi</h3>
            <ul class="space-y-2.5 text-sm text-[#F8F1E9]/80">
                <li><a href="{{ route('home') }}" class="hover:text-white transition">Beranda</a></li>
                <li><a href="{{ route('catalog.index') }}" class="hover:text-white transition">Katalog Menu</a></li>
                <li><a href="{{ route('orders.track') }}" class="hover:text-white transition">Tinjauan Pesanan</a></li>
                <li><a href="{{ route('cart.index') }}" class="hover:text-white transition">Keranjang Belanja</a></li>
                <li><a href="{{ route('login') }}" class="hover:text-white transition">Portal Staff & Kasir</a></li>
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-white mb-4">Lokasi & Operasional</h3>
            <div class="space-y-2.5 text-sm text-[#F8F1E9]/80">
                <p><strong class="text-white">Alamat:</strong> {{ !empty($siteSettings['address']) ? $siteSettings['address'] : 'Belum dikonfigurasi di Pengaturan Admin' }}</p>
                <p><strong class="text-white">Jam Buka:</strong> {{ !empty($siteSettings['operating_hours']) ? $siteSettings['operating_hours'] : 'Belum dikonfigurasi di Pengaturan Admin' }}</p>
                <p><strong class="text-white">WhatsApp:</strong> {{ !empty($siteSettings['whatsapp_number']) ? $siteSettings['whatsapp_number'] : 'Belum dikonfigurasi di Pengaturan Admin' }}</p>
            </div>
        </div>
    </div>
    <div class="border-t border-white/10 py-5 text-center text-xs text-[#F8F1E9]/60">
        &copy; {{ date('Y') }} {{ $businessName }}. All rights reserved.
    </div>
</footer>

<!-- Floating WhatsApp Widget -->
<div class="fixed bottom-5 right-5 z-50 no-print" id="wa-widget">
    <div id="wa-popover" class="hidden mb-3 w-72 rounded-2xl bg-white shadow-2xl border border-[#242124]/10 overflow-hidden">
        <div class="bg-emerald-600 px-4 py-3 text-white flex items-center justify-between">
            <div>
                <p class="font-bold text-sm">WhatsApp {{ $businessName }}</p>
                <p class="text-[11px] text-emerald-100">Respon cepat untuk pemesanan & tanya menu</p>
            </div>
            <button type="button" id="wa-close" class="text-white/80 hover:text-white text-lg leading-none">&times;</button>
        </div>
        <div class="p-4 space-y-2.5 text-sm">
            @if($waChatLink)
                <a href="{{ $waChatLink }}" target="_blank" rel="noopener" class="flex items-center justify-between w-full px-3.5 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-900 font-semibold transition">
                    <span>Chat Admin Sekarang</span>
                    <span>&rarr;</span>
                </a>
                @if(($cartSummary['total_quantity'] ?? 0) > 0 && $waCartLink)
                    <a href="{{ $waCartLink }}" target="_blank" rel="noopener" class="flex items-center justify-between w-full px-3.5 py-2.5 rounded-xl bg-[#8F1725] hover:bg-[#C62836] text-white font-semibold transition">
                        <span>Kirim Isi Keranjang ({{ $cartSummary['total_quantity'] }})</span>
                        <span>&rarr;</span>
                    </a>
                @endif
            @else
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs leading-relaxed">
                    Nomor WhatsApp admin belum diatur. Silakan lengkapi di <strong>Dashboard Admin &gt; Pengaturan Website</strong>.
                </div>
            @endif
        </div>
    </div>

    <button type="button" id="wa-toggle" class="flex items-center gap-2.5 px-4 py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-xl hover:scale-105 transition cursor-pointer" aria-label="Chat WhatsApp Admin">
        <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24">
            <path d="M20.52 3.48A11.86 11.86 0 0012.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.96L0 24l6.33-1.66a11.86 11.86 0 005.73 1.46h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42zM12.07 21.78h-.01a9.87 9.87 0 01-5.03-1.38l-.36-.21-3.76.99 1-3.66-.24-.38a9.84 9.84 0 01-1.51-5.24c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 012.9 7c0 5.45-4.44 9.87-9.88 9.87zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.39-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.27.49 1.7.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35z"/>
        </svg>
        <span class="hidden sm:inline">Chat Admin</span>
    </button>
</div>

<div id="toast-container" class="fixed top-20 right-5 z-50 space-y-2 pointer-events-none"></div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const mobileBtn = document.getElementById('mobile-menu-btn');
    const mobilePanel = document.getElementById('mobile-menu-panel');
    if (mobileBtn && mobilePanel) {
        mobileBtn.addEventListener('click', () => mobilePanel.classList.toggle('hidden'));
    }

    const waToggle = document.getElementById('wa-toggle');
    const waPopover = document.getElementById('wa-popover');
    const waClose = document.getElementById('wa-close');
    if (waToggle && waPopover) {
        waToggle.addEventListener('click', () => waPopover.classList.toggle('hidden'));
    }
    if (waClose && waPopover) {
        waClose.addEventListener('click', () => waPopover.classList.add('hidden'));
    }
});
</script>
@stack('scripts')
</body>
</html>
