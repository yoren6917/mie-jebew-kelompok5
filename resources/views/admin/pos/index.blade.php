@extends('layouts.admin')

@section('title', 'Kasir & Input Pesanan POS')
@section('page_title', 'Kasir & Input Pesanan Manual (POS)')
@section('page_subtitle', 'Catat pesanan Website, WhatsApp, GoFood, GrabFood, ShopeeFood, maupun Langsung di Tempat')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Left: Channel & Menu Catalog -->
    <div class="lg:col-span-7 space-y-5">
        <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-extrabold text-[#242124]">1. Pilih Kanal Penjualan</h2>
                <span class="text-xs text-[#242124]/60">Harga menu menyesuaikan kanal yang dipilih</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5" id="pos-channel-buttons">
                @foreach($channels as $ch)
                    <button type="button" data-channel="{{ $ch->value }}"
                        class="pos-channel-btn px-3 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer {{ $ch->value === 'direct' ? 'brand-gradient text-white border-transparent shadow-sm' : 'bg-[#F8F1E9]/60 text-[#242124] border-[#242124]/10 hover:border-[#8F1725]' }}">
                        {{ $ch->label() }}
                        @php $comm = (float) ($platformSettings->get($ch->value)?->commission_percentage ?? 0); @endphp
                        @if($comm > 0)
                            <span class="block text-[10px] opacity-80 font-medium">Komisi {{ $comm }}%</span>
                        @endif
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap gap-2 pt-2">
                <input type="text" id="pos-search" placeholder="Cari menu cepat..."
                    class="flex-1 min-w-[200px] px-4 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm outline-none focus:border-[#8F1725]">
                <select id="pos-category-filter" class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Menu Grid -->
        <div id="pos-product-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4"></div>
    </div>

    <!-- Right: Order Builder Form -->
    <form method="POST" action="{{ route('admin.pos.store') }}" id="pos-order-form" class="lg:col-span-5 bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-sm space-y-5 sticky top-20">
        @csrf
        <input type="hidden" name="channel" id="pos-channel-input" value="direct">

        <div class="flex items-center justify-between border-b border-[#242124]/10 pb-3">
            <h2 class="font-extrabold text-[#242124]">2. Rincian Pesanan</h2>
            <span id="pos-active-channel-badge" class="px-2.5 py-1 rounded-full text-xs font-bold bg-[#8F1725]/10 text-[#8F1725]">Langsung di Tempat</span>
        </div>

        <!-- Selected Items -->
        <div id="pos-cart-items" class="space-y-3 max-h-64 overflow-y-auto pr-1">
            <div class="text-center py-6 text-xs text-[#242124]/55 bg-[#F8F1E9]/40 rounded-xl">
                Klik menu di sebelah kiri untuk menambahkan ke pesanan.
            </div>
        </div>

        <!-- Customer & Fulfillment -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-[#242124]/10">
            <div>
                <label class="block text-xs font-bold mb-1">Nama Pelanggan *</label>
                <input type="text" name="customer_name" required value="{{ old('customer_name') }}" placeholder="Nama / Meja / Driver"
                    class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">No. WhatsApp / HP *</label>
                <input type="text" name="customer_whatsapp" required value="{{ old('customer_whatsapp', '-') }}" placeholder="0812..."
                    class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Pengambilan</label>
                <select name="fulfillment_method" class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
                    <option value="dine_in">Makan di Tempat</option>
                    <option value="pickup">Ambil Sendiri / Driver</option>
                    <option value="delivery">Delivery / Antar</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Ref Order Eksternal</label>
                <input type="text" name="external_reference" value="{{ old('external_reference') }}" placeholder="ID GoFood / Grab / Shopee"
                    class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold mb-1">Alamat Pengiriman (jika Delivery)</label>
            <input type="text" name="delivery_address" value="{{ old('delivery_address') }}" placeholder="Alamat pelanggan..."
                class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
        </div>

        <!-- Fees & Payment -->
        <div class="grid grid-cols-3 gap-2.5">
            <div>
                <label class="block text-[11px] font-bold mb-1">Ongkir (Rp)</label>
                <input type="number" min="0" step="500" name="delivery_fee" id="pos-delivery-fee" value="0"
                    class="w-full px-2.5 py-2 rounded-xl border border-[#242124]/15 text-xs font-semibold">
            </div>
            <div>
                <label class="block text-[11px] font-bold mb-1">Biaya Lain (Rp)</label>
                <input type="number" min="0" step="500" name="additional_fee" id="pos-additional-fee" value="0"
                    class="w-full px-2.5 py-2 rounded-xl border border-[#242124]/15 text-xs font-semibold">
            </div>
            <div>
                <label class="block text-[11px] font-bold mb-1">Diskon (Rp)</label>
                <input type="number" min="0" step="500" name="discount_amount" id="pos-discount" value="0"
                    class="w-full px-2.5 py-2 rounded-xl border border-[#242124]/15 text-xs font-semibold">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold mb-1">Metode Bayar</label>
                <select name="payment_method" id="pos-payment-method" class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Status Bayar</label>
                <select name="payment_status" class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
                    <option value="paid">Sudah Lunas (Paid)</option>
                    <option value="pending">Belum Lunas (Pending)</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold mb-1">Catatan Pesanan</label>
            <input type="text" name="customer_notes" placeholder="Catatan umum untuk dapur..."
                class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
        </div>

        <div class="p-4 rounded-2xl bg-[#F8F1E9] border border-[#8F1725]/15 space-y-1 text-sm">
            <div class="flex justify-between text-[#242124]/70">
                <span>Subtotal Menu</span>
                <span id="pos-subtotal-label" class="font-bold">Rp 0</span>
            </div>
            <div class="flex justify-between text-lg font-extrabold text-[#8F1725]">
                <span>Total Tagihan</span>
                <span id="pos-total-label">Rp 0</span>
            </div>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-xl brand-gradient text-white font-bold text-sm shadow-lg shadow-[#8F1725]/25 hover:opacity-95 transition cursor-pointer">
            Simpan Pesanan &amp; Teruskan ke Dapur
        </button>
    </form>
</div>

@push('scripts')
<script>
const posProducts = @json($productsJson);
const channelLabels = {
    website: 'Website',
    whatsapp: 'WhatsApp',
    gofood: 'GoFood',
    grabfood: 'GrabFood',
    shopeefood: 'ShopeeFood',
    direct: 'Langsung di Tempat'
};

let activeChannel = 'direct';
let posCart = [];

function rupiah(val) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val));
}

function renderCatalog() {
    const grid = document.getElementById('pos-product-grid');
    const q = (document.getElementById('pos-search').value || '').toLowerCase();
    const catId = document.getElementById('pos-category-filter').value;

    const filtered = posProducts.filter(p => {
        const matchQ = p.name.toLowerCase().includes(q);
        const matchCat = !catId || String(p.category_id) === String(catId);
        return matchQ && matchCat;
    });

    grid.innerHTML = filtered.map(p => {
        const price = p.prices[activeChannel] ?? p.base_price;
        return `
            <button type="button" onclick="addPosItem(${p.id})" class="text-left bg-white rounded-2xl p-3.5 border border-[#8F1725]/10 shadow-xs hover:border-[#C62836] hover:shadow-md transition cursor-pointer flex flex-col">
                <div class="aspect-[16/10] rounded-xl overflow-hidden bg-[#F8F1E9] mb-2.5">
                    <img src="${p.image_url}" alt="${p.name}" class="w-full h-full object-cover">
                </div>
                <span class="text-[10px] font-bold uppercase text-[#8F1725]/70">${p.category_name}</span>
                <p class="font-extrabold text-sm text-[#242124] leading-snug mt-0.5 flex-1">${p.name}</p>
                <div class="mt-2 flex items-center justify-between">
                    <span class="font-extrabold text-sm text-[#C62836]">${rupiah(price)}</span>
                    <span class="px-2 py-1 rounded-lg bg-[#F8F1E9] text-[#8F1725] text-xs font-bold">+ Tambah</span>
                </div>
            </button>
        `;
    }).join('');
}

window.addPosItem = (productId) => {
    const product = posProducts.find(p => p.id === productId);
    if (!product) return;
    const price = product.prices[activeChannel] ?? product.base_price;
    const existing = posCart.find(row => row.product_id === productId);
    if (existing) {
        existing.quantity += 1;
    } else {
        posCart.push({
            product_id: product.id,
            name: product.name,
            unit_price: price,
            quantity: 1,
            notes: ''
        });
    }
    renderCart();
};

window.updatePosQty = (idx, delta) => {
    posCart[idx].quantity += delta;
    if (posCart[idx].quantity <= 0) {
        posCart.splice(idx, 1);
    }
    renderCart();
};

window.updatePosPrice = (idx, val) => {
    posCart[idx].unit_price = Math.max(0, Number(val || 0));
    recalculateTotals();
};

window.updatePosNote = (idx, val) => {
    posCart[idx].notes = val;
};

function renderCart() {
    const container = document.getElementById('pos-cart-items');
    if (posCart.length === 0) {
        container.innerHTML = `<div class="text-center py-6 text-xs text-[#242124]/55 bg-[#F8F1E9]/40 rounded-xl">Klik menu di sebelah kiri untuk menambahkan ke pesanan.</div>`;
        recalculateTotals();
        return;
    }

    container.innerHTML = posCart.map((item, idx) => `
        <div class="p-3 rounded-xl bg-[#F8F1E9]/60 border border-[#8F1725]/10 space-y-2">
            <input type="hidden" name="items[${idx}][product_id]" value="${item.product_id}">
            <input type="hidden" name="items[${idx}][quantity]" value="${item.quantity}">
            <div class="flex items-center justify-between gap-2">
                <p class="font-bold text-xs text-[#242124]">${item.name}</p>
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="updatePosQty(${idx}, -1)" class="w-6 h-6 rounded-lg bg-white border font-bold text-xs cursor-pointer">-</button>
                    <span class="text-xs font-extrabold w-5 text-center">${item.quantity}</span>
                    <button type="button" onclick="updatePosQty(${idx}, 1)" class="w-6 h-6 rounded-lg bg-white border font-bold text-xs cursor-pointer">+</button>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="number" min="0" name="items[${idx}][unit_price]" value="${item.unit_price}" onchange="updatePosPrice(${idx}, this.value)"
                    class="px-2.5 py-1.5 rounded-lg border border-[#242124]/15 bg-white text-xs font-semibold" title="Harga Satuan">
                <input type="text" name="items[${idx}][notes]" value="${item.notes}" oninput="updatePosNote(${idx}, this.value)" placeholder="Catatan (opsional)"
                    class="px-2.5 py-1.5 rounded-lg border border-[#242124]/15 bg-white text-xs">
            </div>
        </div>
    `).join('');

    recalculateTotals();
}

function recalculateTotals() {
    const subtotal = posCart.reduce((acc, item) => acc + (Number(item.unit_price) * Number(item.quantity)), 0);
    const delivery = Number(document.getElementById('pos-delivery-fee').value || 0);
    const additional = Number(document.getElementById('pos-additional-fee').value || 0);
    const discount = Number(document.getElementById('pos-discount').value || 0);
    const total = Math.max(0, subtotal + delivery + additional - discount);

    document.getElementById('pos-subtotal-label').textContent = rupiah(subtotal);
    document.getElementById('pos-total-label').textContent = rupiah(total);
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.pos-channel-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            activeChannel = btn.dataset.channel;
            document.getElementById('pos-channel-input').value = activeChannel;
            document.getElementById('pos-active-channel-badge').textContent = channelLabels[activeChannel] || activeChannel;

            document.querySelectorAll('.pos-channel-btn').forEach(b => {
                b.className = b === btn
                    ? 'pos-channel-btn px-3 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer brand-gradient text-white border-transparent shadow-sm'
                    : 'pos-channel-btn px-3 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer bg-[#F8F1E9]/60 text-[#242124] border-[#242124]/10 hover:border-[#8F1725]';
            });

            // Sync existing cart prices to selected channel
            posCart.forEach(item => {
                const product = posProducts.find(p => p.id === item.product_id);
                if (product) {
                    item.unit_price = product.prices[activeChannel] ?? product.base_price;
                }
            });

            // Default payment method for delivery apps
            const pmSelect = document.getElementById('pos-payment-method');
            if (['gofood', 'grabfood', 'shopeefood'].includes(activeChannel)) {
                pmSelect.value = 'platform';
            }

            renderCatalog();
            renderCart();
        });
    });

    document.getElementById('pos-search').addEventListener('input', renderCatalog);
    document.getElementById('pos-category-filter').addEventListener('change', renderCatalog);
    ['pos-delivery-fee', 'pos-additional-fee', 'pos-discount'].forEach(id => {
        document.getElementById(id).addEventListener('input', recalculateTotals);
    });

    renderCatalog();
});
</script>
@endpush
@endsection
