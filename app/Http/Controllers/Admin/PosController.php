<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Services\DeliveryDistanceService;
use App\Services\OrderService;
use App\Support\InputValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class PosController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly DeliveryDistanceService $deliveryDistanceService,
    ) {}

    public function index(): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->get();
        $products = Product::query()
            ->with(['category', 'platformPrices'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $platforms = PlatformSetting::query()->get()->keyBy('channel');

        $productsJson = $products->map(function (Product $product): array {
            $channelPrices = [];
            foreach (OrderChannel::internalChannels() as $channel) {
                $channelPrices[$channel->value] = $product->getPriceForChannel($channel);
            }

            return [
                'id' => $product->id,
                'name' => $product->name,
                'category_id' => $product->category_id,
                'category_name' => $product->category?->name ?? 'Menu',
                'base_price' => (float) $product->base_price,
                'stock_portions' => (int) $product->stock_portions,
                'availability_key' => $product->availabilityKey(),
                'availability_label' => $product->availabilityLabel(),
                'is_orderable' => $product->isOrderable(),
                'image_url' => $product->image_url,
                'spice_level' => $product->spice_level,
                'prices' => $channelPrices,
            ];
        })->values();

        return view('admin.pos.index', [
            'categories' => $categories,
            'channels' => OrderChannel::internalChannels(),
            'paymentMethods' => PaymentMethod::cases(),
            'platformSettings' => $platforms,
            'productsJson' => $productsJson,
            'mapConfig' => $this->deliveryDistanceService->config(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', Rule::in(array_map(fn (OrderChannel $c) => $c->value, OrderChannel::internalChannels()))],
            'customer_name' => ['required', 'string', 'min:2', 'max:60'],
            'customer_whatsapp' => InputValidation::whatsappRules(true),
            'fulfillment_method' => ['required', Rule::in(['pickup', 'delivery'])],
            'delivery_address' => ['required_if:fulfillment_method,delivery', 'nullable', 'string', 'min:5', 'max:300'],
            'delivery_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'payment_method' => ['required', Rule::in(array_map(fn (PaymentMethod $m) => $m->value, PaymentMethod::cases()))],
            'payment_status' => ['required', Rule::in(['paid', 'pending'])],
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'additional_fee' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'external_reference' => ['nullable', 'string', 'min:2', 'max:64'],
            'customer_notes' => ['nullable', 'string', 'min:2', 'max:250'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'min:2', 'max:150'],
        ], [
            'channel.required' => 'Pilih sumber pesanan terlebih dahulu.',
            'channel.in' => 'Sumber pesanan tidak valid.',
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'customer_name.min' => 'Nama pelanggan minimal 2 karakter.',
            'customer_name.max' => 'Nama pelanggan maksimal 60 karakter.',
            'customer_whatsapp.required' => 'Nomor WhatsApp pelanggan wajib diisi.',
            'fulfillment_method.required' => 'Pilih metode pengambilan pesanan.',
            'fulfillment_method.in' => 'Metode pengambilan hanya tersedia Ambil Sendiri atau Delivery.',
            'delivery_address.required_if' => 'Alamat pengiriman wajib diisi jika memilih metode Delivery.',
            'delivery_address.min' => 'Alamat pengiriman minimal 5 karakter.',
            'delivery_address.max' => 'Alamat pengiriman maksimal 300 karakter.',
            'external_reference.min' => 'Referensi pesanan minimal 2 karakter.',
            'external_reference.max' => 'Referensi pesanan maksimal 64 karakter.',
            'customer_notes.min' => 'Catatan pesanan minimal 2 karakter.',
            'customer_notes.max' => 'Catatan pesanan maksimal 250 karakter.',
            'items.*.notes.min' => 'Catatan item minimal 2 karakter.',
            'items.*.notes.max' => 'Catatan item maksimal 150 karakter.',
            'delivery_latitude.numeric' => 'Koordinat lokasi pengiriman tidak valid.',
            'delivery_longitude.numeric' => 'Koordinat lokasi pengiriman tidak valid.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_status.required' => 'Pilih status pembayaran.',
            'delivery_fee.numeric' => 'Ongkir harus berupa angka.',
            'delivery_fee.min' => 'Ongkir tidak boleh kurang dari Rp 0.',
            'additional_fee.numeric' => 'Biaya tambahan harus berupa angka.',
            'additional_fee.min' => 'Biaya tambahan tidak boleh kurang dari Rp 0.',
            'discount_amount.numeric' => 'Diskon harus berupa angka.',
            'discount_amount.min' => 'Diskon tidak boleh kurang dari Rp 0.',
            'items.required' => 'Pilih minimal satu menu sebelum menyimpan pesanan.',
            'items.min' => 'Pilih minimal satu menu sebelum menyimpan pesanan.',
            'items.*.quantity.min' => 'Jumlah porsi menu minimal 1.',
            'items.*.quantity.max' => 'Jumlah porsi menu maksimal 99 per baris.',
        ]);

        try {
            $order = $this->orderService->createOrder(
                $validated,
                $validated['items'],
                $request->user(),
                true
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', "Pesanan POS {$order->order_number} berhasil disimpan dan dikirim ke dapur!");
    }
}
