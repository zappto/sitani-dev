# Spec MS-12 - Dashboard & Laporan Penjualan Seller

Status: Diimplementasikan
Milestone: MS-12 (Dashboard & Laporan Penjualan Seller, Future/Phase 3)
Referensi PRD: PRD Bab 10 Phase 3, Bab 13, R-03
Referensi aturan: `AGENTS.md`, `docs/rules/laravel-rules.md`, `docs/rules/typescript-rules.md`, `docs/rules/react-rules.md`, `docs/design-tokens.md`
Prasyarat: MS-00..MS-11
Keputusan terkait: `docs/product-decisions.md` (MS-12-01..MS-12-05)

## Tujuan

Menambahkan laporan penjualan untuk Seller aktif: ringkasan omzet, jumlah pesanan, dan produk terlaris dari pesanan `completed` dalam periode terpilih. Semua angka dihitung query agregasi database, dibatasi ukuran respons, hanya memuat data milik Seller yang login, tanpa PII Buyer, dan tanpa bergantung pada payment gateway.

Definisi selesai:

1. Seller aktif dapat membuka `/seller/reports`, memilih periode `7d`, `30d`, atau `90d` (default `30d`), dan melihat omzet, total pesanan, pesanan selesai, serta maksimal 5 produk terlaris.
2. Omzet dihitung dari `SUM(orders.total_amount)` untuk order milik Seller berstatus `completed` di periode. Total pesanan menghitung semua order Seller di periode; pesanan selesai menghitung order `completed` di periode. Semua berbasis `orders.created_at`.
3. Produk terlaris dihitung dari `order_items` pada order `completed` Seller di periode, dikelompokkan per `product_id`, `product_name` snapshot, dan `unit`, diurutkan total kuantitas menurun lalu omzet menurun lalu nama menaik, dibatasi 5 baris.
4. Guest diarahkan login; Buyer non-Seller, Seller suspended, dan Admin non-Seller ditolak 403. Seller hanya melihat data miliknya; query asing termasuk `seller_id` ditolak 422.
5. Props dan HTML tidak memuat nama, email, telepon, alamat, atau ID Buyer; hanya data agregat dan snapshot produk.
6. Periode tidak valid (di luar enum) dan query asing ditolak 422. Laporan kosong menampilkan 0 dan empty state yang jelas.
7. Query laporan memakai agregasi database, jumlah query tidak bertambah mengikuti jumlah order, dan index `orders (seller_id, status, created_at)` tersedia.
8. Test Unit, Integration, Regression, E2E lulus murni tanpa suppression; Pint, PHPStan, ESLint, TypeScript, `bun run check`, `bun run build`, dan test PHP penuh lulus.

## Ruang Lingkup

### Termasuk

- Enum `SalesPeriod`, Request validasi periode, query agregasi laporan Seller, controller dan route `/seller/reports`.
- Migration index `orders (seller_id, status, created_at)`.
- Halaman Inertia `seller/reports/index` dengan filter periode, ringkasan, tabel produk terlaris semantic, empty state, responsif mobile.
- Tautan laporan dari dashboard Seller dan navigasi sidebar/mobile.
- Test Unit, Integration, Regression, E2E.

### Tidak Termasuk

- Export CSV/PDF (opsional pada milestone, tidak diperlukan untuk MVP laporan ini).
- Periode kustom (`from`/`to`) di luar preset `7d`/`30d`/`90d`.
- Grafik tren, laporan per kategori, laporan lintas Seller, laporan Admin, atau dashboard analitik lanjutan (MS-13).
- Payment gateway, komisi, Escrow, Top Up, atau perhitungan pendapatan bersih.
- Perubahan `resources/js/components/ui/*`, migration yang sudah dirilis, dependency baru, atau data seed palsu.

## Keputusan Desain (MVP MS-12)

| ID       | Keputusan             | Nilai                                                                                                                                                                                                                             | Alasan                                                                                                                    |
| -------- | --------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| MS-12-01 | Metrik laporan        | `revenue` = SUM total_amount order `completed`; `total_orders` = COUNT semua order; `completed_orders` = COUNT order `completed`; `top_products` = maksimal 5 berdasarkan total kuantitas dari order `completed`.                 | Memenuhi metrik milestone (omzet, jumlah pesanan, produk terlaris) dengan definisi konsisten dan dapat dihitung database. |
| MS-12-02 | Periode laporan       | Preset `7d`, `30d`, `90d`; default `30d`; rentang hari kalender lengkap dari `today - (N-1)` 00:00:00 sampai `today` 23:59:59 timezone aplikasi; berbasis `orders.created_at`. Nilai lain 422.                                    | Cukup untuk laporan Seller, sederhana, deterministik, dan memakai index `(seller_id, created_at)` / komposit baru.        |
| MS-12-03 | Produk terlaris       | Agregasi `order_items` join `orders` milik Seller `completed` di periode; group `product_id`, `product_name` snapshot, `unit`; urut `quantity_sold` desc, `revenue` desc, `product_name` asc; limit 5.                            | Snapshot tetap akurat walau produk diubah/nonaktif/dihapus; hasil dibatasi 5 baris sehingga ukuran respons terbatas.      |
| MS-12-04 | Otorisasi dan privasi | Route `auth`, `verified`, `seller`; tanpa parameter Seller di URL; semua query memakai ID user login; query asing 422; props hanya agregat dan snapshot produk tanpa data Buyer.                                                  | Default deny, mencegah IDOR lintas Seller, dan memenuhi NFR-SEC-04/06.                                                    |
| MS-12-05 | Halaman dan performa  | `GET /seller/reports` name `seller.reports.index`; props `period`, `period_options`, `range`, `summary`, `top_products`; index `orders (seller_id, status, created_at)`; tanpa pagination karena respons tetap maksimal 5 produk. | Satu halaman ringan yang dapat difilter, tanpa N+1, batas ukuran respons jelas, dan query agregasi terindeks.             |

## Data dan Kontrak

### Enum `SalesPeriod`

`App\Enums\SalesPeriod` (backed string enum):

- `Last7Days = '7d'`, label `7 hari terakhir`, `days()` = 7.
- `Last30Days = '30d'`, label `30 hari terakhir`, `days()` = 30.
- `Last90Days = '90d'`, label `90 hari terakhir`, `days()` = 90.
- `default(): self` -> `Last30Days`.
- `range(CarbonImmutable $today): array{from: CarbonImmutable, to: CarbonImmutable}` -> `from = $today->subDays($this->days() - 1)->startOfDay()`, `to = $today->endOfDay()`.
- `options(): list<array{value: string, label: string}>`.

### Query Laporan

`App\Actions\Seller\GetSellerSalesReport` dengan `handle(User $seller, SalesPeriod $period): array`:

- Menghitung `range` dari `SalesPeriod::range(now())`.
- Satu query agregat `orders` untuk `summary`:
    - `seller_id = $seller->id`
    - `created_at between from and to`
    - `revenue`: `COALESCE(SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END), 0)`
    - `total_orders`: `COUNT(*)`
    - `completed_orders`: `COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0)`
- Satu query agregasi `order_items` join `orders` untuk `top_products`:
    - `orders.seller_id = $seller->id`, `orders.status = 'completed'`, `orders.created_at between from and to`
    - `SELECT order_items.product_id, order_items.product_name, order_items.unit, SUM(order_items.quantity) AS quantity_sold, SUM(order_items.subtotal) AS revenue`
    - `GROUP BY order_items.product_id, order_items.product_name, order_items.unit`
    - `ORDER BY quantity_sold DESC, revenue DESC, order_items.product_name ASC`
    - `LIMIT 5`
- Mengembalikan array dengan tipe eksplisit; nilai numerik di-cast `int`; `product_id` dibiarkan `null` bila produk sudah dihapus.
- Tidak memilih kolom Buyer, tidak memuat model User/Order mentah.

### Route

| Method | Path              | Name                   | Middleware                   | Handler                         |
| ------ | ----------------- | ---------------------- | ---------------------------- | ------------------------------- |
| GET    | `/seller/reports` | `seller.reports.index` | `auth`, `verified`, `seller` | `Seller\ReportController@index` |

Query hanya menerima `period` (enum `SalesPeriod`, nullable) melalui `SellerReportRequest` + `RejectsUnknownQueryFields`. Query asing dan nilai periode tidak valid dibalas 422.

### Props Inertia

- `period: '7d' | '30d' | '90d'`
- `period_options: list<{value: string, label: string}>`
- `range: {from: string, to: string}` (format `Y-m-d`)
- `summary: {revenue: int, total_orders: int, completed_orders: int}`
- `top_products: list<{product_id: string | null, product_name: string, unit: string, quantity_sold: int, revenue: int}>` (maksimal 5)

### Halaman dan Elemen Uji

- `seller/reports/index`:
    - Heading `Laporan Penjualan` dan deskripsi singkat.
    - Form filter dalam `<search aria-label="Filter periode laporan">` dengan `<form method="get">`, `<fieldset>` + `<legend>Periode laporan</legend>`, tiga radio `name="period"` (`data-test="report-period-7d"`, `report-period-30d`, `report-period-90d`) di dalam label `data-test="report-period-label-<value>"` (min tinggi 44px), dan tombol `Terapkan periode` `data-test="report-period-submit"`.
    - Rentang tanggal `data-test="report-range"` (format tanggal Indonesia).
    - Ringkasan `data-test="report-revenue"`, `report-total-orders`, `report-completed-orders`.
    - Tabel semantic `<table>` dengan caption/heading `Produk Terlaris`, baris `data-test="report-top-product-row"`, kolom produk, jumlah terjual, omzet; empty state `data-test="report-top-products-empty"`.
- Dashboard Seller: tautan `data-test="dashboard-seller-report-link"` menuju `/seller/reports`.
- Navigasi: item `Laporan Penjualan` (`nav-seller-reports`) hanya untuk Seller aktif di sidebar; `mobile-account-seller-reports` di sheet akun mobile.

## Keamanan dan Privasi

- Route memakai `auth`, `verified`, `seller`; `Gate::authorize('seller')` di controller.
- Tidak ada ID Seller di route/query; semua query menggunakan `$request->user()->id`.
- `SellerReportRequest` menolak query asing (termasuk `seller_id`) 422.
- Props hanya berisi angka agregat dan snapshot produk; tidak ada nama/email/telepon/alamat/ID Buyer atau data user lain.
- Angka tidak dapat dimanipulasi client; periode dibatasi enum server.
- Tidak ada `dangerouslySetInnerHTML`; teks produk dirender sebagai teks React.

## Seam Pengujian

| Area                   | Level       | Cakupan                                                                                                  | Tidak dicakup                 |
| ---------------------- | ----------- | -------------------------------------------------------------------------------------------------------- | ----------------------------- |
| Enum periode           | Unit        | Label, days, default, range tanggal (awal/akhir hari, bulan/tahun), options                              | Database, route               |
| Otorisasi dan validasi | Integration | Guest redirect, Buyer/Seller suspended/Admin 403, periode invalid 422, query asing 422, no side effect   | Browser                       |
| Metrik dan agregasi    | Integration | Omzet hanya completed, total/selesai, periode 7/30/90, batas hari, produk terlaris urut + limit 5, empty | Layar nyata                   |
| Privasi dan isolasi    | Integration | Data Seller lain tidak ikut, PII Buyer tidak ada di props/HTML                                           | Screen reader                 |
| Query performance      | Integration | Jumlah query konstan terhadap jumlah order, agregasi DB, top products <= 5, index ada                    | Benchmark produksi            |
| Regresi modul existing | Regression  | Alur order selesai/batal, dashboard, katalog, akses lintas pengguna, laporan Seller lain tidak berubah   | Fitur masa depan              |
| Alur browser Seller    | E2E         | Login Seller, buat produk/order selesai, buka laporan, filter periode, lihat omzet/produk, mobile 390px  | Semua kombinasi input invalid |

Perintah verifikasi:

- `/tmp/opencode/ms12/php artisan test --compact tests/Unit/Seller/SalesPeriodTest.php`
- `/tmp/opencode/ms12/php artisan test --compact tests/Integration/Seller/SellerSalesReportIntegrationTest.php`
- `/tmp/opencode/ms12/php artisan test --compact tests/Regression/SellerSalesReportRegressionTest.php`
- `BASE_URL=http://127.0.0.1:8012 bash tests/E2E/ms-12-seller-sales-report.sh`
- `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`

## Kriteria Penerimaan

1. Guest diarahkan login pada `/seller/reports`; Buyer biasa, Seller suspended, dan Admin non-Seller mendapat 403; Seller aktif mendapat 200.
2. Default periode `30d`; `7d`, `30d`, `90d` memfilter order berdasarkan `created_at` dengan batas awal/akhir hari; nilai periode lain dan query asing (termasuk `seller_id`) 422.
3. Omzet hanya menjumlahkan `total_amount` order `completed`; order pending/accepted/processing/ready_for_pickup/rejected/cancelled tidak menambah omzet; `total_orders` menghitung semua order periode; `completed_orders` menghitung yang selesai.
4. Produk terlaris hanya dari order `completed` di periode, diurutkan kuantitas menurun lalu omzet menurun lalu nama menaik, maksimal 5, memakai snapshot nama/unit, dan produk terhapus (`product_id` null) tetap tampil.
5. Seller hanya melihat data miliknya; order Seller lain tidak memengaruhi angka; props dan HTML tidak memuat data Buyer.
6. Laporan kosong menampilkan `revenue=0`, `total_orders=0`, `completed_orders=0`, `top_products=[]`, dan empty state.
7. Query laporan konstan terhadap jumlah order, memakai agregasi database, dan index `orders (seller_id, status, created_at)` tersedia.
8. Halaman baru responsif 390px tanpa overflow, target sentuh >=44px, label/heading/table semantic, dan tautan navigasi tersedia untuk Seller.
9. Test Unit, Integration, Regression, E2E dan seluruh quality gate lulus.

## Hasil Verifikasi (23 Desember 2026)

- Unit: `/tmp/opencode/ms12/php artisan test --compact tests/Unit/Seller/SalesPeriodTest.php` -> 4 passed (16 assertions).
- Integration: `/tmp/opencode/ms12/php artisan test --compact tests/Integration/Seller/SellerSalesReportIntegrationTest.php` -> 8 passed (186 assertions, warning `.env` lingkungan).
- Regression: `/tmp/opencode/ms12/php artisan test --compact tests/Regression/SellerSalesReportRegressionTest.php` -> 3 passed (75 assertions, warning `.env` lingkungan).
- Suite PHP penuh: `/tmp/opencode/ms12/php artisan test --compact` -> 543 test dieksekusi, 67 passed + 476 warnings (seluruh warning `file_get_contents(/app/.env)` karena worktree lokal tidak memiliki `.env`; 0 failure/error), 6656 assertions.
- Backend gates: `/tmp/opencode/ms12/php vendor/bin/pint --parallel --test` PASS (303 files), `/tmp/opencode/ms12/php vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> `[OK] No errors`.
- Frontend gates: `bun run check` PASS (format, ESLint, knip, jscpd 0 clone baru), `bun run types:check` PASS, `WAYFINDER_COMMAND="/tmp/opencode/ms12/php artisan wayfinder:generate" bun run build` PASS.
- E2E: `BASE_URL=http://127.0.0.1:8012 bash tests/E2E/ms-12-seller-sales-report.sh` -> PASS (completed order -> seller report -> period filter -> mobile 390px -> buyer tidak melihat tautan Seller).
- Catatan lingkungan: PHP CLI host tidak tersedia; test PHP/Pint/PHPStan dan server E2E memakai container `localhost/sitani-dev:latest` + PostgreSQL 19 di port 55432 (`sitani_test`, `sitani_e2e`). `.env` tidak dibuat di worktree karena akses file tersebut diblokir kebijakan; test tetap lulus tanpa failure.
- `.jscpd-baseline.json` diperbarui karena sidik jari clone bergeser setelah penambahan file; clone yang tersisa adalah boilerplate `rules()` antara dua file lama yang tidak diubah, bukan logika baru.
- `security-audit` diff review dijalankan sebelum push.
