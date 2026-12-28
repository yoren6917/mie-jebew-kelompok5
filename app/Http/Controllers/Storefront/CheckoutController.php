<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Services\CartService;
use App\Services\DeliveryDistanceService;
use App\Services\OrderService;
use App\Services\QrisGatewayService;
use App\Support\InputValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderService $orderService,
        private readonly DeliveryDistanceService $deliveryDistanceService,
        private readonly QrisGatewayService $qrisGatewayService,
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
                'grabfood',
                'instagram',
                'tiktok',
            ])
            ->get()
            ->keyBy('channel');

        return view('storefront.checkout', [
            'items' => $items,
            'summary' => $summary,
            'externalPlatforms' => $externalPlatforms,
            'mapConfig' => $this->deliveryDistanceService->config(),
            'qrisConfig' => $this->qrisGatewayService->config(),
        ]);
    }

    public function calculateDelivery(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.required' => 'Titik koordinat lokasi belum dipilih.',
            'latitude.numeric' => 'Titik lokasi peta tidak valid.',
            'latitude.between' => 'Koordinat lintang lokasi berada di luar jangkauan peta.',
            'longitude.required' => 'Titik koordinat lokasi belum dipilih.',
            'longitude.numeric' => 'Titik lokasi peta tidak valid.',
            'longitude.between' => 'Koordinat bujur lokasi berada di luar jangkauan peta.',
        ]);

        $result = $this->deliveryDistanceService->calculateForCoordinates(
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        $durationText = $result['duration_minutes'] !== null ? " (±{$result['duration_minutes']} mnt)" : '';
        $routeLabel = $result['route_source'] === 'haversine_fallback' ? 'Estimasi jarak' : 'Jarak jalur jalan';

        return response()->json([
            'distance_km' => $result['distance_km'],
            'delivery_fee' => $result['delivery_fee'],
            'within_radius' => $result['within_radius'],
            'max_radius_km' => $result['max_radius_km'],
            'route_source' => $result['route_source'],
            'duration_minutes' => $result['duration_minutes'],
            'route_coordinates' => $result['route_coordinates'],
            'message' => $result['within_radius']
                ? "{$routeLabel} {$result['distance_km']} km{$durationText} — Ongkir Rp ".number_format($result['delivery_fee'], 0, ',', '.')
                : "{$routeLabel} {$result['distance_km']} km{$durationText} melebihi batas pengiriman maksimal {$result['max_radius_km']} km dari outlet.",
        ]);
    }

    public function suggestAddress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:200'],
        ], [
            'q.required' => 'Kata kunci alamat wajib diisi.',
            'q.min' => 'Ketik minimal 2 karakter untuk mencari saran alamat.',
            'q.max' => 'Kata kunci alamat maksimal 200 karakter.',
        ]);

        $suggestions = $this->deliveryDistanceService->suggestAddresses((string) $validated['q']);

        return response()->json([
            'suggestions' => $suggestions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $items = $this->cartService->items();
        if ($items->isEmpty()) {
            return redirect()->route('catalog.index')->with('error', 'Keranjang Anda kosong. Silakan pilih menu yang masih tersedia.');
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:60'],
            'customer_whatsapp' => InputValidation::whatsappRules(true),
            'fulfillment_method' => ['required', Rule::in(['delivery', 'pickup'])],
            'delivery_address' => ['required_if:fulfillment_method,delivery', 'nullable', 'string', 'min:5', 'max:300'],
            'delivery_latitude' => ['required_if:fulfillment_method,delivery', 'nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['required_if:fulfillment_method,delivery', 'nullable', 'numeric', 'between:-180,180'],
            'payment_method' => ['required', Rule::in([PaymentMethod::Transfer->value, PaymentMethod::Cod->value, PaymentMethod::Tunai->value])],
            'customer_notes' => ['nullable', 'string', 'min:2', 'max:250'],
        ], [
            'customer_name.required' => 'Nama lengkap wajib diisi.',
            'customer_name.min' => 'Nama lengkap minimal 2 karakter.',
            'customer_name.max' => 'Nama lengkap maksimal 60 karakter.',
            'customer_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'fulfillment_method.required' => 'Pilih metode pengambilan atau pengiriman.',
            'fulfillment_method.in' => 'Metode pengambilan hanya tersedia Antar (Delivery) atau Ambil Sendiri.',
            'delivery_address.required_if' => 'Alamat pengiriman wajib diisi untuk metode Delivery.',
            'delivery_address.min' => 'Alamat pengiriman terlalu singkat, tuliskan alamat atau pilih dari saran lokasi.',
            'delivery_address.max' => 'Alamat pengiriman maksimal 300 karakter.',
            'delivery_latitude.required_if' => 'Pilih lokasi pengiriman pada saran alamat atau pin peta agar ongkir dapat dihitung otomatis.',
            'delivery_latitude.numeric' => 'Titik peta lokasi pengiriman tidak valid.',
            'delivery_latitude.between' => 'Koordinat lokasi pengiriman di luar jangkauan peta.',
            'delivery_longitude.required_if' => 'Pilih lokasi pengiriman pada saran alamat atau pin peta agar ongkir dapat dihitung otomatis.',
            'delivery_longitude.numeric' => 'Titik peta lokasi pengiriman tidak valid.',
            'delivery_longitude.between' => 'Koordinat lokasi pengiriman di luar jangkauan peta.',
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak tersedia.',
            'customer_notes.min' => 'Catatan pesanan minimal 2 karakter.',
            'customer_notes.max' => 'Catatan pesanan maksimal 250 karakter.',
        ]);

        $orderItems = $items->map(fn (array $row): array => [
            'product_id' => $row['product_id'],
            'quantity' => $row['quantity'],
            'notes' => $row['notes'],
        ])->values()->all();

        try {
            $order = $this->orderService->createOrder([
                'channel' => OrderChannel::Website->value,
                'customer_name' => $validated['customer_name'],
                'customer_whatsapp' => $validated['customer_whatsapp'],
                'fulfillment_method' => $validated['fulfillment_method'],
                'delivery_address' => $validated['fulfillment_method'] === 'delivery' ? $validated['delivery_address'] : null,
                'delivery_latitude' => $validated['fulfillment_method'] === 'delivery' ? $validated['delivery_latitude'] : null,
                'delivery_longitude' => $validated['fulfillment_method'] === 'delivery' ? $validated['delivery_longitude'] : null,
                'payment_method' => $validated['payment_method'],
                'customer_notes' => $validated['customer_notes'] ?? null,
            ], $orderItems, null, false);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->cartService->clear();
        session(['recent_order_number' => $order->order_number]);

        return redirect()->route('checkout.success', ['orderNumber' => $order->order_number])
            ->with('success', 'Pesanan Anda berhasil dibuat! Silakan selesaikan pembayaran sesuai instruksi.');
    }

    public function success(string $orderNumber): View
    {
        $order = Order::query()
            ->with(['items', 'statusLogs', 'latestPayment'])
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->firstOrFail();

        if ($order->latestPayment && $order->payment_status !== 'paid' && empty($order->latestPayment->gateway_reference)) {
            $this->qrisGatewayService->createOrAttachQris($order, $order->latestPayment);
            $order->load('latestPayment');
        }

        $waNumber = BusinessSetting::normalizedWhatsapp();
        $waConfirmText = "Halo Admin, saya ingin mengonfirmasi pembayaran pesanan *{$order->order_number}* atas nama *{$order->customer_name}* sebesar Rp ".number_format((float) $order->total_amount, 0, ',', '.').'. Mohon dicek dan diproses ya.';

        return view('storefront.order-success', [
            'order' => $order,
            'waOrderLink' => $waNumber ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode($waConfirmText) : null,
            'qrisConfig' => $this->qrisGatewayService->config(),
        ]);
    }

    public function confirmPayment(Request $request, string $orderNumber): RedirectResponse
    {
        $order = Order::query()
            ->with('latestPayment')
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->firstOrFail();

        if ($order->status === OrderStatus::Dibatalkan->value) {
            return back()->with('error', 'Pesanan ini sudah dibatalkan sehingga konfirmasi pembayaran tidak dapat diproses.');
        }

        if ($order->payment_status === 'paid') {
            return back()->with('success', 'Pembayaran pesanan ini sudah terverifikasi lunas oleh admin.');
        }

        $validated = $request->validate([
            'sender_name' => ['required', 'string', 'min:2', 'max:60'],
            'reference_number' => ['nullable', 'string', 'min:2', 'max:64'],
            'notes' => ['nullable', 'string', 'min:2', 'max:250'],
            'proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'sender_name.required' => 'Nama pengirim atau akun e-wallet wajib diisi.',
            'sender_name.min' => 'Nama pengirim minimal 2 karakter.',
            'sender_name.max' => 'Nama pengirim maksimal 60 karakter.',
            'reference_number.min' => 'Nomor referensi minimal 2 karakter.',
            'reference_number.max' => 'Nomor referensi maksimal 64 karakter.',
            'notes.min' => 'Catatan konfirmasi minimal 2 karakter.',
            'notes.max' => 'Catatan konfirmasi maksimal 250 karakter.',
            'proof.image' => 'Bukti pembayaran harus berupa file gambar.',
            'proof.mimes' => 'Format bukti pembayaran harus JPG, JPEG, PNG, atau WebP.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ]);

        DB::transaction(function () use ($request, $order, $validated): void {
            $payment = $order->latestPayment;
            $proofPath = $payment?->proof_path;

            if ($request->hasFile('proof')) {
                if (! empty($proofPath)) {
                    Storage::disk('public')->delete($proofPath);
                }
                $proofPath = $request->file('proof')->store('payment-proofs', 'public');
            }

            if ($payment === null) {
                $payment = Payment::query()->create([
                    'order_id' => $order->id,
                    'method' => $order->payment_method,
                    'amount' => $order->total_amount,
                    'status' => 'submitted',
                    'sender_name' => $validated['sender_name'] ?? $order->customer_name,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'proof_path' => $proofPath,
                    'confirmed_at' => now(),
                    'notes' => $validated['notes'] ?? 'Konfirmasi pembayaran QRIS dikirim pelanggan',
                ]);
                $this->qrisGatewayService->createOrAttachQris($order, $payment);
            } else {
                $payment->update([
                    'status' => 'submitted',
                    'sender_name' => $validated['sender_name'] ?? $payment->sender_name ?? $order->customer_name,
                    'reference_number' => $validated['reference_number'] ?? $payment->reference_number,
                    'proof_path' => $proofPath,
                    'confirmed_at' => now(),
                    'notes' => $validated['notes'] ?? $payment->notes ?? 'Konfirmasi pembayaran QRIS dikirim pelanggan',
                ]);
            }

            $order->update([
                'payment_status' => 'waiting_verification',
            ]);
        });

        return back()->with('success', 'Konfirmasi pembayaran berhasil dikirim dan tercatat. Admin kami akan memverifikasi pembayaran Anda secara manual.');
    }

    public function qrisWebhook(Request $request): JsonResponse
    {
        $payload = $request->all();
        $signature = $request->header('X-Qris-Signature');

        if (! $this->qrisGatewayService->verifyWebhook($request->getContent(), $payload, $signature)) {
            return response()->json(['message' => 'Tanda tangan webhook QRIS tidak valid.'], 401);
        }

        // Support Midtrans notification format (order_id, transaction_status) and custom gateway format
        $orderNumber = strtoupper(trim((string) ($payload['order_id'] ?? $payload['order_number'] ?? '')));
        $rawStatus = strtolower(trim((string) ($payload['transaction_status'] ?? $payload['status'] ?? '')));
        $fraudStatus = strtolower(trim((string) ($payload['fraud_status'] ?? 'accept')));

        if ($orderNumber === '' || $rawStatus === '') {
            return response()->json(['message' => 'Data notifikasi webhook tidak lengkap.'], 422);
        }

        $order = Order::query()->where('order_number', $orderNumber)->first();
        if ($order === null) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $isPaid = ($rawStatus === 'settlement' || $rawStatus === 'paid' || $rawStatus === 'settled')
            || ($rawStatus === 'capture' && $fraudStatus === 'accept');

        if ($isPaid && $order->status !== OrderStatus::Dibatalkan->value) {
            $order->update(['payment_status' => 'paid']);
            $order->payments()->update([
                'status' => 'verified',
                'reference_number' => $payload['transaction_id'] ?? $payload['reference_number'] ?? null,
                'paid_at' => now(),
            ]);
        } elseif (in_array($rawStatus, ['expire', 'expired', 'cancel', 'deny', 'failed'], true) && $order->payment_status !== 'paid') {
            $order->payments()->update([
                'status' => 'failed',
                'notes' => "Status gateway: {$rawStatus}",
            ]);
        }

        return response()->json(['message' => 'Status QRIS berhasil diperbarui.']);
    }
}
