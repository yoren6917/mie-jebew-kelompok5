@extends('layouts.storefront')

@section('title', 'Checkout Pesanan - ' . ($siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot'))

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <a href="{{ route('cart.index') }}" class="text-xs font-bold text-[#8F1725] hover:underline">&larr; Kembali ke Keranjang</a>
        <h1 class="text-3xl font-extrabold text-[#242124] mt-2" style="font-family: var(--font-display);">Checkout Pesanan</h1>
    </div>

    <form method="POST" action="{{ route('checkout.store') }}" id="checkout-form" data-live-validate class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        @csrf
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 border border-[#8F1725]/10 shadow-sm space-y-6">
            <h2 class="text-lg font-extrabold text-[#242124] border-b border-[#242124]/10 pb-3">Informasi Pelanggan &amp; Pengiriman</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div data-field-group>
                    <label for="customer_name" class="block text-sm font-bold text-[#242124] mb-1.5">Nama Lengkap *</label>
                    <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" required minlength="2" maxlength="60" data-label="Nama lengkap"
                        class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] outline-none text-sm"
                        placeholder="Nama penerima pesanan">
                </div>
                <div data-field-group>
                    <label for="customer_whatsapp" class="block text-sm font-bold text-[#242124] mb-1.5">Nomor WhatsApp *</label>
                    <input id="customer_whatsapp" name="customer_whatsapp" type="text" value="{{ old('customer_whatsapp') }}" required data-validate-type="whatsapp" data-label="Nomor WhatsApp"
                        class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] outline-none text-sm"
                        placeholder="Contoh: 081234567890">
                </div>
            </div>

            <div>
                <label class="block text-sm font-bold text-[#242124] mb-2">Metode Pengambilan / Pengiriman *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-4 rounded-2xl border border-[#242124]/15 cursor-pointer hover:border-[#8F1725] transition">
                        <input type="radio" name="fulfillment_method" value="delivery" {{ old('fulfillment_method', 'delivery') === 'delivery' ? 'checked' : '' }}
                            onchange="toggleDeliveryAddress(true)" class="text-[#8F1725] focus:ring-[#8F1725]">
                        <div>
                            <p class="font-bold text-sm">Delivery / Antar</p>
                            <p id="delivery-method-hint" class="text-xs text-[#242124]/60">Ongkir otomatis sesuai jarak map</p>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-4 rounded-2xl border border-[#242124]/15 cursor-pointer hover:border-[#8F1725] transition">
                        <input type="radio" name="fulfillment_method" value="pickup" {{ old('fulfillment_method') === 'pickup' ? 'checked' : '' }}
                            onchange="toggleDeliveryAddress(false)" class="text-[#8F1725] focus:ring-[#8F1725]">
                        <div>
                            <p class="font-bold text-sm">Ambil Sendiri (Pickup)</p>
                            <p class="text-xs text-[#242124]/60">Gratis ongkir, ambil di outlet</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Interactive Map & Address Suggestion Wrapper -->
            <div id="address-wrapper" class="space-y-4">
                <div class="p-4 rounded-2xl bg-[#F8F1E9]/65 border border-[#8F1725]/15 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="address-search-input" class="text-sm font-bold text-[#242124]">
                            Cari Alamat / Area Pengiriman (Google Maps API) *
                        </label>
                        <button type="button" id="use-current-location-btn" class="px-3 py-1.5 rounded-xl bg-white border border-[#8F1725]/25 text-xs font-bold text-[#8F1725] hover:bg-[#8F1725] hover:text-white transition cursor-pointer">
                            Gunakan Lokasi Saya
                        </button>
                    </div>

                    <div class="relative">
                        <input id="address-search-input" type="text" autocomplete="off"
                            placeholder="Ketik alamat lengkap, misal: Ds margarasi, kec, kawetan. kampung kawaru, rt 09 rw 03"
                            class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-white focus:border-[#8F1725] outline-none text-sm">
                        <div id="address-suggestions-box" class="hidden absolute z-30 left-0 right-0 mt-1 bg-white rounded-2xl border border-[#8F1725]/20 shadow-xl max-h-60 overflow-y-auto divide-y divide-[#242124]/10"></div>
                    </div>

                    <!-- Quick Area Chips -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] font-bold text-[#242124]/60 mr-1">Saran cepat:</span>
                        @foreach($mapConfig['suggested_areas'] as $area)
                            <button type="button"
                                onclick='selectSuggestedLocation(@json($area))'
                                class="px-2.5 py-1 rounded-full bg-white border border-[#8F1725]/20 hover:bg-[#8F1725] hover:text-white text-[11px] font-bold text-[#8F1725] transition cursor-pointer">
                                {{ $area['name'] }}
                            </button>
                        @endforeach
                    </div>

                    <!-- Map Container (Google Maps JavaScript API or Interactive Leaflet Road Map) -->
                    <div id="delivery-map-canvas" class="w-full h-64 rounded-2xl border border-[#242124]/15 bg-[#F8F1E9]/40 overflow-hidden relative z-10"></div>

                    <input type="hidden" name="delivery_latitude" id="delivery_latitude" value="{{ old('delivery_latitude') }}">
                    <input type="hidden" name="delivery_longitude" id="delivery_longitude" value="{{ old('delivery_longitude') }}">

                    <div id="delivery-distance-status" class="p-3 rounded-xl bg-white border border-[#242124]/10 text-xs text-[#242124]/75 flex flex-wrap items-center justify-between gap-2">
                        <span>Pilih saran lokasi atau pin peta untuk menghitung jarak &amp; ongkir otomatis.</span>
                        <span id="delivery-distance-badge" class="font-bold text-[#8F1725]"></span>
                    </div>
                </div>

                <div data-field-group>
                    <label for="delivery_address" class="block text-sm font-bold text-[#242124] mb-1.5">Detail Alamat Pengiriman Lengkap *</label>
                    <textarea id="delivery_address" name="delivery_address" rows="3" required minlength="5" maxlength="300" data-label="Alamat pengiriman"
                        class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] outline-none text-sm"
                        placeholder="Jalan, nomor rumah, RT/RW, patokan lokasi...">{{ old('delivery_address') }}</textarea>
                </div>
            </div>

            <div>
                <label class="block text-sm font-bold text-[#242124] mb-2">Metode Pembayaran *</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach([
                        'transfer' => ['QRIS / Transfer', 'QRIS otomatis tampil setelah pesanan dibuat'],
                        'cod' => ['COD', 'Bayar saat kurir tiba'],
                        'tunai' => ['Tunai di Outlet', 'Saat ambil pesanan'],
                    ] as $val => $info)
                        <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-[#242124]/15 cursor-pointer hover:border-[#8F1725] transition">
                            <input type="radio" name="payment_method" value="{{ $val }}" {{ old('payment_method', 'transfer') === $val ? 'checked' : '' }}
                                class="mt-0.5 text-[#8F1725] focus:ring-[#8F1725]">
                            <div>
                                <p class="font-bold text-sm">{{ $info[0] }}</p>
                                <p class="text-[11px] text-[#242124]/60">{{ $info[1] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>

                <div id="qris-checkout-preview" class="mt-4 p-4 sm:p-5 rounded-2xl bg-[#F8F1E9]/80 border border-[#8F1725]/15">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1.5 text-xs text-[#242124]/80">
                            <span class="inline-block px-2.5 py-1 rounded-full bg-[#8F1725] text-white font-bold text-[10px] uppercase tracking-wider">
                                {{ $qrisConfig['is_live_api'] ? 'QRIS Gateway Terhubung (' . strtoupper($qrisConfig['provider']) . ')' : 'Wadah QRIS Gateway Siap Integrasi' }}
                            </span>
                            <p class="text-sm font-extrabold text-[#242124]">
                                Total Tagihan: <span id="qris-preview-total" class="text-[#8F1725]">Rp {{ number_format($summary['total'], 0, ',', '.') }}</span>
                            </p>
                            <p class="leading-relaxed">
                                Kode QRIS pembayaran akan langsung tampil di halaman pesanan Anda segera setelah menekan <strong>Buat Pesanan Sekarang</strong>.
                            </p>
                        </div>
                        <div class="shrink-0 w-24 h-24 rounded-2xl bg-white border border-[#8F1725]/20 flex flex-col items-center justify-center text-center p-2 shadow-xs">
                            <span class="text-xs font-extrabold text-[#8F1725]">QRIS</span>
                            <span class="text-[10px] text-[#242124]/60 mt-0.5">Otomatis setelah buat pesanan</span>
                        </div>
                    </div>
                </div>

                @if(!empty($siteSettings['bank_info']))
                    <div class="mt-3 p-3.5 rounded-xl bg-[#F8F1E9] border border-[#8F1725]/15 text-xs text-[#242124]/85 whitespace-pre-line">
                        <strong class="block text-[#8F1725] mb-1">Informasi Rekening / Pembayaran Alternatif:</strong>
                        {{ $siteSettings['bank_info'] }}
                    </div>
                @endif
            </div>

            <div data-field-group>
                <label for="customer_notes" class="block text-sm font-bold text-[#242124] mb-1.5">Catatan Tambahan Pesanan (Opsional)</label>
                <textarea id="customer_notes" name="customer_notes" rows="2" minlength="2" maxlength="250" data-label="Catatan pesanan"
                    class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] outline-none text-sm"
                    placeholder="Catatan untuk dapur atau kurir...">{{ old('customer_notes') }}</textarea>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-3xl p-6 sm:p-7 border border-[#8F1725]/10 shadow-sm">
                <h2 class="text-lg font-extrabold text-[#242124] mb-4">Ringkasan Pesanan</h2>
                <div class="divide-y divide-[#242124]/10 max-h-80 overflow-y-auto pr-1">
                    @foreach($items as $item)
                        <div class="py-3 flex justify-between gap-3 text-sm">
                            <div>
                                <p class="font-bold text-[#242124]">{{ $item['name'] }} <span class="text-[#8F1725]">x{{ $item['quantity'] }}</span></p>
                                @if(!empty($item['notes']))
                                    <p class="text-xs text-[#242124]/60">Catatan: {{ $item['notes'] }}</p>
                                @endif
                            </div>
                            <p class="font-bold whitespace-nowrap">Rp {{ number_format($item['line_total'], 0, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 pt-4 border-t border-[#242124]/10 space-y-2 text-sm">
                    <div class="flex justify-between text-[#242124]/75">
                        <span>Subtotal</span>
                        <span class="font-semibold">Rp {{ number_format($summary['subtotal'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-[#242124]/75">
                        <span>Biaya Pengiriman <span id="summary-distance-label" class="text-xs text-[#8F1725] font-bold"></span></span>
                        <span id="checkout-delivery-display" class="font-semibold">Rp {{ number_format($summary['delivery_fee'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-base font-extrabold text-[#8F1725] pt-2 border-t border-[#242124]/10">
                        <span>Total Bayar</span>
                        <span id="checkout-total-display">Rp {{ number_format($summary['total'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <button type="submit" class="mt-6 w-full py-4 rounded-xl brand-gradient text-white font-bold text-sm sm:text-base shadow-lg shadow-[#8F1725]/25 hover:opacity-95 transition cursor-pointer">
                    Buat Pesanan Sekarang
                </button>
            </div>
        </div>
    </form>
</section>

@push('scripts')
<script>
const baseSubtotal = {{ (float) $summary['subtotal'] }};
const mapConfig = @json($mapConfig);
const calculateUrl = @json(route('delivery.calculate'));
const suggestUrl = @json(route('delivery.suggest'));
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

let currentDeliveryFee = 0;
let currentDistanceKm = null;
let currentWithinRadius = true;
let googleMapInstance = null;
let googleMarkerInstance = null;
let googleRoutePolyline = null;
let leafletMapInstance = null;
let leafletMarkerInstance = null;
let leafletRoutePolyline = null;
let suggestDebounceTimer = null;

function formatRupiah(num) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num));
}

function updateSummaryTotals(isDelivery) {
    const feeEl = document.getElementById('checkout-delivery-display');
    const totalEl = document.getElementById('checkout-total-display');
    const qrisTotalEl = document.getElementById('qris-preview-total');
    const distLabel = document.getElementById('summary-distance-label');

    const fee = isDelivery ? currentDeliveryFee : 0;
    const formattedTotal = formatRupiah(baseSubtotal + fee);

    feeEl.textContent = formatRupiah(fee);
    totalEl.textContent = formattedTotal;
    if (qrisTotalEl) qrisTotalEl.textContent = formattedTotal;
    if (distLabel) {
        distLabel.textContent = isDelivery && currentDistanceKm !== null ? `(${currentDistanceKm} km)` : '';
    }
}

window.toggleDeliveryAddress = function(isDelivery) {
    const wrapper = document.getElementById('address-wrapper');
    const addressInput = document.getElementById('delivery_address');

    wrapper.style.display = isDelivery ? 'block' : 'none';
    wrapper.setAttribute('data-conditional-hidden', isDelivery ? '0' : '1');
    if (addressInput) {
        if (isDelivery) {
            addressInput.setAttribute('required', 'required');
        } else {
            addressInput.removeAttribute('required');
        }
        if (window.validateLiveField) window.validateLiveField(addressInput);
    }

    updateSummaryTotals(isDelivery);
};

async function recalculateDistanceFee(lat, lng, formattedAddress = null) {
    document.getElementById('delivery_latitude').value = lat;
    document.getElementById('delivery_longitude').value = lng;

    if (formattedAddress) {
        const addrInput = document.getElementById('delivery_address');
        if (addrInput) {
            addrInput.value = formattedAddress;
            if (window.validateLiveField) window.validateLiveField(addrInput);
        }
        const searchInput = document.getElementById('address-search-input');
        if (searchInput) searchInput.value = formattedAddress;
    }

    if (googleMapInstance && googleMarkerInstance && window.google?.maps) {
        const pos = { lat: Number(lat), lng: Number(lng) };
        googleMarkerInstance.setPosition(pos);
        googleMapInstance.panTo(pos);
    }

    if (leafletMapInstance && leafletMarkerInstance && window.L) {
        const pos = [Number(lat), Number(lng)];
        leafletMarkerInstance.setLatLng(pos);
        leafletMapInstance.panTo(pos);
    }

    try {
        const res = await fetch(calculateUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ latitude: lat, longitude: lng }),
        });
        const data = await res.json();
        if (!res.ok) return;

        currentDistanceKm = data.distance_km;
        currentDeliveryFee = Number(data.delivery_fee || 0);
        currentWithinRadius = Boolean(data.within_radius);

        // Draw road-route polyline on Google Maps or Leaflet
        const routeCoords = Array.isArray(data.route_coordinates) ? data.route_coordinates : [];
        if (googleMapInstance && window.google?.maps && routeCoords.length >= 2) {
            if (googleRoutePolyline) googleRoutePolyline.setMap(null);
            googleRoutePolyline = new google.maps.Polyline({
                path: routeCoords.map(([rLat, rLng]) => ({ lat: Number(rLat), lng: Number(rLng) })),
                geodesic: false,
                strokeColor: '#8F1725',
                strokeOpacity: 0.9,
                strokeWeight: 4,
                map: googleMapInstance,
            });
        }
        if (leafletMapInstance && window.L && routeCoords.length >= 2) {
            if (leafletRoutePolyline) leafletMapInstance.removeLayer(leafletRoutePolyline);
            leafletRoutePolyline = L.polyline(routeCoords, {
                color: '#8F1725',
                weight: 4,
                opacity: 0.88,
            }).addTo(leafletMapInstance);
            leafletMapInstance.fitBounds(leafletRoutePolyline.getBounds(), { padding: [30, 30] });
        }

        const statusBox = document.getElementById('delivery-distance-status');
        const badgeEl = document.getElementById('delivery-distance-badge');
        if (statusBox && badgeEl) {
            statusBox.className = currentWithinRadius
                ? 'p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex flex-wrap items-center justify-between gap-2'
                : 'p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-900 flex flex-wrap items-center justify-between gap-2';
            statusBox.firstElementChild.textContent = data.message;
            badgeEl.textContent = currentWithinRadius ? `Ongkir: ${formatRupiah(currentDeliveryFee)}` : 'Di luar jangkauan';
        }

        const checked = document.querySelector('input[name="fulfillment_method"]:checked');
        updateSummaryTotals(!checked || checked.value === 'delivery');
    } catch {
        // Ignore transient network errors
    }
}

window.selectSuggestedLocation = function(area) {
    const box = document.getElementById('address-suggestions-box');
    if (box) box.classList.add('hidden');
    recalculateDistanceFee(area.lat, area.lng, area.address || area.name);
};

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function renderSuggestionItems(items) {
    const box = document.getElementById('address-suggestions-box');
    if (!box) return;

    if (!Array.isArray(items) || items.length === 0) {
        box.innerHTML = '<div class="px-4 py-3 text-xs text-[#242124]/60">Lokasi tidak ditemukan. Coba ketik nama desa/kecamatan atau geser pin di peta.</div>';
        box.classList.remove('hidden');
        return;
    }

    box.innerHTML = items.map((item) => {
        const badgeText = item.source === 'preset' ? 'Area Populer' : (item.source === 'google' ? 'Google Maps' : 'Rekomendasi Peta');
        const encoded = encodeURIComponent(JSON.stringify(item));
        return `
            <button type="button" class="w-full text-left px-4 py-2.5 hover:bg-[#F8F1E9] transition cursor-pointer flex items-start justify-between gap-2"
                onclick="selectSuggestedLocation(JSON.parse(decodeURIComponent('${encoded}')))">
                <div>
                    <p class="text-xs font-extrabold text-[#242124]">${escapeHtml(item.name)}</p>
                    <p class="text-[11px] text-[#242124]/65">${escapeHtml(item.address)}</p>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full bg-[#8F1725]/10 text-[#8F1725] text-[10px] font-bold">${badgeText}</span>
            </button>
        `;
    }).join('');
    box.classList.remove('hidden');
}

function fetchAddressSuggestions(query) {
    const box = document.getElementById('address-suggestions-box');
    if (!box) return;
    const q = (query || '').trim();
    if (q.length < 2) {
        box.classList.add('hidden');
        return;
    }

    const lower = q.toLowerCase();
    const localMatches = (mapConfig.suggested_areas || [])
        .filter((item) => item.name.toLowerCase().includes(lower) || item.address.toLowerCase().includes(lower))
        .map((item) => ({ ...item, source: 'preset' }));

    if (localMatches.length > 0) {
        renderSuggestionItems(localMatches);
    } else {
        box.innerHTML = '<div class="px-4 py-3 text-xs text-[#242124]/60">Mencari titik rekomendasi alamat...</div>';
        box.classList.remove('hidden');
    }

    clearTimeout(suggestDebounceTimer);
    suggestDebounceTimer = setTimeout(async () => {
        try {
            const res = await fetch(`${suggestUrl}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            if (Array.isArray(data.suggestions)) {
                renderSuggestionItems(data.suggestions);
            }
        } catch {
            if (localMatches.length === 0) {
                box.classList.add('hidden');
            }
        }
    }, 350);
}

function initLeafletFallbackMap(force = false) {
    if ((!force && mapConfig.api_key) || !window.L) return;
    const canvas = document.getElementById('delivery-map-canvas');
    if (!canvas || leafletMapInstance) return;

    if (force) {
        googleMapInstance = null;
        googleMarkerInstance = null;
        canvas.innerHTML = '';
    }

    const outletPos = [Number(mapConfig.outlet_lat), Number(mapConfig.outlet_lng)];
    const initialLat = Number(document.getElementById('delivery_latitude').value || outletPos[0]);
    const initialLng = Number(document.getElementById('delivery_longitude').value || outletPos[1]);

    leafletMapInstance = L.map(canvas).setView([initialLat, initialLng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(leafletMapInstance);

    L.circleMarker(outletPos, {
        radius: 8,
        color: '#8F1725',
        fillColor: '#8F1725',
        fillOpacity: 0.9,
    }).addTo(leafletMapInstance).bindPopup('<strong>Outlet Mie Jebew Aulia Subkot</strong>');

    leafletMarkerInstance = L.marker([initialLat, initialLng], { draggable: true })
        .addTo(leafletMapInstance)
        .bindPopup('Titik Pengiriman Anda (geser atau klik peta)');

    leafletMapInstance.on('click', (e) => {
        recalculateDistanceFee(e.latlng.lat, e.latlng.lng);
    });
    leafletMarkerInstance.on('dragend', (e) => {
        const pos = e.target.getLatLng();
        recalculateDistanceFee(pos.lat, pos.lng);
    });
}

window.gm_authFailure = function() {
    initLeafletFallbackMap(true);
};

window.initCheckoutGoogleMap = function() {
    if (!window.google?.maps) return;
    const canvas = document.getElementById('delivery-map-canvas');
    if (!canvas) return;

    const initialPos = {
        lat: Number(document.getElementById('delivery_latitude').value || mapConfig.outlet_lat),
        lng: Number(document.getElementById('delivery_longitude').value || mapConfig.outlet_lng),
    };

    googleMapInstance = new google.maps.Map(canvas, {
        center: initialPos,
        zoom: 14,
        mapTypeControl: false,
        streetViewControl: false,
    });

    // Outlet marker
    new google.maps.Marker({
        position: { lat: Number(mapConfig.outlet_lat), lng: Number(mapConfig.outlet_lng) },
        map: googleMapInstance,
        title: 'Outlet Mie Jebew Aulia Subkot',
        label: 'O',
    });

    googleMarkerInstance = new google.maps.Marker({
        position: initialPos,
        map: googleMapInstance,
        draggable: true,
        title: 'Titik Pengiriman Anda',
    });

    const geocoder = new google.maps.Geocoder();
    const updateFromLatLng = (latLng) => {
        const lat = latLng.lat();
        const lng = latLng.lng();
        geocoder.geocode({ location: { lat, lng } }, (results, status) => {
            const addr = (status === 'OK' && results?.[0]?.formatted_address) ? results[0].formatted_address : null;
            recalculateDistanceFee(lat, lng, addr);
        });
    };

    googleMapInstance.addListener('click', (e) => updateFromLatLng(e.latLng));
    googleMarkerInstance.addListener('dragend', (e) => updateFromLatLng(e.latLng));

    const searchInput = document.getElementById('address-search-input');
    if (searchInput && google.maps.places) {
        const autocomplete = new google.maps.places.Autocomplete(searchInput, {
            componentRestrictions: { country: 'id' },
            fields: ['formatted_address', 'geometry', 'name'],
        });
        autocomplete.addListener('place_changed', () => {
            const place = autocomplete.getPlace();
            if (!place.geometry?.location) return;
            recalculateDistanceFee(
                place.geometry.location.lat(),
                place.geometry.location.lng(),
                place.formatted_address || place.name
            );
        });
    }
};

function toggleQrisPreview() {
    const preview = document.getElementById('qris-checkout-preview');
    const selected = document.querySelector('input[name="payment_method"]:checked');
    if (preview && selected) {
        preview.style.display = selected.value === 'transfer' ? 'block' : 'none';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const checked = document.querySelector('input[name="fulfillment_method"]:checked');
    if (checked) {
        toggleDeliveryAddress(checked.value === 'delivery');
    }

    document.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
        radio.addEventListener('change', toggleQrisPreview);
    });
    toggleQrisPreview();

    initLeafletFallbackMap();

    const searchInput = document.getElementById('address-search-input');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => fetchAddressSuggestions(e.target.value));
        document.addEventListener('click', (e) => {
            const box = document.getElementById('address-suggestions-box');
            if (box && !box.contains(e.target) && e.target !== searchInput) {
                box.classList.add('hidden');
            }
        });
    }

    const geoBtn = document.getElementById('use-current-location-btn');
    if (geoBtn) {
        geoBtn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                if (window.showToast) window.showToast('Browser tidak mendukung deteksi lokasi otomatis.', 'error');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    recalculateDistanceFee(pos.coords.latitude, pos.coords.longitude, 'Lokasi GPS saat ini');
                },
                () => {
                    if (window.showToast) window.showToast('Izin lokasi ditolak. Pilih area dari saran atau ketik alamat.', 'error');
                }
            );
        });
    }

    const form = document.getElementById('checkout-form');
    if (form) {
        form.addEventListener('submit', (e) => {
            const method = document.querySelector('input[name="fulfillment_method"]:checked')?.value || 'delivery';
            if (method === 'delivery') {
                const lat = document.getElementById('delivery_latitude').value;
                const lng = document.getElementById('delivery_longitude').value;
                if (!lat || !lng) {
                    e.preventDefault();
                    if (window.showToast) window.showToast('Pilih lokasi pengiriman di saran alamat atau peta terlebih dahulu agar ongkir otomatis terhitung.', 'error');
                    document.getElementById('address-search-input')?.focus();
                    return;
                }
                if (!currentWithinRadius) {
                    e.preventDefault();
                    if (window.showToast) window.showToast('Lokasi pengiriman melebihi batas jarak maksimal outlet.', 'error');
                }
            }
        });
    }

    const oldLat = document.getElementById('delivery_latitude').value;
    const oldLng = document.getElementById('delivery_longitude').value;
    if (oldLat && oldLng) {
        recalculateDistanceFee(oldLat, oldLng);
    }
});
</script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@if(!empty($mapConfig['api_key']))
<script src="https://maps.googleapis.com/maps/api/js?key={{ $mapConfig['api_key'] }}&libraries=places&callback=initCheckoutGoogleMap" async defer></script>
@endif
@endpush
@endsection
