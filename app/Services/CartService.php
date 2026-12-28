<?php

namespace App\Services;

use App\Enums\OrderChannel;
use App\Models\BusinessSetting;
use App\Models\Product;
use Illuminate\Support\Collection;

class CartService
{
    private const SESSION_KEY = 'mie_jebew_cart';

    /**
     * @return array<string, array{key: string, product_id: int, quantity: int, notes: string}>
     */
    public function raw(): array
    {
        return session(self::SESSION_KEY, []);
    }

    public function add(int $productId, int $quantity = 1, string $notes = ''): void
    {
        $product = Product::query()->find($productId);
        $maxStock = $product && $product->isOrderable() ? max(1, (int) $product->stock_portions) : 99;

        $cleanNotes = trim($notes);
        $key = $this->makeRowKey($productId, $cleanNotes);
        $cart = $this->raw();

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = min(99, $maxStock, $cart[$key]['quantity'] + max(1, $quantity));
        } else {
            $cart[$key] = [
                'key' => $key,
                'product_id' => $productId,
                'quantity' => max(1, min(99, $maxStock, $quantity)),
                'notes' => $cleanNotes,
            ];
        }

        session([self::SESSION_KEY => $cart]);
    }

    public function updateQuantity(string $key, int $quantity): void
    {
        $cart = $this->raw();
        if (! isset($cart[$key])) {
            return;
        }

        if ($quantity <= 0) {
            unset($cart[$key]);
        } else {
            $product = Product::query()->find($cart[$key]['product_id']);
            $maxStock = $product && $product->isOrderable() ? max(1, (int) $product->stock_portions) : 99;
            $cart[$key]['quantity'] = min(99, $maxStock, $quantity);
        }

        session([self::SESSION_KEY => $cart]);
    }

    public function updateNotes(string $key, string $notes): void
    {
        $cart = $this->raw();
        if (! isset($cart[$key])) {
            return;
        }

        $cart[$key]['notes'] = trim($notes);
        session([self::SESSION_KEY => $cart]);
    }

    public function remove(string $key): void
    {
        $cart = $this->raw();
        unset($cart[$key]);
        session([self::SESSION_KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Hydrate cart items from database prices & stock to prevent tampering.
     *
     * @return Collection<int, array{
     *     key: string,
     *     product: Product,
     *     product_id: int,
     *     name: string,
     *     unit_price: float,
     *     quantity: int,
     *     stock_portions: int,
     *     line_total: float,
     *     notes: string,
     *     image_url: string
     * }>
     */
    public function items(): Collection
    {
        $raw = $this->raw();
        if (empty($raw)) {
            return collect();
        }

        $productIds = collect($raw)->pluck('product_id')->unique()->values();
        $products = Product::query()
            ->with('platformPrices')
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->where('is_discontinued', false)
            ->where('stock_portions', '>', 0)
            ->get()
            ->keyBy('id');

        $hydrated = collect();
        $cleaned = [];
        $changed = false;

        foreach ($raw as $key => $row) {
            $product = $products->get($row['product_id']);
            if ($product === null) {
                $changed = true;

                continue;
            }

            $maxStock = max(1, (int) $product->stock_portions);
            $qty = max(1, min(99, $maxStock, (int) $row['quantity']));
            if ($qty !== (int) $row['quantity']) {
                $changed = true;
            }

            $unitPrice = $product->getPriceForChannel(OrderChannel::Website);
            $lineTotal = round($unitPrice * $qty, 2);

            $cleaned[$key] = [
                'key' => $key,
                'product_id' => $product->id,
                'quantity' => $qty,
                'notes' => (string) ($row['notes'] ?? ''),
            ];

            $hydrated->push([
                'key' => $key,
                'product' => $product,
                'product_id' => $product->id,
                'name' => $product->name,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'stock_portions' => $maxStock,
                'line_total' => $lineTotal,
                'notes' => (string) ($row['notes'] ?? ''),
                'image_url' => $product->image_url,
            ]);
        }

        if ($changed || count($cleaned) !== count($raw)) {
            session([self::SESSION_KEY => $cleaned]);
        }

        return $hydrated;
    }

    /**
     * @return array{subtotal: float, delivery_fee: float, distance_km: ?float, total: float, total_quantity: int}
     */
    public function summary(string $fulfillmentMethod = 'delivery', ?float $destLat = null, ?float $destLng = null): array
    {
        $items = $this->items();
        $subtotal = (float) $items->sum('line_total');
        $deliveryFee = 0.0;
        $distanceKm = null;

        if ($items->isNotEmpty() && $fulfillmentMethod === 'delivery' && $destLat !== null && $destLng !== null) {
            $calc = app(DeliveryDistanceService::class)->calculateForCoordinates($destLat, $destLng);
            $deliveryFee = $calc['delivery_fee'];
            $distanceKm = $calc['distance_km'];
        }

        return [
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'distance_km' => $distanceKm,
            'total' => $subtotal + $deliveryFee,
            'total_quantity' => (int) $items->sum('quantity'),
        ];
    }

    public function buildWhatsappMessage(string $fulfillmentMethod = 'delivery'): string
    {
        $items = $this->items();
        $summary = $this->summary($fulfillmentMethod);
        $businessName = BusinessSetting::getValue('business_name', 'Mie Jebew Aulia Subkot');

        if ($items->isEmpty()) {
            return "Halo Admin {$businessName}, saya ingin bertanya dan memesan menu.";
        }

        $lines = ["Halo Admin {$businessName}, saya ingin memesan:"];
        foreach ($items as $idx => $item) {
            $num = $idx + 1;
            $priceFmt = number_format($item['line_total'], 0, ',', '.');
            $line = "{$num}. {$item['name']} x{$item['quantity']} (Rp {$priceFmt})";
            if (! empty($item['notes'])) {
                $line .= " - Catatan: {$item['notes']}";
            }
            $lines[] = $line;
        }

        $lines[] = '';
        $lines[] = 'Subtotal: Rp '.number_format($summary['subtotal'], 0, ',', '.');
        if ($summary['delivery_fee'] > 0) {
            $lines[] = 'Ongkir: Rp '.number_format($summary['delivery_fee'], 0, ',', '.');
        }
        $lines[] = 'Total: Rp '.number_format($summary['total'], 0, ',', '.');

        return implode("\n", $lines);
    }

    private function makeRowKey(int $productId, string $notes): string
    {
        return sha1($productId.'|'.mb_strtolower($notes));
    }
}
