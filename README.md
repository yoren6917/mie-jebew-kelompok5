# Sistem Web Mie Jebew Aulia Subkot

Aplikasi web manajemen pemesanan dan operasional berbasis **Laravel (MVC)** dan **PHP 8.3** untuk usaha kuliner **Mie Jebew Aulia Subkot**. Sistem ini melayani pemesanan pelanggan langsung melalui storefront (tanpa login) serta pengelolaan operasional internal (POS, Dapur KDS, Kurir & Pengiriman, Menu & Kategori, Keuangan, Laporan, dan Pengaturan) melalui **satu halaman login** dengan **2 akun internal** (`Owner dan `Admin & Operasional`).

Platform eksternal (**GoFood, GrabFood, ShopeeFood, dan WhatsApp**) disediakan pada halaman pelanggan **hanya sebagai tautan (*link* menuju)** ke aplikasi/chat eksternal masing-masing.

---

## 1. Aktor Sistem dan Tanggung Jawabnya

| No | Aktor | Akun / Autentikasi | Tanggung Jawab Utama |
| :-: | :--- | :--- | :--- |
| 1 | **Pelanggan** | Tanpa Login (Publik) | Menjelajahi beranda, katalog & detail menu, mengelola keranjang belanja, melakukan checkout (*Delivery*/*Pickup*), mengakses link eksternal (WhatsApp, GoFood, GrabFood, ShopeeFood), memantau status pesanan via nomor pesanan, serta mengunduh nota PDF. |
| 2 | **Admin & Operasional** | Login Staf (`admin@miejebew.local`, peran `admin`) | Mengelola operasional harian dalam satu panel: Dashboard analitik, input pesanan POS (*Langsung di Tempat* & *Website*), manajemen pesanan & cetak nota/label, Dapur (**KDS**), **Kurir & Pengiriman**, manajemen kategori & menu, pencatatan pengeluaran keuangan, dan laporan penjualan (PDF/Excel). |
| 3 | **Owner** *(Admin Penuh)* | Login Staf (`owner@miejebew.local`, peran `owner`) | Memiliki seluruh hak akses Admin & Operasional ditambah kewenangan khusus: mengelola pengaturan website & link eksternal (GoFood, GrabFood, ShopeeFood, WhatsApp) serta mengelola akun & hak akses pengguna. |

---

## 2. Use Case Setiap Aktor

### A. Pelanggan (Tanpa Login)
1. **Melihat Beranda** (`GET /` → `HomeController@index`) & membuka tautan menuju **WhatsApp, GoFood, GrabFood, ShopeeFood**
2. **Melihat Katalog Menu** (`GET /katalog` → `CatalogController@index`) — pencarian, filter kategori, dan menu unggulan
3. **Melihat Detail Menu** (`GET /produk/{product:slug}` → `CatalogController@show`)
4. **Menambahkan Menu ke Keranjang** (`POST /keranjang/tambah` → `CartController@add`)
5. **Mengubah Jumlah dan Menghapus Menu dari Keranjang** (`PATCH /keranjang/{key}`, `DELETE /keranjang/{key}` → `CartController`)
6. **Melakukan Checkout & Mengisi Informasi Pelanggan/Pengiriman** (`GET /checkout`, `POST /checkout` → `CheckoutController`)
7. **Memilih & Melakukan Pembayaran QRIS / Transfer / COD / Tunai** (`CheckoutController::store`, instruksi QRIS/rekening di `order-success` & `track-order`)
8. **Membuat Pesanan** (`OrderService::createOrder`)
9. **Melihat Status Pesanan** (`GET /tinjauan-pesanan` → `OrderTrackingController@index`)
10. **Mengunduh Nota dalam Format PDF** (`GET /pesanan/{orderNumber}/nota` → `OrderTrackingController@downloadReceipt`)

### B. Admin & Operasional (`admin` & `owner`)
1. **Login melalui Satu Halaman Login** (`GET /login`, `POST /login` → `LoginController`)
2. **Melihat Dashboard Analitik** (`GET /admin/dashboard` → `DashboardController@index`)
3. **Mencatat Pesanan POS** (`/admin/pos*` → `PosController`) — untuk pesanan *Langsung di Tempat* dan *Website*
4. **Mengelola Seluruh Pesanan & Verifikasi Pembayaran QRIS / Transfer** (`/admin/pesanan*` → `OrderController`) — termasuk verifikasi status lunas, cetak nota, dan label pengiriman
5. **Memproses Antrean Dapur (KDS)** (`/admin/kds*` → `KitchenController`) — memperbarui status `Baru Masuk` → `Sedang Disiapkan` → `Siap Diambil Driver`
6. **Memperbarui Status Pengiriman (Kurir)** (`/admin/kurir*` → `CourierController`) — `Siap Diambil Driver` → `Dalam Pengiriman` *(jika delivery)* → `Selesai`
7. **Mengelola Kategori & Menu** (`/admin/menu*`, `/admin/kategori*` → `MenuController`)
8. **Mengelola Keuangan & Pengeluaran** (`/admin/keuangan*` → `FinanceController`)
9. **Melihat & Ekspor Laporan Penjualan** (`/admin/laporan*` → `ReportController`, `ExcelExportService`)
10. **Mengelola Pengaturan Website, Info QRIS/Rekening, & Link Platform Eksternal** (`/admin/pengaturan*` → `SettingController`, khusus `owner`)
11. **Mengelola Akun Pengguna & Hak Akses** (`/admin/pengguna*` → `UserController`, khusus `owner`)

---

## 3. Alur Proses Pemesanan & Status Operasional

```mermaid
flowchart LR
    A[1. Baru Masuk] --> B[2. Sedang Disiapkan - Dapur KDS]
    B --> C[3. Siap Diambil Driver]
    C -->|Metode Delivery| D[4. Dalam Pengiriman - Kurir]
    D --> E[5. Selesai]
    C -->|Pickup / Dine-in| E
```

1. **Baru Masuk (`baru_masuk`)**: Pesanan dibuat oleh pelanggan melalui Website atau dicatat oleh Admin via POS.
2. **Sedang Disiapkan (`sedang_disiapkan`)**: Dapur (KDS) memproses masakan, lalu langsung menandai pesanan selesai dimasak menjadi `Siap Diambil Driver` (tanpa tahapan Packing terpisah).
3. **Siap Diambil Driver (`siap_diambil_driver`)**: Pesanan siap diambil kurir/driver atau diambil pelanggan di outlet (tersedia tombol *Cetak Label*).
4. **Dalam Pengiriman (`dalam_pengiriman`)**: *(Khusus metode pengiriman `delivery`)* Kurir mengantar pesanan ke alamat pelanggan.
5. **Selesai (`selesai`)**: Pesanan diterima pelanggan (pembayaran `pending` otomatis diverifikasi menjadi `paid`).

Setiap perubahan status dicatat ke tabel `order_status_logs` (`from_status`, `to_status`, `user_id`, `notes`) beserta timestamp pada `orders`.

---

## 4. Alur Login Tunggal & Pembagian Hak Akses (RBAC — 2 Akun)

Seluruh pengguna internal masuk melalui **satu halaman login** (`/login` via `LoginController`). Pelanggan tetap tidak perlu login.

```mermaid
flowchart TD
    L[Halaman Login Tunggal /login] -->|Validasi Kredensial + Rate Limiter + is_active| R{Cek Role Pengguna}
    R -->|owner| D1[Dashboard + Semua Fitur + Pengaturan Website & Manajemen Pengguna]
    R -->|admin| D2[Dashboard, POS, Pesanan, Dapur KDS, Kurir, Menu & Kategori, Keuangan, Laporan]
```

Pembatasan akses diterapkan pada 4 lapisan:
1. **Route & Middleware**: `EnsureUserHasRole` membatasi seluruh rute `/admin/*` untuk peran `owner,admin`, dan rute `/admin/pengaturan*` serta `/admin/pengguna*` khusus `owner` (mengembalikan HTTP `403` untuk akses di luar wewenang).
2. **Menu Navigasi**: Sidebar pada [admin.blade.php](resources/views/layouts/admin.blade.php) menampilkan menu **Dapur (KDS)** dan **Kurir & Pengiriman** untuk `owner` & `admin`, serta menyembunyikan menu **Pengaturan Website** dan **Manajemen Pengguna** dari peran non-owner.
3. **Pengalihan Pasca-Login**: `RoleName::homeRoute()` mengarahkan `owner` dan `admin` ke `admin.dashboard`.
4. **Validasi Backend**: Setiap aksi di Controller terproteksi middleware `auth` dan `role`.

---

## 5. Struktur Database, Primary Key (PK), Foreign Key (FK), & Relasi

| Tabel | Primary Key (PK) | Foreign Key (FK) | Kolom Penting & Catatan |
| :--- | :--- | :--- | :--- |
| `roles` | `id` | — | `name` (UNIQUE: `owner`, `admin`), `display_name` |
| `users` | `id` | `role_id` → `roles.id` | `name`, `email` (UNIQUE), `phone`, `password`, `is_active` |
| `categories` | `id` | — | `name`, `slug` (UNIQUE), `sort_order`, `is_active` |
| `products` *(Menus)* | `id` | `category_id` → `categories.id` | `name`, `slug` (UNIQUE), `base_price`, `spice_level`, `is_featured`, `is_active`, `deleted_at` |
| `product_platform_prices` | `id` | `product_id` → `products.id` | `channel`, `price`, `is_available`, UNIQUE `(product_id, channel)` |
| `customers` | `id` | — | `name`, `whatsapp`, `address`, `total_orders`, `total_spent` |
| `orders` | `id` | `customer_id` → `customers.id`<br>`user_id` → `users.id` | `order_number` (UNIQUE), `channel`, `fulfillment_method`, `status`, `subtotal`, `delivery_fee`, `total_amount`, `net_revenue`, `payment_method`, `payment_status`, `ordered_at` |
| `order_items` *(Order Details)* | `id` | `order_id` → `orders.id`<br>`product_id` → `products.id` | `product_name`, `unit_price`, `quantity`, `line_total`, `notes` |
| `payments` | `id` | `order_id` → `orders.id`<br>`recorded_by` → `users.id` | `method`, `amount`, `status`, `reference_number`, `paid_at` |
| `order_status_logs` *(Order Status Histories)* | `id` | `order_id` → `orders.id`<br>`user_id` → `users.id` | `from_status`, `to_status`, `notes`, `created_at` |
| `expenses` | `id` | `user_id` → `users.id` | `title`, `category`, `amount`, `expense_date`, `notes` |
| `platform_settings` | `id` | — | `channel` (UNIQUE), `display_name`, `store_url` *(link menuju platform eksternal)*, `is_active` |
| `business_settings` | `id` | — | `key` (UNIQUE), `value`, `type`, `group`, `label` |

### Kardinalitas Relasi & Diagram ERD

```mermaid
erDiagram
    ROLES ||--o{ USERS : "memiliki (1:N)"
    CATEGORIES ||--o{ PRODUCTS : "memiliki (1:N)"
    PRODUCTS ||--o{ PRODUCT_PLATFORM_PRICES : "harga (1:N)"
    CUSTOMERS ||--o{ ORDERS : "membuat (1:N)"
    USERS ||--o{ ORDERS : "mencatat POS (1:N)"
    ORDERS ||--|{ ORDER_ITEMS : "memiliki detail (1:N)"
    PRODUCTS ||--o{ ORDER_ITEMS : "termuat di (1:N)"
    ORDERS ||--o| PAYMENTS : "memiliki pembayaran (1:0..1)"
    USERS ||--o{ PAYMENTS : "memverifikasi (1:N)"
    ORDERS ||--|{ ORDER_STATUS_LOGS : "riwayat status (1:N)"
    USERS ||--o{ ORDER_STATUS_LOGS : "memperbarui (1:N)"
    USERS ||--o{ EXPENSES : "mencatat (1:N)"
```

---

## 6. Menjalankan Proyek & 2 Akun Login

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

**2 Akun Login Bawaan Seeder** (`Database\Seeders\UserSeeder`, kata sandi: `Password123!`):
1. **Owner (Akses Penuh):** `owner@miejebew.local`
2. **Admin & Operasional (Kasir, Dapur KDS, Kurir):** `admin@miejebew.local`


**Para Kolaborator:**
1. (D1A250011)
2. (D1A250012)
3. Rivaldo Prayoga Suhendar Putra (D1A250008)
4. Vika Indriana (D1A250005)
5. Viki Indriani (D1A250006)
6. Adzan Nurdiktyo Febryyanto (D1A250032)
7. ilham boy furtune (D1a250033)
