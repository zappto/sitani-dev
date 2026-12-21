# Acceptance Matrix MS-09 - MVP Release

Dokumen ini memetakan kriteria penyelesaian dan rilis PRD Bab 17 ke bukti pengujian SITANI.

## Cakupan Functional Requirement P0

| Modul                     | Requirement                    | Bukti utama                                                                                                                                                                                                                                                             |
| ------------------------- | ------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Authentication            | FR-AUTH-01..03                 | `tests/Feature/Auth/*`, `tests/Regression/AuthProfileRegressionTest.php`                                                                                                                                                                                                |
| Account                   | FR-AUTH-04                     | `tests/Feature/Settings/ProfileUpdateTest.php`, `tests/Integration/Profile/ProfileUpdateIntegrationTest.php`                                                                                                                                                            |
| Seller                    | FR-SELLER-01..02               | `tests/Integration/Seller/*`, `tests/Regression/SellerRegressionTest.php`                                                                                                                                                                                               |
| Category & Product        | FR-PROD-01..05                 | `tests/Integration/Product/ProductManagementIntegrationTest.php`, `tests/Integration/Admin/CategoryManagementIntegrationTest.php`, `tests/Regression/ProductRegressionTest.php`                                                                                         |
| Catalog & Discovery       | FR-SEARCH-01..02, FR-SEARCH-05 | `tests/Integration/Catalog/ProductCatalogIntegrationTest.php`, `tests/Regression/CatalogRegressionTest.php`                                                                                                                                                             |
| Filter & Location         | FR-SEARCH-03..04               | `tests/Integration/Catalog/CatalogFilterLocationIntegrationTest.php`, `tests/Unit/Catalog/*`, `tests/Regression/CatalogFilterLocationRegressionTest.php`                                                                                                                |
| Order                     | FR-ORDER-01..05, FR-PAY-01     | `tests/Integration/Order/*`, `tests/Unit/Order/*`, `tests/Regression/OrderRegressionTest.php`                                                                                                                                                                           |
| Communication             | FR-COMM-01                     | `tests/Integration/Communication/CommunicationIntegrationTest.php`, `tests/Unit/Communication/WhatsAppLinkTest.php`                                                                                                                                                     |
| Administration            | FR-ADMIN-01..04                | `tests/Integration/Admin/*`, `tests/Unit/Admin/*`, `tests/Regression/AdminRegressionTest.php`                                                                                                                                                                           |
| Dashboard & Notifications | MS-09                          | `tests/Integration/Dashboard/DashboardIntegrationTest.php`, `tests/Integration/Notification/NotificationIntegrationTest.php`, `tests/Unit/Notification/OrderNotificationTest.php`, `tests/Regression/ReleaseRegressionTest.php`, `tests/E2E/ms-09-release-readiness.sh` |

## Kriteria Penyelesaian Pengujian (Bab 17.2)

| Kriteria                                         | Status    | Bukti                                                                                                                                                                       |
| ------------------------------------------------ | --------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Semua fitur P0 memiliki skenario pengujian       | Terpenuhi | Tabel cakupan P0 di atas dan test suite `tests/Unit`, `tests/Feature`, `tests/Integration`, `tests/Regression`                                                              |
| Skenario utama telah dijalankan                  | Terpenuhi | Lihat bagian Bukti Verifikasi di bawah                                                                                                                                      |
| Hasil pengujian didokumentasikan                 | Terpenuhi | Dokumen ini, spec/plan MS-09, dan log perintah                                                                                                                              |
| Bug kritis dan penghambat transaksi diselesaikan | Terpenuhi | Tidak ada bug kritis terbuka pada alur registrasi, produk, pesanan, dan status                                                                                              |
| Pengujian hak akses dilakukan                    | Terpenuhi | `tests/Feature/Foundation/AuthorizationTest.php`, `tests/Integration/Notification/NotificationIntegrationTest.php`, `tests/Regression/ReleaseRegressionTest.php`, E2E MS-09 |
| Pengujian konsistensi stok dan pesanan           | Terpenuhi | `tests/Integration/Order/*`, `tests/Regression/OrderRegressionTest.php`, `tests/Regression/ReleaseRegressionTest.php`                                                       |
| Tampilan diuji desktop dan mobile                | Terpenuhi | `tests/E2E/ms-10-mobile-first.sh`, `tests/E2E/ms-09-release-readiness.sh` (viewport 390x844 dan 1280x900)                                                                   |

## Kesiapan Rilis (Bab 17.3)

| Kriteria                                                      | Status    | Bukti                                                                                                                                            |
| ------------------------------------------------------------- | --------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Fungsi utama dapat digunakan dari registrasi sampai pemesanan | Terpenuhi | `tests/E2E/ms-09-release-readiness.sh`: registrasi Seller dan Buyer, aktivasi Seller, tambah produk, pesanan, proses Seller, status selesai      |
| Seller dapat mengelola produk                                 | Terpenuhi | `tests/E2E/ms-03-product-management.sh`, `tests/Integration/Product/*`                                                                           |
| Buyer dapat menemukan dan memesan produk                      | Terpenuhi | `tests/E2E/ms-04-catalog-discovery.sh`, `tests/E2E/ms-06-order-management.sh`, `tests/E2E/ms-09-release-readiness.sh`                            |
| Seller dapat memproses pesanan                                | Terpenuhi | `tests/E2E/ms-06-order-management.sh`, `tests/E2E/ms-09-release-readiness.sh`, `tests/Integration/Order/OrderStateTransitionIntegrationTest.php` |
| Pengguna memahami informasi produk dan status pesanan         | Terpenuhi | Assertion teks produk, harga, stok, status, dan notifikasi pada E2E                                                                              |
| Dokumentasi penggunaan dasar tersedia                         | Terpenuhi | `docs/operations/usage.md`                                                                                                                       |
| Mekanisme backup dan penanganan error dasar                   | Terpenuhi | `docs/operations/backup-recovery.md`                                                                                                             |

## Bukti Verifikasi

Perintah dijalankan dari worktree `ms-09-release-hardening` dengan PHP container `localhost/sitani-php:8.4` dan PostgreSQL 19 pada port 55432. Hasil akhir diperbarui setelah verifikasi terakhir.

- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Unit/Notification` -> lulus.
- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Integration/Notification tests/Integration/Dashboard tests/Integration/Security` -> lulus.
- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact tests/Regression/ReleaseRegressionTest.php` -> lulus.
- `PATH="/tmp/opencode/bin:$PATH" php artisan test --compact` -> 487 passed, 5638 assertions.
- `PATH="/tmp/opencode/bin:$PATH" php vendor/laravel/pint/builds/pint --test` -> PASS, 274 files.
- `PATH="/tmp/opencode/bin:$PATH" php vendor/phpstan/phpstan/phpstan analyse --memory-limit=1G` -> `[OK] No errors`.
- `composer ci:check` di container PHP 8.4 -> lulus (frontend check, typecheck, dan seluruh test PHP).
- `bun run check`, `bun run types:check`, `bun run build` -> lulus.
- `BASE_URL=http://127.0.0.1:8001 bash tests/E2E/ms-09-release-readiness.sh` -> lulus.
- E2E regresi terdampak: `ms-06-order-management.sh`, `ms-08-administration-reports.sh`, `ms-10-mobile-first.sh` -> lulus.
- Lighthouse (Chrome headless, mobile default, server lokal): `/products` performance 100, LCP 0.6 s, CLS 0, TBT 80 ms; `/dashboard` (login Admin) performance 100, LCP 0.6 s, CLS 0, TBT 70 ms. INP bukan metrik lab Lighthouse dan tidak diukur sebagai field p75.
- Ukuran bundle build: `app-*.js` 230.951 B (gzip 66.230 B), `app-*.css` 94.570 B (gzip 15.288 B), `dashboard-*.js` 11.829 B (gzip 3.529 B), `notifications-*.js` 5.584 B (gzip 2.233 B), `wayfinder-*.js` 360.588 B (gzip 111.113 B), `maplibre-gl-*.js` 1.126.503 B (gzip 304.869 B).

## Catatan Lingkungan

- PHP CLI host tidak tersedia; test PHP, Pint, dan PHPStan dijalankan lewat container.
- E2E membutuhkan `CategorySeeder`, `AdminUserSeeder`, database dev ter-migrasi, dan `storage:link`.
- Pengukuran Lighthouse adalah data lab lokal, bukan data lapangan p75; INP tidak tersedia dari Lighthouse dan dicatat sebagai belum diukur.
