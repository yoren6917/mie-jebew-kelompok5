@extends('layouts.admin')

@section('title', 'Kasir & Input Pesanan POS')
@section('page_title', 'Kasir & Input Pesanan Manual (POS)')
@section('page_subtitle', 'Catat pesanan Langsung di Outlet (Takeaway / Delivery) maupun pesanan Website secara manual')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Left: Channel & Menu Catalog -->
    <div class="lg:col-span-7 space-y-5">
        <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-extrabold text-[#242124]">1. Pilih Sumber Pesanan</h2>
                <span class="text-xs text-[#242124]/60">Transaksi internal langsung tercatat ke dapur (KDS)</span>
            </div>

            <div class="grid grid-cols-2 gap-2.5" id="pos-channel-buttons">
                @foreach($channels as $ch)
                    <button type="button" data-channel="{{ $ch->value }}"
                        class="pos-channel-btn px-3 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer {{ $ch->value === 'direct' ? 'brand-gradient text-white border-transparent shadow-sm' : 'bg-[#F8F1E9]/60 text-[#242124] border-[#242124]/10 hover:border-[#8F1725]' }}">
                        {{ $ch->label() }}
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
    <form method="POST" action="{{ route('admin.pos.store') }}" id="pos-order-form" data-live-validate class="lg:col-span-5 bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-sm space-y-5 sticky top-20">
        @csrf
        <input type="hidden" name="channel" id="pos-channel-input" value="{{ old('channel', 'direct') }}">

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
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Nama Pelanggan *</label>
                <input type="text" name="customer_name" required minlength="2" maxlength="60" data-label="Nama pelanggan"
                    value="{{ old('customer_name') }}" placeholder="Nama pelanggan / pemesan"
                    class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">No. WhatsApp Pelanggan *</label>
                <input type="text" name="customer_whatsapp" required data-validate-type="whatsapp" data-label="Nomor WhatsApp"
                    value="{{ old('customer_whatsapp') }}" placeholder="Contoh: 081234567890"
                    class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Pengambilan *</label>
                <select name="fulfillment_method" id="pos-fulfillment-select" required data-label="Metode pengambilan"
                    class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
                    <option value="pickup" {{ old('fulfillment_method', 'pickup') === 'pickup' ? 'selected' : '' }}>Ambil Sendiri / Driver</option>
                    <option value="delivery" {{ old('fulfillment_method') === 'delivery' ? 'selected' : '' }}>Delivery / Antar</option>
                </select>
            </div>
            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Catatan Referensi (Opsional)</label>
                <input type="text" name="external_reference" minlength="2" maxlength="64" data-label="Referensi pesanan"
                    value="{{ old('external_reference') }}" placeholder="Ref order / catatan kasir"
                    class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
            </div>
        </div>

        <!-- POS Delivery Map / Area Picker -->
        <div id="pos-delivery-wrapper" class="space-y-3 hidden p-3.5 rounded-2xl bg-[#F8F1E9]/60 border border-[#8F1725]/15">
            <div>
                <label class="block text-xs font-bold mb-1">Cari Area / Alamat Delivery (Map API)</label>
                <div class="relative">
                    <input type="text" id="pos-address-search" autocomplete="off"
                        placeholder="Ketik wilayah, misal: Subang, Sadang..."
                        class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 bg-white text-xs">
                    <div id="pos-address-suggestions" class="hidden absolute z-30 left-0 right-0 mt-1 bg-white rounded-xl border border-[#8F1725]/20 shadow-lg max-h-48 overflow-y-auto divide-y divide-[#242124]/10"></div>
                </div>
                <div class="flex flex-wrap gap-1 mt-2">
                    @foreach(array_slice($mapConfig['suggested_areas'], 0, 4) as $area)
                        <button type="button" onclick='selectPosLocation(@json($area))'
                            class="px-2 py-0.5 rounded-full bg-white border border-[#8F1725]/20 text-[10px] font-bold text-[#8F1725] hover:bg-[#8F1725] hover:text-white transition cursor-pointer">
                            {{ $area['name'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <input type="hidden" name="delivery_latitude" id="pos-delivery-lat" value="{{ old('delivery_latitude') }}">
            <input type="hidden" name="delivery_longitude" id="pos-delivery-lng" value="{{ old('delivery_longitude') }}">

            <div id="pos-distance-info" class="text-[11px] font-semibold text-[#8F1725] hidden"></div>

            <div data-field-group>
                <label class="block text-xs font-bold mb-1">Alamat Pengiriman Lengkap *</label>
                <input type="text" name="delivery_address" id="pos-delivery-address" minlength="5" maxlength="300" data-label="Alamat pengiriman"
                    value="{{ old('delivery_address') }}" placeholder="Alamat lengkap tujuan delivery..."
                    class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 bg-white text-sm">
            </div>
        </div>

        <!-- Fees & Payment -->
        <div class="grid grid-cols-3 gap-2.5">
            <div data-field-group>
                <label class="block text-[11px] font-bold mb-1">Ongkir (Rp)</label>
                <input type="number" min="0" step="500" name="delivery_fee" id="pos-delivery-fee" data-validate-type="number" data-label="Ongkir"
                    value="{{ old('delivery_fee', 0) }}"
                    class="w-full px-2.5 py-2 rounded-xl border border-[#242124]/15 text-xs font-semibold">
            </div>
            <div data-field-group>
                <label class="block text-[11px] font-bold mb-1">Biaya Lain (Rp)</label>
                <input type="number" min="0" step="500" name="additional_fee" id="pos-additional-fee" data-validate-type="number" data-label="Biaya tambahan"
                    value="{{ old('additional_fee', 0) }}"
                    class="w-full px-2.5 py-2 rounded-xl border border-[#242124]/15 text-xs font-semibold">
            </div>
            <div data-field-group>
                <label class="block text-[11px] font-bold mb-1">Diskon (Rp)</label>
                <input type="number" min="0" step="500" name="discount_amount" id="pos-discount" data-validate-type="number" data-label="Diskon"
                    value="{{ old('discount_amount', 0) }}"
                    class="w-full px-2.5 py-2 rounded-xl border border-[#242124]/15 text-xs font-semibold">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold mb-1">Metode Bayar</label>
                <select name="payment_method" id="pos-payment-method" class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->value }}" {{ old('payment_method') === $pm->value ? 'selected' : '' }}>{{ $pm->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Status Bayar</label>
                <select name="payment_status" class="w-full px-3 py-2 rounded-xl border border-[#242124]/15 text-sm">
                    <option value="paid" {{ old('payment_status', 'paid') === 'paid' ? 'selected' : '' }}>Sudah Lunas (Paid)</option>
                    <option value="pending" {{ old('payment_status') === 'pending' ? 'selected' : '' }}>Belum Lunas (Pending)</option>
                </select>
            </div>
        </div>

        <div data-field-group>
            <label class="block text-xs font-bold mb-1">Catatan Pesanan</label>
            <input type="text" name="customer_notes" minlength="2" maxlength="250" data-label="Catatan pesanan"
                value="{{ old('customer_notes') }}" placeholder="Catatan umum untuk dapur..."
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
const posMapConfig = @json($mapConfig);
const posCalculateUrl = @json(route('delivery.calculate'));
const posSuggestUrl = @json(route('delivery.suggest'));
const posCsrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

const channelLabels = {
    website: 'Website',
    whatsapp: 'WhatsApp',
    direct: 'Langsung di Tempat'
};

let activeChannel = @json(old('channel', 'direct'));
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
        const badgeClass = p.availability_key === 'available'
            ? 'bg-emerald-100 text-emerald-800'
            : (p.availability_key === 'out_of_stock' ? 'bg-rose-100 text-rose-800' : 'bg-stone-200 text-stone-700');
        const stockText = p.availability_key === 'available' ? `Tersedia (${p.stock_portions} porsi)` : p.availability_label;

        return `
            <button type="button" ${p.is_orderable ? `onclick="addPosItem(${p.id})"` : 'disabled'}
                class="text-left bg-white rounded-2xl p-3.5 border border-[#8F1725]/10 shadow-xs transition flex flex-col ${p.is_orderable ? 'hover:border-[#C62836] hover:shadow-md cursor-pointer' : 'opacity-65 cursor-not-allowed'}">
                <div class="aspect-[16/10] rounded-xl overflow-hidden bg-[#F8F1E9] mb-2.5 relative">
                    <img src="${p.image_url}" alt="${p.name}" class="w-full h-full object-cover">
                    <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-extrabold ${badgeClass}">${stockText}</span>
                </div>
                <span class="text-[10px] font-bold uppercase text-[#8F1725]/70">${p.category_name}</span>
                <p class="font-extrabold text-sm text-[#242124] leading-snug mt-0.5 flex-1">${p.name}</p>
                <div class="mt-2 flex items-center justify-between">
                    <span class="font-extrabold text-sm text-[#C62836]">${rupiah(price)}</span>
                    <span class="px-2 py-1 rounded-lg ${p.is_orderable ? 'bg-[#F8F1E9] text-[#8F1725]' : 'bg-stone-100 text-stone-500'} text-xs font-bold">
                        ${p.is_orderable ? '+ Tambah' : p.availability_label}
                    </span>
                </div>
            </button>
        `;
    }).join('');
}

window.addPosItem = (productId) => {
    const product = posProducts.find(p => p.id === productId);
    if (!product || !product.is_orderable) return;
    const price = product.prices[activeChannel] ?? product.base_price;
    const existing = posCart.find(row => row.product_id === productId);
    if (existing) {
        if (existing.quantity >= product.stock_portions) {
            if (window.showToast) window.showToast(`Stok ${product.name} tersisa ${product.stock_portions} porsi.`, 'error');
            return;
        }
        existing.quantity += 1;
    } else {
        posCart.push({
            product_id: product.id,
            name: product.name,
            unit_price: price,
            quantity: 1,
            max_stock: product.stock_portions,
            notes: ''
        });
    }
    renderCart();
};

window.updatePosQty = (idx, delta) => {
    const item = posCart[idx];
    if (!item) return;
    const nextQty = item.quantity + delta;
    if (nextQty > item.max_stock) {
        if (window.showToast) window.showToast(`Maksimal stok tersedia ${item.max_stock} porsi.`, 'error');
        return;
    }
    item.quantity = nextQty;
    if (item.quantity <= 0) {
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
                <p class="font-bold text-xs text-[#242124]">${item.name} <span class="text-[10px] text-[#242124]/55">(stok ${item.max_stock})</span></p>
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

function syncPosFulfillmentUI() {
    const select = document.getElementById('pos-fulfillment-select');
    const wrapper = document.getElementById('pos-delivery-wrapper');
    const addrInput = document.getElementById('pos-delivery-address');
    const isDelivery = select && select.value === 'delivery';

    if (wrapper) {
        wrapper.classList.toggle('hidden', !isDelivery);
        wrapper.setAttribute('data-conditional-hidden', isDelivery ? '0' : '1');
    }

    if (addrInput) {
        if (isDelivery) {
            addrInput.setAttribute('required', 'required');
        } else {
            addrInput.removeAttribute('required');
        }
        if (window.validateLiveField) window.validateLiveField(addrInput);
    }

    if (!isDelivery) {
        document.getElementById('pos-delivery-fee').value = 0;
        recalculateTotals();
    }
}

window.selectPosLocation = async function(area) {
    const box = document.getElementById('pos-address-suggestions');
    if (box) box.classList.add('hidden');

    document.getElementById('pos-delivery-lat').value = area.lat;
    document.getElementById('pos-delivery-lng').value = area.lng;
    const addrInput = document.getElementById('pos-delivery-address');
    if (addrInput) {
        addrInput.value = area.address || area.name;
        if (window.validateLiveField) window.validateLiveField(addrInput);
    }
    const searchInput = document.getElementById('pos-address-search');
    if (searchInput) searchInput.value = area.address || area.name;

    try {
        const res = await fetch(posCalculateUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': posCsrfToken,
            },
            body: JSON.stringify({ latitude: area.lat, longitude: area.lng }),
        });
        const data = await res.json();
        if (res.ok) {
            document.getElementById('pos-delivery-fee').value = data.delivery_fee || 0;
            const infoEl = document.getElementById('pos-distance-info');
            if (infoEl) {
                infoEl.textContent = data.message;
                infoEl.classList.remove('hidden');
            }
            recalculateTotals();
        }
    } catch {
        // ignore network glitch
    }
};

window.initPosGooglePlaces = function() {
    if (!window.google?.maps?.places) return;
    const input = document.getElementById('pos-address-search');
    if (!input) return;

    const autocomplete = new google.maps.places.Autocomplete(input, {
        componentRestrictions: { country: 'id' },
        fields: ['formatted_address', 'geometry', 'name'],
    });
    autocomplete.addListener('place_changed', () => {
        const place = autocomplete.getPlace();
        if (!place.geometry?.location) return;
        window.selectPosLocation({
            name: place.name || place.formatted_address,
            address: place.formatted_address || place.name,
            lat: place.geometry.location.lat(),
            lng: place.geometry.location.lng(),
        });
    });
};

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

            posCart.forEach(item => {
                const product = posProducts.find(p => p.id === item.product_id);
                if (product) {
                    item.unit_price = product.prices[activeChannel] ?? product.base_price;
                }
            });

            renderCatalog();
            renderCart();
        });
    });

    document.getElementById('pos-search').addEventListener('input', renderCatalog);
    document.getElementById('pos-category-filter').addEventListener('change', renderCatalog);
    ['pos-delivery-fee', 'pos-additional-fee', 'pos-discount'].forEach(id => {
        document.getElementById(id).addEventListener('input', recalculateTotals);
    });

    const fulfillmentSelect = document.getElementById('pos-fulfillment-select');
    if (fulfillmentSelect) {
        fulfillmentSelect.addEventListener('change', syncPosFulfillmentUI);
        syncPosFulfillmentUI();
    }

    const posSearchInput = document.getElementById('pos-address-search');
    const posSuggestBox = document.getElementById('pos-address-suggestions');
    let posSuggestTimer = null;

    const escapePosHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const renderPosSuggestions = (items) => {
        if (!posSuggestBox) return;
        if (!Array.isArray(items) || items.length === 0) {
            posSuggestBox.classList.add('hidden');
            return;
        }
        posSuggestBox.innerHTML = items.map(item => {
            const encoded = encodeURIComponent(JSON.stringify(item));
            return `
                <button type="button" class="w-full text-left px-3 py-2 hover:bg-[#F8F1E9] cursor-pointer"
                    onclick="selectPosLocation(JSON.parse(decodeURIComponent('${encoded}')))">
                    <p class="text-xs font-bold text-[#242124]">${escapePosHtml(item.name)}</p>
                    <p class="text-[10px] text-[#242124]/65">${escapePosHtml(item.address)}</p>
                </button>
            `;
        }).join('');
        posSuggestBox.classList.remove('hidden');
    };

    if (posSearchInput && posSuggestBox) {
        posSearchInput.addEventListener('input', () => {
            const q = posSearchInput.value.trim();
            if (q.length < 2) {
                posSuggestBox.classList.add('hidden');
                return;
            }

            const lower = q.toLowerCase();
            const localMatches = (posMapConfig.suggested_areas || []).filter(item =>
                item.name.toLowerCase().includes(lower) || item.address.toLowerCase().includes(lower)
            );
            if (localMatches.length > 0) {
                renderPosSuggestions(localMatches);
            }

            clearTimeout(posSuggestTimer);
            posSuggestTimer = setTimeout(async () => {
                try {
                    const res = await fetch(`${posSuggestUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (Array.isArray(data.suggestions)) {
                        renderPosSuggestions(data.suggestions);
                    }
                } catch {
                    // ignore transient network errors
                }
            }, 350);
        });

        document.addEventListener('click', (e) => {
            if (!posSuggestBox.contains(e.target) && e.target !== posSearchInput) {
                posSuggestBox.classList.add('hidden');
            }
        });
    }

    const posForm = document.getElementById('pos-order-form');
    if (posForm) {
        posForm.addEventListener('submit', (e) => {
            if (posCart.length === 0) {
                e.preventDefault();
                if (window.showToast) window.showToast('Pilih minimal satu menu sebelum menyimpan pesanan.', 'error');
            }
        });
    }

    renderCatalog();
});
</script>
@if(!empty($mapConfig['api_key']))
<script src="https://maps.googleapis.com/maps/api/js?key={{ $mapConfig['api_key'] }}&libraries=places&callback=initPosGooglePlaces" async defer></script>
@endif
@endpush
@endsection
