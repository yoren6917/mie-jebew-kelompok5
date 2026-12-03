@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Menu' : 'Tambah Menu')
@section('page_title', $product->exists ? 'Edit Menu: ' . $product->name : 'Tambah Menu Baru')

@section('content')
<div class="mb-5">
    <a href="{{ route('admin.menu.index') }}" class="text-xs font-bold text-[#8F1725] hover:underline">&larr; Kembali ke Manajemen Menu</a>
</div>

<form method="POST" action="{{ $product->exists ? route('admin.menu.update', $product) : route('admin.menu.store') }}" enctype="multipart/form-data"
    class="bg-white rounded-3xl p-6 sm:p-8 border border-[#8F1725]/10 shadow-xs max-w-4xl space-y-6">
    @csrf
    @if($product->exists)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label class="block text-sm font-bold mb-1.5">Nama Menu *</label>
            <input type="text" name="name" required value="{{ old('name', $product->name) }}"
                class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-sm font-bold">Kategori *</label>
                <a href="{{ route('admin.menu.index') }}#kelola-kategori" class="text-xs font-bold text-[#8F1725] hover:underline">+ Kelola Kategori</a>
            </div>
            <select name="category_id" required class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-bold mb-1.5">Harga Dasar (Rp) *</label>
            <input type="number" name="base_price" min="0" step="500" required value="{{ old('base_price', $product->base_price ?? 0) }}"
                class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm font-bold">
        </div>

        <div>
            <label class="block text-sm font-bold mb-1.5">Info Level Pedas / Tag</label>
            <input type="text" name="spice_level" value="{{ old('spice_level', $product->spice_level) }}" placeholder="Contoh: Level 1 - 5"
                class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
        </div>
    </div>

    <div>
        <label class="block text-sm font-bold mb-1.5">Deskripsi Menu *</label>
        <textarea name="description" rows="3" required class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">{{ old('description', $product->description) }}</textarea>
    </div>

    <div>
        <label class="block text-sm font-bold mb-1.5">Foto Produk (JPG/PNG/WebP, maks 2MB)</label>
        <div class="flex flex-wrap items-center gap-4">
            @if($product->exists)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-20 h-20 rounded-xl object-cover border">
            @endif
            <input type="file" name="image" accept="image/*" class="text-sm">
        </div>
    </div>

    <!-- Harga per Platform -->
    <div class="p-5 rounded-2xl bg-[#F8F1E9]/70 border border-[#8F1725]/15">
        <h3 class="font-extrabold text-sm text-[#8F1725] mb-1">Harga per Kanal / Platform (Opsional)</h3>
        <p class="text-xs text-[#242124]/65 mb-4">Kosongkan atau isi 0 untuk mengikuti Harga Dasar.</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            @foreach($channels as $ch)
                <div>
                    <label class="block text-xs font-bold mb-1">{{ $ch->label() }}</label>
                    <input type="number" min="0" step="500" name="platform_prices[{{ $ch->value }}]"
                        value="{{ old('platform_prices.' . $ch->value, $platformPrices[$ch->value] ?? $product->base_price) }}"
                        class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 bg-white text-sm font-semibold">
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-6">
        <label class="inline-flex items-center gap-2 text-sm font-semibold cursor-pointer">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }} class="rounded text-[#8F1725]">
            <span>Menu Aktif (Tampil di Katalog)</span>
        </label>

        <label class="inline-flex items-center gap-2 text-sm font-semibold cursor-pointer">
            <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }} class="rounded text-[#8F1725]">
            <span>Tandai Produk Unggulan</span>
        </label>

        <div class="flex items-center gap-2">
            <label class="text-sm font-semibold">Urutan Tampil:</label>
            <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $product->sort_order ?? 0) }}" class="w-20 px-3 py-1.5 rounded-xl border border-[#242124]/15 text-sm">
        </div>
    </div>

    <div class="pt-3 flex gap-3">
        <button type="submit" class="px-6 py-3 rounded-xl brand-gradient text-white font-bold text-sm shadow-md cursor-pointer">
            {{ $product->exists ? 'Simpan Perubahan' : 'Tambahkan Menu' }}
        </button>
        <a href="{{ route('admin.menu.index') }}" class="px-6 py-3 rounded-xl border border-[#242124]/15 text-sm font-bold">Batal</a>
    </div>
</form>
@endsection
