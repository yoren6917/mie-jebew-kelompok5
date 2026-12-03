<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') - {{ $siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8F1E9] text-[#242124] antialiased min-h-screen flex">
@php
    $user = auth()->user();
    $businessName = $siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot';
    $navLink = fn (string $routePattern) => request()->routeIs($routePattern)
        ? 'bg-[#C62836] text-white shadow-md shadow-black/20'
        : 'text-[#F8F1E9]/80 hover:bg-white/10 hover:text-white';
@endphp

<!-- Mobile Backdrop -->
<div id="sidebar-backdrop" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>

<!-- Sidebar -->
<aside id="admin-sidebar" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-68 bg-[#242124] text-white flex flex-col transition-all duration-200 -translate-x-full lg:translate-x-0 shrink-0">
    <!-- Brand -->
    <div class="h-16 px-4 flex items-center justify-between border-b border-white/10">
        <a href="{{ route($user->roleName()?->homeRoute() ?? 'admin.dashboard') }}" class="flex items-center gap-3 overflow-hidden">
            <div class="h-9 w-9 rounded-xl brand-gradient flex items-center justify-center font-extrabold text-sm shrink-0">MJ</div>
            <div class="sidebar-label truncate">
                <p class="font-extrabold text-sm leading-tight truncate">{{ $businessName }}</p>
                <p class="text-[10px] uppercase tracking-widest text-amber-300 font-semibold">{{ $user->role?->display_name ?? 'Staff' }}</p>
            </div>
        </a>
        <button type="button" id="sidebar-collapse-btn" class="hidden lg:inline-flex p-1.5 rounded-lg text-white/60 hover:text-white hover:bg-white/10 cursor-pointer" title="Ciutkan Sidebar">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
            </svg>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto p-3 space-y-1 text-sm font-semibold">
        @if($user->hasRole(['owner', 'admin']))
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.dashboard') }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span class="sidebar-label">Dashboard</span>
            </a>

            <a href="{{ route('admin.pos.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.pos.*') }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span class="sidebar-label">Kasir / Input POS</span>
            </a>

            <a href="{{ route('admin.orders.index') }}" class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.orders.*') }}">
                <span class="flex items-center gap-3">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <span class="sidebar-label">Manajemen Pesanan</span>
                </span>
                @if(($newOrdersBadgeCount ?? 0) > 0)
                    <span class="sidebar-label px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-400 text-[#242124]">{{ $newOrdersBadgeCount }}</span>
                @endif
            </a>
        @endif

        @if($user->hasRole(['owner', 'admin', 'kitchen']))
            <a href="{{ route('admin.kds.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.kds.*') }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
                <span class="sidebar-label">Dapur (KDS)</span>
            </a>
        @endif

        @if($user->hasRole(['owner', 'admin', 'packing']))
            <a href="{{ route('admin.packing.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.packing.*') }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span class="sidebar-label">Packing Pesanan</span>
            </a>
        @endif

        @if($user->hasRole(['owner', 'admin', 'courier']))
            <a href="{{ route('admin.courier.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.courier.*') }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                <span class="sidebar-label">Kurir &amp; Pengiriman</span>
            </a>
        @endif

        @if($user->hasRole(['owner', 'admin']))
            <div class="pt-3 mt-3 border-t border-white/10 space-y-1">
                <a href="{{ route('admin.menu.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.menu.*') }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                    <span class="sidebar-label">Manajemen Menu</span>
                </a>

                <a href="{{ route('admin.finance.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.finance.*') }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="sidebar-label">Keuangan &amp; Komisi</span>
                </a>

                <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.reports.*') }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span class="sidebar-label">Laporan &amp; Analisis</span>
                </a>
            </div>
        @endif

        @if($user->isExactRole('owner'))
            <div class="pt-3 mt-3 border-t border-white/10 space-y-1">
                <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.settings.*') }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span class="sidebar-label">Pengaturan Website</span>
                </a>
                <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink('admin.users.*') }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span class="sidebar-label">Manajemen Staff</span>
                </a>
            </div>
        @endif
    </nav>

    <!-- Bottom Storefront Link -->
    <div class="p-3 border-t border-white/10">
        <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold text-[#F8F1E9]/75 hover:bg-white/10 hover:text-white transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            <span class="sidebar-label">Lihat Website Pelanggan</span>
        </a>
    </div>
</aside>

<!-- Main Workspace -->
<div class="flex-1 min-w-0 flex flex-col">
    <!-- Topbar -->
    <header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur border-b border-[#8F1725]/10 px-4 sm:px-6 flex items-center justify-between gap-4 no-print">
        <div class="flex items-center gap-3">
            <button type="button" id="mobile-sidebar-btn" class="lg:hidden p-2 rounded-xl border border-[#242124]/15 text-[#242124]" aria-label="Buka Sidebar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div>
                <h1 class="text-base sm:text-lg font-extrabold text-[#242124] leading-tight">@yield('page_title', 'Dashboard')</h1>
                <p class="text-[11px] text-[#242124]/55 hidden sm:block">@yield('page_subtitle', 'Operasional Mie Jebew Aulia Subkot')</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            @if($user->hasRole(['owner', 'admin']))
                <a href="{{ route('admin.orders.index', ['status' => 'baru_masuk']) }}" class="relative p-2 rounded-xl bg-[#F8F1E9] hover:bg-[#8F1725] text-[#8F1725] hover:text-white transition" title="Pesanan Baru Masuk">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if(($newOrdersBadgeCount ?? 0) > 0)
                        <span class="absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-[#C62836] text-white text-[10px] font-bold flex items-center justify-center">
                            {{ $newOrdersBadgeCount }}
                        </span>
                    @endif
                </a>
            @endif

            <div class="hidden sm:block text-right">
                <p class="text-xs font-bold text-[#242124]">{{ $user->name }}</p>
                <p class="text-[11px] text-[#8F1725] font-semibold">{{ $user->role?->display_name }}</p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl border border-[#242124]/15 hover:border-[#C62836] hover:text-[#C62836] text-xs font-bold transition cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <!-- Alerts -->
    <div class="px-4 sm:px-6 pt-4 space-y-2 no-print">
        @if(session('success'))
            <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-medium">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="font-bold">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm font-medium">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="font-bold">&times;</button>
            </div>
        @endif
        @if($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm">
                <p class="font-bold mb-1">Terdapat kesalahan validasi:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Page Body -->
    <main class="flex-1 p-4 sm:p-6">
        @yield('content')
    </main>
</div>

<div id="toast-container" class="fixed top-20 right-5 z-50 space-y-2 pointer-events-none"></div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const mobileBtn = document.getElementById('mobile-sidebar-btn');
    const collapseBtn = document.getElementById('sidebar-collapse-btn');

    const applyCollapsed = (collapsed) => {
        if (!sidebar) return;
        sidebar.classList.toggle('w-68', !collapsed);
        sidebar.classList.toggle('w-20', collapsed);
        sidebar.querySelectorAll('.sidebar-label').forEach((el) => {
            el.classList.toggle('hidden', collapsed);
        });
    };

    if (localStorage.getItem('mjb_sidebar_collapsed') === '1') {
        applyCollapsed(true);
    }

    if (collapseBtn) {
        collapseBtn.addEventListener('click', () => {
            const next = localStorage.getItem('mjb_sidebar_collapsed') !== '1';
            localStorage.setItem('mjb_sidebar_collapsed', next ? '1' : '0');
            applyCollapsed(next);
        });
    }

    const toggleMobile = (show) => {
        sidebar.classList.toggle('-translate-x-full', !show);
        backdrop.classList.toggle('hidden', !show);
    };

    if (mobileBtn) mobileBtn.addEventListener('click', () => toggleMobile(true));
    if (backdrop) backdrop.addEventListener('click', () => toggleMobile(false));
});
</script>
@stack('scripts')
</body>
</html>
