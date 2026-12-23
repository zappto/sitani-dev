# MS-13 Analytics, Rekomendasi Produk & Pencarian Geografis Lanjutan — Implementation Plan

**Goal:** Menyelesaikan MS-13: pipeline metrik agregat harian yang aman privasi, halaman Analitik Admin, rekomendasi produk deterministik, dan radius pencarian geografis berindeks dengan fallback.

**Architecture:** Tabel `analytics_daily_metrics` diisi command `analytics:build-daily` (Action `BuildDailyMetric`) di luar request; Admin membaca ringkasan + baris tersimpan lewat `Admin\AnalyticsController`. `RecommendProducts` menghitung rekomendasi read-only dari katalog eligible + agregat order selesai + rating visible. `ListCatalogProducts` memakai `GeoBoundingBox` (bounding box) + Haversine exact untuk radius opsional dengan fallback global.

**Tech Stack:** Laravel 13.47, PHP 8.3/8.4, Inertia v3, React 19.3, TypeScript strict, PostgreSQL 19, Pest 5, Pint, Larastan, ESLint, Vite+, agent-browser.

**Spec:** `docs/superpowers/specs/2026-12-23-ms-13-analytics-recommendations-geo.md`

## Global Constraints

- `declare(strict_types=1);` di semua file PHP baru.
- Jangan mengubah `resources/js/components/ui/*`, generated Wayfinder, migration yang sudah dirilis, atau `.env`.
- Tanpa `any`, type assertion, non-null assertion, suppression, komentar kode, atau `dangerouslySetInnerHTML`.
- Tanpa dependency baru.
- Field sensitif dan agregat ditentukan server; query/field asing 422.
- Test PHP memakai PostgreSQL 19; E2E memakai server lokal dan data unik per run.
- TDD: tulis test gagal → implementasi minimum → test hijau → refactor/regression.
- Sebelum UI: ikuti panduan `modern-web-guidance` (form/table semantic, label, status) dan `antislop` mode during.
- Sebelum selesai: `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, Pint, PHPStan, E2E, `EXPLAIN` measurement, `security-audit` diff review.

## Review Focus

- Privasi: tidak ada PII (nama, email, telepon, ID user/buyer/seller, IP, cookie) di metrik, props analitik, atau rekomendasi; halaman analitik hanya Admin.
- Resource bound: build satu hari per run, query memakai rentang tanggal dan index; halaman Admin maksimal 90 baris; rekomendasi limit 4 dengan query count terbatas.
- Determinisme rekomendasi: urutan stabil untuk data sama; fallback ke eligible lain; produk nonaktif/stok 0/Seller suspended/current tidak pernah muncul.
- Radius: perilaku tanpa radius tidak berubah; fallback global saat lokal kosong; validasi radius + koordinat ketat; helper bounding box benar pada lintang tinggi/kutub.
- Tidak ada mutasi pada harga/stok/status/kepemilikan dari analitik, rekomendasi, atau radius.
- UI baru 390px tanpa overflow, target sentuh ≥ 44px, error/empty state tersedia.

---

### Task 1: Unit — GeoBoundingBox dan CatalogSearchData radius

**Files:**

- Create: `tests/Unit/Analytics/GeoBoundingBoxTest.php`
- Create: `tests/Unit/Catalog/CatalogRadiusDataTest.php`
- Create: `app/Support/GeoBoundingBox.php`
- Modify: `app/Data/CatalogSearchData.php` (`radiusKm`, `hasRadius`)

**Step 1:** Tulis unit test gagal: bounding box normal (Semarang radius 10), clamp lintang/bujur, lintang tinggi (delta bujur membesar/penuh), radius <= 0 melempar `InvalidArgumentException`; `CatalogSearchData::fromValidated` membaca `radius_km` sebagai integer/null dan `hasRadius()` hanya true bila radius + koordinat ada.
**Step 2:** Jalankan test unit; pastikan merah.
**Step 3:** Implementasi `GeoBoundingBox` dan field DTO.
**Step 4:** Jalankan ulang sampai hijau.

- [x] Selesai

### Task 2: TDD Integration — skema, indeks, pipeline metrik harian

**Files:**

- Create: `database/migrations/2026_12_23_000000_create_analytics_daily_metrics_and_search_indexes.php`
- Create: `app/Models/AnalyticsDailyMetric.php`
- Create: `app/Http/Resources/AnalyticsDailyMetricResource.php`
- Create: `app/Actions/Analytics/BuildDailyMetric.php`
- Create: `app/Actions/Analytics/PruneDailyMetrics.php`
- Modify: `routes/console.php` (command `analytics:build-daily`, `analytics:prune`, jadwal)
- Create: `tests/Integration/Analytics/BuildDailyMetricIntegrationTest.php`

**Step 1:** Tulis integration test gagal: event harian hanya menghitung user/produk/order dalam hari UTC; order completed/cancelled/rejected dihitung dari `order_status_histories` hari itu; GMV hanya order completed hari itu; snapshot aktif/stok habis/pending/Seller aktif/laporan open sesuai definisi; build ulang idempotent; tanggal invalid/future/>365 hari ditolak; prune menghapus >365 hari dan mempertahankan batas; command exit 0/1; query count build <= 15 pada data besar (mis. 100+ order/produk).
**Step 2:** Jalankan test; pastikan merah.
**Step 3:** Implementasi migration (tabel + index), model, resource, action, command, schedule.
**Step 4:** Jalankan ulang sampai hijau.

- [x] Selesai

### Task 3: TDD Integration — halaman Analitik Admin

**Files:**

- Create: `app/Http/Requests/Admin/AnalyticsRequest.php`
- Create: `app/Http/Controllers/Admin/AnalyticsController.php`
- Modify: `routes/admin.php` (`admin.analytics.index`)
- Create: `tests/Integration/Analytics/AdminAnalyticsIntegrationTest.php`

**Step 1:** Tulis integration test gagal: Guest redirect login; Buyer/Seller 403; Admin 200; default period 30; period 7/30/90 membatasi baris & ringkasan; ringkasan menjumlah event dan memakai snapshot baris terbaru; tanpa data → props nol/daftar kosong; period invalid/query asing 422; props tidak memuat PII.
**Step 2:** Jalankan test; pastikan merah.
**Step 3:** Implementasi request, controller, route.
**Step 4:** Jalankan ulang sampai hijau.

- [x] Selesai

### Task 4: TDD Integration — rekomendasi produk

**Files:**

- Create: `app/Actions/Recommendations/RecommendProducts.php`
- Modify: `app/Http/Controllers/CatalogController.php` (`show` mengirim `recommendations`)
- Create: `tests/Integration/Recommendations/ProductRecommendationsIntegrationTest.php`

**Step 1:** Tulis integration test gagal: maksimal 4; bukan produk saat ini; hanya katalog eligible + stok > 0; kategori sama diprioritaskan; kuantitas terjual completed menurunkan prioritas dengan benar; rating visible memengaruhi urutan; seri deterministik; fallback lintas kategori saat sekategori kurang; kosong saat tidak ada produk lain; produk nonaktif/stok 0/Seller suspended tidak muncul; harga/stok/status tidak berubah; Guest vs Buyer identik; tidak ada PII pembeli; query count bounded pada data besar.
**Step 2:** Jalankan test; pastikan merah.
**Step 3:** Implementasi action + controller.
**Step 4:** Jalankan ulang sampai hijau.

- [x] Selesai

### Task 5: TDD Integration — radius pencarian geografis & fallback

**Files:**

- Create: `app/Data/CatalogSearchResult.php`
- Modify: `app/Http/Requests/Catalog/CatalogRequest.php` (`radius_km`)
- Modify: `app/Actions/Catalog/ListCatalogProducts.php` (bounding box + exact radius + fallback)
- Modify: `app/Http/Controllers/CatalogController.php` (`location_fallback`, `filters.radius_km`)
- Create: `tests/Integration/Catalog/CatalogRadiusSearchIntegrationTest.php`

**Step 1:** Tulis integration test gagal: radius memfilter produk di dalam radius dan mengurutkan jarak; batas inklusif; produk tanpa koordinat tidak masuk; hasil lokal kosong → fallback global + `location_fallback=true`; tanpa radius tetap perilaku lama; kombinasi keyword/kategori/harga; validasi radius invalid (0, -1, 501, desimal, non-numerik, tanpa koordinat) 422; query count <= 8; data besar (banyak produk grid) mengembalikan hasil benar dan terbatas.
**Step 2:** Jalankan test; pastikan merah.
**Step 3:** Implementasi DTO hasil, request, action, controller.
**Step 4:** Jalankan ulang sampai hijau.

- [x] Selesai

### Task 6: UI — halaman Analitik Admin, navigasi, rekomendasi detail produk, radius katalog

**Files:**

- Create: `resources/js/pages/admin/analytics/index.tsx`
- Modify: `resources/js/pages/products/show.tsx` (section Produk Serupa + empty state)
- Modify: `resources/js/pages/products/index.tsx` (fallback notice + prop)
- Modify: `resources/js/components/catalog/catalog-filter-form.tsx` (field radius)
- Modify: `resources/js/components/catalog/catalog-product-card.tsx` (bila perlu data-test optional, tanpa ubah tampilan)
- Modify: `resources/js/types/admin.ts`, `resources/js/types/catalog.ts`
- Modify: `resources/js/lib/app-navigation.ts`, `resources/js/components/mobile/mobile-account-sheet.tsx`, `resources/js/pages/admin/dashboard.tsx`

**Step 1:** Terapkan panduan modern-web-guidance + antislop; reuse `AdminPageShell`, `Heading`, `AdminEmptyState`, `StatCard`, `CatalogProductCard`, `formatRupiah`, token existing.
**Step 2:** Implementasi halaman/komponen dengan data-test sesuai spec; period links memakai route existing; tidak ada `any`/assertion/suppression.
**Step 3:** Jalankan `bun run types:check`, `bun run check`, `bun run build` (Wayfinder regenerate untuk route baru).

- [x] Selesai

### Task 7: Regression test

**Files:**

- Create: `tests/Regression/AnalyticsRecommendationRegressionTest.php`

**Step 1:** Tulis regression test yang mengunci: urutan jarak default tanpa radius (Haversine + produk tanpa koordinat di akhir), filter/kata kunci tetap; detail produk tetap memuat kontrak lama (product, seller, reviews); rekomendasi read-only dan tidak bocor ke halaman publik lain; order flow existing tetap mengurangi stok satu kali; dashboard/admin summary existing tetap ada; metrik selaras dengan ringkasan admin.
**Step 2:** Jalankan bersama test katalog/pesanan/admin terkait; pastikan hijau.
**Step 3:** Perbaiki regresi tanpa melemahkan test.

- [x] Selesai

### Task 8: E2E browser + pengukuran performa database

**Files:**

- Create: `tests/E2E/ms-13-analytics-recommendations-geo.sh`
- Modify: `package.json` (script `test:e2e:ms-13`, masukkan ke `test:e2e`)
- Modify: `docs/superpowers/specs/2026-12-23-ms-13-analytics-recommendations-geo.md` (hasil `EXPLAIN` + verifikasi)

**Step 1:** Tulis skenario bash + agent-browser: Seller mendaftar & menambah dua produk satu kategori; Guest membuka detail produk dan melihat "Produk Serupa" menampilkan produk lain; Guest membuka katalog dengan lokasi + radius dan melihat fallback saat lokal kosong; Admin login → `/admin/analytics` (jalankan `analytics:build-daily` via env command) → kartu + baris metrik + periode 7; mobile 390px tanpa overflow; tidak ada page error.
**Step 2:** Ukur `EXPLAIN (ANALYZE, BUFFERS)` query radius sebelum/sesudah index dan query build harian pada dataset sintetis; catat angka aktual.
**Step 3:** Jalankan E2E terhadap server lokal worktree + database bersih; perbaiki bug dengan test terlebih dahulu.

- [x] Selesai

### Task 9: Dokumentasi, quality gate, security review, PR

**Files:**

- Modify: `docs/product-decisions.md` (MS-13-01..07)
- Modify: `docs/milestones.md` (status MS-13 selesai + bukti)
- Modify: spec (Hasil Pengukuran + Hasil Verifikasi)

**Step 1:** Catat keputusan, hasil pengukuran, hasil test, dan catatan lingkungan.
**Step 2:** Jalankan quality gate lengkap: `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, E2E, `security-audit` diff review.
**Step 3:** Commit, push branch, buka PR ke `dev-zapp`.

- [x] Selesai
