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
            'notes' => ['nullable', 'string', 'min:2', 'max:150'],
        ], [
            'product_id.required' => 'Pilih menu terlebih dahulu.',
            'product_id.exists' => 'Menu yang dipilih tidak ditemukan.',
            'quantity.integer' => 'Jumlah pesanan harus berupa angka bulat.',
            'quantity.min' => 'Jumlah pesanan minimal 1 porsi.',
            'quantity.max' => 'Jumlah pesanan maksimal 99 porsi per item.',
            'notes.min' => 'Catatan minimal 2 karakter.',
            'notes.max' => 'Catatan maksimal 150 karakter.',
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);
        $qty = (int) ($validated['quantity'] ?? 1);

        if ($product->is_discontinued || ! $product->is_active) {
            $message = "Menu {$product->name} sudah tidak lagi dijual.";

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        if ((int) $product->stock_portions <= 0) {
            $message = "Maaf, stok menu {$product->name} sedang habis.";

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        if ($qty > (int) $product->stock_portions) {
            $message = "Stok {$product->name} hanya tersisa {$product->stock_portions} porsi.";

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        $this->cartService->add(
            $product->id,
            $qty,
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
            'notes' => ['nullable', 'string', 'min:2', 'max:150'],
        ], [
            'quantity.required' => 'Jumlah porsi wajib diisi.',
            'quantity.integer' => 'Jumlah porsi harus berupa angka.',
            'quantity.min' => 'Jumlah porsi tidak boleh kurang dari 0.',
            'quantity.max' => 'Jumlah porsi maksimal 99.',
            'notes.min' => 'Catatan menu minimal 2 karakter.',
            'notes.max' => 'Catatan menu maksimal 150 karakter.',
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
