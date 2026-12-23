# Spec MS-13 - Analytics Lanjutan, Rekomendasi Produk & Pencarian Geografis Lanjutan

Status: Diimplementasikan
Milestone: MS-13 (Future/Phase 4)
Referensi PRD: PRD Bab 10 Phase 4, Bab 13, OQ-02/OQ-03 lanjutan, NFR-SEC-01..07, NFR-PERF-01..04, NFR-UX-01..05
Referensi aturan: `AGENTS.md`, `docs/rules/laravel-rules.md`, `docs/rules/typescript-rules.md`, `docs/rules/react-rules.md`, `docs/design-tokens.md`
Prasyarat: MS-00..MS-12 (MS-12 tidak menjadi dependency kode; MS-13 hanya memakai tabel domain existing)
Keputusan terkait: `docs/product-decisions.md` (MS-13-01..MS-13-07)

## Tujuan

Menambahkan tiga kemampuan pasca-MVP yang tetap aman privasi dan terukur:

1. Pipeline metrik agregat harian yang dijalankan di luar request pengguna dan dibaca Admin lewat halaman Analitik.
2. Rekomendasi produk non-personalisasi ("Produk Serupa") dengan fallback deterministik dan evaluasi kualitas.
3. Pencarian geografis lanjutan berupa radius opsional berbasis bounding box berindeks dengan fallback global.

Definisi selesai:

1. Tabel `analytics_daily_metrics` menyimpan metrik event harian dan snapshot operasional tanpa PII; command `analytics:build-daily` idempotent dan `analytics:prune` menghapus baris lebih tua dari 365 hari.
2. Admin dapat membuka `/admin/analytics` untuk periode 7/30/90 hari; halaman hanya membaca baris tersimpan (maksimal 90 baris), menolak periode/query asing 422, dan kosong tanpa error saat belum ada data.
3. Detail produk menampilkan maksimal 4 produk rekomendasi yang eligible, diurutkan deterministik, fallback ke produk aktif lain, dan tidak mengubah harga/stok/status/hak akses.
4. Katalog menerima `radius_km` (1..500) yang memfilter dengan bounding box berindeks + Haversine; bila hasil lokal kosong, hasil global tetap ditampilkan dengan penanda `location_fallback`.
5. Test Unit, Integration, Regression, dan E2E lulus murni tanpa suppression; Pint, PHPStan, ESLint, TypeScript, `bun run check`, `bun run build`, dan test PHP penuh lulus.
6. Dampak performa database diukur dengan `EXPLAIN (ANALYZE, BUFFERS)` sebelum/sesudah indeks dan dicatat pada bagian Hasil Pengukuran.

## Ruang Lingkup

### Termasuk

- Tabel `analytics_daily_metrics`, model, resource, action build/prune, dua command Artisan, dan jadwal harian/mingguan di `routes/console.php`.
- Halaman Admin `/admin/analytics` (controller, request, resource, halaman React, tautan navigasi sidebar/mobile/dashboard).
- Action `RecommendProducts` + section "Produk Serupa" pada detail produk (memakai ulang `CatalogProductCard` dan `CatalogProductResource`).
- Radius opsional pada katalog: request validation, `CatalogSearchData`, `GeoBoundingBox`, fallback, UI field + pemberitahuan fallback, tipe TypeScript.
- Migration indeks database untuk pencarian radius dan query metrik.
- Test Unit, Integration, Regression, E2E serta dokumentasi keputusan, spec, plan, milestone, dan bukti pengukuran.

### Tidak Termasuk

- Tracking perilaku individual, cookie analitik, fingerprint, IP/user agent, event log mentah, atau consent banner.
- Rekomendasi personalisasi berbasis riwayat pengguna, A/B testing live, atau machine learning.
- Metrik pendapatan komisi, biaya promosi, biaya operasional, conversion rate, dan repeat order rate (butuh MS-15/payment gateway dan kebijakan consent lanjutan).
- Ekstensi PostgreSQL khusus (PostGIS/earthdistance/cube) atau dependency baru.
- Mengubah `resources/js/components/ui/*`, migration yang sudah dirilis, atau `.env`.

## Keputusan Desain (MS-13)

| ID       | Keputusan                            | Nilai                                                                                                                                                                                                                                                                                                                                                            | Alasan dan dampak                                                                                                                                                               |
| -------- | ------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| MS-13-01 | Metrik agregat harian                | Satu baris per tanggal UTC di `analytics_daily_metrics`. Event harian: `new_users`, `new_products`, `orders_created`, `orders_completed`, `orders_cancelled`, `orders_rejected`, `gmv`. Snapshot saat komputasi: `active_products`, `out_of_stock_products`, `pending_orders`, `active_sellers`, `open_reports`.                                                 | Definisi eksplisit dan dapat dihitung ulang dari tabel domain; tidak menyimpan identitas individu. Event berbasis timestamp agar akurat per hari; snapshot dipisahkan maknanya. |
| MS-13-02 | Privasi, consent, dan retensi        | Hanya agregat anonim; tanpa user/buyer/seller ID, nama, email, telepon, IP, cookie, atau event mentah. Retensi 365 hari; `analytics:prune` menghapus baris lebih tua. Tidak ada consent prompt karena tidak ada tracking individual; personalisasi di masa depan wajib opt-in eksplisit.                                                                         | Memenuhi bullet privasi MS-13 dan NFR-SEC-06 tanpa menambah beban UI consent yang belum dibutuhkan.                                                                             |
| MS-13-03 | Pipeline di luar request             | Command `analytics:build-daily {date?}` menghitung satu hari per eksekusi (default hari ini UTC) dalam jendela `[D 00:00 UTC, D+1 00:00 UTC)`, idempotent `updateOrCreate`; tanggal harus `Y-m-d` valid, tidak di masa depan, dan tidak lebih tua dari 365 hari. Dijadwalkan `dailyAt('00:15')`. `analytics:prune` mingguan.                                     | Admin hanya membaca baris tersimpan; request pengguna tidak pernah menjalankan agregasi berat. Satu hari per run membatasi memori dan waktu query.                              |
| MS-13-04 | Halaman Analitik Admin               | `GET /admin/analytics?period=7                                                                                                                                                                                                                                                                                                                                   | 30                                                                                                                                                                              | 90`(default 30), middleware`auth`, `verified`, `admin`, Gate `admin`. Mengembalikan ringkasan (jumlah event dalam periode + snapshot terbaru) dan daftar metrik maksimal 90 baris. Query/params asing atau periode invalid 422. Tanpa baris → empty state. | Hanya membaca maksimal 90 baris tersimpan; tidak ada query agregasi tabel besar di request. |
| MS-13-05 | Rekomendasi produk non-personalisasi | Detail produk menampilkan maksimal 4 "Produk Serupa". Eligible: `visibleInCatalog()`, `stock > 0`, bukan produk saat ini. Urutan: kategori sama (bila ada) → total kuantitas terjual dari order `completed` → rating rata-rata ulasan `visible` → `created_at` desc → `id` desc. Fallback: produk eligible lain dengan urutan yang sama; kosong bila tidak ada.  | Deterministik, tidak butuh data pribadi/consent, tetap relevan lewat kategori, popularitas agregat, dan rating; data dibatasi `CatalogProductResource` tanpa PII.               |
| MS-13-06 | Radius geografis opsional            | Query `radius_km` integer 1..500 dan wajib bersama `latitude`+`longitude`. Filter memakai bounding box (`GeoBoundingBox`) + Haversine exact `<= radius`. Bila hasil 0 → fallback ke hasil global urutan jarak yang sama (tanpa radius) dan `location_fallback=true`. Tanpa radius, perilaku lama tidak berubah. Produk tanpa koordinat tidak masuk hasil radius. | Mempertahankan OQ-03 (tidak ada radius wajib, hasil wilayah lain tetap tersedia) sekaligus memberi filter lokal berindeks; fallback mencegah kebuntuan hasil.                   |
| MS-13-07 | Indeks & keamanan eksperimen         | Index baru: `products (status, latitude, longitude)`, `products (status, stock)`, `products (created_at)`, `users (created_at)`, `orders (created_at)`, `orders (status)`, `order_status_histories (new_status, created_at)`. Rekomendasi dan metrik bersifat read-only; tidak pernah mengubah harga, stok, status, atau otorisasi.                              | Mendukung bounding box, snapshot, dan metrik harian; memenuhi syarat "tidak memperlambat alur transaksi" dan "eksperimen tidak mengubah harga/stok/hak akses".                  |

## Data dan Kontrak

### Tabel `analytics_daily_metrics`

| Field                      | Tipe                         | Aturan                                                |
| -------------------------- | ---------------------------- | ----------------------------------------------------- |
| `date`                     | date primary                 | Tanggal UTC `Y-m-d`; unik                             |
| `new_users`                | unsignedInteger default 0    | User dibuat pada tanggal tersebut                     |
| `new_products`             | unsignedInteger default 0    | Produk dibuat pada tanggal tersebut                   |
| `orders_created`           | unsignedInteger default 0    | Order dibuat pada tanggal tersebut (semua status)     |
| `orders_completed`         | unsignedInteger default 0    | Transisi riwayat `completed` pada tanggal tersebut    |
| `orders_cancelled`         | unsignedInteger default 0    | Transisi riwayat `cancelled` pada tanggal tersebut    |
| `orders_rejected`          | unsignedInteger default 0    | Transisi riwayat `rejected` pada tanggal tersebut     |
| `gmv`                      | unsignedBigInteger default 0 | Jumlah `orders.total_amount` untuk order yang selesai |
| `active_products`          | unsignedInteger default 0    | Snapshot produk `visibleInCatalog()` saat komputasi   |
| `out_of_stock_products`    | unsignedInteger default 0    | Snapshot produk `visibleInCatalog()` stok 0           |
| `pending_orders`           | unsignedInteger default 0    | Snapshot order berstatus `pending`                    |
| `active_sellers`           | unsignedInteger default 0    | Snapshot Seller aktif dengan akun aktif               |
| `open_reports`             | unsignedInteger default 0    | Snapshot laporan berstatus `open`                     |
| `created_at`, `updated_at` | timestamp                    | Standar Eloquent                                      |

### Index baru (migration terpisah)

- `products (status, latitude, longitude)`, `products (status, stock)`, `products (created_at)`.
- `users (created_at)`.
- `orders (created_at)`, `orders (status)`.
- `order_status_histories (new_status, created_at)`.

### Route

| Method | Path               | Name                    | Middleware                  | Handler                           |
| ------ | ------------------ | ----------------------- | --------------------------- | --------------------------------- |
| GET    | `/admin/analytics` | `admin.analytics.index` | `auth`, `verified`, `admin` | `Admin\AnalyticsController@index` |

### Command

| Signature                       | Perilaku                                                                                                                                   |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| `analytics:build-daily {date?}` | Hitung dan simpan metrik satu tanggal; default hari ini UTC; sukses exit 0; tanggal invalid/future/terlalu lama exit 1 dengan pesan error. |
| `analytics:prune`               | Hapus baris `date` lebih tua dari 365 hari (sebelum tanggal hari ini UTC - 365 hari); exit 0.                                              |

Jadwal di `routes/console.php`: `analytics:build-daily` harian 00:15; `analytics:prune` mingguan Senin 01:00; keduanya `withoutOverlapping()`.

### Props Inertia (Resource)

- `admin/analytics/index`: `period` (`7`, `30`, atau `90`), `period_options` (`[7,30,90]`), `summary`:
    - event sums: `new_users`, `new_products`, `orders_created`, `orders_completed`, `orders_cancelled`, `orders_rejected`, `gmv` (integer, 0 bila kosong)
    - snapshot terbaru: `active_products`, `out_of_stock_products`, `pending_orders`, `active_sellers`, `open_reports` (integer, 0 bila belum ada baris)
    - `metrics`: list maksimal 90 item, urutan tanggal terbaru, tiap item berisi `date` (`Y-m-d`) + 12 field metrik di atas.
- `products/show`: tambah `recommendations: CatalogProduct[]` (maksimal 4, field sama dengan kartu katalog existing).
- `products/index`: tambah `filters.radius_km: number | null` dan `location_fallback: boolean`. Nilai `filters` lain tidak berubah.

### Action, Support, dan Request

- `App\Support\GeoBoundingBox::around(float $latitude, float $longitude, int $radiusKm): self` — bounding box konservatif Haversine (111.045 km/derajat; longitude delta memakai `abs(cos(lat))`; clamp lintang `[-90, 90]`, bujur `[-180, 180]`; dekat kutub memakai delta bujur penuh 180). Radius `<= 0` ditolak `InvalidArgumentException`.
- `App\Actions\Analytics\BuildDailyMetric::handle(string $date): AnalyticsDailyMetric` — validasi tanggal, hitung event + snapshot dalam jendela hari UTC, `updateOrCreate`, transaction.
- `App\Actions\Analytics\PruneDailyMetrics::handle(int $retentionDays = 365): int` — hapus baris lebih tua, kembalikan jumlah baris terhapus.
- `App\Actions\Recommendations\RecommendProducts::handle(Product $product, int $limit = 4): Collection` — query read-only eligible + agregat penjualan selesai + `ProductReviewQuery::applySummary`, urutan deterministik, limit.
- `App\Actions\Catalog\ListCatalogProducts::handle(CatalogSearchData $search): CatalogSearchResult` — `CatalogSearchResult` readonly berisi `LengthAwarePaginator $products` dan `bool $locationFallback`. Radius query memakai `GeoBoundingBox` + Haversine `<= radius`; hasil kosong → ulangi tanpa radius + `locationFallback=true`.
- `CatalogRequest` menambah `radius_km` (`nullable`, `integer`, `min:1`, `max:500`, wajib bersama koordinat lewat validasi `after`). `CatalogSearchData` menambah `?int $radiusKm`, `hasRadius(): bool`.
- `AnalyticsRequest extends AdminFormRequest` memakai `RejectsUnknownQueryFields`, rule `period` nullable integer `Rule::in([7, 30, 90])`.
- `AnalyticsDailyMetricResource` allowlist seluruh field metrik + `date`. `CatalogProductResource` dan `ProductDetailResource` tidak menambah PII.

### Halaman dan Elemen Uji

- `admin/analytics/index`: kartu ringkasan (`data-test="analytics-summary-gmv"`, `analytics-summary-orders-created`, `analytics-summary-orders-completed`, `analytics-summary-active-products`, `analytics-summary-pending-orders`, `analytics-summary-new-users`), tautan periode (`analytics-period-7`, `analytics-period-30`, `analytics-period-90`, `aria-current` untuk aktif), baris metrik (`analytics-metric-row`), empty state (`admin-analytics-empty`). Navigasi Admin: `nav-admin-analytics`, `mobile-account-admin-analytics`, `admin-analytics-link`.
- `products/show`: section `product-recommendations` dengan heading `Produk Serupa`, daftar kartu memakai ulang `CatalogProductCard`; empty state `product-recommendations-empty`.
- `products/index`: input `data-test="catalog-filter-radius"` (label "Jarak maksimum (km)"), pemberitahuan fallback `data-test="catalog-location-fallback"` saat `location_fallback=true`; input lokasi existing tetap.

## Keamanan dan Privasi

- Default deny: `/admin/analytics` memakai middleware `auth`, `verified`, `admin` + `Gate::authorize('admin')`; Buyer/Seller/Guest ditolak.
- Tidak ada PII di `analytics_daily_metrics`, props, atau HTML halaman analitik; hanya angka agregat dan tanggal.
- Rekomendasi tidak memakai identitas pembeli, tidak membaca cookie, dan hasilnya identik untuk Guest/Buyer/Seller/Admin.
- Semua input tervalidasi: `period` allowlist; query asing 422; `radius_km` integer 1..500 + koordinat valid; tanggal command divalidasi ketat.
- SQL hanya memakai binding; ekspresi jarak dibatasi parameter numerik tervalidasi; tidak ada nama kolom/sort dari user.
- Rekomendasi, metrik, dan radius adalah query read-only; tidak ada perubahan harga, stok, status, atau kepemilikan. Alur transaksi existing (`CreateOrder`, `TransitionOrderStatus`) tidak diubah.

## Evaluasi Kualitas Rekomendasi

Kriteria (diuji deterministik, tanpa A/B live):

1. **Eligibility 100%**: semua item eligible = `visibleInCatalog()`, `stock > 0`, dan bukan produk saat ini; tidak ada produk nonaktif, Seller suspended, atau stok habis.
2. **Category precision**: bila tersedia minimal 4 produk eligible sekategori, 4 rekomendasi teratas semuanya sekategori.
3. **Sinyal popularitas**: produk sekategori dengan kuantitas terjual lebih tinggi dari order `completed` ditempatkan lebih dulu.
4. **Fallback**: bila produk sekategori kurang dari 4, sisa diisi produk eligible lain; bila tidak ada produk lain, daftar kosong.
5. **Determinisme**: dua permintaan berturut-turut dan viewer berbeda menghasilkan urutan identik; seri dipecah oleh `id` desc.
6. **Read-only & privat**: harga/stok/status produk tidak berubah setelah permintaan; props tidak memuat data pembeli.

## Seam Pengujian

| Area                                     | Level       | Cakupan                                                                                                    | Tidak dicakup                       |
| ---------------------------------------- | ----------- | ---------------------------------------------------------------------------------------------------------- | ----------------------------------- |
| Bounding box                             | Unit        | Perhitungan normal, clamp lintang/bujur, dekat kutub, radius invalid                                       | Query database                      |
| Data radius katalog                      | Unit        | Parsing `radius_km` dan `hasRadius`                                                                        | Request HTTP                        |
| Pipeline metrik                          | Integration | Event harian per tanggal, filter batas hari, GMV, snapshot, idempotent, prune, validasi tanggal, command   | Scheduler berjalan nyata            |
| Halaman Analitik Admin                   | Integration | Otorisasi, period 7/30/90, query asing/invalid 422, ringkasan, snapshot, empty state, tanpa PII            | Tampilan browser                    |
| Rekomendasi produk                       | Integration | Eligibility, kategori, popularitas, rating, determinisme, fallback, empty, read-only, privasi, query count | Kualitas persepsi pengguna          |
| Radius & fallback katalog                | Integration | Filter radius, batas inklusif, fallback global, kombinasi filter, validasi, query count                    | Query planner nyata (diukur manual) |
| Regresi katalog/pesanan/admin            | Regression  | Urutan Haversine tanpa radius, filter/kata kunci, order stock, detail produk, review, admin                | Fitur MS-14+                        |
| Admin analitik + rekomendasi + radius UI | E2E         | Login Admin, periode, metrik tersimpan, rekomendasi tampil, radius field + fallback, mobile 390px          | Semua kombinasi input invalid       |

## Kriteria Penerimaan

1. `analytics:build-daily` menghitung metrik hari tertentu dari data ber-timestamp dalam hari UTC tersebut; data di luar hari, order belum selesai, dan status lain tidak masuk hitungan yang salah; GMV hanya dari order dengan transisi `completed` di hari itu.
2. Snapshot `active_products`, `out_of_stock_products`, `pending_orders`, `active_sellers`, `open_reports` konsisten dengan definisi existing pada saat komputasi; build ulang tanggal sama memperbarui baris yang sama tanpa duplikat.
3. Tanggal invalid, di masa depan, atau lebih tua dari 365 hari ditolak; `analytics:prune` menghapus baris di luar retensi dan mempertahankan batas 365 hari.
4. `/admin/analytics`: Guest redirect login; Buyer/Seller 403; Admin 200; `period` default 30, opsi 7/30/90 membatasi baris dan ringkasan; query asing/periode invalid 422; tanpa baris menampilkan props kosong/zero dan empty state; tidak ada PII di props/HTML.
5. Detail produk mengembalikan `recommendations` maksimal 4 sesuai urutan dan kriteria evaluasi; fallback berjalan; produk nonaktif/stok habis/Seller suspended/current tidak pernah muncul; harga/stok/status tidak berubah.
6. Katalog dengan `radius_km` memfilter produk dalam radius (inklusif) dan mengurutkan jarak; tanpa hasil lokal → fallback global dengan `location_fallback=true`; tanpa radius → perilaku dan urutan lama; validasi invalid 422; produk tanpa koordinat tidak masuk hasil radius.
7. UI Admin Analitik, field radius, fallback notice, dan rekomendasi responsif 390px tanpa overflow; target sentuh tombol/tautan ≥ 44px; navigasi sidebar/mobile/dashboard Admin ke Analitik tersedia.
8. Seluruh test Unit/Integration/Regression/E2E dan quality gate lulus; hasil `EXPLAIN (ANALYZE, BUFFERS)` sebelum/sesudah indeks dicatat.

## Hasil Pengukuran Performa

Lingkungan: PostgreSQL 19 (`sitani_perf`, container terisolasi pada port 55435), schema hasil migration MS-13, tabel `products` diisi 20.000 produk aktif dan 120 Seller aktif (seed `setseed(0.42)`, koordinat tersebar ±1 derajat dari Semarang). Query yang diukur adalah predikat katalog radius 10 km dari (-6.9903, 110.4229): `status = 'active'`, `EXISTS` Seller/akun aktif, bounding box lintang/bujur, Haversine `<= 10`, urutan jarak + `created_at DESC` + `id DESC`, `LIMIT 12 OFFSET 0`.

| Kondisi                                                                         | Rencana                                                                                                   | Execution time | Buffers                 |
| ------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------- | -------------: | ----------------------- |
| Sebelum index komposit (index `products (status, latitude, longitude)` dihapus) | `Seq Scan` pada `products` (19.874 baris tersaring filter; 126 lolos) + Sort                              |       4,360 ms | shared hit=624          |
| Sesudah index komposit                                                          | `Index Scan using products_status_latitude_longitude_index` (126 kandidat; 32 tersaring Haversine) + Sort |       1,347 ms | shared hit=299, read=13 |

Dampak: eksekusi query radius turun dari 4,360 ms menjadi 1,347 ms (sekitar 3,2x lebih cepat) dan buffer yang disentuh turun dari 624 menjadi 312 (299 hit + 13 read). `EXPLAIN (ANALYZE, BUFFERS)` lengkap tersimpan di `/tmp/opencode/ms13-explain-results.txt`. Tanpa radius, query tetap mengurutkan seluruh produk aktif berdasarkan jarak + `created_at` (perilaku OQ-03 tidak diubah) sehingga tidak memakai bounding box; fallback hanya dijalankan saat hasil radius kosong. Halaman Admin membaca maksimal 90 baris tersimpan dan pipeline membangun satu hari per command, jadi request pengguna tidak menjalankan agregasi.

## Hasil Verifikasi

- Unit: `php artisan test --compact tests/Unit/Analytics tests/Unit/Catalog/CatalogRadiusDataTest.php` -> 5 passed (19 assertions).
- Integration analitik: `php artisan test --compact tests/Integration/Analytics` -> 19 passed (162 assertions) mencakup pipeline, command, idempotensi, prune, validasi tanggal, otorisasi Admin, periode, query asing, empty state, privasi, dan query count data besar.
- Integration rekomendasi: `php artisan test --compact tests/Integration/Recommendations` -> 6 passed (135 assertions) mencakup eligibility, urutan kategori/penjualan/rating, determinisme, fallback, empty, read-only, privasi, dan query count katalog besar.
- Integration radius: `php artisan test --compact tests/Integration/Catalog/CatalogRadiusSearchIntegrationTest.php` -> 13 passed (139 assertions) mencakup filter radius, batas, fallback global, kombinasi filter, validasi, katalog kosong, dan data padat dengan query count terbatas.
- Regression: `php artisan test --compact tests/Regression/AnalyticsRecommendationRegressionTest.php` -> 3 passed (136 assertions).
- Suite PHP penuh: `php artisan test --compact` -> 574 passed (6970 assertions).
- Backend gates: `vendor/bin/pint --test` PASS (312 files); `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> `[OK] No errors`.
- Frontend gates: `bun run check` PASS (format, ESLint, knip, jscpd 0 new clone setelah baseline memperbarui boilerplate), `bun run types:check` PASS, `bun run build` PASS.
- E2E: `BASE_URL=http://127.0.0.1:8001 E2E_ARTISAN_CMD='podman exec -w /app sitani-ms13-e2e-app php artisan' bash tests/E2E/ms-13-analytics-recommendations-geo.sh` -> PASS (Seller membuat dua produk; rekomendasi tampil tanpa PII; radius + fallback katalog; pipeline `analytics:build-daily`; halaman Admin periode 7; mobile 390px tanpa overflow; tanpa page error).
- Security diff review: `security-audit` mode diff review terhadap `origin/dev-zapp` (gate `fail on high`, confidence `medium`): 0 findings, 0 blocking, exit 0. Laporan gate tersimpan di `/tmp/opencode/ms13-security-review/review-comment.md`.
- Catatan lingkungan: host tidak memiliki PHP CLI; test PHP/Pint/PHPStan dan server E2E memakai container image `localhost/sitani-dev:latest` (PHP 8.4 + PostgreSQL 19 pada `sitani-ms13-db` port 55435). E2E server dijalankan dengan `LOG_LEVEL=debug` dan cwd `public` agar link verifikasi email tercatat di log dan aset build tersaji.
- Catatan WARNING: `.jscpd-baseline.json` diperbarui untuk pola boilerplate baru (resource allowlist, cast model, dan request array); duplikasi aturan Seller aktif dihapus dengan scope `SellerProfile::scopeActiveWithActiveUser` yang dipakai pipeline metrik dan Dashboard Admin. Tidak ada perubahan pada `resources/js/components/ui/*`.
