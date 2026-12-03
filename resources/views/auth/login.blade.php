<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Staff - {{ $siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8F1E9] text-[#242124] min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-4xl grid grid-cols-1 md:grid-cols-2 bg-white rounded-3xl shadow-2xl overflow-hidden border border-[#8F1725]/10">
    <!-- Brand Panel -->
    <div class="brand-gradient-dark p-8 sm:p-10 text-white flex flex-col justify-between">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-[#F8F1E9]/80 hover:text-white mb-8">
                &larr; Kembali ke Website
            </a>
            <div class="h-12 w-12 rounded-2xl bg-white/15 backdrop-blur flex items-center justify-center text-xl font-extrabold mb-5">MJ</div>
            <h1 class="text-2xl sm:text-3xl font-extrabold leading-tight">
                Portal Operasional<br>{{ $siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot' }}
            </h1>
            <p class="mt-3 text-sm text-[#F8F1E9]/80 leading-relaxed">
                Kelola pesanan multi-kanal, kasir POS, antrean dapur (KDS), packing, kurir, hingga laporan keuangan aktual dalam satu sistem terintegrasi.
            </p>
        </div>

        @if(app()->isLocal())
            <div class="mt-8 p-4 rounded-2xl bg-black/25 border border-white/10 text-xs space-y-1.5">
                <p class="font-bold text-[#F8F1E9] uppercase tracking-wider">Akun Demo (Local Development)</p>
                <p class="text-[#F8F1E9]/85">Owner: <code class="font-mono">owner@miejebew.local</code></p>
                <p class="text-[#F8F1E9]/85">Admin/Kasir: <code class="font-mono">admin@miejebew.local</code></p>
                <p class="text-[#F8F1E9]/85">Dapur: <code class="font-mono">dapur@miejebew.local</code></p>
                <p class="text-[#F8F1E9]/85">Packing: <code class="font-mono">packing@miejebew.local</code></p>
                <p class="text-[#F8F1E9]/85">Kurir: <code class="font-mono">kurir@miejebew.local</code></p>
                <p class="text-amber-300 pt-1">Password semua akun demo: <code class="font-mono font-bold">Password123!</code></p>
            </div>
        @endif
    </div>

    <!-- Login Form -->
    <div class="p-8 sm:p-10 flex flex-col justify-center">
        <h2 class="text-2xl font-extrabold text-[#242124]">Masuk ke Sistem</h2>
        <p class="text-sm text-[#242124]/60 mt-1">Gunakan akun staff sesuai peran Anda.</p>

        @if(session('success'))
            <div class="mt-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mt-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-semibold text-[#242124] mb-1.5">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] focus:ring-2 focus:ring-[#8F1725]/20 outline-none text-sm transition"
                    placeholder="nama@miejebew.local">
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-[#242124] mb-1.5">Kata Sandi</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required
                        class="w-full px-4 py-3 pr-12 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] focus:ring-2 focus:ring-[#8F1725]/20 outline-none text-sm transition"
                        placeholder="••••••••">
                    <button type="button" id="toggle-password-btn"
                        aria-label="Tampilkan kata sandi"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-[#242124]/55 hover:text-[#8F1725] transition cursor-pointer">
                        <svg id="eye-icon-open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg id="eye-icon-closed" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                        </svg>
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-[#242124]/75 cursor-pointer">
                <input type="checkbox" name="remember" class="rounded border-[#242124]/30 text-[#8F1725] focus:ring-[#8F1725]">
                <span>Ingat sesi login saya</span>
            </label>

            <button type="submit" class="w-full py-3.5 rounded-xl brand-gradient text-white font-bold text-sm shadow-lg shadow-[#8F1725]/25 hover:opacity-95 transition cursor-pointer">
                Masuk Sekarang
            </button>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const passwordInput = document.getElementById('password');
    const toggleBtn = document.getElementById('toggle-password-btn');
    const eyeOpen = document.getElementById('eye-icon-open');
    const eyeClosed = document.getElementById('eye-icon-closed');

    if (passwordInput && toggleBtn && eyeOpen && eyeClosed) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            eyeOpen.classList.toggle('hidden', isHidden);
            eyeClosed.classList.toggle('hidden', !isHidden);
            toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    }
});
</script>
</body>
</html>
