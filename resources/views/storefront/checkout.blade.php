@extends('layouts.storefront')

@section('title', 'Checkout Pesanan - ' . ($siteSettings['business_name'] ?? 'Mie Jebew Aulia Subkot'))

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <a href="{{ route('cart.index') }}" class="text-xs font-bold text-[#8F1725] hover:underline">&larr; Kembali ke Keranjang</a>
        <h1 class="text-3xl font-extrabold text-[#242124] mt-2" style="font-family: var(--font-display);">Checkout Pesanan</h1>
    </div>

    <form method="POST" action="{{ route('checkout.store') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        @csrf
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 border border-[#8F1725]/10 shadow-sm space-y-6">
            <h2 class="text-lg font-extrabold text-[#242124] border-b border-[#242124]/10 pb-3">Informasi Pelanggan &amp; Pengiriman</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="customer_name" class="block text-sm font-bold text-[#242124] mb-1.5">Nama Lengkap *</label>
                    <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" required
                        class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] outline-none text-sm"
                        placeholder="Nama penerima pesanan">
                </div>
                <div>
                    <label for="customer_whatsapp" class="block text-sm font-bold text-[#242124] mb-1.5">Nomor WhatsApp *</label>
                    <input id="customer_whatsapp" name="customer_whatsapp" type="text" value="{{ old('customer_whatsapp') }}" required
                        class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] outline-none text-sm"
                        placeholder="Contoh: 0812xxxxxxxx">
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
                            <p class="text-xs text-[#242124]/60">Ongkir: Rp {{ number_format($summary['delivery_fee'], 0, ',', '.') }}</p>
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

            <div id="address-wrapper">
                <label for="delivery_address" class="block text-sm font-bold text-[#242124] mb-1.5">Alamat Pengiriman Lengkap *</label>
                <textarea id="delivery_address" name="delivery_address" rows="3"
                    class="w-full px-4 py-3 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40 focus:bg-white focus:border-[#8F1725] outline-none text-sm"
                    placeholder="Jalan, nomor rumah, patokan lokasi...">{{ old('delivery_address') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-bold text-[#242124] mb-2">Metode Pembayaran *</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach([
                        'transfer' => ['Transfer / QRIS', 'Konfirmasi via admin'],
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

                @if(!empty($siteSettings['bank_info']))
                    <div class="mt-3 p-3.5 rounded-xl bg-[#F8F1E9] border border-[#8F1725]/15 text-xs text-[#242124]/85 whitespace-pre-line">
                        <strong class="block text-[#8F1725] mb-1">Informasi Rekening / Pembayaran:</strong>
                        {{ $siteSettings['bank_info'] }}
                    </div>
                @endif
            </div>

            <div>
                <label for="customer_notes" class="block text-sm font-bold text-[#242124] mb-1.5">Catatan Tambahan Pesanan (Opsional)</label>
                <textarea id="customer_notes" name="customer_notes" rows="2"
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
                        <span>Biaya Pengiriman</span>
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
const defaultDeliveryFee = {{ (float) $summary['delivery_fee'] }};

function formatRupiah(num) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num));
}

function toggleDeliveryAddress(isDelivery) {
    const wrapper = document.getElementById('address-wrapper');
    const feeEl = document.getElementById('checkout-delivery-display');
    const totalEl = document.getElementById('checkout-total-display');
    const fee = isDelivery ? defaultDeliveryFee : 0;

    wrapper.style.display = isDelivery ? 'block' : 'none';
    feeEl.textContent = formatRupiah(fee);
    totalEl.textContent = formatRupiah(baseSubtotal + fee);
}

document.addEventListener('DOMContentLoaded', () => {
    const checked = document.querySelector('input[name="fulfillment_method"]:checked');
    if (checked) {
        toggleDeliveryAddress(checked.value === 'delivery');
    }
});
</script>
@endpush
@endsection
