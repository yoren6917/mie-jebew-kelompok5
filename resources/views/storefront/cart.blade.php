@extends('layouts.storefront')

@section('title', 'Keranjang Belanja - ' . ($siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot'))

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-widest text-[#C62836]">Pesanan Anda</span>
            <h1 class="text-3xl font-extrabold text-[#242124] mt-1" style="font-family: var(--font-display);">Keranjang Belanja</h1>
        </div>
        <a href="{{ route('catalog.index') }}" class="text-sm font-bold text-[#8F1725] hover:underline">&larr; Tambah Menu Lain</a>
    </div>

    @if($items->isEmpty())
        <div class="bg-white rounded-3xl p-12 text-center border border-[#8F1725]/10 shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-[#F8F1E9] text-[#8F1725] flex items-center justify-center mx-auto mb-4 font-extrabold text-2xl">0</div>
            <h2 class="text-xl font-extrabold text-[#242124]">Keranjang Masih Kosong</h2>
            <p class="text-sm text-[#242124]/65 mt-2">Yuk pilih varian Mie Jebew dan dimsum favorit Anda di katalog menu.</p>
            <a href="{{ route('catalog.index') }}" class="inline-flex mt-6 px-6 py-3 rounded-xl brand-gradient text-white font-bold text-sm shadow">
                Jelajahi Menu
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Cart Items -->
            <div class="lg:col-span-8 space-y-4">
                @foreach($items as $item)
                    <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10 shadow-xs flex flex-col sm:flex-row gap-5 items-start sm:items-center">
                        <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="w-24 h-24 rounded-2xl object-cover shrink-0 bg-[#F8F1E9]">

                        <div class="flex-1 min-w-0 w-full">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h3 class="font-extrabold text-[#242124] text-base">{{ $item['name'] }}</h3>
                                    <p class="text-xs font-semibold text-[#8F1725] mt-0.5">
                                        Rp {{ number_format($item['unit_price'], 0, ',', '.') }} / porsi
                                        <span class="text-[#242124]/60">&bull; Tersedia {{ $item['stock_portions'] }} porsi</span>
                                    </p>
                                </div>
                                <p class="font-extrabold text-[#242124] text-base whitespace-nowrap">Rp {{ number_format($item['line_total'], 0, ',', '.') }}</p>
                            </div>

                            <form method="POST" action="{{ route('cart.update', $item['key']) }}" class="mt-3 flex flex-wrap items-center gap-3">
                                @csrf
                                @method('PATCH')
                                <div class="inline-flex items-center rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40">
                                    <button type="submit" name="quantity" value="{{ $item['quantity'] - 1 }}" class="px-3 py-1.5 font-bold text-[#8F1725] hover:bg-[#8F1725] hover:text-white rounded-l-xl transition cursor-pointer">-</button>
                                    <span class="px-3 text-sm font-bold">{{ $item['quantity'] }}</span>
                                    <button type="submit" name="quantity" value="{{ $item['quantity'] + 1 }}" class="px-3 py-1.5 font-bold text-[#8F1725] hover:bg-[#8F1725] hover:text-white rounded-r-xl transition cursor-pointer">+</button>
                                </div>

                                <input type="text" name="notes" value="{{ $item['notes'] }}" placeholder="Catatan (misal: Level 3)"
                                    class="flex-1 min-w-[160px] px-3 py-1.5 rounded-xl border border-[#242124]/15 text-xs focus:border-[#8F1725] outline-none">
                                <button type="submit" name="quantity" value="{{ $item['quantity'] }}" class="px-3 py-1.5 rounded-xl bg-[#F8F1E9] text-[#8F1725] text-xs font-bold hover:bg-[#8F1725] hover:text-white transition cursor-pointer">
                                    Simpan Catatan
                                </button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('cart.remove', $item['key']) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>

            <!-- Summary -->
            <div class="lg:col-span-4 bg-white rounded-3xl p-6 sm:p-7 border border-[#8F1725]/10 shadow-sm sticky top-24">
                <h2 class="text-lg font-extrabold text-[#242124] mb-4">Ringkasan Pembayaran</h2>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between text-[#242124]/75">
                        <span>Subtotal ({{ $summary['total_quantity'] }} item)</span>
                        <span class="font-semibold text-[#242124]">Rp {{ number_format($summary['subtotal'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-[#242124]/75">
                        <span>Ongkir Delivery</span>
                        <span class="font-semibold text-[#242124]">Dihitung saat pilih lokasi</span>
                    </div>
                    <div class="pt-3 border-t border-[#242124]/10 flex justify-between text-base font-extrabold text-[#8F1725]">
                        <span>Total Pembayaran</span>
                        <span>Rp {{ number_format($summary['total'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="mt-6 space-y-3">
                    <a href="{{ route('checkout.index') }}" class="block w-full text-center py-3.5 rounded-xl brand-gradient text-white font-bold text-sm shadow-lg shadow-[#8F1725]/25 hover:opacity-95 transition">
                        Lanjut ke Checkout &rarr;
                    </a>

                    @if($waCartLink)
                        <a href="{{ $waCartLink }}" target="_blank" rel="noopener" class="block w-full text-center py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition">
                            Teruskan ke WhatsApp Admin
                        </a>
                    @endif
                </div>
                <p class="text-[11px] text-[#242124]/55 mt-3 text-center">Biaya kirim Rp 0 jika memilih Ambil Sendiri (Pickup) saat checkout.</p>
            </div>
        </div>
    @endif
</section>
@endsection
