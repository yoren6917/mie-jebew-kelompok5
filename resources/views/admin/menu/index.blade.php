@extends('layouts.admin')

@section('title', 'Manajemen Menu')
@section('page_title', 'Manajemen Menu & Kategori')
@section('page_subtitle', 'Kelola produk, foto, kategori, status aktif, produk unggulan, dan harga menu')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <form method="GET" action="{{ route('admin.menu.index') }}" class="flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama menu..."
            class="px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm outline-none focus:border-[#8F1725]">
        <select name="category_id" class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm">
            <option value="">Semua Kategori</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ $categoryId === $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2.5 rounded-xl bg-[#242124] text-white text-xs font-bold cursor-pointer">Filter</button>
    </form>

    <div class="flex flex-wrap items-center gap-2.5">
        <a href="#kelola-kategori" class="px-4 py-2.5 rounded-xl bg-white border border-[#8F1725]/25 text-[#8F1725] hover:bg-[#F8F1E9] font-bold text-sm transition">
            Kelola Kategori ({{ $categories->count() }})
        </a>
        <a href="{{ route('admin.menu.create') }}" class="px-5 py-2.5 rounded-xl brand-gradient text-white font-bold text-sm shadow-md hover:opacity-95 transition">
            + Tambah Menu Baru
        </a>
    </div>
</div>

<!-- Category Manager -->
<div id="kelola-kategori" class="bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs mb-8">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-[#242124]/10">
        <div>
            <h2 class="font-extrabold text-[#242124]">Kelola Kategori Makanan</h2>
            <p class="text-xs text-[#242124]/60">Tambah kategori baru atau hapus kategori yang sudah tidak memiliki menu.</p>
        </div>
        <span class="px-3 py-1 rounded-full bg-[#F8F1E9] text-[#8F1725] text-xs font-bold">{{ $categories->count() }} Kategori</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <form method="POST" action="{{ route('admin.categories.store') }}" data-live-validate class="lg:col-span-5 space-y-3 p-4 rounded-2xl bg-[#F8F1E9]/50 border border-[#8F1725]/10">
            @csrf
            <p class="text-xs font-extrabold uppercase tracking-wider text-[#8F1725]">Tambah Kategori Baru</p>
            <div data-field-group>
                <label for="category-name-input" class="block text-xs font-bold mb-1">Nama Kategori *</label>
                <input id="category-name-input" type="text" name="name" required minlength="2" maxlength="50" data-label="Nama kategori" placeholder="Contoh: Topping Tambahan"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm outline-none focus:border-[#8F1725]">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Deskripsi Singkat (Opsional)</label>
                <input type="text" name="description" minlength="2" maxlength="250" data-label="Deskripsi kategori" placeholder="Contoh: Aneka topping pangsit, bakso, keju"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm outline-none focus:border-[#8F1725]">
            </div>
            <div class="flex items-end gap-3">
                <div class="w-28" data-field-group>
                    <label class="block text-xs font-bold mb-1">Urutan</label>
                    <input type="number" name="sort_order" min="0" max="9999" data-validate-type="number" data-label="Urutan" value="0"
                        class="w-full px-3 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm">
                </div>
                <button type="submit" class="flex-1 px-5 py-2.5 rounded-xl brand-gradient text-white text-xs font-bold hover:opacity-95 transition cursor-pointer">
                    + Tambah Kategori
                </button>
            </div>
        </form>

        <div class="lg:col-span-7 space-y-2.5">
            @forelse($categories as $cat)
                <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-2xl bg-[#F8F1E9]/55 border border-[#8F1725]/15">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-extrabold text-sm text-[#242124]">{{ $cat->name }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-white border border-[#242124]/10 text-[11px] font-bold text-[#8F1725]">
                                {{ $cat->products_count }} menu
                            </span>
                        </div>
                        @if($cat->description)
                            <p class="text-xs text-[#242124]/65 mt-0.5">{{ $cat->description }}</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" data-confirm="Hapus kategori {{ $cat->name }}?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-bold transition cursor-pointer">
                            Hapus Kategori
                        </button>
                    </form>
                </div>
            @empty
                <div class="p-6 text-center text-xs text-[#242124]/60 bg-[#F8F1E9]/40 rounded-2xl">
                    Belum ada kategori makanan. Tambahkan kategori baru di sebelah kiri.
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Products Table -->
<div class="bg-white rounded-2xl border border-[#8F1725]/10 shadow-xs overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F8F1E9]/80 text-xs uppercase text-[#242124]/70 font-bold">
                <tr>
                    <th class="px-4 py-3.5">Menu</th>
                    <th class="px-4 py-3.5">Kategori</th>
                    <th class="px-4 py-3.5">Harga Menu</th>
                    <th class="px-4 py-3.5">Stok &amp; Ketersediaan</th>
                    <th class="px-4 py-3.5">Status Tampil</th>
                    <th class="px-4 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#242124]/10">
                @forelse($products as $product)
                    <tr class="hover:bg-[#F8F1E9]/30">
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-3">
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-14 h-14 rounded-xl object-cover bg-[#F8F1E9]">
                                <div>
                                    <p class="font-extrabold text-[#242124]">{{ $product->name }}</p>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        @if($product->is_featured)
                                            <span class="px-2 py-0.5 rounded-full bg-[#8F1725] text-white text-[10px] font-bold">Unggulan</span>
                                        @endif
                                        @if($product->spice_level)
                                            <span class="text-[11px] text-[#242124]/60">{{ $product->spice_level }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-xs font-semibold">{{ $product->category?->name }}</td>
                        <td class="px-4 py-3.5 font-extrabold text-[#8F1725]">
                            Rp {{ number_format($product->website_price, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $product->availabilityBadgeClasses() }}">
                                {{ $product->availabilityLabel() }}
                            </span>
                            @if(! $product->is_discontinued && $product->is_active)
                                <span class="block text-[11px] text-[#242124]/65 mt-1 font-semibold">
                                    Sisa {{ $product->stock_portions }} porsi
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <form method="POST" action="{{ route('admin.menu.toggle', $product) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer {{ $product->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-700' }}">
                                    {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.menu.edit', $product) }}" class="inline-block px-3 py-1.5 rounded-lg bg-[#F8F1E9] text-[#8F1725] text-xs font-bold hover:bg-[#8F1725] hover:text-white transition">Edit</a>
                            <form method="POST" action="{{ route('admin.menu.destroy', $product) }}" class="inline" data-confirm="Hapus menu {{ $product->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-600 hover:text-white transition cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-[#242124]/60">Belum ada menu tersedia.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-[#242124]/10">{{ $products->links() }}</div>
</div>
@endsection
