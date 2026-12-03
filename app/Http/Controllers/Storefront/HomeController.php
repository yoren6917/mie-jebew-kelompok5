<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderChannel;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featuredProducts = Product::query()
            ->with(['category', 'platformPrices'])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        if ($featuredProducts->isEmpty()) {
            $featuredProducts = Product::query()
                ->with(['category', 'platformPrices'])
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->limit(6)
                ->get();
        }

        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $externalPlatforms = PlatformSetting::query()
            ->whereIn('channel', [
                OrderChannel::GoFood->value,
                OrderChannel::GrabFood->value,
                OrderChannel::ShopeeFood->value,
            ])
            ->get()
            ->keyBy('channel');

        return view('storefront.home', [
            'featuredProducts' => $featuredProducts,
            'categories' => $categories,
            'externalPlatforms' => $externalPlatforms,
        ]);
    }
}
