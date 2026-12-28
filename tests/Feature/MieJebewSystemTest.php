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
            ->assertSee('Mie Jebew Original')
            ->assertSee('GrabFood')
            ->assertSee('Instagram')
            ->assertSee('TikTok')
            ->assertSee('WhatsApp Admin')
            ->assertDontSee('Login Staff')
            ->assertDontSee('Portal Staff')
            ->assertDontSee('Kata Pelanggan')
            ->assertDontSee('Testimoni Penikmat Mie Jebew');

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

        $this->assertSame(2, User::query()->count());

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.kds.index'))->assertRedirect(route('login'));
        $this->get(route('admin.courier.index'))->assertRedirect(route('login'));

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.kds.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.courier.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.pos.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.finance.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();

        $this->actingAs($owner)->get(route('admin.settings.index'))->assertOk();
        $this->actingAs($owner)->get(route('admin.users.index'))->assertOk();
    }

    public function test_pos_and_operational_pipeline_end_to_end(): void
    {
        $owner = User::query()->where('email', 'owner@miejebew.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();
        $product = Product::query()->where('slug', 'mie-jebew-komplit-spesial')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.pos.index'))
            ->assertOk()
            ->assertDontSee('Makan di Tempat')
            ->assertDontSee('value="dine_in"', false);

        $this->actingAs($admin)->post(route('admin.pos.store'), [
            'channel' => OrderChannel::Direct->value,
            'customer_name' => 'Andi Takeaway',
            'customer_whatsapp' => '081999888777',
            'fulfillment_method' => 'dine_in',
            'payment_method' => 'tunai',
            'payment_status' => 'paid',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('fulfillment_method');

        $this->actingAs($admin)->post(route('admin.pos.store'), [
            'channel' => OrderChannel::Direct->value,
            'customer_name' => 'Andi Takeaway',
            'customer_whatsapp' => '081999888777',
            'fulfillment_method' => 'delivery',
            'delivery_address' => 'Jl. Subkot Raya No. 10',
            'payment_method' => 'tunai',
            'payment_status' => 'paid',
            'delivery_fee' => 5000,
            'additional_fee' => 0,
            'discount_amount' => 0,
            'external_reference' => 'POS-9911',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 23000,
                    'notes' => 'Level 2',
                ],
            ],
        ])->assertRedirect();

        $order = Order::query()->where('external_reference', 'POS-9911')->firstOrFail();
        // Subtotal = 46.000 + Ongkir 5.000 = 51.000
        $this->assertEquals(51000.0, (float) $order->total_amount);
        $this->assertEquals(51000.0, (float) $order->net_revenue);

        // Admin processes Kitchen (KDS) directly -> Siap Diambil Driver (no Packing step)
        $this->actingAs($admin)->patch(route('admin.kds.status', $order), [
            'status' => OrderStatus::SedangDisiapkan->value,
        ])->assertRedirect();

        $this->actingAs($admin)->patch(route('admin.kds.status', $order), [
            'status' => OrderStatus::SiapDiambilDriver->value,
        ])->assertRedirect();

        // Admin processes Courier -> Dalam Pengiriman -> Selesai
        $this->actingAs($admin)->patch(route('admin.courier.status', $order), [
            'status' => OrderStatus::DalamPengiriman->value,
        ])->assertRedirect();

        $this->actingAs($admin)->patch(route('admin.courier.status', $order), [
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
            ->assertSee('51.000')
            ->assertSee('36.000');

        $this->actingAs($admin)->get(route('admin.reports.index', ['period' => 'today']))->assertOk();
        $this->actingAs($admin)->get(route('admin.reports.excel', ['period' => 'today']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');

        $this->actingAs($admin)->get(route('admin.reports.pdf', ['period' => 'today']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Print receipt & shipping label
        $this->actingAs($admin)->get(route('admin.orders.print-receipt', $order))->assertOk()->assertSee($order->order_number);
        $this->actingAs($admin)->get(route('admin.orders.print-label', $order))->assertOk()->assertSee($order->order_number);

        // Owner updates Website Settings & External Outbound Links
        $grabfoodId = \App\Models\PlatformSetting::where('channel', 'grabfood')->firstOrFail()->id;
        $instagramId = \App\Models\PlatformSetting::where('channel', 'instagram')->firstOrFail()->id;
        $tiktokId = \App\Models\PlatformSetting::where('channel', 'tiktok')->firstOrFail()->id;

        $this->actingAs($owner)->put(route('admin.settings.update'), [
            'business_name' => 'Mie Jebew Aulia Subkot',
            'tagline' => 'Pedasnya Juara',
            'about_text' => 'Tentang kami diperbarui',
            'whatsapp_number' => '081234567899',
            'address' => 'Jl. Raya Subkot No. 88',
            'operating_hours' => '10.00 - 22.00 WIB',
            'outlet_latitude' => -6.571589,
            'outlet_longitude' => 107.758736,
            'delivery_base_fee' => 3000,
            'delivery_rate_per_km' => 2500,
            'delivery_max_radius_km' => 15,
            'qris_gateway_provider' => 'midtrans',
            'bank_info' => 'BCA 1234567890',
            'platforms' => [
                $grabfoodId => [
                    'store_url' => 'https://food.grab.com/id/id/restaurant/mie-jebew-aulia',
                    'is_active' => '1',
                ],
                $instagramId => [
                    'store_url' => 'https://instagram.com/miejebewaulia',
                    'is_active' => '1',
                ],
                $tiktokId => [
                    'store_url' => 'https://tiktok.com/@miejebewaulia',
                    'is_active' => '1',
                ],
            ],
        ])->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Jl. Raya Subkot No. 88')
            ->assertSee('https://food.grab.com/id/id/restaurant/mie-jebew-aulia')
            ->assertSee('https://instagram.com/miejebewaulia')
            ->assertSee('https://tiktok.com/@miejebewaulia')
            ->assertSee('https://wa.me/6281234567899');
    }

    public function test_admin_can_manage_menu_and_categories(): void
    {
        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();
        $categoryId = \App\Models\Category::query()->firstOrFail()->id;

        $this->actingAs($admin)->post(route('admin.menu.store'), [
            'category_id' => $categoryId,
            'name' => 'Mie Jebew Bakso Mercon',
            'description' => 'Mie jebew pedas dengan bakso mercon isi cabai rawit.',
            'base_price' => 22000,
            'stock_portions' => 25,
            'spice_level' => 'Super Pedas',
            'is_active' => '1',
            'is_featured' => '1',
        ])->assertRedirect(route('admin.menu.index'));

        $product = Product::query()->where('name', 'Mie Jebew Bakso Mercon')->firstOrFail();
        $this->assertEquals(22000.0, $product->getPriceForChannel(OrderChannel::Website));
        $this->assertEquals(22000.0, $product->getPriceForChannel(OrderChannel::Direct));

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
            ->assertSee('Tinjauan & Lacak Pesanan');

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
            ->assertDontSee('Kembali ke Website')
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

    public function test_eloquent_relations_and_operational_five_step_status_flow(): void
    {
        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();
        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Rina Pickup',
            'customer_whatsapp' => '081233344455',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'tunai',
        ])->assertRedirect();

        $pickupOrder = Order::query()->where('customer_name', 'Rina Pickup')->firstOrFail();
        $this->assertNotNull($pickupOrder->payment);
        $this->assertCount(1, $pickupOrder->statusLogs);

        $this->get(route('orders.track', ['order_number' => $pickupOrder->order_number]))
            ->assertOk()
            ->assertSee('Baru Masuk')
            ->assertSee('Sedang Disiapkan')
            ->assertSee('Siap Diambil Driver')
            ->assertDontSee('Dalam Pengiriman');

        $this->actingAs($admin)->patch(route('admin.kds.status', $pickupOrder), [
            'status' => OrderStatus::SiapDiambilDriver->value,
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('admin.courier.index'))
            ->assertOk()
            ->assertSee('Pesanan Diambil Pelanggan (Selesai)');

        $this->actingAs($admin)->patch(route('admin.courier.status', $pickupOrder), [
            'status' => OrderStatus::Selesai->value,
        ])->assertRedirect();

        $this->assertGreaterThan(0, $admin->orderStatusLogs()->count());
        $this->assertGreaterThan(0, $admin->recordedPayments()->count());
    }

    public function test_unpaid_new_orders_are_excluded_from_finance_until_paid_or_completed(): void
    {
        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();
        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();

        // 1. Customer places a new Website order (status: baru_masuk, payment_status: pending)
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Pelanggan Pending',
            'customer_whatsapp' => '081200011122',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'transfer',
        ])->assertRedirect();

        $order = Order::query()->where('customer_name', 'Pelanggan Pending')->firstOrFail();
        $this->assertEquals(OrderStatus::BaruMasuk->value, $order->status);
        $this->assertEquals('pending', $order->payment_status);

        // Should NOT be counted into Finance revenue or profit while pending
        $this->actingAs($admin)->get(route('admin.finance.index', ['period' => 'today']))
            ->assertOk()
            ->assertSee('1 pesanan belum lunas (Rp 30.000)')
            ->assertDontSee('Rp 30.000</div>');

        $analytics = app(\App\Services\AnalyticsService::class);
        $summaryBefore = $analytics->summaryForRange(now()->startOfDay(), now()->endOfDay());
        $this->assertEquals(0.0, $summaryBefore['gross_sales']);
        $this->assertEquals(0.0, $summaryBefore['net_revenue']);
        $this->assertEquals(0.0, $summaryBefore['net_profit']);
        $this->assertEquals(30000.0, $summaryBefore['pending_sales']);
        $this->assertEquals(1, $summaryBefore['pending_orders_count']);

        // 2. Once admin verifies payment, it enters Finance revenue
        $this->actingAs($admin)->patch(route('admin.orders.verify-payment', $order))->assertRedirect();

        $summaryAfterVerify = $analytics->summaryForRange(now()->startOfDay(), now()->endOfDay());
        $this->assertEquals(30000.0, $summaryAfterVerify['gross_sales']);
        $this->assertEquals(30000.0, $summaryAfterVerify['net_revenue']);
        $this->assertEquals(0.0, $summaryAfterVerify['pending_sales']);
        $this->assertEquals(0, $summaryAfterVerify['pending_orders_count']);

        // 3. If cancelled later, it is excluded again (and marked refunded)
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => OrderStatus::Dibatalkan->value,
        ])->assertRedirect();

        $summaryAfterCancel = $analytics->summaryForRange(now()->startOfDay(), now()->endOfDay());
        $this->assertEquals(0.0, $summaryAfterCancel['gross_sales']);
        $this->assertEquals(0.0, $summaryAfterCancel['net_revenue']);
    }

    public function test_qris_gopay_merchant_payment_and_manual_confirmation_flow(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();
        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Wadah QRIS Gateway Siap Integrasi')
            ->assertDontSee('qris-gopay-merchant.jpg')
            ->assertSee('Rp 30.000');

        $this->post(route('checkout.store'), [
            'customer_name' => 'Raka QRIS',
            'customer_whatsapp' => '081234561234',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'transfer',
        ])->assertRedirect();

        $order = Order::query()->where('customer_name', 'Raka QRIS')->firstOrFail();

        $this->get(route('checkout.success', ['orderNumber' => $order->order_number]))
            ->assertOk()
            ->assertSee('Pembayaran QRIS Gateway')
            ->assertDontSee('qris-gopay-merchant.jpg')
            ->assertSee($order->order_number)
            ->assertSee('Rp 30.000')
            ->assertSee('Konfirmasi Pembayaran')
            ->assertSee('Wadah QRIS Gateway Siap Pakai');

        $fakeProof = \Illuminate\Http\UploadedFile::fake()->create('bukti-qris.jpg', 120, 'image/jpeg');

        $this->post(route('checkout.confirm-payment', ['orderNumber' => $order->order_number]), [
            'sender_name' => 'Raka GoPay',
            'reference_number' => 'QR-9988',
            'notes' => 'Sudah bayar via GoPay QRIS',
            'proof' => $fakeProof,
        ])->assertRedirect();

        $order->refresh();
        $payment = $order->latestPayment;

        $this->assertEquals('waiting_verification', $order->payment_status);
        $this->assertNotNull($payment);
        $this->assertEquals('submitted', $payment->status);
        $this->assertEquals('Raka GoPay', $payment->sender_name);
        $this->assertEquals('QR-9988', $payment->reference_number);
        $this->assertNotNull($payment->confirmed_at);
        $this->assertNotNull($payment->proof_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($payment->proof_path);

        // Must NOT be counted in Finance before manual admin verification
        $analytics = app(\App\Services\AnalyticsService::class);
        $beforeVerify = $analytics->summaryForRange(now()->startOfDay(), now()->endOfDay());
        $this->assertEquals(0.0, $beforeVerify['gross_sales']);

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Raka GoPay')
            ->assertSee('QR-9988')
            ->assertSee('MENUNGGU VERIFIKASI');

        // Admin manually verifies payment
        $this->actingAs($admin)->patch(route('admin.orders.verify-payment', $order))->assertRedirect();
        $order->refresh();
        $this->assertEquals('paid', $order->payment_status);

        $afterVerify = $analytics->summaryForRange(now()->startOfDay(), now()->endOfDay());
        $this->assertEquals(30000.0, $afterVerify['gross_sales']);
    }

    public function test_stock_portions_automatic_availability_and_order_deduction_and_restoration(): void
    {
        $admin = User::query()->where('email', 'admin@miejebew.local')->firstOrFail();
        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();
        $product->update(['stock_portions' => 2, 'is_discontinued' => false]);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Tersedia (Stok 2 porsi)');

        // Cannot add more than available stock
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 5,
        ])->assertRedirect()->assertSessionHas('error');

        // Order all 2 portions -> stock becomes 0 -> status becomes Habis
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Dewi Stok',
            'customer_whatsapp' => '081234567890',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'transfer',
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame(0, $product->stock_portions);
        $this->assertSame('Habis', $product->availabilityLabel());

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Habis');

        // Cancelling the order restores stock back to 2
        $order = Order::query()->where('customer_name', 'Dewi Stok')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => OrderStatus::Dibatalkan->value,
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame(2, $product->stock_portions);
        $this->assertSame('Tersedia', $product->availabilityLabel());

        // Marking discontinued shows "Tidak Lagi Dijual" and blocks ordering
        $product->update(['is_discontinued' => true]);
        $this->assertSame('Tidak Lagi Dijual', $product->availabilityLabel());
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_strict_validation_rules_for_email_password_whatsapp_and_owner_admin_roles_only(): void
    {
        $owner = User::query()->where('email', 'owner@miejebew.local')->firstOrFail();
        $adminRole = \App\Models\Role::query()->where('name', 'admin')->firstOrFail();

        // Only owner and admin roles exist
        $this->assertSame(2, \App\Models\Role::query()->count());
        $this->assertSame(['admin', 'owner'], \App\Models\Role::query()->orderBy('name')->pluck('name')->all());

        // Login email without '@' must fail
        $this->post(route('login.submit'), [
            'email' => 'owner.miejebew.local',
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');

        // Create staff: invalid email (no @), weak password (missing uppercase/number/symbol), invalid WA (contains letters)
        $this->actingAs($owner)->post(route('admin.users.store'), [
            'name' => 'Staff Uji',
            'email' => 'bukanemail',
            'phone' => '0812abc4567',
            'role_id' => $adminRole->id,
            'password' => 'lemah',
        ])->assertSessionHasErrors(['email', 'phone', 'password']);

        // Valid staff creation passes
        $this->actingAs($owner)->post(route('admin.users.store'), [
            'name' => 'Kasir Baru',
            'email' => 'kasir2@miejebew.local',
            'phone' => '081234567891',
            'role_id' => $adminRole->id,
            'password' => 'KuatBanget1!',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['email' => 'kasir2@miejebew.local']);

        // Checkout WhatsApp validation rejects letters and invalid length
        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Test WA',
            'customer_whatsapp' => '08123abc',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'tunai',
        ])->assertSessionHasErrors('customer_whatsapp');
    }

    public function test_distance_based_delivery_fee_and_qris_gateway_container_on_order_creation(): void
    {
        $owner = User::query()->where('email', 'owner@miejebew.local')->firstOrFail();
        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();

        // Owner settings page no longer contains flat default delivery fee input
        $this->actingAs($owner)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('Biaya Pengiriman Default')
            ->assertSee('Wadah API Google Maps JavaScript API')
            ->assertSee('Wadah API Gateway QRIS');

        // Distance API endpoint calculates fee dynamically for Sadang, Subang
        $this->postJson(route('delivery.calculate'), [
            'latitude' => -6.563840,
            'longitude' => 107.798510,
        ])->assertOk()
            ->assertJsonStructure(['distance_km', 'delivery_fee', 'within_radius', 'max_radius_km', 'message']);

        // Checkout with delivery coordinates computes distance & delivery fee automatically + creates QRIS ref
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Pelanggan Sadang',
            'customer_whatsapp' => '081234567890',
            'fulfillment_method' => 'delivery',
            'delivery_address' => 'Sadang, Kec. Cibogo, Kabupaten Subang',
            'delivery_latitude' => -6.563840,
            'delivery_longitude' => 107.798510,
            'payment_method' => 'transfer',
        ])->assertRedirect();

        $order = Order::query()->where('customer_name', 'Pelanggan Sadang')->firstOrFail();
        $this->assertGreaterThan(0, (float) $order->delivery_distance_km);
        $this->assertGreaterThan(0, (float) $order->delivery_fee);
        $this->assertNotNull($order->latestPayment?->gateway_reference);

        $this->get(route('checkout.success', ['orderNumber' => $order->order_number]))
            ->assertOk()
            ->assertSee($order->latestPayment->gateway_reference);
    }

    public function test_midtrans_qris_charge_and_webhook_settlement_flow(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => \Illuminate\Support\Facades\Http::response([
                'status_code' => '201',
                'transaction_id' => 'midtrans-tx-998877',
                'qr_string' => '00020101021226590016ID.CO.MIDTRANS.TEST',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/midtrans-tx-998877/qr-code',
                    ],
                ],
            ], 201),
        ]);

        $serverKey = 'SB-Mid-server-TestKey123';
        \App\Models\BusinessSetting::setValue('qris_gateway_provider', 'midtrans');
        \App\Models\BusinessSetting::setValue('qris_api_url', 'https://api.sandbox.midtrans.com/v2/charge');
        \App\Models\BusinessSetting::setValue('qris_api_key', $serverKey);

        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertRedirect();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Nadia Midtrans',
            'customer_whatsapp' => '081234567890',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'transfer',
        ])->assertRedirect();

        $order = Order::query()->where('customer_name', 'Nadia Midtrans')->firstOrFail();
        $this->assertSame('midtrans-tx-998877', $order->latestPayment?->gateway_reference);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/midtrans-tx-998877/qr-code', $order->latestPayment?->qris_image_url);

        $grossAmount = '30000.00';
        $statusCode = '200';
        $signatureKey = hash('sha512', $order->order_number.$statusCode.$grossAmount.$serverKey);

        $this->postJson(route('qris.webhook'), [
            'order_id' => $order->order_number,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-998877',
            'signature_key' => $signatureKey,
        ])->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('verified', $order->latestPayment?->status);
    }

    public function test_string_validations_enforce_min_two_and_ideal_max_lengths(): void
    {
        $owner = User::query()->where('email', 'owner@miejebew.local')->firstOrFail();
        $adminRole = \App\Models\Role::query()->where('name', 'admin')->firstOrFail();

        // User name < 2 chars or > 60 chars must fail
        $this->actingAs($owner)->post(route('admin.users.store'), [
            'name' => 'A',
            'email' => 'short@miejebew.local',
            'phone' => '081234567890',
            'role_id' => $adminRole->id,
            'password' => 'KuatBanget1!',
        ])->assertSessionHasErrors('name');

        $this->actingAs($owner)->post(route('admin.users.store'), [
            'name' => str_repeat('a', 61),
            'email' => 'long@miejebew.local',
            'phone' => '081234567890',
            'role_id' => $adminRole->id,
            'password' => 'KuatBanget1!',
        ])->assertSessionHasErrors('name');

        // Category name < 2 chars or > 50 chars must fail
        $this->actingAs($owner)->post(route('admin.categories.store'), [
            'name' => 'X',
        ])->assertSessionHasErrors('name');

        $this->actingAs($owner)->post(route('admin.categories.store'), [
            'name' => str_repeat('K', 51),
        ])->assertSessionHasErrors('name');

        // Customer name < 2 chars or > 60 chars on checkout must fail
        $product = Product::query()->where('slug', 'mie-jebew-original')->firstOrFail();
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();

        $this->post(route('checkout.store'), [
            'customer_name' => 'B',
            'customer_whatsapp' => '081234567890',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'tunai',
        ])->assertSessionHasErrors('customer_name');

        $this->post(route('checkout.store'), [
            'customer_name' => str_repeat('P', 61),
            'customer_whatsapp' => '081234567890',
            'fulfillment_method' => 'pickup',
            'payment_method' => 'tunai',
        ])->assertSessionHasErrors('customer_name');
    }

    public function test_login_page_shows_temporary_demo_credentials_with_click_to_copy(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Akun Demo Sementara')
            ->assertSee('Sementara / Belum Diimplementasikan')
            ->assertSee('copy-credential-btn', false)
            ->assertSee('data-copy-value="owner@miejebew.local"', false)
            ->assertSee('data-copy-value="admin@miejebew.local"', false)
            ->assertSee('data-copy-value="Password123!"', false);
    }

    public function test_road_route_distance_and_indonesian_address_suggestions(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            'https://router.project-osrm.org/route/v1/driving/*' => \Illuminate\Support\Facades\Http::response([
                'routes' => [
                    [
                        'distance' => 6420,
                        'duration' => 780,
                        'geometry' => [
                            'coordinates' => [
                                [107.758736, -6.571589],
                                [107.775000, -6.568000],
                                [107.798510, -6.563840],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'https://photon.komoot.io/api/*' => \Illuminate\Support\Facades\Http::response([
                'features' => [
                    [
                        'geometry' => ['coordinates' => [107.781234, -6.554321]],
                        'properties' => [
                            'name' => 'Kampung Kawaru',
                            'village' => 'Desa Margarasi',
                            'district' => 'Kecamatan Kawetan',
                            'city' => 'Subang',
                            'country' => 'Indonesia',
                        ],
                    ],
                ],
            ], 200),
            'https://nominatim.openstreetmap.org/*' => \Illuminate\Support\Facades\Http::response([], 200),
        ]);

        $this->postJson(route('delivery.calculate'), [
            'latitude' => -6.563840,
            'longitude' => 107.798510,
        ])->assertOk()
            ->assertJsonPath('distance_km', 6.42)
            ->assertJsonPath('route_source', 'osrm_road')
            ->assertJsonPath('duration_minutes', 13)
            ->assertJsonCount(3, 'route_coordinates');

        $this->getJson(route('delivery.suggest', ['q' => 'Ds margarasi, kec, kawetan. kampung kawaru, rt 09 rw 03']))
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Kampung Kawaru',
                'source' => 'osm',
            ]);
    }
}
