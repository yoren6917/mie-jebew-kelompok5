<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderChannel;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPlatformPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $categoryId = $request->integer('category_id');

        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $query = Product::query()->with(['category', 'platformPrices']);

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        $products = $query->orderBy('sort_order')->orderBy('name')->paginate(12)->withQueryString();

        return view('admin.menu.index', [
            'products' => $products,
            'categories' => $categories,
            'channels' => OrderChannel::priceableChannels(),
            'search' => $search,
            'categoryId' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('admin.menu.form', [
            'product' => new Product(['is_active' => true, 'is_discontinued' => false, 'stock_portions' => 50, 'sort_order' => 0]),
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'channels' => OrderChannel::priceableChannels(),
            'platformPrices' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $validated): void {
            $imagePath = null;
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('menu', 'public');
            }

            $isDiscontinued = $request->boolean('is_discontinued');
            $product = Product::query()->create([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'slug' => $this->uniqueSlug($validated['name']),
                'description' => $validated['description'],
                'base_price' => $validated['base_price'],
                'stock_portions' => (int) $validated['stock_portions'],
                'image_path' => $imagePath,
                'spice_level' => $validated['spice_level'] ?? null,
                'is_featured' => $request->boolean('is_featured'),
                'is_active' => $request->boolean('is_active'),
                'is_discontinued' => $isDiscontinued,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ]);

            $this->syncPlatformPrices($product, $request->input('platform_prices', []), (float) $validated['base_price']);
        });

        return redirect()->route('admin.menu.index')->with('success', 'Menu baru berhasil ditambahkan.');
    }

    public function edit(Product $menu): View
    {
        $menu->load('platformPrices');

        return view('admin.menu.form', [
            'product' => $menu,
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'channels' => OrderChannel::priceableChannels(),
            'platformPrices' => $menu->platformPrices->pluck('price', 'channel')->toArray(),
        ]);
    }

    public function update(Request $request, Product $menu): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $menu, $validated): void {
            $imagePath = $menu->image_path;
            if ($request->hasFile('image')) {
                if ($menu->image_path && ! Str::startsWith($menu->image_path, 'images/')) {
                    Storage::disk('public')->delete($menu->image_path);
                }
                $imagePath = $request->file('image')->store('menu', 'public');
            }

            $menu->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'description' => $validated['description'],
                'base_price' => $validated['base_price'],
                'stock_portions' => (int) $validated['stock_portions'],
                'image_path' => $imagePath,
                'spice_level' => $validated['spice_level'] ?? null,
                'is_featured' => $request->boolean('is_featured'),
                'is_active' => $request->boolean('is_active'),
                'is_discontinued' => $request->boolean('is_discontinued'),
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ]);

            $this->syncPlatformPrices($menu, $request->input('platform_prices', []), (float) $validated['base_price']);
        });

        return redirect()->route('admin.menu.index')->with('success', "Menu {$menu->name} berhasil diperbarui.");
    }

    public function destroy(Product $menu): RedirectResponse
    {
        $menu->delete();

        return redirect()->route('admin.menu.index')->with('success', "Menu {$menu->name} berhasil dihapus.");
    }

    public function toggleStatus(Product $menu): RedirectResponse
    {
        $menu->update(['is_active' => ! $menu->is_active]);

        return back()->with('success', "Status menu {$menu->name} diperbarui.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'description' => ['nullable', 'string', 'min:2', 'max:250'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.min' => 'Nama kategori minimal 2 karakter.',
            'name.max' => 'Nama kategori maksimal 50 karakter.',
            'description.min' => 'Deskripsi kategori minimal 2 karakter.',
            'description.max' => 'Deskripsi kategori maksimal 250 karakter.',
            'sort_order.integer' => 'Urutan kategori harus berupa angka bulat.',
            'sort_order.min' => 'Urutan kategori tidak boleh kurang dari 0.',
        ]);

        Category::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('success', "Kategori {$validated['name']} berhasil ditambahkan.");
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih memiliki menu. Hapus atau pindahkan menu di kategori ini terlebih dahulu.');
        }

        $categoryName = $category->name;
        $category->delete();

        return back()->with('success', "Kategori {$categoryName} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'description' => ['required', 'string', 'min:10', 'max:1200'],
            'base_price' => ['required', 'numeric', 'min:500', 'max:10000000'],
            'stock_portions' => ['required', 'integer', 'min:0', 'max:100000'],
            'spice_level' => ['nullable', 'string', 'min:2', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'platform_prices' => ['nullable', 'array'],
            'platform_prices.*' => ['nullable', 'numeric', 'min:0'],
        ], [
            'category_id.required' => 'Pilih kategori makanan terlebih dahulu.',
            'category_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'name.required' => 'Nama menu wajib diisi.',
            'name.min' => 'Nama menu minimal 2 karakter.',
            'name.max' => 'Nama menu maksimal 80 karakter.',
            'description.required' => 'Deskripsi menu wajib diisi.',
            'description.min' => 'Deskripsi menu minimal 10 karakter agar jelas untuk pelanggan.',
            'description.max' => 'Deskripsi menu maksimal 1200 karakter.',
            'base_price.required' => 'Harga dasar menu wajib diisi.',
            'base_price.numeric' => 'Harga menu harus berupa angka.',
            'base_price.min' => 'Harga menu minimal Rp 500.',
            'stock_portions.required' => 'Stok perkiraan porsi wajib diisi.',
            'stock_portions.integer' => 'Stok porsi harus berupa angka bulat.',
            'stock_portions.min' => 'Stok porsi tidak boleh kurang dari 0.',
            'spice_level.min' => 'Keterangan level pedas minimal 2 karakter.',
            'spice_level.max' => 'Keterangan level pedas maksimal 40 karakter.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka.',
            'sort_order.min' => 'Urutan tampil minimal 0.',
            'image.image' => 'Foto menu harus berupa file gambar.',
            'image.mimes' => 'Format foto menu harus JPG, JPEG, PNG, atau WebP.',
            'image.max' => 'Ukuran foto menu maksimal 2 MB.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $prices
     */
    private function syncPlatformPrices(Product $product, array $prices, float $basePrice): void
    {
        foreach (OrderChannel::priceableChannels() as $channel) {
            $raw = $prices[$channel->value] ?? null;
            $price = (is_numeric($raw) && (float) $raw > 0) ? (float) $raw : $basePrice;

            ProductPlatformPrice::query()->updateOrCreate(
                ['product_id' => $product->id, 'channel' => $channel->value],
                ['price' => $price, 'is_available' => true]
            );
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
