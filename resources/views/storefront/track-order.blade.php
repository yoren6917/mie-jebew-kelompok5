@extends('layouts.storefront')

@section('title', 'Tinjauan Pesanan - ' . ($siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot'))

@section('content')
<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
    <!-- Header & Search Box -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-[#8F1725]/10 shadow-sm">
        <div class="text-center max-w-xl mx-auto">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F8F1E9] text-[#8F1725] text-xs font-extrabold uppercase tracking-wider">
                Tanpa Login
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#242124] mt-3" style="font-family: var(--font-display);">
                Tinjauan &amp; Lacak Pesanan
            </h1>
            <p class="text-sm text-[#242124]/70 mt-2">
                Masukkan nomor pesanan Anda untuk melihat status dapur, pengemasan, pengiriman, dan rincian menu secara langsung.
            </p>
        </div>

        <form method="GET" action="{{ route('orders.track') }}" data-live-validate class="mt-6 max-w-xl mx-auto">
            <div class="flex flex-col sm:flex-row gap-2.5 items-start">
                <div class="flex-1 w-full" data-field-group>
                    <input type="text"
                        name="order_number"
                        value="{{ $orderNumber }}"
                        placeholder="Contoh: MJB-261201-0001"
                        required
                        minlength="2"
                        maxlength="32"
                        data-validate-type="order-number"
                        data-label="Nomor pesanan"
                        autocomplete="off"
                        class="w-full px-4 py-3.5 rounded-2xl border border-[#242124]/15 bg-[#F8F1E9]/40 font-mono text-sm font-bold uppercase tracking-wide text-[#242124] placeholder:font-sans placeholder:font-normal placeholder:normal-case focus:outline-none focus:border-[#8F1725] focus:ring-2 focus:ring-[#8F1725]/15">
                </div>
                <button type="submit" class="px-6 py-3.5 rounded-2xl brand-gradient text-white font-bold text-sm shadow-md hover:opacity-95 transition cursor-pointer shrink-0 w-full sm:w-auto">
                    Cek Pesanan
                </button>
            </div>

            @if(!empty($recentOrderNumber) && $recentOrderNumber !== $orderNumber)
                <div class="mt-3 flex flex-wrap items-center justify-center gap-2 text-xs text-[#242124]/65">
                    <span>Pesanan terakhir di perangkat ini:</span>
                    <a href="{{ route('orders.track', ['order_number' => $recentOrderNumber]) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#F8F1E9] hover:bg-[#8F1725] text-[#8F1725] hover:text-white font-mono font-bold transition">
                        {{ $recentOrderNumber }} &rarr;
                    </a>
                </div>
            @endif
        </form>
    </div>

    <!-- Not Found State -->
    @if($notFound)
        <div class="mt-6 bg-white rounded-3xl p-8 border border-rose-200 shadow-xs text-center">
            <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-700 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                </svg>
            </div>
            <h2 class="text-lg font-extrabold text-[#242124]">Pesanan Tidak Ditemukan</h2>
            <p class="text-sm text-[#242124]/70 mt-1 max-w-md mx-auto">
                Nomor pesanan <span class="font-mono font-bold text-[#8F1725]">{{ $orderNumber }}</span> tidak terdaftar di sistem kami. Periksa kembali huruf dan angka pada nota atau halaman konfirmasi Anda.
            </p>
        </div>
    @endif

    <!-- Order Details -->
    @if($order)
        <div class="mt-6 space-y-6">
            <!-- Summary & Status Card -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-[#8F1725]/10 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-[#242124]/10">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#242124]/55">Nomor Pesanan</span>
                        <div class="flex flex-wrap items-center gap-2.5 mt-1">
                            <h2 class="text-xl sm:text-2xl font-mono font-extrabold text-[#8F1725]">{{ $order->order_number }}</h2>
                            <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $order->statusEnum()->badgeClasses() }}">
                                {{ $order->statusEnum()->label() }}
                            </span>
                        </div>
                        <p class="text-xs text-[#242124]/65 mt-1.5">
                            Atas nama <strong class="text-[#242124]">{{ $order->customer_name }}</strong> &bull;
                            Dipesan {{ $order->ordered_at->format('d M Y, H:i') }} WIB
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('orders.receipt.download', ['orderNumber' => $order->order_number]) }}"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl brand-gradient text-white text-xs font-bold shadow-xs hover:opacity-95 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            Download Nota (PDF)
                        </a>
                        <a href="{{ route('orders.track', ['order_number' => $order->order_number]) }}"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#F8F1E9] hover:bg-[#8F1725] text-[#8F1725] hover:text-white text-xs font-bold transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            Perbarui Status
                        </a>
                    </div>
                </div>

                <!-- Order Metadata -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-5 text-sm">
                    <div class="p-3.5 rounded-2xl bg-[#F8F1E9]/60">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-[#242124]/55">Pengambilan</span>
                        <span class="font-bold text-[#242124] mt-0.5 block">{{ $order->fulfillmentLabel() }}</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#F8F1E9]/60">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-[#242124]/55">Kanal Order</span>
                        <span class="font-bold text-[#242124] mt-0.5 block">{{ $order->channelEnum()->label() }}</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#F8F1E9]/60">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-[#242124]/55">Pembayaran</span>
                        <span class="font-bold text-[#242124] mt-0.5 block">
                            {{ $order->paymentMethodEnum()->label() }}
                            @if($order->payment_status === 'paid')
                                <span class="ml-1 inline-block px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">LUNAS</span>
                            @elseif($order->payment_status === 'waiting_verification')
                                <span class="ml-1 inline-block px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-extrabold">MENUNGGU VERIFIKASI</span>
                            @elseif($order->payment_status === 'refunded')
                                <span class="ml-1 inline-block px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-extrabold">REFUND</span>
                            @else
                                <span class="ml-1 inline-block px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold">PENDING</span>
                            @endif
                        </span>
                        @if($order->payment_status !== 'paid' && $order->status !== 'dibatalkan')
                            <a href="{{ route('checkout.success', ['orderNumber' => $order->order_number]) }}#qris-payment-section"
                                class="mt-2 inline-block text-xs font-bold text-[#8F1725] underline">
                                Bayar / Lihat QRIS Pesanan &rarr;
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Progress Stepper -->
                @if($order->status === \App\Enums\OrderStatus::Dibatalkan->value)
                    <div class="mt-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-sm">
                        <p class="font-extrabold">Pesanan Dibatalkan</p>
                        <p class="text-xs mt-1 text-rose-800">Pesanan ini telah dibatalkan. Silakan hubungi admin via WhatsApp jika memerlukan informasi lebih lanjut.</p>
                    </div>
                @else
                    <div class="mt-6 pt-5 border-t border-[#242124]/10">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#242124]/60 mb-4">Progres Pesanan</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 {{ count($progressSteps) === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-5' }} gap-3">
                            @foreach($progressSteps as $idx => $step)
                                @php
                                    $isDone = $currentStepIndex > $idx || ($currentStepIndex === count($progressSteps) - 1 && $idx === $currentStepIndex);
                                    $isCurrent = $currentStepIndex === $idx && ! $isDone;
                                @endphp
                                <div class="p-3.5 rounded-2xl border transition {{ $isCurrent ? 'bg-[#8F1725]/5 border-[#8F1725] ring-1 ring-[#8F1725]/20' : ($isDone ? 'bg-emerald-50/70 border-emerald-200' : 'bg-stone-50/70 border-[#242124]/10 opacity-65') }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-2 text-xs font-extrabold {{ $isCurrent ? 'text-[#8F1725]' : ($isDone ? 'text-emerald-800' : 'text-[#242124]/70') }}">
                                            <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-extrabold {{ $isCurrent ? 'bg-[#8F1725] text-white' : ($isDone ? 'bg-emerald-600 text-white' : 'bg-[#242124]/15 text-[#242124]/70') }}">
                                                @if($isDone)
                                                    &#10003;
                                                @else
                                                    {{ $idx + 1 }}
                                                @endif
                                            </span>
                                            {{ $step['label'] }}
                                        </span>
                                        @if($isCurrent)
                                            <span class="w-2 h-2 rounded-full bg-[#C62836] animate-pulse"></span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-[#242124]/65 mt-1.5">{{ $step['desc'] }}</p>
                                    @if($step['timestamp'])
                                        <p class="text-[10px] font-semibold text-[#242124]/55 mt-1">{{ $step['timestamp']->format('d/m H:i') }} WIB</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Items & Totals + Timeline -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-[#8F1725]/10 shadow-sm">
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#242124] mb-3">Rincian Menu Pesanan</h3>
                    <div class="divide-y divide-[#242124]/10 border-y border-[#242124]/10">
                        @foreach($order->items as $item)
                            <div class="py-3.5 flex items-start justify-between gap-4 text-sm">
                                <div>
                                    <p class="font-bold text-[#242124]">
                                        {{ $item->product_name }}
                                        <span class="text-[#8F1725]">x{{ $item->quantity }}</span>
                                    </p>
                                    <p class="text-xs text-[#242124]/55">@ Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</p>
                                    @if($item->notes)
                                        <p class="text-xs text-amber-900 bg-amber-50 px-2.5 py-1 rounded-lg mt-1 inline-block">
                                            Catatan: {{ $item->notes }}
                                        </p>
                                    @endif
                                </div>
                                <p class="font-extrabold text-[#242124] shrink-0">
                                    Rp {{ number_format((float) $item->line_total, 0, ',', '.') }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                    @if($order->customer_notes)
                        <div class="mt-4 p-3 rounded-2xl bg-[#F8F1E9]/70 text-xs text-[#242124]/80">
                            <strong class="text-[#242124]">Catatan Pesanan:</strong> {{ $order->customer_notes }}
                        </div>
                    @endif

                    <div class="mt-4 space-y-1.5 text-sm">
                        <div class="flex justify-between text-[#242124]/70">
                            <span>Subtotal Menu</span>
                            <span>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if((float) $order->delivery_fee > 0)
                            <div class="flex justify-between text-[#242124]/70">
                                <span>Biaya Pengiriman</span>
                                <span>Rp {{ number_format((float) $order->delivery_fee, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if((float) $order->additional_fee > 0)
                            <div class="flex justify-between text-[#242124]/70">
                                <span>Biaya Tambahan</span>
                                <span>Rp {{ number_format((float) $order->additional_fee, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if((float) $order->discount_amount > 0)
                            <div class="flex justify-between text-emerald-700">
                                <span>Diskon</span>
                                <span>- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-lg font-extrabold text-[#8F1725] pt-2.5 border-t border-[#242124]/10">
                            <span>Total Pembayaran</span>
                            <span>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if(!empty($siteSettings['bank_info']) && $order->payment_method === 'transfer' && $order->payment_status === 'pending')
                        <div class="mt-5 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-950 whitespace-pre-line">
                            <strong class="block text-sm mb-1">Instruksi Pembayaran Transfer / QRIS:</strong>
                            {{ $siteSettings['bank_info'] }}
                        </div>
                    @endif
                </div>

                <!-- Status Log History -->
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-white rounded-3xl p-6 border border-[#8F1725]/10 shadow-sm">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#242124] mb-4">Riwayat Status</h3>
                        <div class="space-y-3">
                            @forelse($order->statusLogs as $log)
                                <div class="flex items-start justify-between gap-3 p-3 rounded-2xl bg-[#F8F1E9]/60 text-xs">
                                    <div>
                                        <p class="font-extrabold text-[#8F1725]">
                                            {{ \App\Enums\OrderStatus::tryFrom($log->to_status)?->label() ?? $log->to_status }}
                                        </p>
                                        @if($log->notes)
                                            <p class="text-[#242124]/75 mt-0.5">{{ $log->notes }}</p>
                                        @endif
                                    </div>
                                    <span class="text-[11px] font-semibold text-[#242124]/55 whitespace-nowrap">
                                        {{ $log->created_at->format('d/m H:i') }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-xs text-[#242124]/60">Belum ada riwayat perubahan status.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        @if($waOrderLink)
                            <a href="{{ $waOrderLink }}" target="_blank" rel="noopener"
                                class="w-full py-3.5 px-5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm text-center shadow-sm transition">
                                Tanya Admin via WhatsApp
                            </a>
                        @endif
                        <a href="{{ route('catalog.index') }}"
                            class="w-full py-3.5 px-5 rounded-2xl bg-white border border-[#242124]/15 hover:border-[#8F1725] text-[#242124] hover:text-[#8F1725] font-bold text-sm text-center transition">
                            Kembali ke Katalog Menu
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>
@endsection
