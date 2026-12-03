<?php

namespace Tests\Feature;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MieJebewSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_storefront_pages_render_and_catalog_search_works(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Mie Jebew Aulia Subkot')
            ->assertSee('Mie Jebew Original');

        $this->get(route('catalog.index', ['q' => 'Keju']))
            ->assertOk()
            ->assertSee('Mie Jebew Lava Keju')
            ->assertDontSee('Es Teh Lemon Segar');

        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();
        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_customer_cart_and_checkout_use_server_prices_and_create_order(): void
    {
        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();
        $expectedPrice = $product->getPriceForChannel(OrderChannel::Website);

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'notes' => 'Pedas level 3',
        ])->assertRedirect();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Mie Jebew Original')
            ->assertSee('Pedas level 3');

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Budi Santoso',
            'customer_whatsapp' => '081234567890',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'transfer',
            'customer_notes' => 'Mohon dipisah chili oil',
        ]);

        $order = Order::query()->where('customer_name', 'Budi Santoso')->firstOrFail();
        $response->assertRedirect(route('checkout.success', ['orderNumber' => $order->order_number]));

        $this->assertEquals($expectedPrice * 2, (float) $order->subtotal);
        $this->assertEquals($expectedPrice * 2, (float) $order->total_amount);
        $this->assertEquals(0.0, (float) $order->commission_amount);
        $this->assertEquals(OrderStatus::BaruMasuk->value, $order->status);
    }

    public function test_role_based_access_control_enforces_permissions(): void
    {
        $owner = User::query()->where('email', 'owner@miejebew.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();
        $kitchen = User::query()->where('email', 'dapur@miejebew.local')->firstOrFail();
        $packing = User::query()->where('email', 'packing@miejebew.local')->firstOrFail();
        $courier = User::query()->where('email', 'kurir@miejebew.local')->firstOrFail();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->actingAs($kitchen)->get(route('admin.kds.index'))->assertOk();
        $this->actingAs($kitchen)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($kitchen)->get(route('admin.settings.index'))->assertForbidden();

        $this->actingAs($packing)->get(route('admin.packing.index'))->assertOk();
        $this->actingAs($packing)->get(route('admin.pos.index'))->assertForbidden();

        $this->actingAs($courier)->get(route('admin.courier.index'))->assertOk();
        $this->actingAs($courier)->get(route('admin.finance.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();

        $this->actingAs($owner)->get(route('admin.settings.index'))->assertOk();
        $this->actingAs($owner)->get(route('admin.users.index'))->assertOk();
    }

    public function test_pos_gofood_commission_and_operational_pipeline_end_to_end(): void
    {
        $owner = User::query()->where('email', 'owner@miejebew.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();
        $kitchen = User::query()->where('email', 'dapur@miejebew.local')->firstOrFail();
        $packing = User::query()->where('email', 'packing@miejebew.local')->firstOrFail();
        $courier = User::query()->where('email', 'kurir@miejebew.local')->firstOrFail();
        $product = Product::query()->where('slug', 'mie-jebew-komplit-spesial')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.pos.store'), [
            'channel' => OrderChannel::GoFood->value,
            'customer_name' => 'Driver Gojek #12',
            'customer_whatsapp' => '081999888777',
            'fulfillment_method' => 'delivery',
            'delivery_address' => 'Jl. Subkot Raya No. 10',
            'payment_method' => 'platform',
            'payment_status' => 'paid',
            'delivery_fee' => 0,
            'additional_fee' => 0,
            'discount_amount' => 0,
            'external_reference' => 'GF-9911',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 30000,
                    'notes' => 'Level 2',
                ],
            ],
        ])->assertRedirect();

        $order = Order::query()->where('external_reference', 'GF-9911')->firstOrFail();
        // Subtotal = 60.000, 20% GoFood commission = 12.000, Net = 48.000
        $this->assertEquals(60000.0, (float) $order->total_amount);
        $this->assertEquals(12000.0, (float) $order->commission_amount);
        $this->assertEquals(48000.0, (float) $order->net_revenue);

        // Kitchen prepares -> Siap Dipacking
        $this->actingAs($kitchen)->patch(route('admin.kds.status', $order), [
            'status' => OrderStatus::SedangDisiapkan->value,
        ])->assertRedirect();

        $this->actingAs($kitchen)->patch(route('admin.kds.status', $order), [
            'status' => OrderStatus::SiapDipacking->value,
        ])->assertRedirect();

        // Packing -> Siap Diambil Driver
        $this->actingAs($packing)->patch(route('admin.packing.ready', $order))->assertRedirect();

        // Courier -> Dalam Pengiriman -> Selesai
        $this->actingAs($courier)->patch(route('admin.courier.status', $order), [
            'status' => OrderStatus::DalamPengiriman->value,
        ])->assertRedirect();

        $this->actingAs($courier)->patch(route('admin.courier.status', $order), [
            'status' => OrderStatus::Selesai->value,
        ])->assertRedirect();

        $order->refresh();
        $this->assertEquals(OrderStatus::Selesai->value, $order->status);
        $this->assertNotNull($order->completed_at);

        // Finance, Reports, Excel & PDF exports
        $this->actingAs($admin)->post(route('admin.finance.expenses.store'), [
            'title' => 'Beli Cabai Rawit',
            'category' => 'bahan_baku',
            'amount' => 15000,
            'expense_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('admin.finance.index', ['period' => 'today']))
            ->assertOk()
            ->assertSee('48.000')
            ->assertSee('33.000');

        $this->actingAs($admin)->get(route('admin.reports.index', ['period' => 'today']))->assertOk();
        $this->actingAs($admin)->get(route('admin.reports.excel', ['period' => 'today']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');

        $this->actingAs($admin)->get(route('admin.reports.pdf', ['period' => 'today']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Print receipt & shipping label
        $this->actingAs($admin)->get(route('admin.orders.print-receipt', $order))->assertOk()->assertSee($order->order_number);
        $this->actingAs($packing)->get(route('admin.orders.print-label', $order))->assertOk()->assertSee($order->order_number);

        // Owner updates Website Settings
        $this->actingAs($owner)->put(route('admin.settings.update'), [
            'business_name' => 'Mie Jebew Aulia Subkot',
            'tagline' => 'Pedasnya Juara',
            'about_text' => 'Tentang kami diperbarui',
            'whatsapp_number' => '081234567899',
            'address' => 'Jl. Raya Subkot No. 88',
            'operating_hours' => '10.00 - 22.00 WIB',
            'delivery_fee' => 8000,
            'bank_info' => 'BCA 1234567890',
        ])->assertRedirect();

        $this->get(route('home'))->assertOk()->assertSee('Jl. Raya Subkot No. 88');
    }

    public function test_admin_can_manage_menu_and_platform_prices(): void
    {
        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();
        $categoryId = \App\Models\Category::query()->firstOrFail()->id;

        $this->actingAs($admin)->post(route('admin.menu.store'), [
            'category_id' => $categoryId,
            'name' => 'Mie Jebew Bakso Mercon',
            'description' => 'Mie jebew pedas dengan bakso mercon isi cabai rawit.',
            'base_price' => 22000,
            'spice_level' => 'Super Pedas',
            'is_active' => '1',
            'is_featured' => '1',
            'platform_prices' => [
                'website' => 22000,
                'gofood' => 28000,
                'grabfood' => 28000,
                'shopeefood' => 27500,
                'direct' => 22000,
            ],
        ])->assertRedirect(route('admin.menu.index'));

        $product = Product::query()->where('name', 'Mie Jebew Bakso Mercon')->firstOrFail();
        $this->assertEquals(28000.0, $product->getPriceForChannel(OrderChannel::GoFood));
        $this->assertEquals(22000.0, $product->getPriceForChannel(OrderChannel::Website));

        $this->actingAs($admin)->delete(route('admin.menu.destroy', $product))->assertRedirect();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_guest_customer_can_track_order_by_order_number_without_login(): void
    {
        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'notes' => 'Level 2',
        ])->assertRedirect();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Siti Aminah',
            'customer_whatsapp' => '081298765432',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'tunai',
        ])->assertRedirect();

        $order = Order::query()->where('customer_name', 'Siti Aminah')->firstOrFail();

        $this->get(route('orders.track'))
            ->assertOk()
            ->assertSee('Tinjauan & Lacak Pesanan', false);

        $this->get(route('orders.track', ['order_number' => strtolower($order->order_number)]))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Siti Aminah')
            ->assertSee('Mie Jebew Original')
            ->assertSee(OrderStatus::BaruMasuk->label())
            ->assertSee('Download Nota (PDF)');

        $this->get(route('orders.receipt.download', ['orderNumber' => strtolower($order->order_number)]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('orders.track', ['order_number' => 'MJB-000000-9999']))
            ->assertOk()
            ->assertSee('Pesanan Tidak Ditemukan');
    }

    public function test_admin_can_add_and_delete_food_categories_and_login_has_password_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('toggle-password-btn', false)
            ->assertSee('Tampilkan kata sandi', false);

        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Topping Ekstra',
            'description' => 'Pilihan topping tambahan untuk mie jebew.',
            'sort_order' => 10,
        ])->assertRedirect();

        $newCategory = \App\Models\Category::query()->where('name', 'Topping Ekstra')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.menu.index'))
            ->assertOk()
            ->assertSee('Topping Ekstra')
            ->assertSee('Hapus Kategori');

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $newCategory))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $newCategory->id]);

        $nonEmptyCategory = \App\Models\Category::query()->whereHas('products')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $nonEmptyCategory))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $nonEmptyCategory->id]);
    }
}
