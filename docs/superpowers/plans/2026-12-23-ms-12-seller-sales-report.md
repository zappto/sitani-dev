# MS-12 Dashboard & Laporan Penjualan Seller Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development atau superpowers:executing-plans untuk mengerjakan rencana ini task-by-task. Langkah memakai checklist (`- [x]`) dan setiap task dimulai dari failing test (TDD).

**Goal:** Menyediakan laporan penjualan Seller aktif di `/seller/reports`: omzet, total/selesai pesanan, dan maksimal 5 produk terlaris dari order completed dalam periode `7d`/`30d`/`90d`, hanya untuk data milik Seller sendiri, dengan query agregasi database yang terindeks.

**Architecture:** Enum `SalesPeriod` menentukan preset periode dan rentang tanggal. Action query `GetSellerSalesReport` menjalankan dua query agregasi (orders dan order_items join orders) dengan batas limit 5. Controller thin memvalidasi query via FormRequest dengan `RejectsUnknownQueryFields`, otorisasi Seller via middleware/gate, dan mengirim props eksplisit ke halaman Inertia React. Halaman memakai komponen existing, table semantic, dan data-test.

**Tech Stack:** Laravel 13.47, PHP 8.3/8.4, Inertia v3, React 19.3, TypeScript strict, PostgreSQL 19, Pest 5, Pint, Larastan, ESLint, Vite+, agent-browser.

**Spec:** `docs/superpowers/specs/2026-12-23-ms-12-seller-sales-report.md`

## Global Constraints

- `declare(strict_types=1);` di semua file PHP baru.
- Jangan mengubah `resources/js/components/ui/*`, generated Wayfinder secara manual, migration yang sudah dirilis, atau `.env`.
- Tanpa `any`, type assertion, non-null assertion, suppression, komentar kode, atau `dangerouslySetInnerHTML`.
- Tanpa dependency baru; ikuti pola Enum/Action/FormRequest/Controller/Page existing.
- Query asing 422 lewat `RejectsUnknownQueryFields`; `period` hanya `7d`/`30d`/`90d`.
- Semua query dibatasi ke `$request->user()->id`; tidak ada data Buyer di props/HTML.
- Test PHP memakai PostgreSQL `sitani_test`; E2E memakai server lokal dan data unik per run.
- TDD: tulis test gagal, pastikan merah karena fitur belum ada, implementasi minimum, jalankan hijau, lalu regression.
- Sebelum menulis UI: terapkan panduan `modern-web-guidance` (forms + responsive table) dan `antislop` selama pengerjaan; UI mobile-first 390px, target sentuh >=44px, token desain existing.
- Sebelum selesai: `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, Pint, PHPStan, E2E, dan `security-audit` diff review.

## Review Focus

- IDOR dan isolasi Seller: tidak ada parameter Seller di URL; query `seller_id` asing harus 422; order Seller lain tidak boleh memengaruhi angka.
- Batas periode: order tepat di awal hari N-1 dan akhir hari hari ini ikut; di luar rentang tidak ikut; `period` invalid/asing 422.
- Omzet dan status: hanya order `completed` untuk omzet dan produk terlaris; order non-completed tetap dihitung di `total_orders` tetapi bukan omzet.
- Produk terlaris: urutan kuantitas -> omzet -> nama, limit 5, snapshot nama/unit tetap untuk produk nonaktif/dihapus (`product_id` null).
- Privasi: props dan HTML tidak memuat nama/email/telepon/alamat/ID Buyer; laporan kosong tetap 200 dengan angka 0 dan empty state.
- Performa: jumlah query konstan terhadap jumlah order; index komposit `orders (seller_id, status, created_at)` tersedia.

---

### Task 1: Unit - enum periode dan rentang tanggal

**Files:**

- Create: `tests/Unit/Seller/SalesPeriodTest.php`
- Create: `app/Enums/SalesPeriod.php`

**Interfaces:**

- `SalesPeriod` backed string enum: `Last7Days = '7d'`, `Last30Days = '30d'`, `Last90Days = '90d'`.
- `label(): string`, `days(): int`, `range(CarbonImmutable $today): array{from: CarbonImmutable, to: CarbonImmutable}`, `default(): self`, `static options(): list<array{value: string, label: string}>`.

- [x] **Step 1:** Tulis unit test gagal untuk label, days, default `30d`, options berurutan `7d`,`30d`,`90d`, dan `range` dengan `CarbonImmutable::parse('2026-03-01 15:30:00')`: `7d` -> from `2026-02-23 00:00:00` to `2026-03-01 23:59:59`; `30d` -> from `2026-01-31 00:00:00`; `90d` -> from `2025-12-02 00:00:00`; uji juga akhir bulan kabisat (`2024-03-01` + `30d` -> `2024-02-01`).
- [x] **Step 2:** Jalankan `/tmp/opencode/ms12/php artisan test --compact tests/Unit/Seller/SalesPeriodTest.php`; pastikan merah karena enum belum ada.
- [x] **Step 3:** Implementasi `SalesPeriod` dengan `range` memakai `subDays($this->days() - 1)->startOfDay()` dan `endOfDay()`.
- [x] **Step 4:** Jalankan ulang unit test sampai hijau.

### Task 2: TDD Integration - otorisasi, route, validasi, laporan kosong

**Files:**

- Create: `database/migrations/2026_12_23_000000_add_ms12_seller_report_indexes.php`
- Create: `app/Http/Requests/Seller/SellerReportRequest.php`
- Create: `app/Actions/Seller/GetSellerSalesReport.php`
- Create: `app/Http/Controllers/Seller/ReportController.php`
- Modify: `routes/seller.php` (route `seller.reports.index`)
- Create: `tests/Integration/Seller/SellerSalesReportIntegrationTest.php`

**Interfaces:**

- Migration index `orders (seller_id, status, created_at)` dengan down yang menghapus index tersebut.
- `SellerReportRequest`: authorize auth; `RejectsUnknownQueryFields`; rules `period => ['nullable', Rule::enum(SalesPeriod::class)]`; helper `period(): SalesPeriod` mengembalikan enum atau default.
- `ReportController@index(SellerReportRequest $request, GetSellerSalesReport $report): Response`: `Gate::authorize('seller')`; render `seller/reports/index` dengan props `period`, `period_options`, `range` (`from`/`to` format `Y-m-d`), `summary`, `top_products`.
- `GetSellerSalesReport::handle(User $seller, SalesPeriod $period): array` mengembalikan props laporan.

- [x] **Step 1:** Tulis integration test gagal: Guest GET `/seller/reports` redirect login; Buyer biasa, Admin non-Seller, Seller suspended, dan Seller dengan akun suspended ditolak 403; Seller aktif mendapat 200 dengan component `seller/reports/index`, `period=30d`, `period_options` 3 item, `range` terisi, `summary` `{revenue:0,total_orders:0,completed_orders:0}`, `top_products=[]`; `period=invalid`, `period=365d`, `seller_id=<uuid>`, `page=1` ditolak 422 tanpa efek samping.
- [x] **Step 2:** Jalankan `/tmp/opencode/ms12/php artisan test --compact tests/Integration/Seller/SellerSalesReportIntegrationTest.php`; pastikan merah karena route/controller/request belum ada.
- [x] **Step 3:** Implementasi migrasi index, request, enum wiring, action minimal (dua query agregasi), controller, route.
- [x] **Step 4:** Jalankan ulang test sampai hijau.

### Task 3: TDD Integration - metrik, periode, produk terlaris, isolasi, privasi, performa

**Files:**

- Modify: `app/Actions/Seller/GetSellerSalesReport.php`
- Modify: `tests/Integration/Seller/SellerSalesReportIntegrationTest.php`

**Interfaces:**

- Query summary: `DB::table('orders')` filter `seller_id`, rentang `created_at`, `selectRaw` COUNT/SUM CASE completed, cast int.
- Query top products: `DB::table('order_items')` join `orders` on `order_id`, filter `orders.seller_id`, `orders.status='completed'`, rentang `orders.created_at`, group `order_items.product_id, order_items.product_name, order_items.unit`, order `quantity_sold desc, revenue desc, order_items.product_name asc`, limit 5, cast int.

- [x] **Step 1:** Tambah integration test gagal: campuran status order (pending/accepted/processing/ready_for_pickup/completed/rejected/cancelled) -> `revenue` hanya total order completed, `total_orders` semua, `completed_orders` hanya completed; order Seller lain dan Buyer lain diabaikan; boundary waktu (`travelTo`/`created_at` awal 7d dan akhir hari ini masuk, 1 detik sebelum from dan besok tidak masuk) pada period `7d`/`30d`/`90d`; top products hanya completed, urut kuantitas lalu omzet lalu nama, limit 5, snapshot nama/unit, produk nonaktif dan `product_id=null` (produk terhapus) tetap tampil; props & HTML tidak memuat nama/email/telepon/alamat Buyer; jumlah query laporan konstan saat 2 order vs 30 order (catat query yang menyentuh `orders`/`order_items`) dan top products <= 5; `Schema::hasIndex('orders', ['seller_id','status','created_at'])` benar.
- [x] **Step 2:** Jalankan integration test; pastikan bagian metrik/top products/limit merah sampai implementasi lengkap.
- [x] **Step 3:** Lengkapi `GetSellerSalesReport` sampai semua test hijau tanpa mengubah test lama.
- [x] **Step 4:** Jalankan ulang integration test dan test Dashboard existing.

### Task 4: UI - halaman laporan Seller dan navigasi

**Files:**

- Create: `resources/js/pages/seller/reports/index.tsx`
- Create: `resources/js/types/report.ts`
- Modify: `resources/js/types/index.ts` (export report types)
- Modify: `resources/js/lib/app-navigation.ts` (item `nav-seller-reports` untuk Seller aktif)
- Modify: `resources/js/components/mobile/mobile-account-sheet.tsx` (item `mobile-account-seller-reports`)
- Modify: `resources/js/pages/dashboard.tsx` (tautan `dashboard-seller-report-link` di area Seller)
- Modify: `resources/js/lib/date.ts` (helper format tanggal laporan)
- Generate: Wayfinder route `resources/js/routes/seller/reports` via `php artisan wayfinder:generate` / build

- [x] **Step 1:** Terapkan panduan Modern Web Guidance (`forms`: `<search>`, `<form method="get">`, label terlihat, tombol submit eksplisit; `responsive-table`: table semantic, caption, wrapper scroll/aksesibel) dan antislop during (token warna existing, tanpa em dash, target sentuh >=44px, mobile 390px).
- [x] **Step 2:** Implementasi halaman dengan filter periode GET, ringkasan tiga kartu (`StatCard` atau kartu lokal), tabel produk terlaris semantic dengan baris header, empty state, dan `data-test` sesuai spec.
- [x] **Step 3:** Tambahkan tipe `SellerReportProps`, `SalesPeriodValue`, `TopProduct`; tautan navigasi sidebar/mobile dan dashboard Seller.
- [x] **Step 4:** Jalankan `bun run types:check`, `bun run check`, `bun run build`; perbaiki sampai hijau.

### Task 5: Regression test

**Files:**

- Create: `tests/Regression/SellerSalesReportRegressionTest.php`

**Interfaces:**

- Alur nyata: create order -> Seller accept/process/complete -> laporan berisi omzet dan produk; create order lain lalu Buyer cancel -> stok kembali dan tidak menambah omzet; dashboard Seller tetap berfungsi dan memiliki tautan laporan; katalog/produk existing tetap; akses Buyer/Seller lain tetap 403.

- [x] **Step 1:** Tulis regression test: order selesai lewat route existing (`orders.store`, `seller.orders.update-status`) menambah omzet/top product; order dibatalkan tidak menambah omzet dan stok konsisten; laporan Seller B tidak terpengaruh order Seller A; dashboard existing tetap mengembalikan props lama + tidak error; Guest/Buyer tetap ditolak.
- [x] **Step 2:** Jalankan regression test bersama `tests/Integration/Order`, `tests/Integration/Dashboard`, `tests/Regression/OrderRegressionTest.php`; pastikan hijau dan tidak ada test existing yang dilemahkan.

### Task 6: E2E browser

**Files:**

- Create: `tests/E2E/ms-12-seller-sales-report.sh`

- [x] **Step 1:** Tulis skenario bash + agent-browser: registrasi & verifikasi Seller, aktivasi Seller, buat produk, daftar & verifikasi Buyer, buat order, Seller accept/process/complete, buka `/seller/reports`, verifikasi `report-range`, omzet, total/selesai pesanan, produk terlaris, ganti periode ke `7d`/`90d` dan pastikan filter bekerja, verifikasi Buyer/Seller lain tidak bisa akses (403/redirect), mobile 390px tanpa overflow, target sentuh >=44px, tidak ada page error.
- [x] **Step 2:** Jalankan terhadap server lokal worktree (`BASE_URL=http://127.0.0.1:8012`) dengan database `sitani_e2e` ter-migrate + seed kategori; perbaiki bug yang ditemukan dengan failing test lebih dulu.
- [x] **Step 3:** Jalankan ulang E2E sampai PASS.

### Task 7: Dokumentasi, verifikasi, commit, PR

**Files:**

- Modify: `docs/product-decisions.md` (MS-12-01..MS-12-05)
- Modify: `docs/milestones.md` (MS-12 selesai + bukti)
- Modify: `docs/superpowers/specs/2026-12-23-ms-12-seller-sales-report.md` (hasil verifikasi)
- Modify: `package.json` (script `test:e2e:ms-12` opsional jika mengikuti pola existing)

- [x] **Step 1:** Catat keputusan, hasil test, dan catatan lingkungan di dokumen.
- [x] **Step 2:** Jalankan quality gate lengkap: `/tmp/opencode/ms12/php artisan test --compact`, Pint, PHPStan, `bun run check`, `bun run types:check`, `bun run build`, E2E, dan `security-audit` diff review.
- [x] **Step 3:** Commit atomic, push branch `feat/ms-12-seller-sales-report`, buka PR ke `dev-zapp` dan laporkan URL PR.
