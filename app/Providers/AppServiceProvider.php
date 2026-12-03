<?php

namespace App\Providers;

use App\Enums\OrderStatus;
use App\Models\BusinessSetting;
use App\Models\Order;
use App\Services\CartService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        View::composer(['layouts.storefront', 'layouts.admin', 'auth.login', 'storefront.*'], function ($view): void {
            $settings = [];
            if (Schema::hasTable('business_settings')) {
                $settings = BusinessSetting::allCached();
            }

            $cartService = app(CartService::class);
            $cartSummary = [
                'subtotal' => 0,
                'delivery_fee' => 0,
                'total' => 0,
                'total_quantity' => 0,
            ];
            if (Schema::hasTable('products')) {
                $cartSummary = $cartService->summary();
            }

            $waNumber = BusinessSetting::normalizedWhatsapp($settings['whatsapp_number'] ?? null);
            $waMessage = Schema::hasTable('products')
                ? $cartService->buildWhatsappMessage()
                : 'Halo Admin Mie Jebew Aulia Subkot, saya ingin memesan.';

            $view->with('siteSettings', $settings);
            $view->with('cartSummary', $cartSummary);
            $view->with('waNumber', $waNumber);
            $view->with('waCartLink', $waNumber ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode($waMessage) : null);
            $view->with('waChatLink', $waNumber ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode('Halo Admin '.($settings['business_name'] ?? 'Mie Jebew Aulia Subkot').', saya ingin bertanya mengenai menu.') : null);

            if (Auth::check() && Schema::hasTable('orders')) {
                $view->with('newOrdersBadgeCount', Order::query()->where('status', OrderStatus::BaruMasuk->value)->count());
            } else {
                $view->with('newOrdersBadgeCount', 0);
            }
        });
    }
}
