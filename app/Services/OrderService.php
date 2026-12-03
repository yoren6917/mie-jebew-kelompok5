<?php

namespace App\Services;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    /**
     * Create an order transactionally with server-side price & commission computation.
     *
     * @param  array{
     *     channel: string,
     *     customer_name: string,
     *     customer_whatsapp: string,
     *     delivery_address?: ?string,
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
            throw new InvalidArgumentException('Minimal satu menu harus dipilih.');
        }

        return DB::transaction(function () use ($payload, $itemsInput, $staff, $allowPriceOverride): Order {
            $channel = OrderChannel::from($payload['channel']);
            $fulfillment = $payload['fulfillment_method'] ?? 'delivery';

            $productIds = collect($itemsInput)->pluck('product_id')->unique()->values();
            $products = Product::query()
                ->with('platformPrices')
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            $subtotal = 0.0;
            $preparedItems = [];

            foreach ($itemsInput as $row) {
                $product = $products->get((int) $row['product_id']);
                if ($product === null) {
                    throw new InvalidArgumentException('Salah satu produk tidak ditemukan.');
                }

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

            if ($staff === null) {
                $configuredDelivery = (float) (BusinessSetting::getValue('delivery_fee', '0') ?? 0);
                $deliveryFee = $fulfillment === 'delivery' ? max(0, $configuredDelivery) : 0.0;
                $additionalFee = 0.0;
                $discountAmount = 0.0;
            } else {
                $deliveryFee = max(0, (float) ($payload['delivery_fee'] ?? 0));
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
                'delivery_address' => $payload['delivery_address'] ?? null,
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

            Payment::query()->create([
                'order_id' => $order->id,
                'method' => $payload['payment_method'],
                'amount' => $totalAmount,
                'status' => $paymentStatus === 'paid' ? 'verified' : 'pending',
                'reference_number' => $payload['reference_number'] ?? ($payload['external_reference'] ?? null),
                'paid_at' => $paymentStatus === 'paid' ? now() : null,
                'recorded_by' => $staff?->id,
            ]);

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
            if ($newStatus === OrderStatus::SiapDipacking && $order->packed_at === null) {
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

            if ($newStatus === OrderStatus::Selesai && $order->payment_status === 'pending') {
                $order->update(['payment_status' => 'paid']);
                $order->payments()->where('status', 'pending')->update([
                    'status' => 'verified',
                    'paid_at' => now(),
                    'recorded_by' => $actor?->id,
                ]);
            }

            if ($newStatus === OrderStatus::Dibatalkan && $order->payment_status === 'paid') {
                $order->update(['payment_status' => 'refunded']);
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
