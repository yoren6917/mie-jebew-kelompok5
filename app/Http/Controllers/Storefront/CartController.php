<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function index(): View
    {
        $items = $this->cartService->items();
        $summary = $this->cartService->summary();

        return view('storefront.cart', [
            'items' => $items,
            'summary' => $summary,
        ]);
    }

    public function add(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::query()
            ->where('id', $validated['product_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $this->cartService->add(
            $product->id,
            (int) ($validated['quantity'] ?? 1),
            (string) ($validated['notes'] ?? '')
        );

        $summary = $this->cartService->summary();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "{$product->name} ditambahkan ke keranjang.",
                'total_quantity' => $summary['total_quantity'],
                'subtotal' => $summary['subtotal'],
            ]);
        }

        return back()->with('success', "{$product->name} berhasil ditambahkan ke keranjang.");
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $this->cartService->updateQuantity($key, (int) $validated['quantity']);

        if (array_key_exists('notes', $validated)) {
            $this->cartService->updateNotes($key, (string) ($validated['notes'] ?? ''));
        }

        return back()->with('success', 'Keranjang berhasil diperbarui.');
    }

    public function remove(string $key): RedirectResponse
    {
        $this->cartService->remove($key);

        return back()->with('success', 'Menu dihapus dari keranjang.');
    }
}
