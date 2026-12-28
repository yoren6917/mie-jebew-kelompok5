@extends('layouts.storefront')

@section('title', $product->name . ' - ' . ($siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot'))

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <nav class="text-xs font-semibold text-[#242124]/60 mb-6 flex items-center gap-2">
        <a href="{{ route('home') }}" class="hover:text-[#8F1725]">Beranda</a>
        <span>/</span>
        <a href="{{ route('catalog.index') }}" class="hover:text-[#8F1725]">Katalog</a>
        <span>/</span>
        <span class="text-[#8F1725]">{{ $product->name }}</span>
    </nav>

    @php
        $isOrderable = $product->isOrderable();
        $stampText = (! $product->is_active || $product->is_discontinued) ? 'TIDAK TERSEDIA' : 'HABIS';
    @endphp
    <div class="bg-white rounded-3xl border border-[#8F1725]/10 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-6 bg-[#F8F1E9] relative min-h-[320px]">
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover max-h-[540px]">
            @if(! $isOrderable)
                {{-- Layer abu-abu (grayscale penuh) menempel di atas foto menu saat stok habis/nonaktif, dengan teks merah merona tanpa background --}}
                <div class="absolute inset-0 z-20 backdrop-grayscale backdrop-contrast-125 bg-stone-700/35 flex items-center justify-center p-6 pointer-events-none select-none">
                    <span class="text-red-600 text-4xl sm:text-5xl font-black uppercase tracking-[0.2em] -rotate-12 drop-shadow-[0_2px_8px_rgba(0,0,0,0.7)] text-center">
                        {{ $stampText }}
                    </span>
                </div>
            @endif
            @if($product->is_featured)
                <span class="absolute top-5 left-5 px-3.5 py-1.5 rounded-full bg-[#8F1725] text-white text-xs font-bold shadow-md">Produk Unggulan</span>
            @endif
        </div>

        <div class="lg:col-span-6 p-7 sm:p-10 flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="px-3 py-1 rounded-full bg-[#F8F1E9] text-[#8F1725] text-xs font-bold">{{ $product->category?->name }}</span>
                    @if($product->spice_level)
                        <span class="px-3 py-1 rounded-full bg-rose-50 text-[#C62836] text-xs font-bold border border-rose-200">{{ $product->spice_level }}</span>
                    @endif
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold border {{ $product->availabilityBadgeClasses() }}">
                        @if($product->isOrderable())
                            Tersedia (Stok {{ $product->stock_portions }} porsi)
                        @else
                            {{ $product->availabilityLabel() }}
                        @endif
                    </span>
                </div>

                <h1 class="text-3xl sm:text-4xl font-extrabold text-[#242124]" style="font-family: var(--font-display);">{{ $product->name }}</h1>
                <p class="text-2xl font-extrabold text-[#8F1725] mt-3">Rp {{ number_format($product->website_price, 0, ',', '.') }}</p>
                <p class="text-sm sm:text-base text-[#242124]/75 mt-5 leading-relaxed">{{ $product->description }}</p>

                @if($product->isOrderable())
                    <form method="POST" action="{{ route('cart.add') }}" data-live-validate class="mt-8 space-y-5">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <div data-field-group>
                            <label for="qty-input" class="block text-sm font-bold text-[#242124] mb-2">Jumlah Pesanan (Maks. {{ min(99, $product->stock_portions) }} porsi)</label>
                            <div class="inline-flex items-center rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 overflow-hidden">
                                <button type="button" onclick="adjustQty(-1)" class="px-4 py-2.5 text-lg font-bold text-[#8F1725] hover:bg-[#8F1725] hover:text-white transition cursor-pointer">-</button>
                                <input id="qty-input" type="number" name="quantity" value="1" min="1" max="{{ min(99, $product->stock_portions) }}" required data-validate-type="number" data-label="Jumlah pesanan" class="w-16 text-center font-bold text-sm bg-transparent outline-none">
                                <button type="button" onclick="adjustQty(1)" class="px-4 py-2.5 text-lg font-bold text-[#8F1725] hover:bg-[#8F1725] hover:text-white transition cursor-pointer">+</button>
                            </div>
                        </div>

                        <div data-field-group>
                            <label for="notes-input" class="block text-sm font-bold text-[#242124] mb-2">Catatan Khusus Pelanggan (Opsional)</label>
                            <textarea id="notes-input" name="notes" rows="3" minlength="2" maxlength="150" data-label="Catatan menu" placeholder="Contoh: Pedas level 3, tanpa daun bawang, chili oil dipisah..."
                                class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] outline-none text-sm transition"></textarea>
                        </div>

                        <div class="flex flex-wrap gap-3 pt-2">
                            <button type="submit" class="flex-1 min-w-[200px] py-4 px-6 rounded-2xl brand-gradient text-white font-bold text-sm sm:text-base shadow-lg shadow-[#8F1725]/25 hover:opacity-95 transition cursor-pointer">
                                Tambah ke Keranjang
                            </button>
                            <a href="{{ route('cart.index') }}" class="py-4 px-6 rounded-2xl border border-[#8F1725]/25 text-[#8F1725] font-bold text-sm hover:bg-[#F8F1E9] transition">
                                Lihat Keranjang
                            </a>
                        </div>
                    </form>
                @else
                    <div class="mt-8 p-5 rounded-2xl border {{ $product->availabilityBadgeClasses() }}">
                        <p class="font-extrabold text-sm">Status Menu: {{ $product->availabilityLabel() }}</p>
                        <p class="text-xs mt-1">
                            {{ $product->availabilityKey() === 'discontinued'
                                ? 'Menu ini saat ini sudah tidak lagi dijual oleh outlet.'
                                : 'Stok porsi menu ini sedang habis. Silakan pilih menu lezat lainnya di katalog.' }}
                        </p>
                        <a href="{{ route('catalog.index') }}" class="inline-flex mt-4 px-5 py-2.5 rounded-xl brand-gradient text-white text-xs font-bold">
                            Lihat Menu Tersedia
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($relatedProducts->isNotEmpty())
        <div class="mt-14">
            <h2 class="text-2xl font-extrabold text-[#242124] mb-6" style="font-family: var(--font-display);">Menu Terkait Lainnya</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($relatedProducts as $rel)
                    <a href="{{ route('catalog.show', $rel->slug) }}" class="bg-white rounded-2xl overflow-hidden border border-[#8F1725]/10 shadow-xs card-hover block">
                        <div class="aspect-[4/3] bg-[#F8F1E9]">
                            <img src="{{ $rel->image_url }}" alt="{{ $rel->name }}" class="w-full h-full object-cover">
                        </div>
                        <div class="p-4">
                            <h3 class="font-bold text-[#242124] text-sm">{{ $rel->name }}</h3>
                            <p class="text-sm font-extrabold text-[#8F1725] mt-1">Rp {{ number_format($rel->website_price, 0, ',', '.') }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</section>

@push('scripts')
<script>
function adjustQty(delta) {
    const input = document.getElementById('qty-input');
    if (!input) return;
    const maxAllowed = Number(input.getAttribute('max') || 99);
    const next = Math.max(1, Math.min(maxAllowed, (parseInt(input.value || '1', 10)) + delta));
    input.value = next;
    if (window.validateLiveField) window.validateLiveField(input);
}
</script>
@endpush
@endsection
