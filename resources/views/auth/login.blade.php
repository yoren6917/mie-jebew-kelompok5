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
            <div class="h-12 w-12 rounded-2xl bg-white/15 backdrop-blur flex items-center justify-center text-xl font-extrabold mb-5">MJ</div>
            <h1 class="text-2xl sm:text-3xl font-extrabold leading-tight">
                Portal Operasional<br>{{ $siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot' }}
            </h1>
            <p class="mt-3 text-sm text-[#F8F1E9]/80 leading-relaxed">
                Kelola pesanan website &amp; kasir POS, antrean dapur (KDS), kurir &amp; pengiriman, hingga laporan keuangan aktual dalam satu sistem terintegrasi.
            </p>
        </div>

        @if(app()->isLocal())
            <div class="mt-8 p-4 rounded-2xl bg-black/25 border border-white/10 text-xs space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-bold text-[#F8F1E9] uppercase tracking-wider">Akun Demo Sementara</p>
                    <span class="px-2 py-0.5 rounded-full bg-amber-400/20 text-amber-200 text-[10px] font-bold border border-amber-300/30">
                        Sementara / Belum Diimplementasikan
                    </span>
                </div>
                <p class="text-[11px] text-[#F8F1E9]/75 leading-relaxed">
                    Daftar akun di bawah ini hanya disediakan sementara waktu untuk keperluan uji coba dan belum diimplementasikan untuk akses produksi. Klik email atau password untuk menyalin otomatis.
                </p>

                <div class="space-y-1.5 pt-1">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/10 px-3 py-2">
                        <span class="text-[#F8F1E9]/85">1. Owner (Akses Penuh):</span>
                        <button type="button" data-copy-value="owner@miejebew.local" data-fill-target="email"
                            class="copy-credential-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white font-mono font-semibold transition cursor-pointer"
                            title="Klik untuk salin email Owner">
                            <span>owner@miejebew.local</span>
                            <span class="copy-badge text-[10px] text-amber-300 font-sans font-bold">Salin</span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/10 px-3 py-2">
                        <span class="text-[#F8F1E9]/85">2. Admin &amp; Operasional:</span>
                        <button type="button" data-copy-value="admin@miejebew.local" data-fill-target="email"
                            class="copy-credential-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white font-mono font-semibold transition cursor-pointer"
                            title="Klik untuk salin email Admin">
                            <span>admin@miejebew.local</span>
                            <span class="copy-badge text-[10px] text-amber-300 font-sans font-bold">Salin</span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/10 px-3 py-2">
                        <span class="text-amber-200">Password kedua akun:</span>
                        <button type="button" data-copy-value="Password123!" data-fill-target="password"
                            class="copy-credential-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-400/20 hover:bg-amber-400/30 text-amber-200 font-mono font-bold transition cursor-pointer"
                            title="Klik untuk salin password">
                            <span>Password123!</span>
                            <span class="copy-badge text-[10px] text-white font-sans font-bold">Salin</span>
                        </button>
                    </div>
                </div>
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

        <form method="POST" action="{{ route('login.submit') }}" data-live-validate class="mt-6 space-y-4">
            @csrf
            <div data-field-group>
                <label for="email" class="block text-sm font-semibold text-[#242124] mb-1.5">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    data-validate-type="email" data-label="Alamat email"
                    class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] focus:ring-2 focus:ring-[#8F1725]/20 outline-none text-sm transition"
                    placeholder="nama@miejebew.local">
            </div>

            <div data-field-group>
                <label for="password" class="block text-sm font-semibold text-[#242124] mb-1.5">Kata Sandi</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required data-label="Kata sandi"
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

    const copyText = async (text) => {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch {
                // Fallback below
            }
        }
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        let copied = false;
        try {
            copied = document.execCommand('copy');
        } catch {
            copied = false;
        }
        document.body.removeChild(textarea);
        return copied;
    };

    document.querySelectorAll('.copy-credential-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const value = btn.dataset.copyValue || '';
            const targetId = btn.dataset.fillTarget || '';
            const badge = btn.querySelector('.copy-badge');
            const targetInput = targetId ? document.getElementById(targetId) : null;

            if (targetInput) {
                targetInput.value = value;
                targetInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            await copyText(value);

            if (badge) {
                const original = badge.textContent;
                badge.textContent = 'Tersalin!';
                setTimeout(() => {
                    badge.textContent = original;
                }, 1800);
            }
        });
    });
});
</script>
<script src="https://mcp.figma.com/mcp/html-to-design/capture.js" async></script>
</body>
</html>
