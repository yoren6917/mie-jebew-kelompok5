<?php

namespace App\Services;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly DeliveryDistanceService $deliveryDistanceService,
        private readonly QrisGatewayService $qrisGatewayService,
    ) {}

    /**
     * Create an order transactionally with stock deduction, distance delivery fee, and QRIS container.
     *
     * @param  array{
     *     channel: string,
     *     customer_name: string,
     *     customer_whatsapp: string,
     *     delivery_address?: ?string,
     *     delivery_latitude?: float|string|null,
     *     delivery_longitude?: float|string|null,
     *     fulfillment_method?: string,
     *     payment_method: string,
     *     payment_status?: string,
     *     delivery_fee?: float|int|null,
     *     additional_fee?: float|int|null,
     *     discount_amount?: float|int|null,
     *     customer_notes?: ?string,
     *     external_reference?: ?string,
     *     reference_number?: ?string,
     * }  $payload
     * @param  array<int, array{product_id: int, quantity: int, notes?: ?string, unit_price?: float|int|null}>  $itemsInput
     */
    public function createOrder(
        array $payload,
        array $itemsInput,
        ?User $staff = null,
        bool $allowPriceOverride = false
    ): Order {
        if (empty($itemsInput)) {
            throw new InvalidArgumentException('Pilih minimal satu menu sebelum membuat pesanan.');
        }

        return DB::transaction(function () use ($payload, $itemsInput, $staff, $allowPriceOverride): Order {
            $channel = OrderChannel::from($payload['channel']);
            $fulfillment = $payload['fulfillment_method'] ?? 'delivery';

            $productIds = collect($itemsInput)->pluck('product_id')->unique()->values();
            $products = Product::query()
                ->with('platformPrices')
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Aggregate requested quantities per product so duplicate rows cannot exceed stock.
            $requestedQtyPerProduct = [];
            foreach ($itemsInput as $row) {
                $pid = (int) $row['product_id'];
                $requestedQtyPerProduct[$pid] = ($requestedQtyPerProduct[$pid] ?? 0) + max(1, (int) $row['quantity']);
            }

            foreach ($requestedQtyPerProduct as $pid => $totalQty) {
                $product = $products->get($pid);
                if ($product === null) {
                    throw new InvalidArgumentException('Menu yang dipilih sudah tidak tersedia.');
                }

                if ($product->is_discontinued || ! $product->is_active) {
                    throw new InvalidArgumentException("Menu {$product->name} sudah tidak lagi dijual.");
                }

                if ((int) $product->stock_portions <= 0) {
                    throw new InvalidArgumentException("Stok menu {$product->name} sedang habis.");
                }

                if ($totalQty > (int) $product->stock_portions) {
                    throw new InvalidArgumentException("Stok {$product->name} tersisa {$product->stock_portions} porsi, tidak mencukupi untuk {$totalQty} porsi.");
                }
            }

            $subtotal = 0.0;
            $preparedItems = [];

            foreach ($itemsInput as $row) {
                $product = $products->get((int) $row['product_id']);
                $qty = max(1, (int) $row['quantity']);
                $serverPrice = $product->getPriceForChannel($channel);

                $unitPrice = ($allowPriceOverride && isset($row['unit_price']) && is_numeric($row['unit_price']) && (float) $row['unit_price'] >= 0)
                    ? round((float) $row['unit_price'], 2)
                    : $serverPrice;

                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'notes' => isset($row['notes']) ? trim((string) $row['notes']) : null,
                ];
            }

            foreach ($requestedQtyPerProduct as $pid => $totalQty) {
                $products->get($pid)?->decrement('stock_portions', $totalQty);
            }

            $destLat = isset($payload['delivery_latitude']) && is_numeric($payload['delivery_latitude'])
                ? (float) $payload['delivery_latitude']
                : null;
            $destLng = isset($payload['delivery_longitude']) && is_numeric($payload['delivery_longitude'])
                ? (float) $payload['delivery_longitude']
                : null;
            $distanceKm = null;

            if ($fulfillment === 'delivery' && $destLat !== null && $destLng !== null) {
                $calc = $this->deliveryDistanceService->calculateForCoordinates($destLat, $destLng);
                if (! $calc['within_radius'] && $staff === null) {
                    throw new InvalidArgumentException("Lokasi pengiriman berjarak {$calc['distance_km']} km dan melebihi batas jarak maksimal {$calc['max_radius_km']} km dari outlet.");
                }
                $distanceKm = $calc['distance_km'];
                $computedDeliveryFee = $calc['delivery_fee'];
            } else {
                $computedDeliveryFee = 0.0;
            }

            if ($staff === null) {
                $deliveryFee = $fulfillment === 'delivery' ? $computedDeliveryFee : 0.0;
                $additionalFee = 0.0;
                $discountAmount = 0.0;
            } else {
                $manualFee = $payload['delivery_fee'] ?? null;
                $deliveryFee = $fulfillment === 'delivery'
                    ? ($manualFee !== null && $manualFee !== '' && (float) $manualFee > 0 ? max(0.0, (float) $manualFee) : $computedDeliveryFee)
                    : 0.0;
                $additionalFee = max(0, (float) ($payload['additional_fee'] ?? 0));
                $discountAmount = max(0, (float) ($payload['discount_amount'] ?? 0));
            }

            $totalAmount = max(0, round($subtotal + $deliveryFee + $additionalFee - $discountAmount, 2));

            $platformSetting = PlatformSetting::forChannel($channel->value);
            $commissionRate = (float) ($platformSetting?->commission_percentage ?? 0);
            $fixedFee = (float) ($platformSetting?->fixed_fee ?? 0);
            $commissionAmount = $commissionRate > 0 || $fixedFee > 0
                ? round(($subtotal * ($commissionRate / 100)) + $fixedFee, 2)
                : 0.0;

            $netRevenue = max(0, round($totalAmount - $commissionAmount, 2));

            $whatsapp = trim((string) $payload['customer_whatsapp']);
            $customer = Customer::query()->where('whatsapp', $whatsapp)->first();

            if ($customer === null) {
                $customer = Customer::query()->create([
                    'name' => trim((string) $payload['customer_name']),
                    'whatsapp' => $whatsapp,
                    'address' => $payload['delivery_address'] ?? null,
                    'total_orders' => 1,
                    'total_spent' => $totalAmount,
                ]);
            } else {
                $customer->update([
                    'name' => trim((string) $payload['customer_name']),
                    'address' => ! empty($payload['delivery_address']) ? $payload['delivery_address'] : $customer->address,
                    'total_orders' => $customer->total_orders + 1,
                    'total_spent' => (float) $customer->total_spent + $totalAmount,
                ]);
            }

            $paymentStatus = $payload['payment_status'] ?? ($staff !== null && in_array($payload['payment_method'], ['tunai', 'platform'], true) ? 'paid' : 'pending');

            $order = Order::query()->create([
                'order_number' => Order::generateOrderNumber(),
                'customer_id' => $customer->id,
                'user_id' => $staff?->id,
                'channel' => $channel->value,
                'customer_name' => trim((string) $payload['customer_name']),
                'customer_whatsapp' => $whatsapp,
                'delivery_address' => $fulfillment === 'delivery' ? ($payload['delivery_address'] ?? null) : null,
                'delivery_latitude' => $fulfillment === 'delivery' ? $destLat : null,
                'delivery_longitude' => $fulfillment === 'delivery' ? $destLng : null,
                'delivery_distance_km' => $fulfillment === 'delivery' ? $distanceKm : null,
                'fulfillment_method' => $fulfillment,
                'status' => OrderStatus::BaruMasuk->value,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'additional_fee' => $additionalFee,
                'discount_amount' => $discountAmount,
                'commission_rate' => $commissionRate,
                'commission_amount' => $commissionAmount,
                'total_amount' => $totalAmount,
                'net_revenue' => $netRevenue,
                'payment_method' => $payload['payment_method'],
                'payment_status' => $paymentStatus,
                'customer_notes' => $payload['customer_notes'] ?? null,
                'external_reference' => $payload['external_reference'] ?? null,
                'ordered_at' => now(),
            ]);

            foreach ($preparedItems as $item) {
                $order->items()->create($item);
            }

            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'method' => $payload['payment_method'],
                'amount' => $totalAmount,
                'status' => $paymentStatus === 'paid' ? 'verified' : 'pending',
                'reference_number' => $payload['reference_number'] ?? ($payload['external_reference'] ?? null),
                'paid_at' => $paymentStatus === 'paid' ? now() : null,
                'recorded_by' => $staff?->id,
            ]);

            // Attach QRIS gateway container whenever order is created as unpaid or QRIS/Transfer
            if ($paymentStatus !== 'paid') {
                $this->qrisGatewayService->createOrAttachQris($order, $payment);
            }

            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'user_id' => $staff?->id,
                'from_status' => null,
                'to_status' => OrderStatus::BaruMasuk->value,
                'notes' => $staff !== null ? "Pesanan dicatat via POS ({$channel->label()})" : 'Pesanan dibuat pelanggan melalui Website',
            ]);

            return $order->load(['items', 'payments', 'statusLogs']);
        });
    }

    public function updateStatus(Order $order, OrderStatus $newStatus, ?User $actor = null, ?string $notes = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $actor, $notes): Order {
            $previous = $order->status;

            $timestamps = [];
            if ($newStatus === OrderStatus::SedangDisiapkan && $order->prepared_at === null) {
                $timestamps['prepared_at'] = now();
            }
            if ($newStatus === OrderStatus::SiapDiambilDriver && $order->packed_at === null) {
                $timestamps['packed_at'] = now();
            }
            if ($newStatus === OrderStatus::DalamPengiriman && $order->dispatched_at === null) {
                $timestamps['dispatched_at'] = now();
            }
            if ($newStatus === OrderStatus::Selesai && $order->completed_at === null) {
                $timestamps['completed_at'] = now();
            }

            $order->update(array_merge([
                'status' => $newStatus->value,
            ], $timestamps));

            if ($newStatus === OrderStatus::Selesai && in_array($order->payment_status, ['pending', 'waiting_verification'], true)) {
                $order->update(['payment_status' => 'paid']);
                $order->payments()->whereIn('status', ['pending', 'submitted'])->update([
                    'status' => 'verified',
                    'paid_at' => now(),
                    'recorded_by' => $actor?->id,
                ]);
            }

            if ($newStatus === OrderStatus::Dibatalkan && $previous !== OrderStatus::Dibatalkan->value) {
                if ($order->payment_status === 'paid') {
                    $order->update(['payment_status' => 'refunded']);
                }

                $order->loadMissing('items');
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::query()
                            ->where('id', $item->product_id)
                            ->increment('stock_portions', (int) $item->quantity);
                    }
                }
            }

            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'user_id' => $actor?->id,
                'from_status' => $previous,
                'to_status' => $newStatus->value,
                'notes' => $notes ?: "Status diubah ke {$newStatus->label()}",
            ]);

            return $order->fresh(['items', 'payments', 'statusLogs.user']);
        });
    }
}
