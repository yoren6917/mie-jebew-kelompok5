@extends('layouts.admin')

@section('title', 'Stasiun Packing')
@section('page_title', 'Packing Pesanan')
@section('page_subtitle', 'Periksa kelengkapan pesanan dari dapur dan tandai siap diambil driver atau pelanggan')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-7 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-[#242124]">Perlu Dikemas ({{ $readyToPack->count() }})</h2>
        </div>

        @forelse($readyToPack as $order)
            <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/15 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-[#242124]/10">
                    <div>
                        <span class="font-mono text-lg font-extrabold text-[#8F1725]">{{ $order->order_number }}</span>
                        <span class="ml-2 px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $order->channelEnum()->badgeClasses() }}">{{ $order->channelEnum()->label() }}</span>
                        <p class="text-xs text-[#242124]/65 mt-1">{{ $order->customer_name }} &bull; {{ $order->fulfillmentLabel() }}</p>
                    </div>
                    <a href="{{ route('admin.orders.print-label', $order) }}" target="_blank" class="px-3 py-1.5 rounded-xl border border-[#242124]/15 text-xs font-bold hover:border-[#8F1725]">
                        Cetak Label
                    </a>
                </div>

                <ul class="mt-4 space-y-2 text-sm">
                    @foreach($order->items as $item)
                        <li class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F1E9]/60">
                            <input type="checkbox" class="mt-1 rounded text-[#8F1725]">
                            <div>
                                <p class="font-bold">{{ $item->quantity }}x {{ $item->product_name }}</p>
                                @if($item->notes)
                                    <p class="text-xs text-rose-700 font-semibold">Catatan: {{ $item->notes }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if($order->customer_notes)
                    <p class="mt-3 p-2.5 rounded-xl bg-amber-50 text-amber-900 text-xs font-semibold">Catatan Pelanggan: {{ $order->customer_notes }}</p>
                @endif

                <form method="POST" action="{{ route('admin.packing.ready', $order) }}" class="mt-4">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full py-3 rounded-xl brand-gradient text-white font-bold text-sm hover:opacity-95 transition cursor-pointer">
                        Selesai Packing &rarr; Siap Diambil Driver / Pelanggan
                    </button>
                </form>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-10 text-center border border-[#8F1725]/10 text-sm text-[#242124]/60">
                Belum ada pesanan yang siap dikemas.
            </div>
        @endforelse
    </div>

    <div class="lg:col-span-5 bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs">
        <h2 class="font-extrabold text-[#242124] mb-4">Siap Diambil Driver ({{ $readyForDriver->count() }})</h2>
        @forelse($readyForDriver as $order)
            <div class="py-3 border-b border-[#242124]/10 last:border-0 flex items-center justify-between gap-3">
                <div>
                    <p class="font-mono font-bold text-sm text-[#8F1725]">{{ $order->order_number }}</p>
                    <p class="text-xs text-[#242124]/65">{{ $order->customer_name }} ({{ $order->channelEnum()->label() }})</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800">Siap Ambil</span>
            </div>
        @empty
            <p class="text-xs text-[#242124]/60">Belum ada pesanan di antrean pickup.</p>
        @endforelse
    </div>
</div>
@endsection
