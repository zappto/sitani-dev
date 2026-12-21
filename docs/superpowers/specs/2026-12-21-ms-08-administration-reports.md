# Spec MS-08 - Administration & Reports

Status: Selesai diimplementasikan
Milestone: MS-08 (Administration & Reports, P0/P1)
Referensi PRD: FR-ADMIN-01, FR-ADMIN-02, FR-ADMIN-03, FR-ADMIN-04, FR-SELLER-01, FR-PROD-03, FR-PROD-05, NFR-SEC-01..07
Referensi aturan: `AGENTS.md`, `docs/rules/laravel-rules.md`, `docs/rules/typescript-rules.md`, `docs/rules/react-rules.md`, `docs/design-tokens.md`
Prasyarat: MS-00..MS-07 (auth, peran, Seller, kategori, produk, katalog, pesanan, komunikasi)
Keputusan terkait: `docs/product-decisions.md` (OQ-01, OQ-10)

## Tujuan

Melengkapi administrasi platform SITANI untuk pengguna, Seller, produk, kategori, dan laporan produk. Semua aksi administrasi hanya dapat dilakukan Admin aktif terverifikasi, perubahan status penting dicatat di `audit_logs`, dan produk yang diturunkan tetap aman terhadap riwayat pesanan. Buyer dan Seller dapat melaporkan produk aktif yang bukan miliknya melalui form tervalidasi.

Definisi selesai:

1. Admin memiliki dashboard ringkas dengan jumlah pengguna, Seller aktif, produk aktif, laporan terbuka, dan tautan ke seluruh halaman manajemen.
2. Admin dapat melihat daftar serta detail pengguna (tanpa field sensitif) dan menangguhkan/mengaktifkan akun lain; akun sendiri tidak dapat diubah statusnya.
3. Admin dapat melihat daftar Seller dan menangguhkan/mengaktifkan profil Seller; Seller nonaktif hilang dari katalog, profil publik 404, dan route Seller tertutup tanpa menghapus data.
4. Admin dapat melihat daftar seluruh produk beserta informasi Seller dan menurunkan (takedown) produk aktif; produk nonaktif tidak tampil di katalog publik, tetapi snapshot pesanan historis tetap utuh.
5. Buyer/Seller aktif dapat mengirim laporan produk aktif yang bukan miliknya; Guest diarahkan ke login; pemilik produk ditolak; input tidak valid dan field asing ditolak 422.
6. Admin dapat melihat daftar dan detail laporan produk, menandai laporan terbuka menjadi `resolved` atau `dismissed` dengan catatan penanganan; laporan yang sudah ditangani tidak dapat ditangani ulang.
7. Setiap aksi Admin yang mengubah status pengguna, Seller, produk, atau laporan tercatat di `audit_logs` dalam transaksi yang sama.
8. Manajemen kategori MS-03 tetap berfungsi sebagai halaman Kategori Admin.
9. Seluruh route admin dan laporan mengikuti default deny: Guest diarahkan login, Buyers/Sellers mendapat 403 pada route admin, akun suspended tertolak.
10. Test Unit, Regression, Integration, dan E2E lulus tanpa suppression; Pint, PHPStan, ESLint, TypeScript, `bun run check`, `composer ci:check`, dan `bun run build` lulus.

## Ruang Lingkup

### Termasuk

- Dashboard Admin (`/admin`) dan navigasi Admin (sidebar desktop + sheet akun mobile).
- Manajemen pengguna (daftar, detail, ubah status `active`/`suspended`, audit).
- Manajemen Seller (daftar, ubah status profil `active`/`suspended`, audit).
- Manajemen produk (daftar semua produk + informasi Seller, takedown produk aktif, audit).
- Laporan produk (form Buyer/Seller, daftar dan detail laporan Admin, penanganan + catatan, audit).
- Tabel baru `reports` dan `audit_logs`, enum, model, factory, action, request, resource, controller, route, halaman Inertia, tipe TypeScript.
- Test Unit, Regression, Integration, dan E2E.

### Tidak Termasuk

- Membuat pengguna/admin baru dari panel Admin, menghapus pengguna, mengubah peran, atau memindahkan kepemilikan data.
- Reaktivasi produk oleh Admin (takedown hanya `active -> inactive`; Seller juga belum memiliki fitur reaktivasi produk pada MS-03).
- Laporan terhadap pengguna/Seller, pesan, atau percakapan; laporan hanya menargetkan produk.
- Kanal notifikasi, email pemberitahuan, atau dashboard analitik lanjutan (MS-09 / Future).
- Perubahan alur pembayaran, pesanan, stok, katalog, kategori, atau komunikasi WhatsApp yang sudah ada.
- Perubahan `resources/js/components/ui/*` atau file generated Wayfinder secara manual.
- Perubahan dependency.

## Keputusan Desain (MVP MS-08)

| Keputusan             | Nilai                                                                                                                                                                                                                                  | Alasan                                                                                                                                |
| --------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| Aksi status pengguna  | Admin dapat mengubah `active <-> suspended` untuk akun selain dirinya.                                                                                                                                                                 | Mengikuti usulan milestone; mencegah Admin mengunci diri sendiri. Admin lain tetap dapat ditangguhkan agar tidak ada akun yang kebal. |
| Efek akun suspended   | Perilaku MS-00/MS-01 tetap berlaku: `EnsureUserIsActive` mengakhiri sesi; produk Seller suspended tidak terlihat di katalog; route privat tertolak.                                                                                    | Reuse aturan yang sudah diuji; tidak ada logika duplikat.                                                                             |
| Aksi status Seller    | Admin dapat mengubah `seller_profiles.status` `active <-> suspended`. Status akun user tidak berubah.                                                                                                                                  | OQ-01 aktivasi otomatis dan OQ-10 tanpa verifikasi manual; suspend Seller adalah kewenangan Admin.                                    |
| Efek Seller suspended | `isSeller()` false; katalog/profil publik 404; penjual tidak dapat mengakses route produk/pesanan Seller; data produk/pesanan tetap tersimpan.                                                                                         | Scope dan gate existing sudah membaca `seller_profiles.status`.                                                                       |
| Moderasi produk       | Takedown hanya mengubah produk `active -> inactive`; idempotent (produk sudah inactive tidak menghasilkan audit baru). Admin tidak mengaktifkan kembali produk.                                                                        | Sesuai milestone "moderasi/takedown"; reaktivasi bukan wewenang yang diminta dan berisiko melawan kehendak Seller.                    |
| Status produk         | Nilai enum tetap `active`/`inactive`; label UI `Aktif`/`Nonaktif`.                                                                                                                                                                     | Reuse `ProductStatus` dan semantik "hapus = nonaktifkan" MS-03.                                                                       |
| Target laporan        | Laporan selalu terhadap produk; menyimpan snapshot `product_name` dan referensi produk nullable.                                                                                                                                       | Sesuai FR-ADMIN-02 (produk dilaporkan) dan menjaga riwayat bila produk/akun dihapus.                                                  |
| Pelapor               | Pengguna terautentikasi dan terverifikasi yang bukan pemilik produk; produk harus tampil di katalog. Satu pengguna boleh mengirim lebih dari satu laporan selama lolos rate limit `throttle:global`.                                   | Role matrix: Guest tidak dapat melapor, Buyer/Seller dapat melapor. Menolak self-report mencegah penyalahgunaan.                      |
| Alasan laporan        | Enum `ReportReason`: `not_as_described`, `prohibited`, `other` dengan label Indonesia. `details` opsional, string maksimal 500 karakter; spasi saja menjadi `null`.                                                                    | Alasan umum untuk produk pertanian; detail memberi konteks tanpa field kondisional.                                                   |
| Status laporan        | Enum `ReportStatus`: `open`, `resolved`, `dismissed`. Hanya `open` yang dapat ditangani; target Admin `resolved` atau `dismissed`.                                                                                                     | State machine sederhana; status terminal mencegah penanganan ganda.                                                                   |
| Penanganan laporan    | `PATCH` menerima `status` target dan `admin_note` opsional maksimal 500 karakter; `handled_by` dan `handled_at` diisi server.                                                                                                          | Memenuhi "status dan catatan penanganan" tanpa mewajibkan catatan.                                                                    |
| Audit                 | Tabel `audit_logs` mencatat `actor_id`, `action`, `subject_type`, `subject_id`, `metadata` JSON, timestamp. Dicatat hanya saat status benar-benar berubah dan di dalam `DB::transaction` + `lockForUpdate()` bersama perubahan target. | Memenuhi "setiap tindakan penting dapat dicatat" dan konsistensi transaksi.                                                           |
| Isi metadata audit    | Hanya status sebelum/sesudah, ID/ nama produk publik, dan ID subjek. Tidak memuat email, telepon, alamat, password, token, atau data pribadi lain.                                                                                     | Meminimalkan data sensitif (NFR-SEC-06) dan menjaga audit ringkas.                                                                    |
| Urutan daftar         | Semua daftar Admin dipaginasi 15 item, diurutkan `created_at` terbaru lalu `id` menurun.                                                                                                                                               | Konsisten dengan halaman existing dan mencegah memuat seluruh tabel.                                                                  |
| Query daftar          | Endpoint daftar Admin menerima hanya `page` (integer 1..1000); query asing ditolak 422.                                                                                                                                                | Validasi eksplisit dan mencegah parameter tak terduga.                                                                                |

## Data dan Kontrak

### Tabel `reports`

| Field                      | Tipe                           | Aturan                                                 |
| -------------------------- | ------------------------------ | ------------------------------------------------------ |
| `id`                       | uuid primary                   | Dibuat server                                          |
| `reporter_id`              | uuid FK `users.id` nullable    | `nullOnDelete`; diisi dari user login                  |
| `product_id`               | uuid FK `products.id` nullable | `nullOnDelete`; diisi dari route binding produk        |
| `product_name`             | string                         | Snapshot nama produk saat laporan dibuat; diisi server |
| `reason`                   | string(32)                     | Backed enum `ReportReason`                             |
| `details`                  | text nullable                  | Maksimal 500 karakter setelah trim; blank menjadi null |
| `status`                   | string(16)                     | Backed enum `ReportStatus`, default `open`             |
| `admin_note`               | text nullable                  | Maksimal 500 karakter setelah trim; blank menjadi null |
| `handled_by`               | uuid FK `users.id` nullable    | `nullOnDelete`; diisi server                           |
| `handled_at`               | timestamp nullable             | Diisi server                                           |
| `created_at`, `updated_at` | timestamp                      | Standar Eloquent                                       |

Index: `reporter_id`, `product_id`, `status`, `handled_by`, `created_at`.

### Tabel `audit_logs`

| Field                      | Tipe                        | Aturan                                     |
| -------------------------- | --------------------------- | ------------------------------------------ |
| `id`                       | uuid primary                | Dibuat server                              |
| `actor_id`                 | uuid FK `users.id` nullable | `nullOnDelete`; Admin pelaku               |
| `action`                   | string(40)                  | Backed enum `AuditAction`                  |
| `subject_type`             | string(32)                  | Backed enum `AuditSubject`                 |
| `subject_id`               | string(36)                  | UUID subjek                                |
| `metadata`                 | json nullable               | Hanya status/ID publik; tanpa data pribadi |
| `created_at`, `updated_at` | timestamp                   | Standar Eloquent                           |

Index: `actor_id`, `action`, `(subject_type, subject_id)`, `created_at`.

### Enum

- `ReportReason`: `not_as_described` (Tidak sesuai deskripsi), `prohibited` (Melanggar ketentuan), `other` (Lainnya). Method: `label(): string`, `options(): list<array{value: string, label: string}>`.
- `ReportStatus`: `open` (Menunggu), `resolved` (Selesai), `dismissed` (Ditolak). Method: `label(): string`, `isOpen(): bool`, `adminTargets(): list<self>` (`[Resolved, Dismissed]`), `options(): list<array{value: string, label: string}>`.
- `AuditAction`: `user_suspended`, `user_activated`, `seller_suspended`, `seller_activated`, `product_taken_down`, `report_resolved`, `report_dismissed`.
- `AuditSubject`: `user`, `seller_profile`, `product`, `report`.
- `UserStatus`: tambah `label(): string` (`Aktif`/`Ditangguhkan`).
- `UserRole`: tambah `label(): string` (`Pembeli`/`Admin`).
- `SellerStatus`: tambah `label(): string` (`Aktif`/`Ditangguhkan`).
- `ProductStatus`: tambah `label(): string` (`Aktif`/`Nonaktif`).

### DTO

- `App\Data\ReportData::fromValidated(array $validated): self` -> `reason: ReportReason`, `details: ?string`.
- `App\Data\ReportHandlingData::fromValidated(array $validated): self` -> `status: ReportStatus`, `note: ?string`.

### Route

Semua route admin memakai middleware `['auth', 'verified', 'admin']`, prefix `/admin`, dan `Gate::authorize('admin')` di controller. Write memakai `throttle:global`.

| Method | Path                                    | Name                          | Body                                                                           | Handler                               |
| ------ | --------------------------------------- | ----------------------------- | ------------------------------------------------------------------------------ | ------------------------------------- |
| GET    | `/admin`                                | `admin.dashboard`             | -                                                                              | `Admin\DashboardController@index`     |
| GET    | `/admin/users`                          | `admin.users.index`           | query `page` opsional                                                          | `Admin\UserController@index`          |
| GET    | `/admin/users/{user}`                   | `admin.users.show`            | -                                                                              | `Admin\UserController@show`           |
| PATCH  | `/admin/users/{user}/status`            | `admin.users.update-status`   | `status` required enum `UserStatus`                                            | `Admin\UserController@updateStatus`   |
| GET    | `/admin/sellers`                        | `admin.sellers.index`         | query `page` opsional                                                          | `Admin\SellerController@index`        |
| PATCH  | `/admin/sellers/{sellerProfile}/status` | `admin.sellers.update-status` | `status` required enum `SellerStatus`                                          | `Admin\SellerController@updateStatus` |
| GET    | `/admin/products`                       | `admin.products.index`        | query `page` opsional                                                          | `Admin\ProductController@index`       |
| PATCH  | `/admin/products/{product}/takedown`    | `admin.products.takedown`     | tanpa body                                                                     | `Admin\ProductController@takedown`    |
| GET    | `/admin/reports`                        | `admin.reports.index`         | query `page` opsional                                                          | `Admin\ReportController@index`        |
| GET    | `/admin/reports/{report}`               | `admin.reports.show`          | -                                                                              | `Admin\ReportController@show`         |
| PATCH  | `/admin/reports/{report}`               | `admin.reports.update`        | `status` required `resolved`/`dismissed`; `admin_note` nullable string max 500 | `Admin\ReportController@update`       |
| GET    | `/products/{product}/report`            | `reports.create`              | -                                                                              | `ReportController@create`             |
| POST   | `/products/{product}/report`            | `reports.store`               | `reason` required enum `ReportReason`; `details` nullable string max 500       | `ReportController@store`              |

Route kategori existing `/admin/categories/*` tidak berubah.

### Props Inertia (Resource)

- `admin/dashboard`: `summary: { users, active_sellers, active_products, open_reports }`. Nilai:
    - `users`: total seluruh akun.
    - `active_sellers`: SellerProfile `active` milik User `active`.
    - `active_products`: produk yang lolos `visibleInCatalog()`.
    - `open_reports`: laporan `open`.
- `admin/users/index`: `users` (paginator 15) tiap item `AdminUserSummary`: `id`, `name`, `email`, `role`, `role_label`, `status`, `status_label`, `created_at`.
- `admin/users/show`: `user: AdminUserDetail` berisi field ringkasan + `phone`, `address`, `latitude`, `longitude`, `email_verified_at`, `seller: { id, seller_name, description, contact, location, status, status_label } | null`; prop terpisah `can_update_status: bool` (`Gate::allows('manageStatus', $user)`). Tidak pernah memuat password, 2FA, remember token, token passkey.
- `admin/sellers/index`: `sellers` (paginator 15) tiap item `AdminSeller`: `id`, `user_id`, `seller_name`, `description`, `contact`, `location`, `status`, `status_label`, `created_at`, `user: { id, name, email, status, status_label }`.
- `admin/products/index`: `products` (paginator 15) tiap item `AdminProduct`: `id`, `name`, `price`, `unit`, `stock`, `status`, `status_label`, `image_url`, `location`, `created_at`, `category: { id, name } | null`, `seller: { user_id, seller_name, contact, location, status, status_label } | null`.
- `admin/reports/index`: `reports` (paginator 15) tiap item `AdminReport`: `id`, `reason`, `reason_label`, `details`, `status`, `status_label`, `admin_note`, `created_at`, `handled_at`, `product_name`, `reporter: { id, name, email } | null`, `product: { id, name, status, status_label, seller_name } | null`, `handled_by: { id, name } | null`.
- `admin/reports/show`: `report: AdminReport`.
- `reports/create`: `product: { id, name, image_url, seller_name }`, `reason_options: list<{value, label}>`.
- `products/show` (detail produk): tambah `product.can_report: boolean` = ada user login dan id user bukan `product.seller_id`.

### Action dan Policy

- `App\Policies\UserPolicy::manageStatus(User $actor, User $target): bool` -> Admin dan bukan diri sendiri.
- `App\Policies\SellerProfilePolicy::manageStatus(User $actor, SellerProfile $seller): bool` -> Admin.
- `App\Policies\ProductPolicy::moderate(User $actor, Product $product): bool` -> Admin; `report(User $actor, Product $product): bool` -> bukan pemilik produk.
- `App\Policies\ReportPolicy::handle(User $actor, Report $report): bool` -> Admin.
- `CreateReport::handle(User $reporter, Product $product, ReportData $data): Report` -> isi `reporter_id`, `product_id`, `product_name`, `reason`, `details`, status `open`.
- `UpdateUserStatus::handle(User $actor, User $target, UserStatus $status): void` -> transaksi + kunci baris target; no-op tanpa audit bila status sama; audit `user_suspended`/`user_activated` metadata `previous_status`, `new_status`.
- `UpdateSellerStatus::handle(User $actor, SellerProfile $seller, SellerStatus $status): void` -> transaksi + kunci; no-op; audit `seller_suspended`/`seller_activated`.
- `TakedownProduct::handle(User $actor, Product $product): void` -> transaksi + kunci; no-op bila sudah inactive; set inactive; audit `product_taken_down` metadata `previous_status`, `new_status`, `product_name`.
- `HandleReport::handle(User $actor, Report $report, ReportHandlingData $data): void` -> transaksi + kunci; tolak dengan `ValidationException` field `status` bila laporan tidak `open`; set status, `admin_note`, `handled_by`, `handled_at`; audit `report_resolved`/`report_dismissed` metadata `previous_status`, `new_status`.
- `RecordAuditLog::handle(User $actor, AuditAction $action, AuditSubject $subject, string $subjectId, array $metadata = []): void`.

### Halaman dan Elemen Uji

- `admin/dashboard`: kartu ringkasan (`data-test="admin-stat-users"`, `admin-stat-active-sellers`, `admin-stat-active-products`, `admin-stat-open-reports`), tautan `admin-users-link`, `admin-sellers-link`, `admin-products-link`, `admin-categories-link`, `admin-reports-link`.
- `admin/users/index`: daftar `admin-user-row`, `admin-user-status`, tautan `admin-user-detail-link`, empty state.
- `admin/users/show`: detail (`admin-user-detail`), badge status, tombol ubah status (`admin-user-status-button`, konfirmasi `confirm-user-status-button`), informasi Seller (`admin-user-seller-info`).
- `admin/sellers/index`: baris `admin-seller-row`, badge `admin-seller-status`, tombol `admin-seller-status-button`, konfirmasi `confirm-seller-status-button`, empty state.
- `admin/products/index`: baris `admin-product-row`, badge `admin-product-status`, nama Seller `admin-product-seller-name`, tombol `admin-product-takedown-button`, konfirmasi `confirm-product-takedown-button`, empty state.
- `admin/reports/index`: baris `admin-report-row`, badge `admin-report-status`, tautan `admin-report-detail-link`, empty state.
- `admin/reports/show`: wadah `admin-report-detail`, label alasan, detail, status, catatan; form penanganan (`admin-report-handling-form`, `admin-report-status-select`, `admin-report-note`, `submit-report-handling-button`).
- `reports/create`: produk (`report-product-name`), select alasan (`report-reason`), textarea detail (`report-details`), tombol submit (`submit-report-button`), tautan kembali (`report-back-link`).
- `products/show`: tautan `report-product-link` hanya muncul bila `product.can_report` true.
- Navigasi: tautan Admin di sidebar (`nav-admin-dashboard`, `nav-admin-users`, `nav-admin-sellers`, `nav-admin-products`, `nav-admin-categories`, `nav-admin-reports`) dan di sheet akun mobile (`mobile-account-admin-*`).
- Semua halaman memakai `Heading`, `Button`, `Badge`, `Input`, `Label`, `InputError`, `ConfirmActionSheet`, `Spinner`, token warna existing; target sentuh minimal 44px; tanpa overflow horizontal 390px; pesan error validasi tampil; empty state jelas.

## Keamanan dan Privasi

- Default deny: middleware `auth`, `verified`, `admin` + `Gate::authorize('admin')` di controller; FormRequest admin `authorize()` memeriksa `isAdmin()`.
- Otorisasi objek memakai Policy: ubah status pengguna (`manageStatus`), ubah status Seller (`manageStatus`), takedown produk (`moderate`), lapor produk (`report`), tangani laporan (`handle`).
- Field asing ditolak 422 oleh `FormRequest::failOnUnknownFields()`; endpoint daftar Admin memakai `AdminListRequest` dengan `RejectsUnknownQueryFields` hanya mengizinkan `page`.
- Field sensitif (`status` user/seller, `status` laporan, `handled_by`, `handled_at`, `product_name` snapshot, `actor_id`) ditentukan server; payload tidak dapat mengisi field tersebut.
- Validasi: enum status/alasan, `admin_note`/`details` nullable string max 500, trim, unknown field; route model binding untuk resource.
- Transaksi: perubahan status/laporan/takedown + audit memakai `DB::transaction` dan `lockForUpdate()`; stock/order tidak disentuh.
- Tidak ada data sensitif di props Admin: password, token 2FA, remember token, passkey tidak pernah dikirim. `reports` publik tidak mengekspos reporter kepada halaman publik; hanya Admin yang melihat reporter. Tidak ada `dangerouslySetInnerHTML`; teks laporan dirender sebagai teks React.
- Rate limit `throttle:global` pada semua write admin dan laporan.
- Audit metadata tanpa email/telepon/alamat/nama pribadi; hanya status dan nama produk publik.
- Produk nonaktif dan Seller suspended tetap 404 di publik; riwayat pesanan tidak berubah.

## Seam Pengujian

| Seam                                                                          | Jenis                                        | Yang ditangkap                                                                                                                                                    | Yang tidak ditangkap                                  |
| ----------------------------------------------------------------------------- | -------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------- |
| Enum laporan/status, DTO `ReportData`/`ReportHandlingData`, label status/role | Unit (Pest)                                  | Label Indonesia, target status Admin, normalisasi trim/blank, parsing enum                                                                                        | Database, route, rendering                            |
| Route dan Action Admin + laporan produk                                       | Integration (Pest, PostgreSQL `sitani_test`) | Akses guest/buyer/seller/admin, validasi 422, field asing, pagination, transaksi status, audit, snapshot, filter, penanganan ganda, visibilitas katalog           | Interaksi browser                                     |
| Perilaku MS-01..MS-07 terdampak                                               | Regression (Pest)                            | Katalog/produk/pesanan/kategori/auth tetap; suspend Seller/akun berefek konsisten; `can_report` dan privasi                                                       | UI nyata                                              |
| Alur Admin dan pelaporan di browser                                           | E2E (bash + agent-browser)                   | Dashboard, navigasi, suspend/aktifkan user, suspend/aktifkan Seller + produk hilang/kembali, takedown, lapor produk, tangani laporan, mobile 390px, no page error | Semua kombinasi input invalid dan screen reader nyata |

Perintah verifikasi:

- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Unit/Admin`
- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Admin`
- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Regression/AdminRegressionTest.php`
- `BASE_URL=http://127.0.0.1:8001 bash tests/E2E/ms-08-administration-reports.sh`
- `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, `composer ci:check` (sesuai ketersediaan lingkungan).

## Kriteria Penerimaan

1. `admin.dashboard` hanya untuk Admin aktif terverifikasi; Guest redirect login; Buyer/Seller 403; suspended ditolak; ringkasan menghitung user, Seller aktif (profil + user active), produk `visibleInCatalog`, dan laporan open.
2. Daftar pengguna memuat data ringkas tanpa field sensitif; detail memuat field profil dan Seller; pagination 15; query asing 422.
3. `PATCH /admin/users/{user}/status` mengubah status akun lain, menolak diri sendiri 403, menolak status invalid/field asing 422, mencatat audit hanya saat berubah; setelah suspended user tidak dapat login; setelah aktif kembali dapat login.
4. Daftar Seller memuat info user; `PATCH /admin/sellers/{sellerProfile}/status` mengubah status profil, mencatat audit, membuat produk Seller hilang dari katalog/profil publik 404/route Seller tertutup, dan mengembalikannya saat aktif.
5. Daftar produk memuat produk aktif dan nonaktif, info Seller, pagination; takedown produk aktif mengubah status ke inactive, audit tercatat, produk hilang dari katalog/detail publik, dan snapshot order historis tetap tampil; takedown produk inactive no-op tanpa audit; field asing 422.
6. `GET /products/{product}/report` dan `POST` hanya untuk pengguna aktif terverifikasi bukan pemilik produk aktif; Guest redirect login; pemilik 403; produk nonaktif 404; validasi reason/details/unknown field 422; laporan tersimpan `open` dengan snapshot `product_name`.
7. `GET /admin/reports` memuat laporan dengan info pelapor/produk/status; `GET /admin/reports/{report}` memuat detail; `PATCH` hanya untuk Admin, hanya target `resolved`/`dismissed`, menolak laporan yang sudah ditangani, menyimpan `admin_note`, `handled_by`, `handled_at`, dan audit; field asing 422.
8. Semua aksi admin (user, seller, produk, laporan) mencatat `audit_logs` dengan actor, action, subject, metadata status yang benar; tidak ada data sensitif di metadata.
9. Kategori Admin, katalog, detail produk, pesanan, WhatsApp, dan profil tetap berfungsi; `products.show` memuat `can_report` true untuk non-pemilik login dan false untuk guest/pemilik.
10. UI Admin dan form laporan memenuhi data-test, menampilkan error/empty state, tidak overflow 390px, target sentuh utama minimal 44px, dan tidak menghasilkan page error.
11. Semua test Unit, Regression, Integration, E2E lulus tanpa suppression; quality gate lulus.

## Hasil Verifikasi (21 Desember 2026)

- Unit: `php artisan test --compact tests/Unit/Admin` (container PHP 8.4 + PostgreSQL 19) -> 8 test lulus, 30 assertion.
- Integration: `php artisan test --compact tests/Integration/Admin` -> seluruh test lulus tanpa kegagalan (termasuk ReportSubmission, Dashboard/Users, Seller, Product Moderation, Report Management).
- Regression: `php artisan test --compact tests/Regression/AdminRegressionTest.php` -> 4 test lulus.
- Suite PHP penuh: `composer test` di container -> exit 0, 467 test dijalankan (55 passed tanpa warning, 412 warnings `file_get_contents(/app/.env)` karena `.env` tidak dibuat di worktree; 0 failure, 5278 assertions). `vendor/bin/pint --test` lulus 256 file dan `vendor/phpstan/phpstan/phpstan analyse` lulus tanpa error.
- Frontend: `bun run check` lulus (format, ESLint, knip, jscpd 0 clone baru), `bun run types:check` lulus, `bun run build` lulus.
- E2E: `BASE_URL=http://127.0.0.1:8001 bash tests/E2E/ms-08-administration-reports.sh` lulus; regresi `ms-04-catalog-discovery.sh`, `ms-02-seller-profile.sh`, `ms-07-communication.sh`, dan `ms-10-mobile-first.sh` lulus (setelah database dev di-seed `DatabaseSeeder` untuk akun `test@example.com`).
- Security diff review (`security-audit` mode diff review, base `origin/dev-zapp`): gate exit 0, 0 findings.
- Catatan lingkungan: `composer ci:check` utuh tidak dijalankan sebagai satu perintah karena image test PHP tidak memiliki `bun`; komponen backend (`composer test`) dan frontend (`bun run check`, `bun run types:check`, `bun run build`) dijalankan terpisah. PHP CLI host tidak tersedia sehingga test PHP dan server E2E memakai container.

## Asumsi dan Risiko

- Admin E2E membutuhkan akun admin dari `AdminUserSeeder` dengan kredensial env `E2E_ADMIN_EMAIL`/`E2E_ADMIN_PASSWORD` (default `admin@sitani.test`/`password`); server E2E membutuhkan database dev ter-migrate dan storage link.
- Data uji E2E memakai email/nama unik per run; suspend Buyer diuji dengan akun yang baru dibuat sehingga tidak memengaruhi akun lain.
- Lingkungan lokal pengembang ini tidak memiliki PHP CLI di host; test PHP dijalankan lewat container PHP 8.4 + PostgreSQL 19. Perbedaan environment dicatat di laporan akhir.
- Tindakan Admin tidak membuat notifikasi ke pengguna (MS-09); perubahan status langsung berlaku pada request berikutnya.
- Laporan berulang untuk produk yang sama diizinkan selama bukan spam rate limit; moderasi laporan tetap keputusan Admin.
- Jika produk/akun dihapus (di luar UI Admin), FK `nullOnDelete` mempertahankan laporan dan audit; Admin melihat "tidak tersedia" untuk referensi yang hilang.
