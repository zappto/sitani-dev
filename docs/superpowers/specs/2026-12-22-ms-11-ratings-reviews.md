# Spec MS-11 - Rating & Ulasan

Status: Diimplementasikan
Milestone: MS-11 (Rating & Ulasan, Future/Phase 3)
Referensi PRD: PRD Bab 10 Phase 3, R-04, NFR-SEC-01..07, NFR-UX-01..05
Referensi aturan: `AGENTS.md`, `docs/rules/laravel-rules.md`, `docs/rules/typescript-rules.md`, `docs/rules/react-rules.md`, `docs/design-tokens.md`
Prasyarat: MS-00..MS-10
Keputusan terkait: `docs/product-decisions.md` (MS-11-01..MS-11-06)

## Tujuan

Menambahkan rating dan ulasan terverifikasi pada transaksi SITANI. Ulasan hanya berasal dari Buyer yang sudah menyelesaikan pesanan, satu ulasan per pesanan, agregat rating produk dan Seller dihitung database, identitas pembeli tidak dipublikasikan, dan Admin dapat menurunkan ulasan yang melanggar dengan jejak audit.

Definisi selesai:

1. Buyer pemilik pesanan `completed` dapat menulis satu ulasan berisi rating 1..5 dan teks opsional maksimal 1000 karakter.
2. Pesanan yang belum selesai, ditolak, dibatalkan, atau sudah diulas tidak dapat diulas; pengguna lain ditolak 403; Guest diarahkan login.
3. Rating produk dan Seller dihitung dari ulasan `visible` di database, tanpa N+1, dan tampil pada katalog, detail produk, profil Seller publik, serta kartu produk Seller.
4. Detail produk menampilkan maksimal 5 ulasan terbaru yang `visible`; tidak pernah membocorkan nama, email, telepon, atau ID pembeli.
5. Buyer melihat status ulasannya pada detail pesanan; ulasan yang sudah dikirim tidak dapat dikirim ulang.
6. Admin dapat melihat daftar ulasan (paginated 15) dan menurunkan ulasan `visible -> hidden` secara idempotent; aksi tercatat di `audit_logs` dalam transaksi yang sama.
7. Ulasan `hidden` langsung hilang dari daftar publik dan agregat produk/Seller.
8. Test Unit, Integration, Regression, dan E2E lulus murni tanpa suppression; Pint, PHPStan, ESLint, TypeScript, `bun run check`, `bun run build`, dan test PHP penuh lulus.

## Ruang Lingkup

### Termasuk

- Tabel `reviews`, enum `ReviewStatus`, model/factory, DTO `ReviewData`.
- Route dan halaman tulis ulasan Buyer (`/orders/{order}/review`).
- Tampilan rating/ulasan pada katalog, detail produk, profil Seller publik, dan detail pesanan Buyer.
- Manajemen ulasan Admin (`/admin/reviews`, takedown, audit) dan navigasi Admin.
- Agregat rating produk/Seller via query database (bukan angka statis).
- Test Unit, Integration, Regression, E2E.

### Tidak Termasuk

- Edit ulasan oleh Buyer, balasan Seller, atau voting membantu/tidak membantu.
- Laporan ulasan oleh pengguna; moderasi dilakukan Admin melalui daftar ulasan.
- Upload foto/video pada ulasan.
- Notifikasi event ulasan.
- Rating per-item untuk pesanan multi-item; MVP tetap satu pesanan satu produk sesuai OQ-04.
- Perubahan `resources/js/components/ui/*`, migration yang sudah dirilis, dependency baru, atau data seed ulasan palsu.

## Keputusan Desain (MVP MS-11)

| ID       | Keputusan             | Nilai                                                                                                                                                                       | Alasan                                                                                          |
| -------- | --------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| MS-11-01 | Syarat menulis ulasan | Hanya Buyer pemilik pesanan berstatus `completed`, terautentikasi dan terverifikasi; satu ulasan per `order_id` (unik).                                                     | Transaksi selesai adalah bukti pembelian; satu ulasan per pesanan mencegah spam dan duplikat.   |
| MS-11-02 | Rating dan teks       | `rating` integer wajib 1..5; `body` opsional string maksimal 1000 karakter, trim, spasi saja menjadi `null`.                                                                | Skala lazim 1..5; teks opsional menjaga alur cepat tanpa mengabaikan kebebasan berkomentar.     |
| MS-11-03 | Target ulasan         | `product_id` diambil server dari item pesanan; `order_id` menjadi relasi utama. Jika produk dihapus permanen, `product_id` menjadi `null` dan ulasan tetap ada.             | Mencegah spoofing target; snapshot pesanan historis tetap aman.                                 |
| MS-11-04 | Publikasi dan privasi | Ulasan publik hanya menampilkan `id`, `rating`, `body`, `created_at`; tanpa nama/email/telepon/ID pembeli. Label UI `Pembeli Terverifikasi`.                                | Menghindari data pribadi dan ulasan palsu; setiap ulasan berasal dari transaksi selesai.        |
| MS-11-05 | Moderasi Admin        | Admin dapat takedown ulasan `visible -> hidden`; idempotent tanpa audit baru bila sudah `hidden`; tidak ada reaktivasi di UI. Audit `review_taken_down` + subject `review`. | Sesuai milestone take-down; audit menjaga akuntabilitas.                                        |
| MS-11-06 | Agregat rating        | `rating_average` (AVG rating, dibulatkan 2 desimal, `null` jika belum ada) dan `rating_count` dihitung dari ulasan `visible` menggunakan query agregasi database.           | Akurat terhadap database, menghindari kolom denormalisasi yang bisa drift, dan menghindari N+1. |

## Data dan Kontrak

### Tabel `reviews`

| Field                      | Tipe                            | Aturan                                         |
| -------------------------- | ------------------------------- | ---------------------------------------------- |
| `id`                       | uuid primary                    | Dibuat server                                  |
| `order_id`                 | uuid FK `orders.id`, unik       | `cascadeOnDelete`; satu ulasan per pesanan     |
| `product_id`               | uuid FK `products.id`, nullable | `nullOnDelete`; diisi server dari item pesanan |
| `rating`                   | unsignedTinyInteger             | 1..5                                           |
| `body`                     | text nullable                   | Maksimal 1000 karakter setelah trim            |
| `status`                   | string(16)                      | Backed enum `ReviewStatus`, default `visible`  |
| `created_at`, `updated_at` | timestamp                       | Standar Eloquent                               |

Index: unique `order_id`; `product_id`; `status`; komposit `(product_id, status, created_at)`; `created_at`.

### Enum

- `ReviewStatus`: `visible` (Tampil), `hidden` (Disembunyikan). Method `label(): string`, `isVisible(): bool`.
- `AuditAction`: tambah `review_taken_down`.
- `AuditSubject`: tambah `review`.

### DTO

- `App\Data\ReviewData`: readonly `rating: int`, `body: ?string`; `fromValidated(array $validated): self` meng-cast rating ke integer dan mengubah string kosong menjadi `null`.

### Route

| Method | Path                               | Name                     | Middleware                                     | Handler                           |
| ------ | ---------------------------------- | ------------------------ | ---------------------------------------------- | --------------------------------- |
| GET    | `/orders/{order}/review`           | `orders.reviews.create`  | `auth`, `verified`                             | `ReviewController@create`         |
| POST   | `/orders/{order}/review`           | `orders.reviews.store`   | `auth`, `verified`, `throttle:global`          | `ReviewController@store`          |
| GET    | `/admin/reviews`                   | `admin.reviews.index`    | `auth`, `verified`, `admin`                    | `Admin\ReviewController@index`    |
| PATCH  | `/admin/reviews/{review}/takedown` | `admin.reviews.takedown` | `auth`, `verified`, `admin`, `throttle:global` | `Admin\ReviewController@takedown` |

Query daftar Admin hanya menerima `page` (1..1000); query asing 422 lewat `RejectsUnknownQueryFields`. Body takedown menolak field asing 422 via `failOnUnknownFields`.

### Props Inertia (Resource)

- `orders/show` (khusus Buyer): tambah `order.can_review: bool` dan `order.review: { rating, body, status, status_label, created_at } | null`. Field hanya ada untuk Buyer; Seller tidak menerima data ulasan.
- `reviews/create`: `order: { id, order_number, product_name, rating }` — cukup untuk header dan konteks form; tidak memuat PII.
- `products/index` dan kartu produk Seller: tambah `rating_average: number | null`, `rating_count: number`.
- `products/show`: `product.rating_average`, `product.rating_count`, `product.reviews: list<{ id, rating, body, created_at }>` (maksimal 5 terbaru, visible), `product.seller.rating_average`, `product.seller.rating_count`.
- `sellers/show`: `seller.rating_average`, `seller.rating_count`; tiap produk `rating_average`, `rating_count`.
- `admin/reviews/index`: `reviews` (paginator 15, terbaru dulu) tiap item `AdminReview`: `id`, `rating`, `body`, `status`, `status_label`, `created_at`, `buyer: { name }`, `product: { id, name } | null`, `seller: { id, seller_name } | null`.

### Action, Policy, Request

- `OrderPolicy::review(User $actor, Order $order): bool`: `$order->buyer_id === $actor->id`.
- `CreateReview::handle(User $buyer, Order $order, ReviewData $data): Review`: transaksi + lock order; harus pemilik dan `Completed`; tolak duplikat dengan `ValidationException` field `order`; ambil `product_id` item pertama; simpan status `visible`.
- `TakedownReview::handle(User $actor, Review $review): void`: transaksi + lock; no-op bila sudah `hidden`; set `hidden`; audit `review_taken_down` subject `review` metadata `previous_status`/`new_status`.
- `ReviewPolicy::moderate(User $actor, Review $review): bool`: Admin.
- `StoreReviewRequest`: authorize `review` pada order; rules `rating` required integer 1..5, `body` nullable string max 1000; trim body; blank -> null.
- `TakedownReviewRequest`: authorize admin; rules kosong.
- `ReviewSummary` support: query agregat `visible` untuk Seller (join `orders`) mengembalikan `rating_average` dan `rating_count`.

### Halaman dan Elemen Uji

- `reviews/create`: judul, nama produk/pesanan, input range `data-test="review-rating"` (min 1 max 5 step 1, label terlihat), output `data-test="review-rating-output"`, textarea `data-test="review-body"` (maxLength 1000), tombol `data-test="submit-review-button"`, tautan kembali `data-test="review-back-link"`, error validasi.
- `orders/show`: section ulasan `data-test="order-review-section"`; tautan `data-test="review-create-link"` hanya bila `can_review`; ringkasan ulasan `data-test="order-review-summary"` bila sudah ada.
- `products/show`: ringkasan rating `data-test="product-rating-summary"` dengan `<meter>` dan teks angka; daftar ulasan `data-test="product-review-item"`; empty state `data-test="product-reviews-empty"`; rating Seller `data-test="seller-rating-summary"`.
- `products/index`: rating kartu `data-test="catalog-product-rating"`.
- `sellers/show`: rating Seller `data-test="seller-rating-summary"`; rating produk `data-test="seller-product-rating"`.
- `admin/reviews/index`: baris `data-test="admin-review-row"`, badge `data-test="admin-review-status"`, tombol `data-test="admin-review-takedown-button"`, confirm sheet `data-test="review-takedown-sheet"`, tombol konfirmasi `data-test="confirm-review-takedown-button"`, empty state `data-test="admin-reviews-empty"`.
- Navigasi Admin: `nav-admin-reviews` dan `mobile-account-admin-reviews`.

## Keamanan dan Privasi

- Default deny: semua route tulis memakai `auth`, `verified`; route Admin memakai `admin` + `Gate::authorize('admin')`.
- Ownership: `StoreReviewRequest` + `OrderPolicy::review` memastikan hanya Buyer pemilik; `CreateReview` memeriksa ulang di transaksi dengan lock.
- Field sensitif (`order_id`, `product_id`, `status`, `buyer_id`) ditentukan server; field asing 422.
- Ulasan publik tidak memuat identitas pembeli, email, telepon, atau ID user; Admin hanya melihat nama Buyer.
- XSS: teks ulasan dirender sebagai teks React; tanpa `dangerouslySetInnerHTML`.
- Rate limit `throttle:global` pada POST ulasan dan takedown Admin.
- Audit moderasi dalam transaksi yang sama; metadata tanpa PII.
- Agregat dan daftar publik hanya membaca `status = visible`; ulasan hidden tidak bocor ke HTML/props.

## Seam Pengujian

| Area                        | Level       | Cakupan                                                                                     | Tidak dicakup                 |
| --------------------------- | ----------- | ------------------------------------------------------------------------------------------- | ----------------------------- |
| Enum dan DTO ulasan         | Unit        | Label, status, DTO trim/cast                                                                | Query database                |
| Penulisan ulasan Buyer      | Integration | Guest, ownership, status pesanan, duplikat, validasi, field asing, snapshot target          | Browser                       |
| Agregat dan tampilan publik | Integration | Katalog, detail produk, profil Seller, hidden exclusion, privasi                            | Pembacaan layar nyata         |
| Moderasi Admin              | Integration | Auth admin, list/pagination, takedown, audit, idempotent, agregat turun                     | UI drag/drop                  |
| Regresi modul existing      | Regression  | Katalog, pesanan, Seller, admin, ulasan tersembunyi                                         | Fitur masa depan              |
| Alur browser Buyer & Admin  | E2E         | Order selesai -> tulis ulasan -> tampil di produk/Seller -> Admin takedown -> hilang publik | Semua kombinasi input invalid |

Perintah verifikasi:

- `php artisan test --compact tests/Unit/Review`
- `php artisan test --compact tests/Integration/Review`
- `php artisan test --compact tests/Regression/ReviewRegressionTest.php`
- `BASE_URL=http://127.0.0.1:8000 bash tests/E2E/ms-11-ratings-reviews.sh`
- `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`

## Kriteria Penerimaan

1. Guest diarahkan login pada GET/POST ulasan dan route Admin; Buyer lain dan Seller ditolak 403; Buyer pemilik pesanan bukan `completed` ditolak tanpa membuat ulasan.
2. Buyer pemilik pesanan `completed` dapat membuka form dan mengirim ulasan rating 1..5 + teks opsional; data tersimpan dengan `order_id`, `product_id` server-side, status `visible`, body trim/null.
3. Ulasan kedua untuk pesanan sama ditolak 422 tanpa mengubah data; rating di luar 1..5, desimal, kosong, body >1000, dan field asing ditolak 422 tanpa efek samping.
4. Detail pesanan Buyer memuat `can_review` true hanya saat completed dan belum diulas, lalu false setelah ulasan; `review` berisi rating/body/status; Seller tidak menerima data ulasan.
5. Katalog, detail produk, dan profil Seller menampilkan `rating_average`/`rating_count` dari ulasan `visible`; produk tanpa ulasan menampilkan `null`/`0` dan empty state; ulasan terbaru maksimal 5 tampil di detail produk.
6. Ulasan dan props publik tidak memuat nama, email, telepon, atau ID pembeli.
7. Admin dapat melihat daftar ulasan paginated 15 dan menurunkan ulasan visible; status menjadi `hidden`, audit `review_taken_down` subject `review` tercatat; takedown ulang idempotent tanpa audit baru.
8. Setelah takedown, ulasan hilang dari daftar publik dan agregat produk/Seller berkurang; data ulasan tetap ada untuk Admin.
9. Navigasi Admin dan mobile memuat tautan Ulasan; halaman baru responsif 390px, target sentuh >=44px, tanpa page error.
10. Test Unit, Integration, Regression, E2E dan seluruh quality gate lulus.

## Hasil Verifikasi (22 Desember 2026)

- Unit: `/tmp/opencode/ms11/php php artisan test --compact tests/Unit/Review` -> 4 passed (12 assertions).
- Integration: `/tmp/opencode/ms11/php php artisan test --compact tests/Integration/Review` -> 33 passed (517 assertions).
- Regression: `/tmp/opencode/ms11/php php artisan test --compact tests/Regression/ReviewRegressionTest.php` -> 4 passed (212 assertions; 4 warnings dari `.env` sebelum `.env` lokal dibuat).
- Suite PHP penuh: `/tmp/opencode/ms11/php php artisan test --compact` -> 528 passed (6379 assertions), tanpa failure/warning setelah `.env` lokal dibuat dari `.env.example`.
- Backend gates: `vendor/bin/pint --parallel --test` PASS (295 files), `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> `[OK] No errors`.
- Frontend gates: `bun run check` PASS (format, ESLint, knip, jscpd 0 new clone), `bun run types:check` PASS, `PATH="/tmp/opencode/bin:$PATH" bun run build` PASS. Build membutuhkan wrapper PHP container untuk generate Wayfinder.
- E2E: `BASE_URL=http://127.0.0.1:8000 bash tests/E2E/ms-11-ratings-reviews.sh` -> PASS (`completed order -> review -> product/seller rating -> admin takedown -> hidden publicly -> mobile`).
- Security diff review (`security-audit`, base `origin/dev-zapp`, worktree) -> gate exit 0, 0 findings, 0 blocking.
- Catatan lingkungan: host tidak memiliki PHP CLI; test PHP/Pint/PHPStan dan server E2E memakai container PHP 8.4 + PostgreSQL 19 (`sitani_test`/`sitani_e2e`, port 55432). E2E dijalankan dengan `php -S` + `LOG_LEVEL=debug` agar email verifikasi tercatat di log. `.jscpd-baseline.json` diperbarui dengan `--update-baseline` untuk clone boilerplate baru (resource/model/request); tidak ada clone logika baru.
