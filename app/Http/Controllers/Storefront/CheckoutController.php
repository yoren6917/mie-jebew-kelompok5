<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderService $orderService
    ) {}

    public function index(): View|RedirectResponse
    {
        $items = $this->cartService->items();
        if ($items->isEmpty()) {
            return redirect()->route('catalog.index')->with('error', 'Keranjang Anda masih kosong. Pilih menu terlebih dahulu.');
        }

        $summary = $this->cartService->summary();
        $externalPlatforms = PlatformSetting::query()
            ->whereIn('channel', [
                OrderChannel::GoFood->value,
                OrderChannel::GrabFood->value,
                OrderChannel::ShopeeFood->value,
            ])
            ->get()
            ->keyBy('channel');

        return view('storefront.checkout', [
            'items' => $items,
            'summary' => $summary,
            'externalPlatforms' => $externalPlatforms,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $items = $this->cartService->items();
        if ($items->isEmpty()) {
            return redirect()->route('catalog.index')->with('error', 'Keranjang Anda kosong.');
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'customer_whatsapp' => ['required', 'string', 'min:8', 'max:25'],
            'fulfillment_method' => ['required', Rule::in(['delivery', 'pickup'])],
            'delivery_address' => ['required_if:fulfillment_method,delivery', 'nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in([PaymentMethod::Transfer->value, PaymentMethod::Cod->value, PaymentMethod::Tunai->value])],
            'customer_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'customer_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'delivery_address.required_if' => 'Alamat pengiriman wajib diisi untuk metode Delivery.',
        ]);

        $orderItems = $items->map(fn (array $row): array => [
            'product_id' => $row['product_id'],
            'quantity' => $row['quantity'],
            'notes' => $row['notes'],
        ])->values()->all();

        $order = $this->orderService->createOrder([
            'channel' => OrderChannel::Website->value,
            'customer_name' => $validated['customer_name'],
            'customer_whatsapp' => $validated['customer_whatsapp'],
            'fulfillment_method' => $validated['fulfillment_method'],
            'delivery_address' => $validated['fulfillment_method'] === 'delivery' ? $validated['delivery_address'] : null,
            'payment_method' => $validated['payment_method'],
            'customer_notes' => $validated['customer_notes'] ?? null,
        ], $orderItems, null, false);

        $this->cartService->clear();
        session(['recent_order_number' => $order->order_number]);

        return redirect()->route('checkout.success', ['orderNumber' => $order->order_number])
            ->with('success', 'Pesanan Anda berhasil dibuat dan langsung diteruskan ke dapur!');
    }

    public function success(string $orderNumber): View
    {
        $order = Order::query()
            ->with(['items', 'statusLogs'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $waNumber = BusinessSetting::normalizedWhatsapp();
        $waConfirmText = "Halo Admin, saya baru saja membuat pesanan *{$order->order_number}* atas nama *{$order->customer_name}* sebesar Rp ".number_format((float) $order->total_amount, 0, ',', '.').'. Mohon diproses ya.';

        return view('storefront.order-success', [
            'order' => $order,
            'waOrderLink' => $waNumber ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode($waConfirmText) : null,
        ]);
    }
}
