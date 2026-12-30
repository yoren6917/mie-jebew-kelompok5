@extends('layouts.storefront')

@section('title', 'Katalog Menu - ' . ($siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot'))

@section('content')
<section class="brand-gradient-dark text-white py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-amber-300">Menu Lengkap</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold mt-1" style="font-family: var(--font-display);">Katalog Mie Jebew &amp; Pendamping</h1>
            <p class="text-sm text-[#F8F1E9]/80 mt-2 max-w-xl">Pilih menu favorit Anda, tentukan catatan level pedas, dan pesan langsung tanpa biaya tambahan platform.</p>
        </div>

        <!-- Search Form -->
        <form method="GET" action="{{ route('catalog.index') }}" class="flex w-full md:w-96 gap-2">
            @if($activeCategory)
                <input type="hidden" name="kategori" value="{{ $activeCategory }}">
            @endif
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari menu (contoh: Keju, Pangsit)..."
                class="flex-1 px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/60 text-sm focus:bg-white focus:text-[#242124] focus:placeholder-gray-400 outline-none transition">
            <button type="submit" class="px-5 py-3 rounded-xl bg-[#C62836] hover:bg-white hover:text-[#8F1725] font-bold text-sm transition cursor-pointer">
                Cari
            </button>
        </form>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Category Filters -->
    <div class="flex flex-wrap items-center gap-2.5 mb-8">
        <a href="{{ route('catalog.index', array_filter(['q' => $search])) }}"
            class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold transition {{ $activeCategory === '' && ! $onlyFeatured ? 'brand-gradient text-white shadow-sm' : 'bg-white text-[#242124]/80 border border-[#242124]/10 hover:border-[#8F1725]' }}">
            Semua Menu
        </a>
        <a href="{{ route('catalog.index', array_filter(['q' => $search, 'unggulan' => 1])) }}"
            class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold transition {{ $onlyFeatured ? 'brand-gradient text-white shadow-sm' : 'bg-white text-[#242124]/80 border border-[#242124]/10 hover:border-[#8F1725]' }}">
            Menu Unggulan
        </a>
        @foreach($categories as $category)
            <a href="{{ route('catalog.index', array_filter(['kategori' => $category->slug, 'q' => $search])) }}"
                class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold transition {{ $activeCategory === $category->slug ? 'brand-gradient text-white shadow-sm' : 'bg-white text-[#242124]/80 border border-[#242124]/10 hover:border-[#8F1725]' }}">
                {{ $category->name }}
            </a>
        @endforeach
    </div>

    @if($products->isEmpty())
        <div class="bg-white rounded-3xl p-12 text-center border border-[#8F1725]/10 shadow-xs">
            <p class="text-lg font-bold text-[#242124]">Menu tidak ditemukan</p>
            <p class="text-sm text-[#242124]/60 mt-1">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
            <a href="{{ route('catalog.index') }}" class="inline-flex mt-5 px-5 py-2.5 rounded-xl brand-gradient text-white text-sm font-bold">
                Reset Filter
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-7">
            @foreach($products as $product)
                @php
                    $isOrderable = $product->isOrderable();
                    $stampText = (! $product->is_active || $product->is_discontinued) ? 'TIDAK TERSEDIA' : 'HABIS';
                @endphp
                <article class="relative rounded-3xl overflow-hidden border border-[#8F1725]/10 shadow-sm card-hover flex flex-col bg-white">
                    <div class="relative aspect-[4/3] overflow-hidden bg-[#F8F1E9]">
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        <div class="absolute top-3 left-3 flex flex-wrap gap-2">
                            @if($product->is_featured)
                                <span class="px-3 py-1 rounded-full bg-[#8F1725] text-white text-[11px] font-bold shadow">Populer</span>
                            @endif
                            @if($product->spice_level)
                                <span class="px-3 py-1 rounded-full bg-white/95 text-[#C62836] text-[11px] font-bold shadow">{{ $product->spice_level }}</span>
                            @endif
                        </div>
                        <span class="absolute bottom-3 left-3 px-3 py-1 rounded-full text-[11px] font-extrabold border shadow-xs {{ $product->availabilityBadgeClasses() }}">
                            @if($product->isOrderable())
                                Tersedia &bull; {{ $product->stock_portions }} porsi
                            @else
                                {{ $product->availabilityLabel() }}
                            @endif
                        </span>
                    </div>
                    <div class="p-6 flex-1 flex flex-col">
                        <span class="text-xs font-semibold text-[#8F1725]/70 uppercase tracking-wider">{{ $product->category?->name }}</span>
                        <h2 class="text-xl font-extrabold text-[#242124] mt-1">{{ $product->name }}</h2>
                        <p class="text-sm text-[#242124]/70 mt-2 line-clamp-2 flex-1">{{ $product->description }}</p>

                        <div class="mt-5 pt-4 border-t border-[#242124]/10 flex items-center justify-between gap-2">
                            <div>
                                <span class="block text-[11px] text-[#242124]/55">Harga Website</span>
                                <span class="text-lg font-extrabold text-[#8F1725]">Rp {{ number_format($product->website_price, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if(! $product->is_active || $product->is_discontinued)
                                    <button type="button" disabled class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-xs font-bold text-stone-400 bg-stone-100 cursor-not-allowed">
                                        Detail
                                    </button>
                                @else
                                    <a href="{{ route('catalog.show', $product->slug) }}" class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-xs font-bold text-[#242124] hover:border-[#8F1725] hover:text-[#8F1725] transition">
                                        Detail
                                    </a>
                                @endif
                                @if($product->isOrderable())
                                    <form method="POST" action="{{ route('cart.add') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="px-4 py-2.5 rounded-xl brand-gradient text-white text-xs font-bold shadow-sm hover:opacity-95 transition cursor-pointer">
                                            + Keranjang
                                        </button>
                                    </form>
                                @else
                                    <button type="button" disabled class="px-4 py-2.5 rounded-xl bg-stone-200 text-stone-600 text-xs font-bold cursor-not-allowed">
                                        {{ $product->availabilityLabel() }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                    @if(! $isOrderable)
                        {{-- Layer abu-abu (grayscale penuh) menempel di atas 1 kartu menu saat stok habis/nonaktif, dengan teks merah merona tanpa background --}}
                        <div class="absolute inset-0 z-20 backdrop-grayscale backdrop-contrast-125 bg-stone-700/35 flex items-center justify-center p-4 pointer-events-none select-none">
                            <span class="text-red-600 text-3xl sm:text-4xl font-black uppercase tracking-[0.2em] -rotate-12 drop-shadow-[0_2px_8px_rgba(0,0,0,0.7)] text-center">
                                {{ $stampText }}
                            </span>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="mt-10">
            {{ $products->links() }}
        </div>
    @endif
</section>
@endsection
