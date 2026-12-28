@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Menu' : 'Tambah Menu')
@section('page_title', $product->exists ? 'Edit Menu: ' . $product->name : 'Tambah Menu Baru')

@section('content')
<div class="mb-5">
    <a href="{{ route('admin.menu.index') }}" class="text-xs font-bold text-[#8F1725] hover:underline">&larr; Kembali ke Manajemen Menu</a>
</div>

<form method="POST" action="{{ $product->exists ? route('admin.menu.update', $product) : route('admin.menu.store') }}" enctype="multipart/form-data" data-live-validate
    class="bg-white rounded-3xl p-6 sm:p-8 border border-[#8F1725]/10 shadow-xs max-w-4xl space-y-6">
    @csrf
    @if($product->exists)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div data-field-group>
            <label class="block text-sm font-bold mb-1.5">Nama Menu *</label>
            <input type="text" name="name" required minlength="2" maxlength="80" data-label="Nama menu"
                value="{{ old('name', $product->name) }}"
                class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
        </div>

        <div data-field-group>
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-sm font-bold">Kategori *</label>
                <a href="{{ route('admin.menu.index') }}#kelola-kategori" class="text-xs font-bold text-[#8F1725] hover:underline">+ Kelola Kategori</a>
            </div>
            <select name="category_id" required data-label="Kategori" class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <div data-field-group>
            <label class="block text-sm font-bold mb-1.5">Harga Dasar (Rp) *</label>
            <input type="number" name="base_price" min="500" step="500" required data-validate-type="number" data-label="Harga menu"
                value="{{ old('base_price', $product->base_price ?? 15000) }}"
                class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm font-bold">
        </div>

        <div data-field-group>
            <label class="block text-sm font-bold mb-1.5">Stok Perkiraan Porsi *</label>
            <input type="number" name="stock_portions" id="stock-portions-input" min="0" max="100000" step="1" required data-validate-type="number" data-label="Stok porsi"
                value="{{ old('stock_portions', $product->stock_portions ?? 50) }}"
                class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm font-bold">
            <p class="text-[11px] text-[#242124]/60 mt-1">
                Status ketersediaan otomatis: <strong id="auto-availability-preview" class="text-[#8F1725]">{{ $product->availabilityLabel() }}</strong>
                (0 porsi = Habis, &gt; 0 porsi = Tersedia).
            </p>
        </div>

        <div data-field-group class="sm:col-span-2">
            <label class="block text-sm font-bold mb-1.5">Info Level Pedas / Tag (Opsional)</label>
            <input type="text" name="spice_level" minlength="2" maxlength="40" data-label="Info level pedas"
                value="{{ old('spice_level', $product->spice_level) }}" placeholder="Contoh: Level 1 - 5"
                class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
        </div>
    </div>

    <div data-field-group>
        <label class="block text-sm font-bold mb-1.5">Deskripsi Menu *</label>
        <textarea name="description" rows="3" required minlength="10" maxlength="1200" data-label="Deskripsi menu"
            class="w-full px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">{{ old('description', $product->description) }}</textarea>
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

    <div class="flex flex-wrap items-center gap-6">
        <label class="inline-flex items-center gap-2 text-sm font-semibold cursor-pointer">
            <input type="checkbox" name="is_active" id="is-active-checkbox" value="1" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }} class="rounded text-[#8F1725]">
            <span>Menu Aktif (Tampil di Katalog)</span>
        </label>

        <label class="inline-flex items-center gap-2 text-sm font-semibold cursor-pointer text-rose-700">
            <input type="checkbox" name="is_discontinued" id="is-discontinued-checkbox" value="1" {{ old('is_discontinued', $product->is_discontinued ?? false) ? 'checked' : '' }} class="rounded text-rose-600">
            <span>Tandai Tidak Lagi Dijual</span>
        </label>

        <label class="inline-flex items-center gap-2 text-sm font-semibold cursor-pointer">
            <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }} class="rounded text-[#8F1725]">
            <span>Tandai Produk Unggulan</span>
        </label>

        <div class="flex items-center gap-2" data-field-group>
            <label class="text-sm font-semibold">Urutan Tampil:</label>
            <input type="number" name="sort_order" min="0" max="9999" data-validate-type="number" data-label="Urutan tampil"
                value="{{ old('sort_order', $product->sort_order ?? 0) }}" class="w-20 px-3 py-1.5 rounded-xl border border-[#242124]/15 text-sm">
        </div>
    </div>

    <div class="pt-3 flex gap-3">
        <button type="submit" class="px-6 py-3 rounded-xl brand-gradient text-white font-bold text-sm shadow-md cursor-pointer">
            {{ $product->exists ? 'Simpan Perubahan' : 'Tambahkan Menu' }}
        </button>
        <a href="{{ route('admin.menu.index') }}" class="px-6 py-3 rounded-xl border border-[#242124]/15 text-sm font-bold">Batal</a>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const stockInput = document.getElementById('stock-portions-input');
    const activeBox = document.getElementById('is-active-checkbox');
    const discBox = document.getElementById('is-discontinued-checkbox');
    const preview = document.getElementById('auto-availability-preview');

    function syncAvailabilityPreview() {
        if (!stockInput || !preview) return;
        const stock = Number(stockInput.value || 0);
        const isActive = activeBox ? activeBox.checked : true;
        const isDiscontinued = discBox ? discBox.checked : false;

        if (isDiscontinued || !isActive) {
            preview.textContent = 'Tidak Lagi Dijual';
            preview.className = 'text-stone-700 font-bold';
        } else if (stock <= 0) {
            preview.textContent = 'Habis (0 porsi)';
            preview.className = 'text-rose-700 font-bold';
        } else {
            preview.textContent = `Tersedia (${stock} porsi)`;
            preview.className = 'text-emerald-700 font-bold';
        }
    }

    [stockInput, activeBox, discBox].forEach((el) => {
        if (el) {
            el.addEventListener('input', syncAvailabilityPreview);
            el.addEventListener('change', syncAvailabilityPreview);
        }
    });
    syncAvailabilityPreview();
});
</script>
@endpush
@endsection
