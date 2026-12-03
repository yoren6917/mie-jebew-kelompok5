<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->get();
        $products = Product::query()
            ->with(['category', 'platformPrices'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $platformSettings = PlatformSetting::query()->get()->keyBy('channel');

        $productsJson = $products->map(function (Product $product): array {
            $channelPrices = [];
            foreach (OrderChannel::cases() as $channel) {
                $channelPrices[$channel->value] = $product->getPriceForChannel($channel);
            }

            return [
                'id' => $product->id,
                'name' => $product->name,
                'category_id' => $product->category_id,
                'category_name' => $product->category?->name ?? 'Menu',
                'base_price' => (float) $product->base_price,
                'image_url' => $product->image_url,
                'spice_level' => $product->spice_level,
                'prices' => $channelPrices,
            ];
        })->values();

        return view('admin.pos.index', [
            'categories' => $categories,
            'channels' => OrderChannel::cases(),
            'paymentMethods' => PaymentMethod::cases(),
            'platformSettings' => $platformSettings,
            'productsJson' => $productsJson,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', Rule::in(array_map(fn (OrderChannel $c) => $c->value, OrderChannel::cases()))],
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'customer_whatsapp' => ['required', 'string', 'min:6', 'max:30'],
            'fulfillment_method' => ['required', Rule::in(['dine_in', 'pickup', 'delivery'])],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in(array_map(fn (PaymentMethod $m) => $m->value, PaymentMethod::cases()))],
            'payment_status' => ['required', Rule::in(['paid', 'pending'])],
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],
            'additional_fee' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'external_reference' => ['nullable', 'string', 'max:100'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ], [
            'items.required' => 'Pilih minimal satu menu sebelum menyimpan pesanan.',
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'customer_whatsapp.required' => 'Nomor WhatsApp/kontak pelanggan wajib diisi.',
        ]);

        $order = $this->orderService->createOrder(
            $validated,
            $validated['items'],
            $request->user(),
            true
        );

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', "Pesanan POS {$order->order_number} berhasil disimpan dan dikirim ke dapur!");
    }
}
