<?php

use App\Http\Controllers\Admin\CourierController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\KitchenController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\OrderTrackingController;
use Illuminate\Support\Facades\Route;

// Customer Storefront
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/produk/{product:slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('cart.add');
Route::patch('/keranjang/{key}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/{key}', [CartController::class, 'remove'])->name('cart.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::post('/api/ongkir/hitung', [CheckoutController::class, 'calculateDelivery'])->name('delivery.calculate');
Route::get('/api/alamat/saran', [CheckoutController::class, 'suggestAddress'])->name('delivery.suggest');
Route::post('/api/qris/webhook', [CheckoutController::class, 'qrisWebhook'])->name('qris.webhook');
Route::get('/pesanan/{orderNumber}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::post('/pesanan/{orderNumber}/konfirmasi-pembayaran', [CheckoutController::class, 'confirmPayment'])->name('checkout.confirm-payment');
Route::get('/pesanan/{orderNumber}/nota', [OrderTrackingController::class, 'downloadReceipt'])->name('orders.receipt.download');
Route::get('/tinjauan-pesanan', [OrderTrackingController::class, 'index'])->name('orders.track');

// Authentication
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Protected Admin & Operations Portal
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function (): void {
    // Owner & Admin/Kasir
    Route::middleware(['role:owner,admin'])->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Order Management
        Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/pesanan/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::patch('/pesanan/{order}/verify-payment', [OrderController::class, 'verifyPayment'])->name('orders.verify-payment');
        Route::get('/pesanan/{order}/nota', [OrderController::class, 'printReceipt'])->name('orders.print-receipt');
        Route::get('/pesanan/{order}/label', [OrderController::class, 'printLabel'])->name('orders.print-label');

        // Kitchen Display System (KDS)
        Route::get('/kds', [KitchenController::class, 'index'])->name('kds.index');
        Route::patch('/kds/{order}/status', [KitchenController::class, 'updateStatus'])->name('kds.status');

        // Courier Dispatch
        Route::get('/kurir', [CourierController::class, 'index'])->name('courier.index');
        Route::patch('/kurir/{order}/status', [CourierController::class, 'updateStatus'])->name('courier.status');

        // POS & Manual Orders
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos', [PosController::class, 'store'])->name('pos.store');

        // Menu & Category Management
        Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
        Route::get('/menu/tambah', [MenuController::class, 'create'])->name('menu.create');
        Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
        Route::get('/menu/{menu}/edit', [MenuController::class, 'edit'])->name('menu.edit');
        Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('menu.update');
        Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('menu.destroy');
        Route::patch('/menu/{menu}/toggle', [MenuController::class, 'toggleStatus'])->name('menu.toggle');
        Route::post('/kategori', [MenuController::class, 'storeCategory'])->name('categories.store');
        Route::delete('/kategori/{category}', [MenuController::class, 'destroyCategory'])->name('categories.destroy');

        // Finance & Expenses
        Route::get('/keuangan', [FinanceController::class, 'index'])->name('finance.index');
        Route::post('/keuangan/pengeluaran', [FinanceController::class, 'storeExpense'])->name('finance.expenses.store');
        Route::delete('/keuangan/pengeluaran/{expense}', [FinanceController::class, 'destroyExpense'])->name('finance.expenses.destroy');

        // Reports & Exports
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
        Route::get('/laporan/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
    });

    // Owner-Only Configuration & User Access
    Route::middleware(['role:owner'])->group(function (): void {
        Route::put('/keuangan/komisi', [FinanceController::class, 'updateCommissions'])->name('finance.commissions.update');
        Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
    });
});
