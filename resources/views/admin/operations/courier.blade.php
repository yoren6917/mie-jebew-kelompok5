@extends('layouts.admin')

@section('title', 'Kurir & Pengiriman')
@section('page_title', 'Kurir & Pengiriman')
@section('page_subtitle', 'Daftar pesanan siap kirim dan pembaruan status pengantaran')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
    <!-- Siap Diambil / Dikirim -->
    <div class="space-y-4">
        <h2 class="font-extrabold text-[#242124]">Siap Dikirim ({{ $readyPickup->count() }})</h2>
        @forelse($readyPickup as $order)
            <div class="bg-white rounded-2xl p-6 border border-sky-200 shadow-xs space-y-3">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="font-mono font-extrabold text-lg text-[#8F1725]">{{ $order->order_number }}</p>
                        <p class="text-xs font-semibold text-[#242124]/65">{{ $order->channelEnum()->label() }} &bull; {{ $order->fulfillmentLabel() }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-800">{{ $order->paymentMethodEnum()->label() }}</span>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F8F1E9]/70 text-sm space-y-1">
                    <p><strong>Penerima:</strong> {{ $order->customer_name }} ({{ $order->customer_whatsapp }})</p>
                    <p><strong>Alamat:</strong> {{ $order->delivery_address ?: 'Ambil di outlet' }}</p>
                    @if($order->payment_status !== 'paid')
                        <p class="text-rose-700 font-bold">Tagihan COD/Tunai: Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</p>
                    @endif
                </div>

                @if($order->fulfillment_method === 'delivery')
                    <form method="POST" action="{{ route('admin.courier.status', $order) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="dalam_pengiriman">
                        <button type="submit" class="w-full py-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-sm transition cursor-pointer">
                            Ambil &amp; Mulai Pengiriman &rarr;
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.courier.status', $order) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="selesai">
                        <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition cursor-pointer">
                            Pesanan Diambil Pelanggan (Selesai)
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl p-10 text-center border border-[#8F1725]/10 text-sm text-[#242124]/60">
                Tidak ada pesanan menunggu kurir.
            </div>
        @endforelse
    </div>

    <!-- Sedang Dalam Pengiriman -->
    <div class="space-y-4">
        <h2 class="font-extrabold text-[#242124]">Dalam Pengiriman ({{ $inDelivery->count() }})</h2>
        @forelse($inDelivery as $order)
            <div class="bg-white rounded-2xl p-6 border border-purple-200 shadow-xs space-y-3">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="font-mono font-extrabold text-lg text-[#8F1725]">{{ $order->order_number }}</p>
                        <p class="text-xs text-[#242124]/65">Berangkat: {{ $order->dispatched_at?->format('H:i') }} WIB</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800">Sedang Diantar</span>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F8F1E9]/70 text-sm space-y-1">
                    <p><strong>Penerima:</strong> {{ $order->customer_name }} ({{ $order->customer_whatsapp }})</p>
                    <p><strong>Alamat:</strong> {{ $order->delivery_address ?: '-' }}</p>
                    <p><strong>Total:</strong> Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }} ({{ strtoupper($order->payment_status) }})</p>
                </div>

                <form method="POST" action="{{ route('admin.courier.status', $order) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="selesai">
                    <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition cursor-pointer">
                        Pesanan Diterima Pelanggan (Selesai)
                    </button>
                </form>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-10 text-center border border-[#8F1725]/10 text-sm text-[#242124]/60">
                Belum ada pesanan yang sedang diantar.
            </div>
        @endforelse
    </div>
</div>
@endsection
