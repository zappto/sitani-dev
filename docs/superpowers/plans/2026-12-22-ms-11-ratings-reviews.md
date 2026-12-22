# MS-11 Rating & Ulasan Implementation Plan

**Goal:** Menyelesaikan MS-11 Rating & Ulasan: ulasan terverifikasi dari pesanan `completed`, agregat rating produk/Seller di database, tampilan rating publik tanpa PII, moderasi Admin dengan audit, serta test Unit, Integration, Regression, dan E2E.

**Architecture:** Satu tabel `reviews` dengan unique `order_id`, enum `ReviewStatus`, DTO `ReviewData`, Action `CreateReview`/`TakedownReview`, Policy `OrderPolicy::review`/`ReviewPolicy::moderate`, FormRequest ketat, dan Resource allowlist. Agregat dihitung dengan query SQL (`AVG`/`COUNT`/Laravel `withAvg`/`withCount`) atas ulasan `visible`. Halaman Inertia React memakai komponen existing dan `data-test` untuk E2E.

**Tech Stack:** Laravel 13.47, PHP 8.3/8.4, Inertia v3, React 19.3, TypeScript strict, PostgreSQL 19, Pest 5, Pint, Larastan, ESLint, Vite+, agent-browser.

**Spec:** `docs/superpowers/specs/2026-12-22-ms-11-ratings-reviews.md`

## Global Constraints

- `declare(strict_types=1);` di semua file PHP baru.
- Jangan mengubah `resources/js/components/ui/*`, generated Wayfinder secara manual, migration yang sudah dirilis, atau `.env`.
- Tanpa `any`, type assertion, non-null assertion, suppression, komentar kode, atau `dangerouslySetInnerHTML`.
- Tanpa dependency baru.
- Field `order_id`, `product_id`, `status`, `buyer_id` ditentukan server; field asing 422.
- Test PHP memakai PostgreSQL `sitani_test`; E2E memakai server lokal dan data unik per run.
- TDD: test gagal -> implementasi minimum -> test hijau -> refactor/regression.
- Sebelum UI: terapkan panduan `modern-web-guidance` (rating memakai `<meter>` dan `<input type="range">`, form semantic) dan `antislop` mode during.
- Sebelum selesai: `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, Pint, PHPStan, E2E, dan `security-audit` diff review.

## Review Focus

- IDOR dan kepemilikan: Buyer lain, Seller, Guest, pesanan non-completed, dan duplikat harus ditolak tanpa efek samping.
- Field asing/rating invalid/body terlalu panjang ditolak 422; body blank menjadi `null`; snapshot `product_id` dari item pesanan, bukan input.
- Agregat hanya menghitung ulasan `visible`; hidden menghilangkan ulasan dari katalog/detail/profil Seller; rata-rata dan jumlah akurat setelah takedown.
- Ulasan publik tidak boleh memuat PII (nama/email/telepon/ID pembeli) dalam props maupun HTML.
- Takedown Admin idempotent dan mencatat audit dalam transaksi yang sama; non-admin 403.
- Halaman baru 390px tanpa overflow, target sentuh >=44px, error/empty state ada, tanpa page error.

---

### Task 1: Unit - enum, DTO, dan summary

**Files:**

- Create: `tests/Unit/Review/ReviewTest.php`
- Create: `app/Enums/ReviewStatus.php`
- Modify: `app/Enums/AuditAction.php` (`review_taken_down`)
- Modify: `app/Enums/AuditSubject.php` (`review`)
- Create: `app/Data/ReviewData.php`
- Modify: `tests/Unit/Admin/ReportEnumTest.php` (tambah case audit baru)

**Step 1:** Tulis unit test gagal untuk `ReviewStatus` label/isVisible, `ReviewData::fromValidated` trim/cast/blank-as-null, dan audit enum baru.
**Step 2:** Jalankan `tests/Unit/Review` dan `tests/Unit/Admin/ReportEnumTest.php`; pastikan gagal karena class/method belum ada.
**Step 3:** Implementasi enum, DTO, dan update test enum existing (bukan melonggarkan, hanya menambah ekspektasi case baru).
**Step 4:** Jalankan ulang unit test sampai hijau.

- [x] Selesai

### Task 2: TDD Integration - skema, model, penulisan ulasan Buyer

**Files:**

- Create: `database/migrations/2026_12_22_000000_create_reviews_table.php`
- Create: `app/Models/Review.php`
- Create: `database/factories/ReviewFactory.php`
- Modify: `app/Models/Order.php` (`review()`)
- Modify: `app/Models/Product.php` (`reviews()`)
- Create: `app/Actions/Review/CreateReview.php`
- Create: `app/Http/Requests/Review/StoreReviewRequest.php`
- Create: `app/Http/Controllers/ReviewController.php`
- Modify: `routes/orders.php`
- Modify: `app/Policies/OrderPolicy.php` (`review`)
- Modify: `app/Http/Controllers/Concerns/PreparesOrderDetail.php` (load `review`)
- Modify: `app/Http/Resources/OrderDetailResource.php` (`can_review`, `review` untuk Buyer)
- Create: `tests/Integration/Review/ReviewSubmissionIntegrationTest.php`

**Step 1:** Tulis integration test gagal: Guest redirect; Buyer lain/Seller 403; pesanan pending/accepted/processing/ready_for_pickup/rejected/cancelled ditolak; Buyer completed dapat GET form (props aman) dan POST valid membuat Review visible dengan target produk dari item; duplikat ditolak 422; rating 0/6/desimal/string/kosong, body >1000, field asing `status`/`product_id`/`order_id`/`buyer_id` 422 tanpa membuat/mengubah Review; body blank -> null; `orders/show` Buyer memuat `can_review`/`review`, Seller tidak; produk nonaktif tidak mengubah akses ulasan pesanan selesai.
**Step 2:** Jalankan test tersebut; pastikan merah karena tabel/route/action belum ada.
**Step 3:** Implementasi migrasi, model/factory, DTO, action transaksi + lock, request, controller, route, policy, resource.
**Step 4:** Jalankan ulang test sampai hijau.

- [x] Selesai

### Task 3: TDD Integration - agregat rating dan tampilan publik

**Files:**

- Create: `app/Support/ReviewSummary.php`
- Modify: `app/Actions/Catalog/ListCatalogProducts.php` (withAvg/withCount visible)
- Modify: `app/Http/Controllers/CatalogController.php` (agregat + reviews terbaru)
- Modify: `app/Http/Controllers/Seller/PublicSellerController.php` (agregat Seller + produk)
- Modify: `app/Http/Controllers/OrderController.php` (agregat pada query checkout)
- Modify: `app/Http/Resources/CatalogProductResource.php`
- Modify: `app/Http/Resources/ProductDetailResource.php`
- Modify: `app/Http/Resources/ProductSummaryResource.php`
- Modify: `app/Http/Resources/SellerProfileResource.php`
- Create: `app/Http/Resources/ReviewResource.php`
- Create: `tests/Integration/Review/ReviewAggregateIntegrationTest.php`

**Step 1:** Tulis integration test gagal: produk tanpa ulasan `rating_average=null`, `rating_count=0`, empty state; dua ulasan visible (rating 4 dan 5) -> rata-rata 4.5, count 2 di katalog/detail/profil Seller; ulasan hidden tidak dihitung dan tidak muncul di daftar publik; daftar maksimal 5 terbaru; props/HTML publik tanpa nama/email/telepon/ID pembeli; produk nonaktif tetap 404; profil Seller suspended tetap 404; produk di katalog dengan ulasan tetap lolos filter existing.
**Step 2:** Jalankan test; pastikan merah karena agregat/resource belum ada.
**Step 3:** Implementasi `ReviewSummary`, query dengan `withAvg`/`withCount` + eager `reviews` terbatas, resource allowlist.
**Step 4:** Jalankan ulang test sampai hijau dan cek query tidak N+1 pada katalog (beberapa produk).

- [x] Selesai

### Task 4: TDD Integration - moderasi Admin dan audit

**Files:**

- Create: `app/Policies/ReviewPolicy.php`
- Modify: `app/Providers/AppServiceProvider.php` (register policy)
- Create: `app/Actions/Admin/TakedownReview.php`
- Create: `app/Http/Requests/Admin/TakedownReviewRequest.php`
- Create: `app/Http/Resources/AdminReviewResource.php`
- Create: `app/Http/Controllers/Admin/ReviewController.php`
- Modify: `routes/admin.php`
- Create: `tests/Integration/Review/AdminReviewModerationIntegrationTest.php`

**Step 1:** Tulis integration test gagal: Guest redirect, Buyer/Seller 403, Admin list paginated 15 dengan buyer/product/seller; query asing 422; takedown visible -> hidden + audit `review_taken_down` subject `review` metadata status; takedown kedua idempotent tanpa audit baru; after takedown agregat publik turun dan ulasan hilang; field asing body 422; non-admin 403; data Review tetap ada di Admin.
**Step 2:** Jalankan test; pastikan merah.
**Step 3:** Implementasi policy, action transaksi + lock, request, resource, controller, route, registrasi policy.
**Step 4:** Jalankan ulang test sampai hijau.

- [x] Selesai

### Task 5: UI - form ulasan Buyer, tampilan publik, moderasi Admin

**Files:**

- Create: `resources/js/pages/reviews/create.tsx`
- Create: `resources/js/components/reviews/star-rating-input.tsx`
- Create: `resources/js/components/reviews/rating-summary.tsx`
- Create: `resources/js/components/reviews/product-review-list.tsx`
- Create: `resources/js/components/reviews/order-review-section.tsx`
- Create: `resources/js/pages/admin/reviews/index.tsx`
- Modify: `resources/js/pages/orders/show.tsx`
- Modify: `resources/js/pages/products/show.tsx`
- Modify: `resources/js/pages/products/index.tsx`
- Modify: `resources/js/components/catalog/catalog-product-card.tsx`
- Modify: `resources/js/pages/sellers/show.tsx`
- Modify: `resources/js/lib/app-navigation.ts`
- Modify: `resources/js/components/mobile/mobile-account-sheet.tsx`
- Modify: `resources/js/types/review.ts` (baru), `resources/js/types/index.ts`, `resources/js/types/catalog.ts`, `resources/js/types/order.ts`, `resources/js/types/seller.ts`, `resources/js/types/admin.ts`

**Step 1:** Terapkan panduan Modern Web Guidance (rating read-only `<meter>` + input `<input type="range">`, label/aria-valuetext, form semantic, error announcement) dan antislop during (token existing, tanpa em dash, target sentuh 44px, mobile 390px).
**Step 2:** Implementasi halaman/form dan komponen; `useForm` untuk submit, disabled saat processing, error field; empty state untuk belum ada ulasan.
**Step 3:** Tambah `data-test` sesuai spec; pastikan TypeScript strict tanpa assertion/any.
**Step 4:** Jalankan `bun run types:check`, `bun run check`, `bun run build`.

- [x] Selesai

### Task 6: Regression test

**Files:**

- Create: `tests/Regression/ReviewRegressionTest.php`

**Step 1:** Tulis regression test yang mengunci alur existing: pesanan selesai -> ulasan -> katalog/detail/profil Seller menampilkan rating; ulasan tidak bocor ke pesanan Seller; takedown Admin menyembunyikan ulasan dan menurunkan agregat; pesanan & stok existing tidak berubah; produk nonaktif tetap 404; otorisasi Guest/Buyer lain/Seller tetap 403.
**Step 2:** Jalankan test bersama test terkait MS-04, MS-06, MS-08; pastikan hijau.
**Step 3:** Perbaiki regresi bila ada tanpa melemahkan test.

- [x] Selesai

### Task 7: E2E browser

**Files:**

- Create: `tests/E2E/ms-11-ratings-reviews.sh`

**Step 1:** Tulis skenario bash + agent-browser: daftar/verifikasi Seller dan Buyer, Seller tambah produk, Buyer checkout, Seller accept/process/complete, Buyer tulis ulasan, verifikasi tampil di detail pesanan/produk/profil Seller, verifikasi tidak ada PII Buyer, Admin login -> `/admin/reviews` -> takedown -> status `Disembunyikan` -> ulasan hilang dari publik dan rating 0; mobile 390px tanpa overflow; tidak ada page error.
**Step 2:** Jalankan terhadap server lokal yang ter-migrate; pastikan lulus. Perbaiki bug yang ditemukan dengan test terlebih dahulu.

- [x] Selesai

### Task 8: Dokumentasi dan bukti

**Files:**

- Modify: `docs/product-decisions.md` (MS-11-01..MS-11-06)
- Modify: `docs/milestones.md` (MS-11 selesai)
- Modify: `docs/superpowers/specs/2026-12-22-ms-11-ratings-reviews.md` (hasil verifikasi)

**Step 1:** Catat keputusan, hasil test, dan catatan lingkungan.
**Step 2:** Jalankan quality gate lengkap: `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, E2E, `security-audit` diff review.
**Step 3:** Commit, push branch, buka PR ke `dev-zapp`.

- [x] Selesai
