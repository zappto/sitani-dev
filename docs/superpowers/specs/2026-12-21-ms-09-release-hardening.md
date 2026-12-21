# Spec MS-09 — Notifications, Dashboard, Hardening & MVP Release

Status: Selesai diimplementasikan
Milestone: MS-09 (Notifications, Dashboard, Hardening & MVP Release, P1/P0)
Referensi PRD: MVP acceptance Bab 9.3, completion/release criteria Bab 17, NFR-SEC-01..07, NFR-PERF-01..04, NFR-REL-01..05, NFR-UX-01..05, NFR-MNT-01..04
Referensi aturan: `AGENTS.md`, `docs/rules/laravel-rules.md`, `docs/rules/typescript-rules.md`, `docs/rules/react-rules.md`, `docs/design-tokens.md`
Prasyarat: MS-00..MS-08

## Tujuan

Menutup milestone terakhir MVP SITANI: dashboard Buyer/Seller yang informatif, notifikasi aktivitas in-app, state loading/empty/error yang konsisten, hardening keamanan dan performa, dokumentasi backup/recovery, acceptance matrix Bab 17, serta alur release readiness dari registrasi sampai pesanan selesai.

Definisi selesai:

1. Dashboard `/dashboard` menampilkan ringkasan Buyer (total, aktif, selesai, pesanan terbaru) dan ringkasan Seller untuk akun Seller aktif (produk aktif, produk stok habis, pesanan menunggu, total pesanan, pesanan masuk terbaru), plus notifikasi terbaru. Semua data berasal dari props Inertia dan query agregat/terbatas.
2. Notifikasi aktivitas in-app tersedia: Seller menerima notifikasi saat ada pesanan baru; pihak lawan menerima notifikasi saat status pesanan berubah. Notifikasi dapat dilihat, ditandai dibaca, dan ditandai semua dibaca; pengguna lain tidak dapat membaca atau mengubah notifikasi milik orang lain.
3. Semua halaman data memiliki empty state, aksi yang sedang diproses menampilkan indikator loading/disabled, dan error boundary area utama memiliki retry.
4. Tampilan baru responsif 390px, target sentuh minimal 44px, label/alt/fokus/heading semantic, dan toast feedback untuk aksi penting.
5. Hardening keamanan: rate limit write notifikasi, validasi field asing, otorisasi kepemilikan, tidak ada secret di client, upload dan policy existing tetap ketat.
6. Performa: index pendukung untuk query dashboard/notifikasi, pagination server, eager loading terbatas; hasil ukur LCP/INP/CLS dan bundle size terdokumentasi.
7. Dokumentasi backup/recovery dan penanganan error dasar tersedia di `docs/operations/backup-recovery.md`.
8. Acceptance matrix Bab 17.2/17.3 tersedia dan seluruh test Unit, Regression, Integration, E2E lulus tanpa suppression.

## Ruang Lingkup

### Termasuk

- Dashboard Buyer & Seller (`/dashboard`) dengan ringkasan dan daftar terbaru.
- Notifikasi database/in-app: tabel `notifications`, dua kelas notifikasi, resource, halaman `/notifications`, aksi baca, shared unread count, navigasi sidebar/mobile.
- Error boundary area utama dengan retry; audit/pelengkapan empty state dan loading state halaman data.
- Security hardening dan test rate limit/otorisasi notifikasi.
- Migration index performa MS-09.
- Dokumentasi backup/recovery, acceptance matrix, dan release readiness.
- Test Unit, Regression, Integration, E2E.

### Tidak Termasuk

- Email notification, push notification, WhatsApp notification, atau broadcast realtime.
- Payment gateway, top-up, escrow, promosi, analitik lanjutan, rekomendasi AI, integrasi kurir (Future).
- Perubahan alur produk, katalog, pencarian lokasi, pesanan, komunikasi WhatsApp, admin, atau laporan existing selain integrasi notifikasi dan dashboard.
- Perubahan `resources/js/components/ui/*`, migration yang sudah dirilis, atau dependency baru.
- Hard delete data atau perubahan skema di luar tabel `notifications` dan index tambahan.

## Keputusan Desain (MVP MS-09)

| Keputusan              | Nilai                                                                                                                                                                                                | Alasan                                                                                                       |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| Kanal notifikasi       | Database/in-app memakai channel `database` Laravel. Tidak ada email/push/WhatsApp/realtime.                                                                                                          | Paling ringan, memakai `Notifiable` yang sudah ada, tanpa dependency dan tanpa layanan eksternal.            |
| Event notifikasi       | (1) Pesanan baru untuk Seller; (2) perubahan status pesanan untuk pihak lawan (Seller mengubah status -> Buyer; Buyer membatalkan -> Seller).                                                        | Memenuhi milestone "pesanan baru dan perubahan status"; aktor tidak diberi notifikasi untuk aksinya sendiri. |
| Isi notifikasi         | Data allowlist: `kind`, `order_id`, `order_number`, `product_name` (pesanan baru), `status` + `status_label` (perubahan status), `url` internal. Tanpa email, telepon, alamat, atau nama pihak lain. | Meminimalkan PII (NFR-SEC-06) dan tidak membocorkan internal model.                                          |
| URL notifikasi         | Relatif: `/seller/orders/{order_id}` untuk Seller, `/orders/{order_id}` untuk Buyer. Resource memvalidasi hanya path internal yang dikenal; selain itu `null`.                                       | Mencegah open redirect/URL eksternal dari data tersimpan.                                                    |
| Halaman notifikasi     | `GET /notifications` paginated 15, terbaru dulu; `PATCH /notifications/{notification}/read`; `POST /notifications/read-all`.                                                                         | Cukup untuk membaca dan membersihkan notifikasi tanpa kompleksitas inbox.                                    |
| Kepemilikan notifikasi | Semua query notifikasi dibatasi ke `notifiable` pengguna login. ID tidak valid atau milik pengguna lain -> 404.                                                                                      | Default deny dan mencegah IDOR.                                                                              |
| Unread count           | Shared prop `unreadNotificationsCount` untuk pengguna login; `0` untuk Guest.                                                                                                                        | Satu angka ringan dengan index komposit; dipakai badge navigasi dan dashboard.                               |
| Dashboard Buyer        | `summary.buyer`: total pesanan, pesanan aktif (pending, accepted, processing, ready_for_pickup), pesanan selesai; `buyer_recent_orders` maksimal 5.                                                  | Ringkasan langsung dari props Inertia, query agregat dan terbatas.                                           |
| Dashboard Seller       | `summary.seller` hanya bila Seller aktif: produk aktif, produk aktif stok 0, pesanan pending, total pesanan; `seller_recent_orders` maksimal 5. Null bila bukan Seller aktif.                        | Tidak membocorkan data Seller yang ditangguhkan dan menghindari query tambahan untuk Buyer biasa.            |
| Notifikasi dashboard   | `recent_notifications` maksimal 3; jumlah unread memakai shared prop.                                                                                                                                | Ringan dan konsisten dengan halaman notifikasi.                                                              |
| Error boundary         | `ErrorBoundary` global tetap ada; `AppSidebarLayout` membungkus konten area utama dengan `ErrorBoundary` yang reset saat URL berubah dan menyediakan tombol "Coba lagi".                             | Error halaman tidak menghilangkan navigasi; retry tidak perlu reload penuh.                                  |
| Loading state          | Navigasi memakai Inertia progress; form/aksi memakai `Spinner` + tombol disabled selama processing; halaman data tidak fetch di `useEffect`.                                                         | Menghindari state loading buatan dan query ganda.                                                            |
| Empty state            | Dashboard, notifikasi, dan halaman data existing menampilkan pesan kosong yang jelas dan tautan aksi bila relevan.                                                                                   | Memenuhi NFR-UX-03/05.                                                                                       |
| Hardening              | Semua write notifikasi memakai `throttle:global`, `FormRequest` menolak field asing, resource hanya mengekspos field allowlist; limiter login/reset/upload/write existing dipertahankan dan diuji.   | Melengkapi NFR-SEC dan memastikan tidak ada regresi keamanan.                                                |
| Index MS-09            | `orders (seller_id, created_at)`, `seller_profiles (status)`, `users (status)`, `notifications (notifiable_type, notifiable_id, read_at)` dan `(notifiable_type, notifiable_id, created_at)`.        | Mendukung dashboard Seller, hitungan Seller aktif, unread count, dan urutan notifikasi.                      |
| Backup/recovery        | Dokumentasi prosedur PostgreSQL `pg_dump`/`pg_restore`, arsip storage, validasi `/up`, dan langkah pemulihan.                                                                                        | Memenuhi NFR-REL-03/04 tanpa menambah dependency.                                                            |

## Data dan Kontrak

### Tabel `notifications`

| Field                      | Tipe               | Aturan                                                     |
| -------------------------- | ------------------ | ---------------------------------------------------------- |
| `id`                       | uuid primary       | Dibuat Laravel NotificationSender                          |
| `type`                     | string             | Kelas notifikasi                                           |
| `notifiable_type`          | string             | Morph type (`App\Models\User`)                             |
| `notifiable_id`            | uuid               | Penerima; index komposit dengan `read_at` dan `created_at` |
| `data`                     | json               | Payload allowlist dari kelas notifikasi                    |
| `read_at`                  | timestamp nullable | Diisi saat ditandai dibaca                                 |
| `created_at`, `updated_at` | timestamp          | Standar Eloquent                                           |

### Kelas Notifikasi

- `App\Notifications\OrderNotification` (abstract): `via()` mengembalikan `['database']`, `toDatabase()` merakit `kind`, `order_id`, `order_number`, dan payload subclass.
- `App\Notifications\NewOrderNotification`:
    - Constructor: `(string $orderId, string $orderNumber, string $productName, int $totalAmount)`.
    - `via(object $notifiable): array` -> `['database']`.
    - `toDatabase(object $notifiable): array` -> `['kind' => 'new_order', 'order_id' => ..., 'order_number' => ..., 'product_name' => ..., 'total_amount' => ..., 'url' => '/seller/orders/'.$orderId]`.
- `App\Notifications\OrderStatusChangedNotification`:
    - Factory `forBuyer(string $orderId, string $orderNumber, OrderStatus $status): self` -> URL `/orders/{$orderId}`.
    - Factory `forSeller(string $orderId, string $orderNumber, OrderStatus $status): self` -> URL `/seller/orders/{$orderId}`.
    - `via(object $notifiable): array` -> `['database']`.
    - `toDatabase(object $notifiable): array` -> `['kind' => 'order_status_changed', 'order_id' => ..., 'order_number' => ..., 'status' => $status->value, 'status_label' => $status->label(), 'url' => ...]`.

### Resource Notifikasi

`App\Http\Resources\NotificationResource` menerima `Illuminate\Notifications\DatabaseNotification` dan menghasilkan:

- `id: string`
- `kind: 'new_order' | 'order_status_changed' | 'unknown'`
- `title: string` (`Pesanan Baru`, `Status Pesanan Diperbarui`, atau `Notifikasi`)
- `message: string` (pesan Indonesia yang dibentuk dari data tervalidasi; fallback `Anda memiliki pembaruan aktivitas.`)
- `url: string | null` (hanya `/orders/{uuid}` atau `/seller/orders/{uuid}`; selain itu `null`)
- `read_at: string | null` (ISO 8601)
- `created_at: string | null` (ISO 8601)

- `App\Support\NotificationContent` memvalidasi data notifikasi dan membentuk `kind`, `title`, `message`, `url`; resource tidak pernah mengekspos kelas notifikasi mentah, data mentah, atau field pengguna lain.

### Hasil Verifikasi (21 Desember 2026)

- Unit: `tests/Unit/Notification/OrderNotificationTest.php` -> 4 test lulus.
- Integration: `tests/Integration/Notification/NotificationIntegrationTest.php`, `tests/Integration/Dashboard/DashboardIntegrationTest.php`, `tests/Integration/Security/HardeningIntegrationTest.php` -> lulus.
- Regression: `tests/Regression/ReleaseRegressionTest.php` -> lulus.
- Suite PHP penuh: `487 passed (5638 assertions)` melalui `composer ci:check` dan `php artisan test --compact`; Pint `274 files PASS`; PHPStan `[OK] No errors`.
- Frontend: `bun run check` (format, ESLint, knip, jscpd 0 clone baru), `bun run types:check`, `bun run build` -> lulus.
- E2E: `tests/E2E/ms-09-release-readiness.sh` lulus; regresi `ms-06-order-management.sh`, `ms-08-administration-reports.sh`, `ms-10-mobile-first.sh` lulus.
- Lighthouse lab lokal: `/products` performance 100, LCP 0.6 s, CLS 0, TBT 80 ms; `/dashboard` performance 100, LCP 0.6 s, CLS 0, TBT 70 ms. INP tidak tersedia dari Lighthouse dan tidak diklaim sebagai field p75.
- Bundle build: `app-*.js` 230.951 B (gzip 66.230 B), `app-*.css` 94.570 B (gzip 15.288 B), `dashboard-*.js` 11.829 B (gzip 3.529 B), `notifications-*.js` 5.584 B (gzip 2.233 B), `wayfinder-*.js` 360.588 B (gzip 111.113 B), `maplibre-gl-*.js` 1.126.503 B (gzip 304.869 B).
- Security diff review (`security-audit` mode diff review, base `dev-zapp`): gate exit 0, 0 findings.
- Catatan lingkungan: PHP CLI host tidak tersedia; test PHP/Pint/PHPStan dan server E2E memakai container PHP 8.4 + PostgreSQL 19 port 55432. `composer ci:check` dijalankan di container dan lulus.

### Route

| Method | Path                                 | Name                     | Middleware                            | Handler                              |
| ------ | ------------------------------------ | ------------------------ | ------------------------------------- | ------------------------------------ |
| GET    | `/dashboard`                         | `dashboard`              | `auth`, `verified`                    | `DashboardController@index`          |
| GET    | `/notifications`                     | `notifications.index`    | `auth`, `verified`                    | `NotificationController@index`       |
| PATCH  | `/notifications/{notification}/read` | `notifications.read`     | `auth`, `verified`, `throttle:global` | `NotificationController@markRead`    |
| POST   | `/notifications/read-all`            | `notifications.read-all` | `auth`, `verified`, `throttle:global` | `NotificationController@markAllRead` |

`GET /notifications` query hanya `page` (integer 1..1000); query asing ditolak 422 melalui `NotificationListRequest` + `RejectsUnknownQueryFields`.

Write request memakai `MarkNotificationReadRequest` (authorize auth, rules kosong) untuk kedua endpoint tulis sehingga field asing ditolak 422 oleh `failOnUnknownFields`. `NotificationListRequest` memakai `RejectsUnknownQueryFields` dan hanya menerima `page`.

### Props Inertia

- Shared (semua halaman): `unreadNotificationsCount: int` (`0` untuk Guest).
- `dashboard`:
    - `summary: { buyer: { total_orders, active_orders, completed_orders }, seller: { active_products, out_of_stock_products, pending_orders, total_orders } | null }`
    - `buyer_recent_orders: OrderSummary[]` (maks 5, terbaru dulu)
    - `seller_recent_orders: OrderSummary[]` (maks 5, kosong bila bukan Seller aktif)
    - `recent_notifications: NotificationSummary[]` (maks 3, terbaru dulu)
- `notifications/index`:
    - `notifications: paginator 15<NotificationSummary>`
    - `unread_count: int`

### Integrasi Action

- `CreateOrder::handle`: setelah order, item, dan history baru tersimpan di transaksi, kirim `NewOrderNotification` ke Seller bila Seller bukan Buyer. Pengulangan idempotency key tidak mengirim notifikasi kedua.
- `TransitionOrderStatus::handle`: setelah status, history, dan pengembalian stok tersimpan, kirim `OrderStatusChangedNotification` ke pihak lawan: Seller yang mengubah status -> Buyer (`forBuyer`); Buyer yang membatalkan -> Seller (`forSeller`). Transisi tidak valid tidak mengirim notifikasi.

### Halaman dan Elemen Uji

- `dashboard`:
    - existing: `dashboard-welcome`, `dashboard-orders-link`, `dashboard-seller-orders-link`, `dashboard-seller-link` (tetap dipertahankan).
    - buyer: `dashboard-buyer-total-orders`, `dashboard-buyer-active-orders`, `dashboard-buyer-completed-orders`, `dashboard-buyer-order`, `dashboard-buyer-orders-empty`.
    - seller: `dashboard-seller-active-products`, `dashboard-seller-out-of-stock-products`, `dashboard-seller-pending-orders`, `dashboard-seller-total-orders`, `dashboard-seller-order`, `dashboard-seller-orders-empty`, `dashboard-seller-products-link`.
    - notifikasi: `dashboard-notifications-link`, `dashboard-unread-count`, `dashboard-notification-item`, `dashboard-notifications-empty`.
- `notifications/index`: `notifications-page`, `notifications-unread-count`, `notifications-mark-all-read-button`, `notification-item`, `notification-title`, `notification-message`, `notification-link`, `notification-read-button`, `notifications-empty`.
- Navigasi: `nav-notifications` di sidebar, `mobile-account-notifications` di sheet akun mobile.
- Semua halaman baru memakai `Heading`/heading semantic, `Button`, `Badge`, `Spinner`, token warna existing; target sentuh utama >=44px; tanpa overflow horizontal 390px; label/alt/fokus/heading jelas.

## Keamanan dan Privasi

- Notifikasi hanya dapat dibaca/diubah pemiliknya; query selalu `$request->user()->notifications()` dan ID divalidasi UUID; milik pengguna lain -> 404.
- `markAllRead` hanya memperbarui notifikasi milik pengguna login.
- Payload notifikasi tidak memuat email, telepon, alamat, token, password, atau data sensitif lain.
- `NotificationResource` memvalidasi tipe data tersimpan dan membatasi URL ke path internal yang dikenal.
- Semua write notifikasi memakai `throttle:global`; field asing 422; list query asing 422.
- Hardening existing dipertahankan: rate limit login/reset/register/profile/lokasi/seller/product/order/admin, validasi upload gambar (JPG/PNG/WebP, maks 2 MB, dimensi maks 4096px, nama server, disk public), policy ownership, CSRF, `failOnUnknownFields`, tanpa secret di client.
- Tidak ada perubahan `resources/js/components/ui/*`.

## Performa dan Dokumentasi

- Query dashboard memakai agregasi database (`COUNT`, `SUM(CASE ...)`) dan `LIMIT` untuk daftar terbaru; tidak memuat seluruh tabel.
- Recent orders memuat relasi terbatas (`items`, `buyer` atau `seller.sellerProfile`) dengan kolom yang dipakai.
- Notifikasi dipaginasi 15 dan diurutkan terbaru; unread count memakai index komposit.
- Ukur performa halaman katalog dan dashboard dengan Lighthouse (p75 LCP/INP/CLS) serta catat ukuran bundle build di dokumen verifikasi; jika lingkungan tidak memungkinkan, catat sebagai unverified dengan alasan.
- `docs/operations/backup-recovery.md`: backup/restore PostgreSQL, storage, validasi `/up`, penanganan error dasar.
- `docs/acceptance-matrix-ms-09.md`: matriks acceptance Bab 17.2/17.3 dan bukti test/command.

## Seam Pengujian

| Seam                                         | Jenis                                        | Yang ditangkap                                                                                                                                                          | Yang tidak ditangkap                                  |
| -------------------------------------------- | -------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------- |
| Kelas notifikasi + `NotificationResource`    | Unit (Pest)                                  | Payload allowlist, URL, label status, mapping title/message, fallback data/URL tidak valid                                                                              | Database, route, rendering                            |
| Notifikasi order + endpoint baca + dashboard | Integration (Pest, PostgreSQL `sitani_test`) | Notifikasi pesanan baru/perubahan status, idempotency, kepemilikan 404, read/read-all, shared unread count, ringkasan Buyer/Seller, batas 5/3, validasi 422, rate limit | Interaksi browser                                     |
| Perilaku MS-01..MS-08 terdampak              | Regression (Pest)                            | Katalog/pencarian/detail, stok/order/snapshot, transisi status, WhatsApp, admin dashboard, auth tetap; notifikasi tidak mengubah state                                  | UI nyata                                              |
| Release readiness di browser                 | E2E (bash + agent-browser)                   | Registrasi -> Seller -> produk -> pesanan -> notifikasi -> status selesai -> dashboard Buyer/Seller -> mobile 390px -> a11y dasar -> toast -> no page error             | Semua kombinasi input invalid dan screen reader nyata |

Perintah verifikasi:

- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Unit/Notification`
- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Notification tests/Integration/Dashboard`
- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Regression/ReleaseRegressionTest.php`
- `BASE_URL=http://127.0.0.1:8001 bash tests/E2E/ms-09-release-readiness.sh`
- `bun run check`, `bun run types:check`, `PATH="/tmp/opencode/bin:$PATH" bun run build`, `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact`

## Kriteria Penerimaan

1. Dashboard hanya dapat diakses pengguna aktif terverifikasi; Guest redirect login. Ringkasan Buyer hanya menghitung pesanan Buyer sendiri; ringkasan Seller hanya untuk Seller aktif dan menghitung produk/pesanan miliknya; daftar terbaru dibatasi 5 dan notifikasi terbaru 3.
2. Membuat pesanan baru membuat satu notifikasi database untuk Seller berisi nomor pesanan, nama produk, total, dan URL `/seller/orders/{id}`; idempotency key berulang tidak menambah notifikasi; Buyer tidak menerima notifikasi pesanan baru.
3. Perubahan status oleh Seller membuat notifikasi untuk Buyer dengan status dan URL `/orders/{id}`; pembatalan oleh Buyer membuat notifikasi untuk Seller dengan URL `/seller/orders/{id}`; transisi tidak valid tidak membuat notifikasi.
4. `GET /notifications` hanya menampilkan notifikasi milik pengguna login, paginated 15, tanpa field mentah/sensitif; `PATCH /notifications/{id}/read` hanya untuk pemilik; `POST /notifications/read-all` menandai semua milik pengguna; pengguna lain mendapat 404; field/query asing 422; write dibatasi rate limit.
5. Shared prop `unreadNotificationsCount` benar untuk pengguna login dan 0 untuk Guest.
6. `ErrorBoundary` area utama dapat di-retry dan reset saat URL berubah; halaman data memiliki empty state; form/aksi menampilkan loading state; toast feedback tampil.
7. Index MS-09 terpasang; query dashboard memakai agregasi/limit; tidak ada lazy loading di test strict mode.
8. `docs/operations/backup-recovery.md` dan `docs/acceptance-matrix-ms-09.md` tersedia dan akurat.
9. Test Unit, Regression, Integration, E2E lulus tanpa suppression; quality gate lulus; security diff review tidak menemukan temuan valid yang belum diperbaiki.

## Asumsi dan Risiko

- Kanal notifikasi dipilih in-app database karena milestone menyebut desain setelah keputusan kanal; keputusan ini dicatat di `docs/product-decisions.md` dan dapat diganti ke email/push di fase berikutnya tanpa mengubah kontrak resource.
- Pengukuran Lighthouse membutuhkan server lokal dan Chrome; jika lingkungan tidak mendukung, hasil dicatat sebagai unverified.
- E2E membutuhkan database dev ter-migrate, `CategorySeeder`, `AdminUserSeeder`, dan `storage:link`.
- Test PHP lokal memakai container PHP 8.4 + PostgreSQL 19 karena PHP CLI host tidak tersedia.
