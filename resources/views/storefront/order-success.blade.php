@extends('layouts.storefront')

@section('title', 'Pesanan Berhasil - ' . $order->order_number)

@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white rounded-3xl p-8 sm:p-10 border border-[#8F1725]/10 shadow-md">
        <div class="text-center">
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <span class="px-3.5 py-1 rounded-full text-xs font-bold border {{ $order->statusEnum()->badgeClasses() }}">
                {{ $order->statusEnum()->label() }}
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#242124] mt-3" style="font-family: var(--font-display);">Terima Kasih, {{ $order->customer_name }}!</h1>
            <p class="text-sm text-[#242124]/70 mt-2">Pesanan Anda telah tercatat dengan nomor:</p>
            <p class="text-2xl font-mono font-extrabold text-[#8F1725] mt-1">{{ $order->order_number }}</p>
        </div>

        <div class="mt-8 p-5 rounded-2xl bg-[#F8F1E9]/70 border border-[#8F1725]/10 space-y-2 text-sm">
            <div class="flex justify-between">
                <span class="text-[#242124]/65">Waktu Pesan</span>
                <span class="font-semibold">{{ $order->ordered_at->format('d M Y, H:i') }} WIB</span>
            </div>
            <div class="flex justify-between">
                <span class="text-[#242124]/65">Metode</span>
                <span class="font-semibold">{{ $order->fulfillmentLabel() }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-[#242124]/65">Pembayaran</span>
                <span class="font-semibold">
                    {{ $order->paymentMethodEnum()->label() }}
                    @if($order->payment_status === 'paid')
                        <span class="ml-1 inline-block px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">LUNAS</span>
                    @elseif($order->payment_status === 'waiting_verification')
                        <span class="ml-1 inline-block px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-extrabold">MENUNGGU VERIFIKASI</span>
                    @elseif($order->payment_status === 'refunded')
                        <span class="ml-1 inline-block px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-extrabold">REFUND</span>
                    @else
                        <span class="ml-1 inline-block px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold">BELUM BAYAR</span>
                    @endif
                </span>
            </div>
            @if($order->delivery_address)
                <div class="pt-2 border-t border-[#242124]/10">
                    <span class="text-[#242124]/65 block">Alamat Pengiriman:</span>
                    <span class="font-semibold">{{ $order->delivery_address }}</span>
                </div>
            @endif
        </div>

        <div class="mt-6">
            <h2 class="font-extrabold text-[#242124] text-sm uppercase tracking-wider mb-3">Rincian Menu</h2>
            <div class="divide-y divide-[#242124]/10 border-y border-[#242124]/10">
                @foreach($order->items as $item)
                    <div class="py-3 flex justify-between text-sm">
                        <div>
                            <p class="font-bold">{{ $item->product_name }} <span class="text-[#8F1725]">x{{ $item->quantity }}</span></p>
                            @if($item->notes)
                                <p class="text-xs text-[#242124]/60">Catatan: {{ $item->notes }}</p>
                            @endif
                        </div>
                        <p class="font-bold">Rp {{ number_format((float) $item->line_total, 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 space-y-1.5 text-sm">
                <div class="flex justify-between text-[#242124]/70">
                    <span>Subtotal</span>
                    <span>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                </div>
                @if((float) $order->delivery_fee > 0)
                    <div class="flex justify-between text-[#242124]/70">
                        <span>Biaya Pengiriman</span>
                        <span>Rp {{ number_format((float) $order->delivery_fee, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-lg font-extrabold text-[#8F1725] pt-2 border-t border-[#242124]/10">
                    <span>Total Pembayaran</span>
                    <span>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        @if($order->payment_method === 'transfer' || $order->payment_status !== 'paid')
            <div id="qris-payment-section" class="mt-8 rounded-3xl border-2 border-[#8F1725]/20 bg-[#F8F1E9]/50 p-5 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#8F1725]/15">
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#C62836]">
                            {{ $qrisConfig['is_live_api'] ? 'QRIS Gateway Terhubung (' . strtoupper($qrisConfig['provider']) . ')' : 'Wadah API Gateway QRIS' }}
                        </span>
                        <h2 class="text-xl font-extrabold text-[#242124]" style="font-family: var(--font-display);">Pembayaran QRIS Gateway</h2>
                    </div>
                    <div class="text-left sm:text-right">
                        <span class="block text-[11px] text-[#242124]/60">Nomor Pesanan</span>
                        <span class="font-mono font-extrabold text-sm text-[#8F1725]">{{ $order->order_number }}</span>
                        @if($order->latestPayment?->gateway_reference)
                            <span class="block text-[11px] font-mono text-[#242124]/60 mt-0.5">Ref Gateway: {{ $order->latestPayment->gateway_reference }}</span>
                        @endif
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                    <!-- QRIS Gateway Output + Total Nominal -->
                    <div class="md:col-span-5 space-y-3">
                        <div class="p-4 rounded-2xl bg-white border border-[#8F1725]/15 text-center shadow-xs">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-[#242124]/60">Total Nominal Pembayaran</span>
                            <span class="block text-2xl font-extrabold text-[#8F1725] mt-0.5">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                            <span class="block text-[11px] text-amber-800 bg-amber-50 rounded-lg px-2 py-1 mt-2 font-medium">
                                Nominal tagihan otomatis terhubung ke transaksi QRIS
                            </span>
                        </div>

                        <div class="p-4 rounded-2xl bg-white border border-[#242124]/10 shadow-sm text-center">
                            @if($order->latestPayment?->qris_image_url)
                                <img src="{{ $order->latestPayment->qris_image_url }}"
                                    alt="QRIS Gateway {{ $order->order_number }}"
                                    class="w-full max-w-[260px] mx-auto h-auto rounded-xl">
                                <a href="{{ $order->latestPayment->qris_image_url }}"
                                    download="QRIS-{{ $order->order_number }}.png"
                                    class="inline-flex items-center gap-1.5 mt-3 text-xs font-bold text-[#8F1725] hover:underline">
                                    Unduh Gambar QRIS &darr;
                                </a>
                            @elseif($order->latestPayment?->qris_payload)
                                <div class="p-3 rounded-xl bg-[#F8F1E9] border border-[#8F1725]/15 text-left">
                                    <p class="text-[11px] font-bold text-[#8F1725] mb-1">Payload QRIS Dinamis:</p>
                                    <p class="text-[10px] font-mono break-all text-[#242124]/80">{{ $order->latestPayment->qris_payload }}</p>
                                </div>
                            @else
                                <div class="py-8 px-4 rounded-xl border-2 border-dashed border-[#8F1725]/25 bg-[#F8F1E9]/50 space-y-2">
                                    <div class="w-14 h-14 mx-auto rounded-2xl bg-[#8F1725]/10 text-[#8F1725] flex items-center justify-center font-extrabold text-sm">
                                        QRIS
                                    </div>
                                    <p class="text-xs font-extrabold text-[#242124]">Wadah QRIS Gateway Siap Pakai</p>
                                    <p class="text-[11px] text-[#242124]/70 leading-relaxed">
                                        QR Code dinamis akan otomatis ditampilkan di area ini setelah API Endpoint &amp; API Key QRIS Gateway diisi di Pengaturan Owner.
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Instructions & Payment Confirmation Form -->
                    <div class="md:col-span-7 space-y-4">
                        <div class="p-4 rounded-2xl bg-white border border-[#242124]/10 space-y-2 text-xs sm:text-sm text-[#242124]/80">
                            <p class="font-extrabold text-[#242124]">Instruksi Pembayaran QRIS:</p>
                            <ol class="list-decimal list-inside space-y-1.5 leading-relaxed">
                                <li>Buka aplikasi <strong>GoPay, OVO, DANA, ShopeePay</strong>, atau <strong>Mobile Banking</strong> yang mendukung QRIS.</li>
                                <li>Scan QR Code dinamis yang tampil pada kotak di samping.</li>
                                <li>Pastikan nominal tagihan sebesar <strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong> sudah sesuai.</li>
                                <li>Jika gateway belum mengonfirmasi otomatis, kirim bukti pembayaran pada form di bawah ini.</li>
                            </ol>
                        </div>

                        @if($order->payment_status === 'paid')
                            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm">
                                <p class="font-extrabold">Pembayaran Sudah Terverifikasi Lunas</p>
                                <p class="text-xs mt-1">Terima kasih, pembayaran Anda untuk pesanan {{ $order->order_number }} telah diverifikasi oleh admin.</p>
                            </div>
                        @elseif($order->status === 'dibatalkan')
                            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-sm">
                                <p class="font-extrabold">Pesanan Dibatalkan</p>
                                <p class="text-xs mt-1">Konfirmasi pembayaran tidak tersedia untuk pesanan yang dibatalkan.</p>
                            </div>
                        @else
                            @if($order->payment_status === 'waiting_verification')
                                <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-sky-950 text-xs sm:text-sm space-y-1.5">
                                    <p class="font-extrabold">Konfirmasi Pembayaran Tercatat — Menunggu Verifikasi Admin</p>
                                    <p>
                                        Dikirim pada {{ $order->latestPayment?->confirmed_at?->format('d M Y, H:i') ?? '-' }} WIB
                                        @if($order->latestPayment?->sender_name)
                                            &bull; Pengirim: <strong>{{ $order->latestPayment->sender_name }}</strong>
                                        @endif
                                        @if($order->latestPayment?->reference_number)
                                            &bull; Ref: <span class="font-mono font-bold">{{ $order->latestPayment->reference_number }}</span>
                                        @endif
                                    </p>
                                    @if($order->latestPayment?->proof_url)
                                        <p>
                                            <a href="{{ $order->latestPayment->proof_url }}" target="_blank" rel="noopener" class="font-bold text-[#8F1725] underline">
                                                Lihat Bukti Pembayaran yang Diunggah &nearr;
                                            </a>
                                        </p>
                                    @endif
                                    <p class="text-[11px] text-sky-800">Anda tetap dapat memperbarui bukti pembayaran di bawah jika diperlukan.</p>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('checkout.confirm-payment', ['orderNumber' => $order->order_number]) }}" enctype="multipart/form-data" data-live-validate
                                class="p-4 sm:p-5 rounded-2xl bg-white border border-[#8F1725]/15 space-y-3">
                                @csrf
                                <p class="font-extrabold text-sm text-[#242124]">
                                    {{ $order->payment_status === 'waiting_verification' ? 'Perbarui Bukti / Konfirmasi Pembayaran' : 'Form Konfirmasi Pembayaran QRIS' }}
                                </p>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div data-field-group>
                                        <label for="sender_name" class="block text-xs font-bold text-[#242124] mb-1">Nama Pengirim / E-Wallet *</label>
                                        <input id="sender_name" type="text" name="sender_name" required minlength="2" maxlength="60" data-label="Nama pengirim"
                                            value="{{ old('sender_name', $order->latestPayment?->sender_name ?? $order->customer_name) }}"
                                            placeholder="Contoh: Budi (GoPay / BCA)"
                                            class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-xs sm:text-sm focus:bg-white focus:border-[#8F1725] outline-none">
                                    </div>
                                    <div data-field-group>
                                        <label for="reference_number" class="block text-xs font-bold text-[#242124] mb-1">No. Referensi (Opsional)</label>
                                        <input id="reference_number" type="text" name="reference_number" minlength="2" maxlength="64" data-label="Nomor referensi"
                                            value="{{ old('reference_number', $order->latestPayment?->reference_number) }}"
                                            placeholder="Contoh: 4 digit akhir / ID transaksi"
                                            class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-xs sm:text-sm focus:bg-white focus:border-[#8F1725] outline-none">
                                    </div>
                                </div>

                                <div>
                                    <label for="proof" class="block text-xs font-bold text-[#242124] mb-1">Unggah Bukti Pembayaran (Opsional, JPG/PNG/WebP maks 2MB)</label>
                                    <input id="proof" type="file" name="proof" accept="image/*"
                                        class="w-full text-xs text-[#242124]/80 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#F8F1E9] file:text-[#8F1725] hover:file:bg-[#8F1725] hover:file:text-white cursor-pointer">
                                </div>

                                <div>
                                    <label for="payment_notes" class="block text-xs font-bold text-[#242124] mb-1">Catatan (Opsional)</label>
                                    <input id="payment_notes" type="text" name="notes"
                                        value="{{ old('notes') }}"
                                        placeholder="Contoh: Sudah bayar via QRIS GoPay"
                                        class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-xs sm:text-sm focus:bg-white focus:border-[#8F1725] outline-none">
                                </div>

                                <button type="submit" class="w-full py-3 rounded-xl brand-gradient text-white font-bold text-sm shadow-md shadow-[#8F1725]/20 hover:opacity-95 transition cursor-pointer">
                                    Konfirmasi Pembayaran
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if(!empty($siteSettings['bank_info']))
                    <div class="mt-4 p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-950 whitespace-pre-line">
                        <strong class="block text-sm mb-1">Alternatif Transfer Bank:</strong>
                        {{ $siteSettings['bank_info'] }}
                    </div>
                @endif
            </div>
        @endif

        <div class="mt-8 flex flex-wrap gap-3 justify-center">
            @if($waOrderLink)
                <a href="{{ $waOrderLink }}" target="_blank" rel="noopener" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition">
                    Konfirmasi via WhatsApp
                </a>
            @endif
            <a href="{{ route('orders.receipt.download', ['orderNumber' => $order->order_number]) }}" class="px-6 py-3 rounded-xl bg-[#242124] hover:bg-[#8F1725] text-white font-bold text-sm transition">
                Download Nota (PDF)
            </a>
            <a href="{{ route('orders.track', ['order_number' => $order->order_number]) }}" class="px-6 py-3 rounded-xl border border-[#8F1725]/25 bg-[#F8F1E9] hover:bg-[#8F1725] text-[#8F1725] hover:text-white font-bold text-sm transition">
                Tinjau Status Pesanan
            </a>
            <a href="{{ route('catalog.index') }}" class="px-6 py-3 rounded-xl brand-gradient text-white font-bold text-sm transition">
                Pesan Menu Lainnya
            </a>
        </div>
    </div>
</section>
@endsection
