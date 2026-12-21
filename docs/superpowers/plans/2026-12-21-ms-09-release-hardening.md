# MS-09 Notifications, Dashboard, Hardening & MVP Release Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development atau superpowers:executing-plans untuk mengerjakan rencana ini task-by-task. Langkah memakai checklist (`- [x]`) dan setiap task dimulai dari failing test (TDD).

**Goal:** Menyelesaikan MS-09: dashboard Buyer/Seller, notifikasi aktivitas in-app, error/loading/empty state, hardening keamanan, index performa, dokumentasi backup/recovery, acceptance matrix, dan E2E release readiness.

**Architecture:** Notifikasi memakai channel `database` Laravel dengan tabel `notifications` UUID dan dua kelas notifikasi. Action order yang sudah ada mengirim notifikasi setelah perubahan state di transaksi. Dashboard memakai controller baru dengan query agregat dan daftar terbatas; halaman React memakai props Inertia, komponen kecil, dan `data-test`. Error boundary global dipertahankan dan area utama mendapat boundary dengan retry/reset URL.

**Tech Stack:** Laravel 13.47, PHP 8.3/8.4, Inertia v3, React 19.3, TypeScript strict, PostgreSQL 19, Pest 5, Pint, Larastan, ESLint, Vite+, agent-browser, Lighthouse.

**Spec:** `docs/superpowers/specs/2026-12-21-ms-09-release-hardening.md`

## Global Constraints

- `declare(strict_types=1);` di semua file PHP baru.
- Jangan mengubah `resources/js/components/ui/*`, generated Wayfinder secara manual, migration yang sudah dirilis, atau `.env`.
- Tanpa `any`, type assertion, non-null assertion, suppression, komentar kode, atau `dangerouslySetInnerHTML`.
- Tanpa dependency baru; gunakan pola Action/Data/FormRequest/Policy/Resource yang ada.
- Notifikasi hanya lewat channel `database`; payload allowlist tanpa PII; URL internal relatif tervalidasi.
- Test PHP memakai database `sitani_test`; E2E memakai server lokal dan data unik per run.
- TDD: tulis test gagal, pastikan merah karena fitur belum ada, implementasi minimum, jalankan hijau, lalu regression.
- Sebelum menulis UI: baca `modern-web-guidance` (kapabilitas relevan) dan `antislop`; UI mobile-first 390px, target sentuh >=44px, token `docs/design-tokens.md`.
- Sebelum selesai: `bun run check`, `bun run types:check`, `bun run build`, `php artisan test --compact`, `composer ci:check` sesuai ketersediaan, dan `security-audit` diff review.

## Review Focus

- Notifikasi milik pengguna lain tidak boleh terbaca/berubah; ID tidak valid harus 404, bukan 500.
- Idempotency create order tidak boleh mengirim notifikasi ganda; transisi status tidak valid tidak boleh mengirim notifikasi.
- Notifikasi tidak boleh membocorkan email, telepon, alamat, token, atau kelas internal; URL eksternal/tidak dikenal harus `null`.
- Dashboard Buyer/Seller tidak boleh membocorkan data pengguna lain atau produk Seller suspended; strict mode tidak boleh lazy load.
- Rate limit write notifikasi, field asing 422, query asing 422, dan seluruh policy existing tetap berlaku.
- UI baru harus tetap mobile-first 390px, target sentuh >=44px, empty/loading/error state ada, dan tidak mengubah selector existing yang dipakai E2E lama.

---

### Task 1: Unit — kelas notifikasi dan `NotificationResource`

**Files:**

- Create: `app/Support/NotificationContent.php`
- Create: `app/Notifications/OrderNotification.php`
- Create: `app/Notifications/NewOrderNotification.php`
- Create: `app/Notifications/OrderStatusChangedNotification.php`
- Create: `app/Http/Resources/NotificationResource.php`
- Create: `tests/Unit/Notification/OrderNotificationTest.php`

**Interfaces:**

- `NewOrderNotification::__construct(string $orderId, string $orderNumber, string $productName, int $totalAmount)`.
- `NewOrderNotification::via(object $notifiable): array` -> `['database']`.
- `NewOrderNotification::toDatabase(object $notifiable): array` -> `kind`, `order_id`, `order_number`, `product_name`, `total_amount`, `url` = `/seller/orders/{orderId}`.
- `OrderStatusChangedNotification::forBuyer(string $orderId, string $orderNumber, OrderStatus $status): self` -> URL `/orders/{orderId}`.
- `OrderStatusChangedNotification::forSeller(string $orderId, string $orderNumber, OrderStatus $status): self` -> URL `/seller/orders/{orderId}`.
- `OrderStatusChangedNotification::via(object $notifiable): array` -> `['database']`.
- `OrderStatusChangedNotification::toDatabase(object $notifiable): array` -> `kind` = `order_status_changed`, `order_id`, `order_number`, `status`, `status_label`, `url`.
- `NotificationResource` menerima `DatabaseNotification`; `toArray(Request $request): array` -> `id`, `kind`, `title`, `message`, `url`, `read_at`, `created_at`.

- [x] **Step 1:** Tulis unit test gagal untuk payload kedua notifikasi (URL Buyer/Seller, label status, `via` database), mapping `NotificationResource` untuk `new_order` dan `order_status_changed`, fallback data kosong/tipe salah, dan URL eksternal/tidak dikenal menjadi `null`.
- [x] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Unit/Notification`; pastikan merah karena kelas belum ada.
- [x] **Step 3:** Implementasi kelas notifikasi, resource, validasi data allowlist, dan builder title/message.
- [x] **Step 4:** Jalankan ulang unit test sampai hijau.

### Task 2: TDD Integration — tabel notifikasi, pengiriman, endpoint baca, shared unread count

**Files:**

- Create: `database/migrations/2026_12_21_000004_create_notifications_table.php`
- Create: `app/Http/Requests/Notification/NotificationListRequest.php`
- Create: `app/Http/Requests/Notification/NotificationRequest.php`
- Create: `app/Http/Requests/Notification/MarkNotificationReadRequest.php`
- Create: `app/Http/Controllers/NotificationController.php`
- Create: `routes/notifications.php`
- Modify: `routes/web.php` (require `routes/notifications.php`)
- Modify: `app/Actions/Order/CreateOrder.php` (kirim `NewOrderNotification` hanya untuk order baru)
- Modify: `app/Actions/Order/TransitionOrderStatus.php` (kirim `OrderStatusChangedNotification` ke pihak lawan)
- Modify: `app/Http/Middleware/HandleInertiaRequests.php` (shared `unreadNotificationsCount`)
- Create: `tests/Integration/Notification/NotificationIntegrationTest.php`

**Interfaces:**

- Migration `notifications`: `id` uuid primary, `type` string, `uuidMorphs('notifiable')`, `data` json, `read_at` timestamp nullable, timestamps; index `(notifiable_type, notifiable_id, read_at)` dan `(notifiable_type, notifiable_id, created_at)`.
- `NotificationController@index(NotificationListRequest $request): Response` -> render `notifications/index` dengan `notifications` paginator 15 (`NotificationResource::collection`) dan `unread_count` int.
- `NotificationController@markRead(MarkNotificationReadRequest $request, string $notification): RedirectResponse` -> validasi UUID, cari di `$request->user()->notifications()`, 404 bila tidak ada, `markAsRead()`, flash toast, `back()`.
- `NotificationController@markAllRead(MarkAllNotificationsReadRequest $request): RedirectResponse` -> update `read_at` untuk `$request->user()->unreadNotifications()`, flash toast, `back()`.
- `NotificationListRequest`: authorize auth; `RejectsUnknownQueryFields`; rules `page` nullable integer 1..1000.
- `MarkNotificationReadRequest`: authorize auth; rules `[]` (field asing 422 via global `failOnUnknownFields`); dipakai untuk mark read dan mark all read.
- Routes: `notifications.index` GET `/notifications`; `notifications.read` PATCH `/notifications/{notification}/read` dengan `throttle:global`; `notifications.read-all` POST `/notifications/read-all` dengan `throttle:global`; middleware `['auth','verified']`.
- `CreateOrder::handle`: setelah order baru + item + history dibuat di transaksi, kirim `NewOrderNotification` ke Seller jika `$product->seller_id !== $buyer->id`; cabang idempotent tidak mengirim.
- `TransitionOrderStatus::handle`: setelah status + history + restore stok, kirim `OrderStatusChangedNotification::forBuyer(...)` bila aktor Seller, atau `::forSeller(...)` bila aktor Buyer.
- `HandleInertiaRequests::share`: `unreadNotificationsCount` = `$user instanceof User ? $user->unreadNotifications()->count() : 0`.

- [x] **Step 1:** Tulis integration test gagal: create order membuat notifikasi Seller dengan data dan URL benar; idempotency key sama tidak menambah notifikasi; Buyer tidak menerima notifikasi pesanan baru; Seller accept/process membuat notifikasi Buyer dengan status/label/URL; Buyer cancel membuat notifikasi Seller; transisi invalid tidak membuat notifikasi; halaman notifikasi Guest redirect, Buyer hanya melihat miliknya, pagination 15, field sensitif/mentah tidak ada; mark read mengubah `read_at`; mark all read menandai semua milik sendiri; pengguna lain/ID invalid 404; field asing/query asing 422; shared `unreadNotificationsCount` benar untuk login dan Guest; write notifikasi kena rate limit.
- [x] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Notification`; pastikan merah karena tabel/route/kelas belum ada.
- [x] **Step 3:** Implementasi migrasi, request, controller, route, resource wiring, integrasi action, shared prop.
- [x] **Step 4:** Jalankan ulang integration test sampai hijau, lalu jalankan test order existing untuk memastikan tidak ada regresi.

### Task 3: TDD Integration — dashboard Buyer/Seller dan index performa

**Files:**

- Create: `database/migrations/2026_12_21_000005_add_ms09_performance_indexes.php`
- Create: `app/Http/Controllers/DashboardController.php`
- Modify: `routes/web.php` (ganti route inertia dashboard dengan controller)
- Create: `tests/Integration/Dashboard/DashboardIntegrationTest.php`

**Interfaces:**

- Migration index: `orders (seller_id, created_at)`, `seller_profiles (status)`, `users (status)`.
- `DashboardController@index(Request $request): Response` -> render `dashboard` dengan props:
    - `summary.buyer`: `total_orders`, `active_orders` (pending/accepted/processing/ready_for_pickup), `completed_orders`.
    - `summary.seller`: `null` bila bukan Seller aktif; selain itu `active_products`, `out_of_stock_products`, `pending_orders`, `total_orders`.
    - `buyer_recent_orders`: maks 5 `OrderSummaryResource` milik Buyer, terbaru dulu, eager `items`, `seller:id`, `seller.sellerProfile:id,user_id,seller_name`.
    - `seller_recent_orders`: maks 5 `OrderSummaryResource` milik Seller, terbaru dulu, eager `items`, `buyer:id,name`; array kosong bila bukan Seller aktif.
    - `recent_notifications`: maks 3 `NotificationResource` milik pengguna, terbaru dulu.
- Query agregat memakai `DB::table` + binding, daftar memakai `limit`, tanpa lazy loading.

- [x] **Step 1:** Tulis integration test gagal: Guest redirect login; Buyer biasa mendapat ringkasan Buyer yang hanya menghitung order miliknya, `summary.seller` null, `seller_recent_orders` kosong, recent dibatasi 5 dan urut terbaru; Seller aktif mendapat ringkasan produk/pesanan sendiri (termasuk stok habis dan pending), recent Seller dibatasi 5; Seller suspended `summary.seller` null; notifikasi terbaru dibatasi 3 dan hanya milik sendiri; `unreadNotificationsCount` shared sesuai; data pengguna lain tidak bocor; strict mode tidak lazy load.
- [x] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Dashboard`; pastikan merah.
- [x] **Step 3:** Implementasi migrasi index, controller, route, dan query terbatas.
- [x] **Step 4:** Jalankan ulang integration test sampai hijau.

### Task 4: Regression — perilaku MS-01..MS-08 terdampak

**Files:**

- Create: `tests/Regression/ReleaseRegressionTest.php`

**Interfaces:**

- Memakai route existing: `products.index`, `products.show`, `sellers.show`, `orders.store`, `orders.cancel`, `seller.orders.update-status`, `dashboard`, `admin.dashboard`, `login.store`.

- [x] **Step 1:** Tulis regression test: katalog/pencarian/detail tetap hanya produk aktif dan field WhatsApp/lokasi tetap; create order tetap mengurangi stok dan snapshot, notifikasi tidak mengubah total/status/stok; Seller transition tetap mengubah status/history dan stok; Buyer cancel mengembalikan stok sekali; akses lintas Buyer/Seller tetap 403; admin dashboard tetap menghitung ringkasan; shared auth tidak membocorkan field sensitif.
- [x] **Step 2:** Jalankan `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Regression/ReleaseRegressionTest.php tests/Integration/Order tests/Integration/Catalog tests/Integration/Communication`; perbaiki fixture/test hingga hijau tanpa melemahkan test lama.
- [x] **Step 3:** Jalankan seluruh suite PHP (`PATH="/tmp/opencode/bin:$PATH" php artisan test --compact`) dan catat hasil.

### Task 5: E2E — skenario browser release readiness lebih dulu (merah)

**Files:**

- Create: `tests/E2E/ms-09-release-readiness.sh`
- Modify: `package.json` (tambah `test:e2e:ms-09`, masukkan ke `test:e2e`)

**Interfaces:**

- Env: `BASE_URL` default `http://127.0.0.1:8000`; `E2E_MAIL_LOG` dari helper existing; data unik `RUN_ID`; session unik; `trap close_browser EXIT`.
- Alur: register Seller + verifikasi + aktivasi Seller + buat produk; register Buyer + verifikasi; Buyer buka katalog/detail -> pesan produk (quantity 2) -> sukses; Buyer dashboard melihat ringkasan Buyer + recent order + empty notifikasi; Seller login -> dashboard melihat ringkasan Seller + recent order + notifikasi pesanan baru -> buka `/notifications` -> mark read -> mark all read; Seller terima -> proses -> selesai; Buyer login -> dashboard melihat pesanan selesai + notifikasi perubahan status -> buka `/notifications` -> cek isi/URL -> mark read; mobile 390x844 dashboard/notifications tidak overflow, target utama >=44px; a11y dasar (heading, img alt, label/aria tombol); toast feedback; `agent-browser errors` kosong; print sukses.
- Assertion tidak boleh dilemahkan; selector mengikuti spec.

- [x] **Step 1:** Tulis script E2E lengkap dengan helper assertion dan package scripts.
- [x] **Step 2:** Jalankan terhadap server worktree sebelum UI ada; pastikan gagal pada halaman/selector yang belum ada (catat kegagalan merah).

### Task 6: UI Dashboard, Notifikasi, Navigasi, Error Boundary, Tipe TS

Baca `modern-web-guidance` (kapabilitas relevan: list/empty state, responsif, aksesibilitas) dan `antislop` sebelum mengedit UI.

**Files:**

- Create: `resources/js/types/dashboard.ts`
- Create: `resources/js/types/notification.ts`
- Modify: `resources/js/types/index.ts`
- Modify: `resources/js/types/global.d.ts` (shared `unreadNotificationsCount`)
- Modify: `resources/js/types/navigation.ts` (badge opsional)
- Create: `resources/js/components/dashboard/stat-card.tsx`
- Create: `resources/js/components/dashboard/recent-orders-section.tsx`
- Create: `resources/js/components/dashboard/notifications-section.tsx`
- Create: `resources/js/components/notifications/notification-list.tsx`
- Modify: `resources/js/pages/dashboard.tsx`
- Create: `resources/js/pages/notifications/index.tsx`
- Modify: `resources/js/components/error-boundary.tsx` (`resetKey`, retry)
- Modify: `resources/js/layouts/app/app-sidebar-layout.tsx` (bungkus konten dengan `ErrorBoundary`)
- Modify: `resources/js/lib/app-navigation.ts` (menu Notifikasi + badge)
- Modify: `resources/js/components/app-sidebar.tsx` (baca `unreadNotificationsCount`, kirim ke nav)
- Modify: `resources/js/components/nav-main.tsx` (render badge)
- Modify: `resources/js/components/mobile/mobile-account-sheet.tsx` (tautan notifikasi mobile)
- Generate Wayfinder: `PATH="/tmp/opencode/bin:$PATH" php artisan wayfinder:generate --with-form`

**Interfaces:**

- Tipe `DashboardProps` sesuai props spec; `NotificationSummary`, `NotificationPage` (`Paginated<NotificationSummary>`).
- `dashboard.tsx` mempertahankan selector existing dan menambahkan selector baru sesuai spec; memakai `OrderSummaryCard`/`NotificationList`/`StatCard`.
- `notifications/index.tsx` memakai `NotificationList`; tombol mark read/mark all read disabled saat processing dan menampilkan `Spinner`; empty state `notifications-empty`; error validasi ditampilkan.
- `ErrorBoundary` menerima `resetKey?: string`, reset state saat `resetKey` berubah; `AppSidebarLayout` memakai `usePage().url` sebagai `resetKey` dan membungkus `{children}`.
- Navigasi sidebar memakai `notifications.index` dengan `testId: 'nav-notifications'`; mobile sheet memakai `testId: 'mobile-account-notifications'`; badge hanya tampil bila unread > 0.
- Semua komponen <=400 baris, fungsi <=100 baris, complexity <=10, max-depth <=3, max-params <=3; tanpa `any`/assertion/non-null.

- [x] **Step 1:** Generate route helpers setelah route backend ada; verifikasi import `@/routes/notifications` dan `NotificationController`.
- [x] **Step 2:** Implementasi tipe, komponen kecil, halaman dashboard/notifikasi, error boundary, navigasi.
- [x] **Step 3:** Jalankan `bun run types:check` dan `bun run check`; perbaiki semua error tanpa suppression.
- [x] **Step 4:** Jalankan `PATH="/tmp/opencode/bin:$PATH" bun run build`.

### Task 7: Verifikasi E2E dan regresi browser

**Files:** tidak ada file baru (kecuali perbaikan bug dari kegagalan).

- [x] **Step 1:** Siapkan database dev worktree: migrate, seed `CategorySeeder`, seed admin dengan env `ADMIN_EMAIL=admin@sitani.test ADMIN_PASSWORD=password`, `storage:link`.
- [x] **Step 2:** Jalankan server di port 8001 dengan database dev; jalankan `BASE_URL=http://127.0.0.1:8001 bash tests/E2E/ms-09-release-readiness.sh` sampai lulus; perbaiki UI/selector/test harness hingga hijau tanpa melemahkan assertion.
- [x] **Step 3:** Jalankan E2E terdampak untuk regresi: `ms-06-order-management.sh`, `ms-08-administration-reports.sh`, `ms-10-mobile-first.sh`; pastikan lulus.
- [x] **Step 4:** Periksa `agent-browser errors` kosong dan log server tanpa error; catat kegagalan environment bila ada.

### Task 8: Hardening, performa, dokumentasi, quality gates, commit, PR

**Files:**

- Create: `docs/operations/backup-recovery.md`
- Create: `docs/acceptance-matrix-ms-09.md`
- Modify: `docs/product-decisions.md` (keputusan notifikasi in-app dan catatan MS-09)
- Modify: `docs/milestones.md` (centang checklist MS-09)
- Modify: `docs/superpowers/specs/2026-12-21-ms-09-release-hardening.md` (status selesai + verifikasi)
- Modify: `docs/superpowers/plans/2026-12-21-ms-09-release-hardening.md` (centang task setelah lulus)

- [x] **Step 1:** Jalankan audit hardening: verifikasi rate limit write notifikasi, field asing/query asing 422, policy ownership, upload validation, tidak ada secret di client; tambah test yang kurang bila ditemukan.
- [x] **Step 2:** Ukur performa halaman katalog dan dashboard dengan Lighthouse (`p75 LCP/INP/CLS`) dan catat ukuran bundle build; tulis hasil/ketidakmampuan ukur di dokumen verifikasi.
- [x] **Step 3:** Tulis `docs/operations/backup-recovery.md` dan `docs/acceptance-matrix-ms-09.md`, perbarui dokumen keputusan/milestone/spec/plan.
- [x] **Step 4:** Jalankan `security-audit` mode diff review; perbaiki temuan valid dan catat WARNING/temuan tersisa.
- [x] **Step 5:** Jalankan quality gates akhir: `bun run check`, `bun run types:check`, `PATH="/tmp/opencode/bin:$PATH" bun run build`, `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact`, `composer ci:check` sesuai ketersediaan; catat command + exit code.
- [x] **Step 6:** Review diff akhir, commit perubahan atomic, push branch `feat/ms-09-notifications-dashboard-hardening`, buka PR dengan base `dev-zapp`, cantumkan bukti perintah/exit code dan catatan lingkungan.

### Self-Review Plan

- Cakupan spec: dashboard Buyer/Seller, notifikasi database + endpoint + UI, error/loading/empty, a11y/responsif, hardening, index, backup/recovery, acceptance matrix, release readiness, 4 jenis test semuanya memiliki task.
- Tipe konsisten: `NewOrderNotification`, `OrderStatusChangedNotification`, `NotificationResource`, props dashboard, route names, selector `data-test` sesuai spec.
- Review Focus terpetakan ke test: IDOR notifikasi 404, idempotency no duplicate, invalid transition no notification, payload/URL allowlist, dashboard scope/limit, strict mode, rate limit/422, mobile/a11y.
- Tidak ada dependency baru; tidak mengubah `components/ui/*`; test PHP lewat container karena host tanpa PHP.
