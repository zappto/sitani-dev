# MS-08 Administration & Reports Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development atau superpowers:executing-plans untuk mengerjakan rencana ini task-by-task. Langkah memakai checklist (`- [ ]`) dan setiap task dimulai dari failing test (TDD).

**Goal:** Menyelesaikan MS-08 Administration & Reports: dashboard Admin, manajemen pengguna, Seller, produk (takedown), kategori (existing), laporan produk Buyer/Seller, penanganan Admin, audit `audit_logs`, beserta test Unit, Regression, Integration, E2E.

**Architecture:** Dua tabel baru (`reports`, `audit_logs`) dan enum backed (`ReportReason`, `ReportStatus`, `AuditAction`, `AuditSubject`). Semua mutasi Admin melewati Action dengan `DB::transaction` + `lockForUpdate()` dan menulis audit di transaksi yang sama. Controller tipis memakai FormRequest, DTO/enum, Policy, dan Resource. Halaman Inertia React memakai props Resource dan `data-test` untuk E2E; URL/aksi server tetap satu-satunya sumber aturan.

**Tech Stack:** Laravel 13.47, PHP 8.3/8.4, Inertia v3, React 19.3, TypeScript strict, PostgreSQL 19, Pest 5, Pint, Larastan, ESLint, Vite+, agent-browser.

**Spec:** `docs/superpowers/specs/2026-12-21-ms-08-administration-reports.md`

## Global Constraints

- `declare(strict_types=1);` di semua file PHP baru.
- Jangan mengubah `resources/js/components/ui/*`, generated Wayfinder secara manual, migration yang sudah dirilis, atau `.env`.
- Tanpa `any`, type assertion, non-null assertion, suppression, komentar kode, atau `dangerouslySetInnerHTML`.
- Tanpa dependency baru; gunakan pola Action/Data/FormRequest/Policy/Resource yang ada.
- Field status/aktor/waktu/subjek ditentukan server; payload hanya field yang diizinkan; field asing 422.
- Semua mutasi Admin memakai transaksi + `lockForUpdate()` + audit; no-op tanpa audit bila status tidak berubah.
- Test PHP memakai database `sitani_test`; E2E memakai server lokal dan data unik per run.
- TDD: tulis test gagal, pastikan merah karena fitur belum ada, implementasi minimum, jalankan hijau, lalu regression.
- Sebelum menulis UI: baca `modern-web-guidance` (kapabilitas relevan) dan `antislop`; UI mobile-first 390px, target sentuh >=44px, token `docs/design-tokens.md`.
- Sebelum selesai: `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, `composer ci:check`, dan `security-audit` diff review.

## Review Focus

- Admin mengubah status dirinya sendiri harus ditolak 403; Admin lain boleh dikelola.
- Seller/akun suspended: request berikutnya tertolak, produk Seller hilang dari katalog/detail/profil publik, tetapi data pesanan historis tetap terbaca Buyer dan bisa diproses.
- Takedown produk tidak boleh mengubah stok, total, snapshot item, atau status pesanan yang sedang berjalan; laporan dan audit harus tetap menunjuk produk atau snapshot `product_name` setelah produk nonaktif/dihapus.
- Laporan ganda/penanganan ganda: laporan yang sudah `resolved`/`dismissed` tidak boleh ditangani ulang; field terlarang (`handled_by`, `status` laporan open) ditolak 422.
- Payload berisi field asing/tambahan, enum invalid, string >500, spasi saja, atau query asing harus ditolak 422 tanpa efek samping.
- Snapshot `product_name` laporan tidak boleh berubah saat Seller mengganti nama produk.
- Resource Admin tidak boleh membocorkan password, 2FA, token, atau data pribadi yang tidak diperlukan; metadata audit tanpa PII.
- Halaman admin/laporan di 390px tidak overflow, tombol utama >=44px, error/empty state tampil, tanpa page error.

---

### Task 1: Unit — enum laporan/status dan DTO

**Files:**

- Create: `app/Enums/ReportReason.php`
- Create: `app/Enums/ReportStatus.php`
- Create: `app/Enums/AuditAction.php`
- Create: `app/Enums/AuditSubject.php`
- Modify: `app/Enums/UserRole.php`
- Modify: `app/Enums/UserStatus.php`
- Modify: `app/Enums/SellerStatus.php`
- Modify: `app/Enums/ProductStatus.php`
- Create: `app/Data/ReportData.php`
- Create: `app/Data/ReportHandlingData.php`
- Create: `tests/Unit/Admin/ReportEnumTest.php`
- Create: `tests/Unit/Admin/ReportDataTest.php`

**Interfaces:**

- `ReportReason`: case `NotAsDescribed='not_as_described'`, `Prohibited='prohibited'`, `Other='other'`; `label(): string`; `options(): list<array{value:string,label:string}>`.
- `ReportStatus`: case `Open='open'`, `Resolved='resolved'`, `Dismissed='dismissed'`; `label(): string`; `isOpen(): bool`; `adminTargets(): list<self>`; `options(): list<array{value:string,label:string}>`.
- `AuditAction`, `AuditSubject`: backed string enum dengan nilai pada spec.
- `UserStatus::label()`, `UserRole::label()`, `SellerStatus::label()`, `ProductStatus::label()`.
- `ReportData::fromValidated(array<string,mixed> $validated): self` properti `reason: ReportReason`, `details: ?string`.
- `ReportHandlingData::fromValidated(array<string,mixed> $validated): self` properti `status: ReportStatus`, `note: ?string`.

- [ ] **Step 1:** Tulis unit test gagal: label Indonesia semua enum; `ReportStatus::adminTargets()` = `[Resolved, Dismissed]`; `isOpen()`; `options()` urutan/nilai; `ReportReason::options()`; `ReportData` trim details, enum string/instance, blank details -> null; `ReportHandlingData` trim note, blank -> null, status enum.
- [ ] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Unit/Admin`; pastikan gagal karena kelas/method belum ada.
- [ ] **Step 3:** Implementasi enum, label, DTO sesuai signature.
- [ ] **Step 4:** Jalankan ulang unit test sampai hijau.

### Task 2: TDD Integration — laporan produk Buyer/Seller

**Files:**

- Create: `database/migrations/2026_12_21_000002_create_reports_table.php`
- Create: `app/Models/Report.php`
- Create: `database/factories/ReportFactory.php`
- Create: `app/Actions/Report/CreateReport.php`
- Create: `app/Http/Requests/Report/CreateReportRequest.php`
- Create: `app/Http/Resources/ReportProductResource.php`
- Create: `app/Http/Controllers/ReportController.php`
- Modify: `routes/web.php` (require `routes/reports.php`)
- Create: `routes/reports.php`
- Modify: `app/Policies/ProductPolicy.php` (`report`)
- Modify: `app/Http/Resources/ProductDetailResource.php` (tambah `can_report`)
- Modify: `app/Providers/AppServiceProvider.php` (policy `Report` belum perlu untuk task ini; policy Product sudah terdaftar)
- Create: `tests/Integration/Admin/ReportSubmissionIntegrationTest.php`

**Interfaces:**

- Route `reports.create` (`GET /products/{product}/report`), `reports.store` (`POST /products/{product}/report`), middleware `['auth','verified']`, `throttle:global` pada store.
- `ReportController@create(Request $request, Product $product): Response` merender `reports/create` dengan `product: ReportProductResource`, `reason_options: ReportReason::options()`; produk harus lolos `visibleInCatalog()` (404) dan `Gate::authorize('report', $product)` (403 pemilik).
- `ReportController@store(CreateReportRequest $request, Product $product, CreateReport $createReport): RedirectResponse`; produk visible + policy; memanggil `CreateReport::handle($request->user(), $product, ReportData::fromValidated($request->validated()))`; flash toast; redirect `products.show`.
- `CreateReport::handle(User $reporter, Product $product, ReportData $data): Report`.
- `ProductPolicy::report(User $user, Product $product): bool` -> `$product->seller_id !== $user->id`.
- `ProductDetailResource` field `can_report` -> user login ada dan id != `product.seller_id`.
- `Report` model: `#[Fillable(['details'])]` (field server diisi properti), relasi `reporter()`, `product()`, `handledBy()`, casts `reason`, `status`, `handled_at`.
- `CreateReportRequest`: authorize user ada; rules `reason` required `Rule::enum(ReportReason::class)`, `details` nullable string max 500; prepare trim `details` blank -> null; `failOnUnknownFields` global menolak field asing.

- [ ] **Step 1:** Tulis integration test gagal: Guest GET/POST redirect login; Buyer & Seller non-pemilik dapat GET form (component `reports/create`, props product + reason_options) dan POST valid membuat Report `open` dengan snapshot `product_name`; produk nonaktif/Seller suspended 404; pemilik 403; validasi dataset (reason missing/invalid, details >500, field asing seperti `status`, `reporter_id`, `handled_by`, `product_name`) 422 tanpa membuat report; detail produk publik memuat `can_report` true untuk non-pemilik login, false untuk Guest/pemilik; ganti nama produk setelah laporan tidak mengubah `product_name` laporan.
- [ ] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Admin/ReportSubmissionIntegrationTest.php`; pastikan merah karena route/tabel belum ada.
- [ ] **Step 3:** Implementasi migrasi, model/factory, action, request, resource, controller, route, policy `report`, `can_report`.
- [ ] **Step 4:** Jalankan ulang test sampai hijau.

### Task 3: TDD Integration — audit, manajemen pengguna, dashboard Admin

**Files:**

- Create: `database/migrations/2026_12_21_000003_create_audit_logs_table.php`
- Create: `app/Models/AuditLog.php`
- Create: `app/Actions/Admin/RecordAuditLog.php`
- Create: `app/Actions/Admin/UpdateUserStatus.php`
- Create: `app/Http/Requests/Admin/AdminListRequest.php`
- Create: `app/Http/Requests/Admin/UpdateUserStatusRequest.php`
- Create: `app/Http/Resources/AdminUserSummaryResource.php`
- Create: `app/Http/Resources/AdminUserDetailResource.php`
- Create: `app/Http/Controllers/Admin/DashboardController.php`
- Create: `app/Http/Controllers/Admin/UserController.php`
- Modify: `routes/admin.php`
- Modify: `app/Policies/UserPolicy.php` (`manageStatus`)
- Create: `tests/Integration/Admin/AdminDashboardAndUsersIntegrationTest.php`

**Interfaces:**

- `AdminListRequest`: authorize admin; `RejectsUnknownQueryFields`; rules `page => ['nullable','integer','min:1','max:1000']`; prepare trim page.
- `Admin\UserController@index(Request` diganti `AdminListRequest`) -> paginator 15 `AdminUserSummaryResource`, query select `id,name,email,role,status,created_at`, latest + id desc.
- `Admin\UserController@show(Request, User)` -> `user: AdminUserDetailResource`, `can_update_status: Gate::allows('manageStatus', $user)`; eager load `sellerProfile`.
- `Admin\UserController@updateStatus(UpdateUserStatusRequest, User, UpdateUserStatus)` -> authorize policy `manageStatus`, enum status, action, flash, redirect `admin.users.show`.
- `Admin\DashboardController@index` -> render `admin/dashboard` with summary counts.
- `UpdateUserStatus::handle(User $actor, User $target, UserStatus $status): void` + `RecordAuditLog::handle(...)`.
- `UserPolicy::manageStatus(User $actor, User $target): bool` -> `$actor->isAdmin() && ! $actor->is($target)`.
- Routes: `admin.dashboard` GET `/admin`; `admin.users.index`; `admin.users.show`; `admin.users.update-status` PATCH dengan `throttle:global`; semua dalam grup `['auth','verified','admin']`.

- [ ] **Step 1:** Tulis integration test gagal: Guest redirect login; Buyer/Seller 403 semua route; Admin aktif dapat dashboard dengan ringkasan benar (hitung user total, seller aktif hanya user active, produk visibleInCatalog, laporan open); daftar user paginated 15, field sesuai resource, tanpa `password`/2FA/remember token; query asing/invalid page 422; detail user memuat seller info/props tanpa field sensitif, `can_update_status` false untuk diri sendiri; suspend user lain mengubah status + audit `user_suspended` metadata `previous_status/new_status` + redirect; activate kembali + audit `user_activated`; status sama no-op tanpa audit baru; suspend diri sendiri 403; invalid status/field asing 422 tanpa efek samping; tidak ada akses silang non-admin.
- [ ] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Admin/AdminDashboardAndUsersIntegrationTest.php`; pastikan merah karena route/tabel/action belum ada.
- [ ] **Step 3:** Implementasi migrasi, model, action, request, resource, controller, route, policy.
- [ ] **Step 4:** Jalankan ulang test sampai hijau.

### Task 4: TDD Integration — manajemen Seller

**Files:**

- Create: `app/Actions/Admin/UpdateSellerStatus.php`
- Create: `app/Http/Requests/Admin/UpdateSellerStatusRequest.php`
- Create: `app/Http/Resources/AdminSellerResource.php`
- Create: `app/Http/Controllers/Admin/SellerController.php`
- Modify: `routes/admin.php`
- Modify: `app/Policies/SellerProfilePolicy.php` (`manageStatus`)
- Create: `tests/Integration/Admin/AdminSellerManagementIntegrationTest.php`

**Interfaces:**

- `Admin\SellerController@index(AdminListRequest)` -> paginator 15 `AdminSellerResource` dengan eager load `user:id,name,email,status`, latest + id desc.
- `Admin\SellerController@updateStatus(UpdateSellerStatusRequest, SellerProfile, UpdateSellerStatus)` -> authorize `manageStatus`, enum `SellerStatus`, action, flash, redirect `admin.sellers.index`.
- `UpdateSellerStatus::handle(User $actor, SellerProfile $seller, SellerStatus $status): void`.
- `UpdateSellerStatusRequest`: authorize admin; `status` required `Rule::enum(SellerStatus::class)`.
- `SellerProfilePolicy::manageStatus(User $actor, SellerProfile $sellerProfile): bool` -> `$actor->isAdmin()`.
- Route `admin.sellers.index` GET `/admin/sellers`; `admin.sellers.update-status` PATCH `/admin/sellers/{sellerProfile}/status` dengan `throttle:global`.

- [ ] **Step 1:** Tulis integration test gagal: Guest redirect, Buyer/Seller/Admin nonaktif 403; Admin dapat daftar seller paginated dengan info user + status label; query asing 422; suspend Seller mengubah status profil + audit `seller_suspended`; produk Seller hilang dari `products.index` dan detail publik 404, profil publik 404, route Seller (`seller.products.index`) 403; aktivasi kembali + audit `seller_activated` memulihkan katalog/profil/route Seller; status sama no-op tanpa audit; invalid status/field asing 422 tanpa efek samping; Seller lain tidak dapat mengubah status Seller.
- [ ] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Admin/AdminSellerManagementIntegrationTest.php`; pastikan merah.
- [ ] **Step 3:** Implementasi action, request, resource, controller, route, policy.
- [ ] **Step 4:** Jalankan ulang test sampai hijau.

### Task 5: TDD Integration — moderasi/takedown produk

**Files:**

- Create: `app/Actions/Admin/TakedownProduct.php`
- Create: `app/Http/Requests/Admin/TakedownProductRequest.php`
- Create: `app/Http/Resources/AdminProductResource.php`
- Create: `app/Http/Controllers/Admin/ProductController.php`
- Modify: `routes/admin.php`
- Modify: `app/Policies/ProductPolicy.php` (`moderate`)
- Create: `tests/Integration/Admin/AdminProductModerationIntegrationTest.php`

**Interfaces:**

- `Admin\ProductController@index(AdminListRequest)` -> paginator 15 `AdminProductResource` dengan eager load `category:id,name`, `seller:id,name`, `seller.sellerProfile:id,user_id,seller_name,contact,location,status`; latest + id desc.
- `Admin\ProductController@takedown(TakedownProductRequest, Product, TakedownProduct)` -> authorize `moderate`, action, flash, redirect `admin.products.index`.
- `TakedownProductRequest`: authorize admin; rules `[]` (field asing tetap 422 oleh `failOnUnknownFields`).
- `TakedownProduct::handle(User $actor, Product $product): void` -> lock; no-op bila already inactive; set inactive; audit `product_taken_down` metadata `previous_status`, `new_status`, `product_name`.
- `ProductPolicy::moderate(User $user, Product $product): bool` -> `$user->isAdmin()`.
- Route `admin.products.index` GET `/admin/products`; `admin.products.takedown` PATCH `/admin/products/{product}/takedown` dengan `throttle:global`.

- [ ] **Step 1:** Tulis integration test gagal: Guest redirect, Buyer/Seller 403; Admin daftar semua produk (aktif + inactive) dengan info seller/category, pagination; query asing 422; takedown produk aktif -> inactive + audit + produk hilang dari katalog/detail publik + snapshot order historis tetap utuh (nama/harga/subtotal/status order); takedown produk inactive -> 200 redirect tanpa audit baru; invalid body field asing 422 tanpa efek; produk Seller lain tidak dapat ditakedown Seller (403), Buyer 403; Admin nonaktif/guest ditolak.
- [ ] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Admin/AdminProductModerationIntegrationTest.php`; pastikan merah.
- [ ] **Step 3:** Implementasi action, request, resource, controller, route, policy.
- [ ] **Step 4:** Jalankan ulang test sampai hijau.

### Task 6: TDD Integration — manajemen laporan Admin

**Files:**

- Create: `app/Policies/ReportPolicy.php`
- Register policy `Report::class => ReportPolicy::class` di `app/Providers/AppServiceProvider.php`
- Create: `app/Actions/Admin/HandleReport.php`
- Create: `app/Http/Requests/Admin/HandleReportRequest.php`
- Create: `app/Http/Resources/AdminReportResource.php`
- Create: `app/Http/Controllers/Admin/ReportController.php`
- Modify: `routes/admin.php`
- Create: `tests/Integration/Admin/AdminReportManagementIntegrationTest.php`

**Interfaces:**

- `Admin\ReportController@index(AdminListRequest)` -> paginator 15 `AdminReportResource` dengan eager load reporter, product+seller, handledBy; latest + id desc.
- `Admin\ReportController@show(Request, Report)` -> render `admin/reports/show` dengan `report: AdminReportResource`.
- `Admin\ReportController@update(HandleReportRequest, Report, HandleReport)` -> authorize `handle`, `ReportHandlingData::fromValidated`, action, flash, redirect `admin.reports.show`.
- `HandleReport::handle(User $actor, Report $report, ReportHandlingData $data): void` -> lock; tolak `ValidationException` field `status` bila bukan `open`; set status `resolved`/`dismissed`, `admin_note`, `handled_by`, `handled_at`; audit `report_resolved`/`report_dismissed`.
- `ReportPolicy::handle(User $actor, Report $report): bool` -> `$actor->isAdmin()`.
- `HandleReportRequest`: authorize admin; prepare trim `admin_note` blank -> null; rules `status` required `Rule::in([resolved, dismissed])`, `admin_note` nullable string max 500; unknown field 422.
- `AdminReportResource` field sesuai spec (`product_name`, nested reporter/product/handled_by, dll).
- Route `admin.reports.index` GET `/admin/reports`; `admin.reports.show` GET `/admin/reports/{report}`; `admin.reports.update` PATCH `/admin/reports/{report}` dengan `throttle:global`.

- [ ] **Step 1:** Tulis integration test gagal: Guest redirect, Buyer/Seller 403; Admin list/detail menampilkan laporan + reporter/product/seller/handled_by, pagination, query asing 422; resolve dengan note mengisi status, admin_note, handled_by, handled_at + audit `report_resolved`; dismiss dengan note null + audit `report_dismissed`; laporan yang sudah ditangani ditolak 422 dan status/audit tidak berubah; status `open` invalid 422; admin_note >500/field asing 422; laporan dengan produk dihapus tetap tampil via snapshot `product_name`; reporter dihapus -> reporter null; non-admin tidak dapat mengubah; laporan baru bisa ditangani lagi setelah? tidak, status terminal.
- [ ] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Admin/AdminReportManagementIntegrationTest.php`; pastikan merah.
- [ ] **Step 3:** Implementasi policy, action, request, resource, controller, route, policy registration.
- [ ] **Step 4:** Jalankan ulang test sampai hijau.

### Task 7: Regression — perilaku MS-01..MS-07 dan modul terkait

**Files:**

- Create: `tests/Regression/AdminRegressionTest.php`

**Interfaces:**

- Memakai route lama: `products.index`, `products.show`, `orders.store`, `orders.cancel`, `seller.products.destroy`, `sellers.show`, `admin.categories.*`, auth.

- [ ] **Step 1:** Tulis regression test: katalog/pencarian/detail tetap hanya produk aktif; detail produk guest tetap tanpa `can_report` true dan Buyer non-pemilik `can_report: true`; `seller.products.destroy` tetap menonaktifkan produk; admin takedown tidak mengubah stok/order snapshot; suspend Seller oleh Admin menghilangkan produk dari katalog tapi Buyer tetap dapat melihat riwayat order; category management Admin tetap berjalan; akun suspended hasil admin tidak dapat login; WhatsApp link & product detail fields lama tetap ada; non-admin tetap 403.
- [ ] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Regression/AdminRegressionTest.php tests/Integration/Admin`; perbaiki fixture/test hingga hijau tanpa melemahkan test lama.
- [ ] **Step 3:** Jalankan seluruh suite PHP (`PATH="/tmp/opencode/bin:$PATH" php artisan test --compact`) dan catat hasil.

### Task 8: E2E — tulis skenario browser lebih dulu (merah)

**Files:**

- Create: `tests/E2E/ms-08-administration-reports.sh`
- Modify: `package.json` (tambah `test:e2e:ms-08`, masukkan ke `test:e2e`)

**Interfaces:**

- Env: `BASE_URL` default `http://127.0.0.1:8000`; `E2E_ADMIN_EMAIL` default `admin@sitani.test`; `E2E_ADMIN_PASSWORD` default `password`; `E2E_MAIL_LOG` dari helper existing.
- Alur: register Seller + verifikasi + aktivasi Seller + buat produk; logout; register Buyer + verifikasi; Buyer buka detail produk -> `report-product-link` -> isi alasan/detail (`report-reason`, `report-details`) -> submit -> toast/redirect detail; logout; login Admin; buka `/admin` -> cek stat & tautan; `/admin/users` cari Buyer -> detail -> suspend -> status `Ditangguhkan` -> aktifkan kembali; `/admin/sellers` suspend Seller -> status = `Ditangguhkan`; logout -> buka produk publik 404; login Admin -> aktifkan Seller -> produk publik kembali 200; `/admin/products` takedown produk -> status `Nonaktif` -> produk publik 404; `/admin/reports` buka laporan -> detail -> isi catatan + status `Selesai` -> simpan -> status `Selesai` + catatan tampil; `/admin/categories` terbuka; viewport 390x844 dashboard & laporan tidak overflow, target utama >=44px; `agent-browser errors` kosong; print sukses.
- Gunakan `trap close_browser EXIT`, session unik, `RUN_ID`, data unik.

- [ ] **Step 1:** Tulis script E2E lengkap dengan helper assertion (text, href, tinggi, overflow, dialog/confirm sheet, find row by text via JS eval) dan package scripts.
- [ ] **Step 2:** Jalankan terhadap server worktree sebelum UI ada; pastikan gagal pada halaman/selector yang belum ada (catat kegagalan merah). Jangan lemahkan assertion.

### Task 9: UI Admin, form laporan, tipe TS, navigasi

Baca `modern-web-guidance` (kapabilitas relevan: form/select, tabel/list, responsif, aksesibilitas) dan `antislop` sebelum mengedit UI.

**Files:**

- Modify: `resources/js/types/index.ts`
- Modify: `resources/js/types/auth.ts` (tipe role/status label jika perlu)
- Modify: `resources/js/types/product.ts` (tambah `can_report`)
- Create: `resources/js/types/admin.ts`
- Create: `resources/js/components/admin/admin-badges.tsx` (badge status/label reusable; opsional jika tidak menduplikasi)
- Create: `resources/js/components/admin/admin-pagination.tsx` (nav prev/next reusable)
- Create: `resources/js/components/admin/admin-confirm-sheet.tsx` (gunakan `ConfirmActionSheet` existing; wrapper hanya bila perlu)
- Create: `resources/js/pages/admin/dashboard.tsx`
- Create: `resources/js/pages/admin/users/index.tsx`
- Create: `resources/js/pages/admin/users/show.tsx`
- Create: `resources/js/pages/admin/sellers/index.tsx`
- Create: `resources/js/pages/admin/products/index.tsx`
- Create: `resources/js/pages/admin/reports/index.tsx`
- Create: `resources/js/pages/admin/reports/show.tsx`
- Create: `resources/js/pages/reports/create.tsx`
- Modify: `resources/js/pages/products/show.tsx` (tautan laporkan produk)
- Create: `resources/js/components/reports/report-form-fields.tsx` (field alasan + detail; jaga limit 100 baris)
- Modify: `resources/js/lib/app-navigation.ts` (menu admin)
- Modify: `resources/js/components/mobile/mobile-account-sheet.tsx` (tautan admin mobile, pecah helper agar <=100 baris)
- Generate Wayfinder: `PATH="/tmp/opencode/bin:$PATH" php artisan wayfinder:generate --with-form`

**Interfaces:**

- Semua tipe props mengikuti Resource pada spec (`AdminUserSummary`, `AdminUserDetail`, `AdminSeller`, `AdminProduct`, `AdminReport`, `ReportProduct`, paginator `{data, links:{prev,next}, meta:{current_page,last_page,total}}`).
- Path halaman: `admin/dashboard`, `admin/users/index`, `admin/users/show`, `admin/sellers/index`, `admin/products/index`, `admin/reports/index`, `admin/reports/show`, `reports/create`.
- Selector/data-test sesuai bagian "Halaman dan Elemen Uji" di spec.
- Form admin status memakai `router.patch` dengan route action helper / `useForm`, tombol disabled saat processing, error validasi ditampilkan (`InputError`), memakai `ConfirmActionSheet` untuk aksi destruktif (suspend/takedown) dan form biasa untuk aktivasi.
- Form laporan: `<Form {...ReportController.store.form(product.id)}>` atau `useForm`; select alasan dari `reason_options`; textarea maxLength 500; error field; tombol submit disabled saat processing; link kembali ke produk.
- `products/show`: render `report-product-link` hanya bila `auth.user !== null && product.can_report`; href `reports.create(product.id)`; tombol/link minimal h-11/44px.
- Navigasi admin di sidebar dan sheet akun mobile; jangan mengubah `resources/js/components/ui/*`.
- Pastikan semua komponen <=400 baris, fungsi <=100 baris, complexity <=10, max-depth <=3, max-params <=3; tanpa `any`/assertion/non-null.

- [ ] **Step 1:** Generate route helpers setelah route backend ada (`php artisan wayfinder:generate --with-form`); verifikasi import `@/routes/admin`, `@/routes/reports`, controller action helper tersedia.
- [ ] **Step 2:** Implementasi tipe, komponen kecil, halaman admin, form laporan, tautan produk, navigasi.
- [ ] **Step 3:** Jalankan `bun run types:check` dan `bun run check`; perbaiki semua error tanpa suppression.
- [ ] **Step 4:** Jalankan `PATH="/tmp/opencode/bin:$PATH" bun run build`.

### Task 10: Verifikasi E2E dan regression browser

**Files:** tidak ada file baru (kecuali perbaikan bug dari kegagalan).

- [ ] **Step 1:** Siapkan database dev worktree: `php artisan migrate --force`, `php artisan db:seed --class=CategorySeeder --force`, `php artisan storage:link --force`; seed admin dengan env `ADMIN_EMAIL=admin@sitani.test ADMIN_PASSWORD=password`.
- [ ] **Step 2:** Jalankan server di port 8001 dengan database dev; jalankan `BASE_URL=http://127.0.0.1:8001 bash tests/E2E/ms-08-administration-reports.sh` sampai lulus; perbaiki UI/selector/test harness hingga hijau tanpa melemahkan assertion.
- [ ] **Step 3:** Jalankan E2E terdampak untuk regresi: `tests/E2E/ms-04-catalog-discovery.sh`, `tests/E2E/ms-02-seller-profile.sh`, `tests/E2E/ms-07-communication.sh`, `tests/E2E/ms-10-mobile-first.sh` (pakai data unik/base URL sama); pastikan lulus.
- [ ] **Step 4:** Periksa `agent-browser errors` kosong dan log server tanpa error; jika ada kegagalan environment catat di laporan.

### Task 11: Dokumentasi, security review, quality gates, commit, PR

**Files:**

- Modify: `docs/product-decisions.md` (catatan implementasi MS-08 dan keputusan tambahan)
- Modify: `docs/milestones.md` (centang checklist MS-08)
- Modify: `docs/superpowers/specs/2026-12-21-ms-08-administration-reports.md` (status selesai + verifikasi)
- Modify: `docs/superpowers/plans/2026-12-21-ms-08-administration-reports.md` (centang task setelah lulus)

- [ ] **Step 1:** Perbarui dokumen setelah semua verifikasi lulus.
- [ ] **Step 2:** Jalankan `security-audit` mode diff review; perbaiki temuan valid dan catat WARNING/temuan tersisa.
- [ ] **Step 3:** Jalankan quality gates akhir: `bun run check`, `bun run types:check`, `PATH="/tmp/opencode/bin:$PATH" bun run build`, `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact`, `PATH="/tmp/opencode/bin:$PATH" php artisan test` untuk Pint/PHPStan via `composer ci:check` jika tersedia; catat command + exit code.
- [ ] **Step 4:** Review diff akhir, commit perubahan atomic, push branch `feat/ms-08-administration-reports`, buka PR dengan base `dev-zapp`, cantumkan bukti perintah/exit code dan catatan lingkungan (PHP host tidak tersedia, test via container).

### Self-Review Plan

- Cakupan spec: dashboard, user CRUD status, seller status, product takedown, category existing, reports submission/management, audit, policy, UI, 4 jenis test semuanya memiliki task.
- Tipe konsisten: `ReportData`/`ReportHandlingData`, enum labels, route names, resource field names, data-test sesuai spec.
- Review Focus terpetakan ke test: self-suspend 403, suspended effects, order snapshot aman, double handle 422, field asing 422, snapshot product_name, resource tanpa PII/secret, mobile/E2E.
- Tidak ada dependency baru; tidak mengubah `components/ui/*`; test PHP lewat container karena host tanpa PHP.
