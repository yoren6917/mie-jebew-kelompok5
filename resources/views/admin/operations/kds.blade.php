@extends('layouts.admin')

@section('title', 'Kitchen Display System (KDS)')
@section('page_title', 'Kitchen Display System (KDS)')
@section('page_subtitle', 'Layar antrean dapur real-time untuk persiapan menu')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div class="flex items-center gap-2 text-xs font-semibold text-[#242124]/70">
        <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
        <span>Auto-refresh aktif setiap 15 detik</span>
    </div>
    <a href="{{ route('admin.kds.index') }}" class="px-4 py-2 rounded-xl bg-white border border-[#242124]/15 text-xs font-bold hover:border-[#8F1725] transition">
        Muat Ulang Sekarang
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <!-- Column 1: Baru Masuk -->
    <div class="bg-amber-50/70 rounded-3xl p-4 border-2 border-amber-300">
        <div class="flex items-center justify-between mb-4 px-2">
            <h2 class="text-base font-extrabold text-amber-900 uppercase tracking-wide">Baru Masuk</h2>
            <span class="px-3 py-1 rounded-full bg-amber-500 text-white text-xs font-extrabold">{{ $baruMasuk->count() }}</span>
        </div>

        <div class="space-y-4">
            @forelse($baruMasuk as $order)
                <div class="bg-white rounded-2xl p-5 border border-amber-200 shadow-sm">
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#242124]/10">
                        <div>
                            <p class="font-mono text-lg font-extrabold text-[#8F1725]">{{ $order->order_number }}</p>
                            <p class="text-xs font-semibold text-[#242124]/65">{{ $order->customer_name }} &bull; {{ $order->channelEnum()->label() }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 text-xs font-bold">
                            {{ $order->ordered_at->format('H:i') }}
                        </span>
                    </div>

                    <ul class="mt-3 space-y-2.5">
                        @foreach($order->items as $item)
                            <li class="p-2.5 rounded-xl bg-[#F8F1E9]/60">
                                <p class="text-base font-extrabold text-[#242124]">
                                    <span class="text-[#C62836]">{{ $item->quantity }}x</span> {{ $item->product_name }}
                                </p>
                                @if($item->notes)
                                    <p class="text-xs font-bold text-rose-700 mt-1">Catatan: {{ $item->notes }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if($order->customer_notes)
                        <div class="mt-3 p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-800">
                            Catatan Pesanan: {{ $order->customer_notes }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.kds.status', $order) }}" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="sedang_disiapkan">
                        <button type="submit" class="w-full py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-extrabold text-sm transition cursor-pointer">
                            Mulai Masak / Siapkan &rarr;
                        </button>
                    </form>
                </div>
            @empty
                <div class="p-8 text-center text-xs font-semibold text-amber-800/70">Tidak ada antrean baru.</div>
            @endforelse
        </div>
    </div>

    <!-- Column 2: Sedang Disiapkan -->
    <div class="bg-orange-50/70 rounded-3xl p-4 border-2 border-orange-300">
        <div class="flex items-center justify-between mb-4 px-2">
            <h2 class="text-base font-extrabold text-orange-900 uppercase tracking-wide">Sedang Disiapkan</h2>
            <span class="px-3 py-1 rounded-full bg-orange-600 text-white text-xs font-extrabold">{{ $sedangDisiapkan->count() }}</span>
        </div>

        <div class="space-y-4">
            @forelse($sedangDisiapkan as $order)
                <div class="bg-white rounded-2xl p-5 border border-orange-200 shadow-sm">
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#242124]/10">
                        <div>
                            <p class="font-mono text-lg font-extrabold text-[#8F1725]">{{ $order->order_number }}</p>
                            <p class="text-xs font-semibold text-[#242124]/65">{{ $order->customer_name }} &bull; {{ $order->channelEnum()->label() }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-orange-100 text-orange-900 text-xs font-bold">
                            {{ $order->ordered_at->format('H:i') }}
                        </span>
                    </div>

                    <ul class="mt-3 space-y-2.5">
                        @foreach($order->items as $item)
                            <li class="p-2.5 rounded-xl bg-[#F8F1E9]/60">
                                <p class="text-base font-extrabold text-[#242124]">
                                    <span class="text-[#C62836]">{{ $item->quantity }}x</span> {{ $item->product_name }}
                                </p>
                                @if($item->notes)
                                    <p class="text-xs font-bold text-rose-700 mt-1">Catatan: {{ $item->notes }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if($order->customer_notes)
                        <div class="mt-3 p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-800">
                            Catatan Pesanan: {{ $order->customer_notes }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.kds.status', $order) }}" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="siap_dipacking">
                        <button type="submit" class="w-full py-3 rounded-xl brand-gradient text-white font-extrabold text-sm transition cursor-pointer">
                            Selesai Masak &rarr; Siap Dipacking
                        </button>
                    </form>
                </div>
            @empty
                <div class="p-8 text-center text-xs font-semibold text-orange-800/70">Belum ada pesanan yang sedang dimasak.</div>
            @endforelse
        </div>
    </div>

    <!-- Column 3: Siap Dipacking -->
    <div class="bg-indigo-50/70 rounded-3xl p-4 border-2 border-indigo-300">
        <div class="flex items-center justify-between mb-4 px-2">
            <h2 class="text-base font-extrabold text-indigo-900 uppercase tracking-wide">Siap Dipacking</h2>
            <span class="px-3 py-1 rounded-full bg-indigo-600 text-white text-xs font-extrabold">{{ $siapDipacking->count() }}</span>
        </div>

        <div class="space-y-4">
            @forelse($siapDipacking as $order)
                <div class="bg-white rounded-2xl p-5 border border-indigo-200 shadow-sm">
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#242124]/10">
                        <div>
                            <p class="font-mono text-lg font-extrabold text-[#8F1725]">{{ $order->order_number }}</p>
                            <p class="text-xs font-semibold text-[#242124]/65">{{ $order->customer_name }} &bull; {{ $order->channelEnum()->label() }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-900 text-xs font-bold">
                            {{ $order->ordered_at->format('H:i') }}
                        </span>
                    </div>

                    <ul class="mt-3 space-y-1.5 text-sm">
                        @foreach($order->items as $item)
                            <li class="font-bold text-[#242124]"><span class="text-indigo-700">{{ $item->quantity }}x</span> {{ $item->product_name }}</li>
                        @endforeach
                    </ul>

                    <p class="mt-4 text-xs font-semibold text-indigo-700 bg-indigo-50 px-3 py-2 rounded-xl text-center">
                        Menunggu tim Packing menyelesaikan pengemasan
                    </p>
                </div>
            @empty
                <div class="p-8 text-center text-xs font-semibold text-indigo-800/70">Belum ada pesanan menunggu packing.</div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
setTimeout(() => window.location.reload(), 15000);
</script>
@endpush
@endsection
