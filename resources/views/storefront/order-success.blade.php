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
            <div class="flex justify-between">
                <span class="text-[#242124]/65">Pembayaran</span>
                <span class="font-semibold">{{ $order->paymentMethodEnum()->label() }} ({{ strtoupper($order->payment_status) }})</span>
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

        @if(!empty($siteSettings['bank_info']) && $order->payment_method === 'transfer')
            <div class="mt-6 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-950 whitespace-pre-line">
                <strong class="block text-sm mb-1">Instruksi Pembayaran Transfer / QRIS:</strong>
                {{ $siteSettings['bank_info'] }}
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
