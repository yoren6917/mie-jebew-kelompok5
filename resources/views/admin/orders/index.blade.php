@extends('layouts.admin')

@section('title', 'Manajemen Pesanan')
@section('page_title', 'Manajemen Pesanan')
@section('page_subtitle', 'Kelola seluruh pesanan Website dan Langsung di Tempat')

@section('content')
<!-- Filters -->
<form method="GET" action="{{ route('admin.orders.index') }}" class="bg-white rounded-2xl p-5 border border-[#8F1725]/10 shadow-xs mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
    <div class="lg:col-span-2">
        <label class="block text-xs font-bold text-[#242124]/70 mb-1">Cari Pesanan</label>
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="No. pesanan, nama, WA, atau ref..."
            class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm focus:bg-white focus:border-[#8F1725] outline-none">
    </div>

    <div>
        <label class="block text-xs font-bold text-[#242124]/70 mb-1">Kanal</label>
        <select name="channel" class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
            <option value="">Semua Kanal</option>
            @foreach($channels as $ch)
                <option value="{{ $ch->value }}" {{ $filters['channel'] === $ch->value ? 'selected' : '' }}>{{ $ch->label() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-xs font-bold text-[#242124]/70 mb-1">Status</label>
        <select name="status" class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
            <option value="">Semua Status</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}" {{ $filters['status'] === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-xs font-bold text-[#242124]/70 mb-1">Dari Tanggal</label>
        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
    </div>

    <div class="flex gap-2">
        <div class="flex-1">
            <label class="block text-xs font-bold text-[#242124]/70 mb-1">Sampai</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
        </div>
        <button type="submit" class="px-4 py-2.5 rounded-xl brand-gradient text-white font-bold text-sm cursor-pointer">Filter</button>
    </div>
</form>

<!-- Orders Table -->
<div class="bg-white rounded-2xl border border-[#8F1725]/10 shadow-xs overflow-hidden">
    @if($orders->isEmpty())
        <div class="p-12 text-center">
            <p class="font-bold text-[#242124]">Belum ada pesanan ditemukan</p>
            <p class="text-sm text-[#242124]/60 mt-1">Gunakan halaman Kasir POS untuk mencatat pesanan manual atau ubah filter pencarian.</p>
            <a href="{{ route('admin.pos.index') }}" class="inline-flex mt-4 px-5 py-2.5 rounded-xl brand-gradient text-white text-xs font-bold">+ Input Pesanan POS</a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F8F1E9]/80 text-xs uppercase text-[#242124]/70 font-bold">
                    <tr>
                        <th class="px-4 py-3.5">No. Pesanan</th>
                        <th class="px-4 py-3.5">Pelanggan</th>
                        <th class="px-4 py-3.5">Kanal</th>
                        <th class="px-4 py-3.5">Daftar Menu &amp; Qty</th>
                        <th class="px-4 py-3.5">Total &amp; Bayar</th>
                        <th class="px-4 py-3.5">Waktu</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#242124]/10">
                    @foreach($orders as $order)
                        <tr class="hover:bg-[#F8F1E9]/30 align-top">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-bold text-[#8F1725] hover:underline">
                                    {{ $order->order_number }}
                                </a>
                                @if($order->external_reference)
                                    <span class="block text-[11px] text-[#242124]/55">Ref: {{ $order->external_reference }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-[#242124]">{{ $order->customer_name }}</p>
                                <p class="text-xs text-[#242124]/60">{{ $order->customer_whatsapp }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $order->channelEnum()->badgeClasses() }}">
                                    {{ $order->channelEnum()->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <ul class="space-y-0.5 text-xs">
                                    @foreach($order->items as $item)
                                        <li><span class="font-bold text-[#8F1725]">{{ $item->quantity }}x</span> {{ $item->product_name }}</li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-extrabold text-[#242124]">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</p>
                                @php
                                    $payLabel = match ($order->payment_status) {
                                        'paid' => 'LUNAS',
                                        'waiting_verification' => 'MENUNGGU VERIFIKASI',
                                        'refunded' => 'REFUND',
                                        default => 'PENDING',
                                    };
                                @endphp
                                <p class="text-[11px] text-[#242124]/60">{{ $order->paymentMethodEnum()->label() }} &bull; {{ $payLabel }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#242124]/70 whitespace-nowrap">
                                {{ $order->ordered_at->format('d/m/Y') }}<br>{{ $order->ordered_at->format('H:i') }} WIB
                            </td>
                            <td class="px-4 py-3.5">
                                <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()"
                                        class="px-2.5 py-1.5 rounded-xl text-xs font-bold border {{ $order->statusEnum()->badgeClasses() }} cursor-pointer">
                                        @foreach($statuses as $st)
                                            <option value="{{ $st->value }}" {{ $order->status === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('admin.orders.show', $order) }}" class="inline-block px-2.5 py-1.5 rounded-lg bg-[#F8F1E9] text-[#8F1725] text-xs font-bold hover:bg-[#8F1725] hover:text-white transition">Detail</a>
                                <a href="{{ route('admin.orders.print-receipt', $order) }}" target="_blank" class="inline-block px-2.5 py-1.5 rounded-lg border border-[#242124]/15 text-xs font-bold hover:border-[#8F1725] transition">Nota</a>
                                <a href="{{ route('admin.orders.print-label', $order) }}" target="_blank" class="inline-block px-2.5 py-1.5 rounded-lg border border-[#242124]/15 text-xs font-bold hover:border-[#8F1725] transition">Label</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-[#242124]/10">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
