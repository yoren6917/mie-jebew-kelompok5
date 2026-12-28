@extends('layouts.admin')

@section('title', 'Detail Pesanan ' . $order->order_number)
@section('page_title', 'Detail Pesanan ' . $order->order_number)
@section('page_subtitle', 'Dibuat pada ' . $order->ordered_at->format('d M Y, H:i') . ' WIB')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-[#8F1725] hover:underline">&larr; Kembali ke Daftar Pesanan</a>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.orders.print-receipt', $order) }}" target="_blank" class="px-4 py-2 rounded-xl bg-white border border-[#242124]/15 text-xs font-bold hover:border-[#8F1725] transition">
            Cetak Nota
        </a>
        <a href="{{ route('admin.orders.print-label', $order) }}" target="_blank" class="px-4 py-2 rounded-xl bg-white border border-[#242124]/15 text-xs font-bold hover:border-[#8F1725] transition">
            Cetak Label Pengiriman
        </a>
        @if($order->payment_status !== 'paid')
            <form method="POST" action="{{ route('admin.orders.verify-payment', $order) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition cursor-pointer">
                    Verifikasi Pembayaran Lunas
                </button>
            </form>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 space-y-6">
        <!-- Items Card -->
        <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#242124]/10">
                <div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $order->channelEnum()->badgeClasses() }}">{{ $order->channelEnum()->label() }}</span>
                    <span class="ml-2 px-2.5 py-1 rounded-full text-xs font-bold border {{ $order->statusEnum()->badgeClasses() }}">{{ $order->statusEnum()->label() }}</span>
                </div>
                <p class="text-xs font-semibold text-[#242124]/60">{{ $order->fulfillmentLabel() }}</p>
            </div>

            <div class="divide-y divide-[#242124]/10 mt-2">
                @foreach($order->items as $item)
                    <div class="py-3.5 flex justify-between gap-4 text-sm">
                        <div>
                            <p class="font-bold text-[#242124]">{{ $item->product_name }} <span class="text-[#8F1725]">x{{ $item->quantity }}</span></p>
                            <p class="text-xs text-[#242124]/60">@ Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</p>
                            @if($item->notes)
                                <p class="text-xs text-amber-800 bg-amber-50 px-2 py-0.5 rounded mt-1 inline-block">Catatan: {{ $item->notes }}</p>
                            @endif
                        </div>
                        <p class="font-extrabold text-[#242124]">Rp {{ number_format((float) $item->line_total, 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 pt-4 border-t border-[#242124]/10 space-y-1.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-[#242124]/65">Subtotal Menu</span>
                    <span class="font-semibold">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#242124]/65">Biaya Pengiriman</span>
                    <span class="font-semibold">Rp {{ number_format((float) $order->delivery_fee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#242124]/65">Biaya Tambahan</span>
                    <span class="font-semibold">Rp {{ number_format((float) $order->additional_fee, 0, ',', '.') }}</span>
                </div>
                @if((float) $order->discount_amount > 0)
                    <div class="flex justify-between text-rose-600">
                        <span>Diskon</span>
                        <span>- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-base font-extrabold text-[#242124] pt-2 border-t border-[#242124]/10">
                    <span>Total Penjualan Kotor</span>
                    <span>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-xs text-rose-700">
                    <span>Komisi Platform ({{ number_format((float) $order->commission_rate, 1) }}%)</span>
                    <span>- Rp {{ number_format((float) $order->commission_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-emerald-700">
                    <span>Pendapatan Bersih Outlet</span>
                    <span>Rp {{ number_format((float) $order->net_revenue, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- Status Timeline -->
        <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs">
            <h2 class="font-extrabold text-[#242124] mb-4">Riwayat Status Pesanan</h2>
            <div class="space-y-3">
                @foreach($order->statusLogs as $log)
                    <div class="flex items-start justify-between gap-4 text-xs p-3 rounded-xl bg-[#F8F1E9]/60">
                        <div>
                            <p class="font-bold text-[#8F1725]">{{ \App\Enums\OrderStatus::tryFrom($log->to_status)?->label() ?? $log->to_status }}</p>
                            <p class="text-[#242124]/75 mt-0.5">{{ $log->notes }}</p>
                            @if($log->user)
                                <p class="text-[11px] text-[#242124]/55 mt-0.5">Oleh: {{ $log->user->name }}</p>
                            @endif
                        </div>
                        <span class="text-[#242124]/55 whitespace-nowrap">{{ $log->created_at->format('d/m H:i') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="lg:col-span-4 space-y-6">
        <!-- Customer Info -->
        <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-3 text-sm">
            <h2 class="font-extrabold text-[#242124] border-b border-[#242124]/10 pb-2">Info Pelanggan &amp; Pembayaran</h2>
            <p><strong>Nama:</strong> {{ $order->customer_name }}</p>
            <p><strong>WhatsApp:</strong> {{ $order->customer_whatsapp }}</p>
            @if($order->delivery_address)
                <p><strong>Alamat:</strong> {{ $order->delivery_address }}</p>
            @endif
            @if($order->customer_notes)
                <p class="p-3 rounded-xl bg-amber-50 text-amber-900 text-xs"><strong>Catatan:</strong> {{ $order->customer_notes }}</p>
            @endif
            <p><strong>Metode Bayar:</strong> {{ $order->paymentMethodEnum()->label() }}</p>
            <p>
                <strong>Status Bayar:</strong>
                @if($order->payment_status === 'paid')
                    <span class="font-bold text-emerald-700">LUNAS</span>
                @elseif($order->payment_status === 'waiting_verification')
                    <span class="font-bold text-sky-700">MENUNGGU VERIFIKASI</span>
                @elseif($order->payment_status === 'refunded')
                    <span class="font-bold text-rose-700">REFUND</span>
                @else
                    <span class="font-bold text-amber-700">PENDING</span>
                @endif
            </p>
            @if($order->latestPayment && $order->latestPayment->confirmed_at)
                <div class="p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-950 space-y-1">
                    <p class="font-bold">Konfirmasi Pelanggan ({{ $order->latestPayment->confirmed_at->format('d/m H:i') }})</p>
                    @if($order->latestPayment->sender_name)
                        <p><strong>Pengirim:</strong> {{ $order->latestPayment->sender_name }}</p>
                    @endif
                    @if($order->latestPayment->reference_number)
                        <p><strong>Ref:</strong> {{ $order->latestPayment->reference_number }}</p>
                    @endif
                    @if($order->latestPayment->notes)
                        <p><strong>Catatan:</strong> {{ $order->latestPayment->notes }}</p>
                    @endif
                    @if($order->latestPayment->proof_url)
                        <a href="{{ $order->latestPayment->proof_url }}" target="_blank" rel="noopener" class="block pt-1 font-bold text-[#8F1725] underline">
                            Lihat Bukti Pembayaran &nearr;
                        </a>
                        <a href="{{ $order->latestPayment->proof_url }}" target="_blank" rel="noopener" class="block mt-1">
                            <img src="{{ $order->latestPayment->proof_url }}" alt="Bukti Pembayaran" class="w-full max-h-48 object-contain rounded-lg border bg-white">
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <!-- Update Status -->
        <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs">
            <h2 class="font-extrabold text-[#242124] mb-3">Ubah Status Pesanan</h2>
            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-3">
                @csrf
                @method('PATCH')
                <select name="status" class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm font-semibold">
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" {{ $order->status === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
                    @endforeach
                </select>
                <input type="text" name="notes" placeholder="Catatan perubahan status (opsional)"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
                <button type="submit" class="w-full py-3 rounded-xl brand-gradient text-white font-bold text-sm cursor-pointer">
                    Simpan Status
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
