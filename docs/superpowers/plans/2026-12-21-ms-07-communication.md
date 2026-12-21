# MS-07 Communication Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development atau superpowers:executing-plans untuk mengerjakan rencana ini task-by-task. Langkah memakai checklist (`- [x]`) dan setiap task dimulai dari failing test (TDD).

**Goal:** Menyelesaikan MS-07 Communication (FR-COMM-01, OQ-05) dengan WhatsApp deep link yang tervalidasi dan tersanitasi di server pada detail produk dan profil Seller publik, tanpa mengekspos kontak Buyer, beserta test Unit, Regression, Integration, dan E2E.

**Architecture:** Helper murni `App\Support\WhatsAppLink` membentuk URL dari kontak Seller; `ProductDetailResource` dan `SellerProfileResource` mengekspos `whatsapp_url`; React hanya merender tautan atau CTA login tanpa membangun URL sendiri. Tidak ada tabel atau endpoint percakapan baru.

**Tech Stack:** Laravel 13.47, PHP 8.3/8.4, Inertia v3, React 19.3, TypeScript strict, PostgreSQL 19, Pest 5, Pint, Larastan, ESLint, Vite+, agent-browser.

**Spec:** `docs/superpowers/specs/2026-12-21-ms-07-communication.md`

## Global Constraints

- `declare(strict_types=1);` di semua file PHP baru.
- Jangan mengubah `resources/js/components/ui/*`, generated Wayfinder, migration yang sudah dirilis, atau `.env`.
- Tanpa `any`, type assertion, non-null assertion, suppression, atau komentar kode.
- Tidak ada dependency baru; gunakan helper PHP murni dan komponen yang ada.
- URL WhatsApp hanya dibuat server dengan host tetap `https://wa.me`; pesan di-encode `rawurlencode`.
- Data yang dipakai pesan hanya nama produk atau teks konstan; dilarang memuat data pengguna yang login.
- Test PHP memakai database terisolasi `sitani_test`; E2E memakai server lokal dan data unik.
- TDD: tulis test gagal, jalankan dan pastikan merah karena fitur belum ada, implementasi minimum, jalankan hijau, lalu regression.

## Review Focus

- Kontak tidak valid/legacy (`abc`, `javascript:...`, mengandung query, 7/16 digit) harus menghasilkan `null`, bukan tautan.
- Pesan dengan `&`, `?`, `#`, kutip, spasi, dan unicode tidak boleh menambah parameter URL.
- Kontak Buyer/email/nama akun pribadi tidak boleh masuk `whatsapp_url` atau props publik.
- Perubahan kontak Seller lewat `PATCH /seller/profile` harus langsung tercermin di respons publik berikutnya.
- Produk nonaktif, Seller suspended, akun suspended tetap 404/terblokir.
- Login state memengaruhi tombol: Guest ke login, pengguna login ke WhatsApp; kontak invalid tidak menampilkan tombol mati.
- Halaman publik 390px tidak overflow; tombol komunikasi minimal 44px.
- Menghapus `resources/js/lib/whatsapp.ts` tidak menyisakan import atau dead code.

---

### Task 1: Unit — helper URL WhatsApp

**Files:**

- Create: `tests/Unit/Communication/WhatsAppLinkTest.php`
- Create: `app/Support/WhatsAppLink.php`

**Interfaces:**

- `WhatsAppLink::build(string $contact, string $message): ?string`
- Input: kontak Seller mentah dan pesan.
- Output: `https://wa.me/{nomor}?text={rawurlencode(pesan)}` atau `null`.

- [x] **Step 1:** Tulis unit test gagal: normalisasi `081234567890`, `+6281234567890`, `+081234567890`, whitespace; tolak string kosong, huruf, `javascript:alert(1)`, spasi di tengah, 7 digit, 16 digit; encoding pesan `Halo & tanya? #1 "uji"` dan unicode; host/skema tetap.
- [x] **Step 2:** Jalankan `podman exec -w /app/.worktrees/ms-07-communication sitani-dev_app_1 sh -lc 'APP_KEY=base64:YWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWE= php artisan test --compact tests/Unit/Communication/WhatsAppLinkTest.php'`; pastikan gagal karena kelas belum ada.
- [x] **Step 3:** Implementasi `app/Support/WhatsAppLink.php` minimum sesuai spec.
- [x] **Step 4:** Jalankan ulang unit test sampai hijau.

### Task 2: Integration — `whatsapp_url` di Resource dan privasi

**Files:**

- Modify: `app/Http/Resources/ProductDetailResource.php`
- Modify: `app/Http/Resources/SellerProfileResource.php`
- Create: `tests/Integration/Communication/CommunicationIntegrationTest.php`

**Interfaces:**

- `product.seller.whatsapp_url`: URL dengan pesan `Halo, saya ingin bertanya tentang {nama produk} di SITANI.` atau `null`.
- `seller.whatsapp_url`: URL dengan pesan `Halo, saya ingin bertanya tentang produk Anda di SITANI.` atau `null`.
- Route yang diuji: `GET /products/{product}`, `GET /sellers/{sellerProfile}`, `PATCH /seller/profile`.

- [x] **Step 1:** Tulis integration test gagal:
    - detail produk dengan kontak valid memuat `whatsapp_url` ter-encode dan nama produk; pesan memuat URL-encoded nama produk;
    - profil Seller publik memuat `whatsapp_url` dengan pesan umum;
    - kontak invalid/asing di database menghasilkan `whatsapp_url: null` di kedua halaman;
    - Buyer login melihat URL yang tidak memuat email/telepon/nama Buyer dan props Seller tidak memuat email/nama akun/`user_id`;
    - Guest menerima props publik tanpa data privat tambahan;
    - Seller memperbarui kontak valid lewat `PATCH /seller/profile`, respons publik memakai nomor baru dan bukan nomor lama;
    - produk nonaktif 404 dan Seller suspended 404.
- [x] **Step 2:** Jalankan `... php artisan test --compact tests/Integration/Communication/CommunicationIntegrationTest.php`; pastikan gagal karena `whatsapp_url` belum ada.
- [x] **Step 3:** Implementasi pemanggilan `WhatsAppLink::build()` di kedua Resource.
- [x] **Step 4:** Jalankan ulang integration test sampai hijau.

### Task 3: Regression — kontrak lama dan alur terdampak

**Files:**

- Create: `tests/Regression/CommunicationRegressionTest.php`

**Interfaces:**

- Memakai route dan prop lama: `products.index`, `products.show`, `sellers.show`, `seller.profile.update`, `products.show` tombol pesan internal.
- Memastikan `ProductSeller` tetap mengirim `contact`, `profile_url`, `location`, dan data produk.

- [x] **Step 1:** Tulis regression test gagal yang mengunci perilaku:
    - katalog/pencarian tetap hanya produk aktif dan tidak berubah setelah Resource komunikasi ditambah;
    - detail produk tetap memuat field lama (`contact`, `profile_url`, `location`, `category`, `is_orderable`, `image_url`) dan `whatsapp_url` valid;
    - profil Seller publik tetap hanya memuat kontak usaha, nama usaha, deskripsi, lokasi, status, produk aktif, ditambah `whatsapp_url`;
    - email, nama akun pribadi, `user_id`, telepon akun User, dan data Buyer tidak ada di props publik;
    - Seller suspended, akun suspended, dan produk nonaktif tetap tertutup;
    - update profil Seller (nama/deskripsi/kontak/lokasi) tetap berhasil dan memengaruhi URL publik.
- [x] **Step 2:** Jalankan `... php artisan test --compact tests/Regression/CommunicationRegressionTest.php`; perbaiki fixture test hingga seluruh regression hijau tanpa melemahkan test lama.

### Task 4: UI — tombol komunikasi di detail produk dan profil Seller

**Files:**

- Modify: `resources/js/types/catalog.ts`
- Modify: `resources/js/types/seller.ts`
- Modify: `resources/js/pages/products/show.tsx`
- Modify: `resources/js/pages/sellers/show.tsx`
- Delete: `resources/js/lib/whatsapp.ts`
- Reach out for UI skill guidance before editing UI: baca `modern-web-guidance` dan `antislop`.

**Interfaces:**

- `ProductSeller.whatsapp_url: string | null`
- `SellerProfile.whatsapp_url: string | null`
- `products/show`: `data-test="whatsapp-contact-link"` Guest -> `/login`; pengguna login -> `href` WhatsApp; pesan `Kontak penjual belum tersedia.` bila null.
- `sellers/show`: `data-test="seller-whatsapp-contact-link"` Guest -> `/login`; pengguna login -> `href` WhatsApp; `data-test="seller-contact-unavailable"` bila null.

- [x] **Step 1:** Tulis E2E test yang gagal (Task 5) lebih dulu untuk mengunci selector; jalankan sebelum UI diubah dan catat kegagalannya.
- [x] **Step 2:** Perbarui tipe dan kedua halaman; hapus helper client yang tidak dipakai.
- [x] **Step 3:** Jalankan `bun run types:check` dan `bun run check`; perbaiki tanpa suppression.
- [x] **Step 4:** Jalankan `bun run build` dan `podman exec -w /app/.worktrees/ms-07-communication sitani-dev_app_1 php artisan wayfinder:generate --with-form` bila diperlukan.

### Task 5: E2E — alur Guest dan Buyer pada kedua halaman

**Files:**

- Create: `tests/E2E/ms-07-communication.sh`
- Modify: `package.json` (`test:e2e:ms-07` dan masukkan ke `test:e2e`)

- [x] **Step 1:** Tulis E2E:
    - register Seller, verifikasi email, aktivasi Seller dengan kontak `081234567890`, buat produk unik, logout;
    - Guest buka detail produk: kontak Seller tampil, `whatsapp-contact-link` href ke `/login` (bukan `wa.me`), tombol `Pesan Produk` ke login;
    - Guest buka profil Seller publik: `seller-whatsapp-contact-link` href ke `/login`, tidak overflow;
    - Login Buyer (email/phone unik), buka detail produk: `whatsapp-contact-link` adalah `https://wa.me/6281234567890?text=...`, `target="_blank"`, `rel` memuat `noopener`, decoded URL memuat nama produk, tidak memuat email/nama/telepon Buyer;
    - Buka profil Seller publik sebagai Buyer: tombol `seller-whatsapp-contact-link` href WhatsApp valid, target/rel benar, kontak benar, tidak memuat data Buyer;
    - Seller update kontak ke `+6281234567891`, Buyer reload kedua halaman dan melihat `wa.me/6281234567891`;
    - Cek target sentuh tombol komunikasi minimal 44px pada 390px dan tidak ada page error;
    - Verifikasi tidak ada route/endpoint obrolan baru; seluruh komunikasi hanya deep link.
- [x] **Step 2:** Jalankan E2E terhadap server worktree (port 8001) sebelum UI diubah; pastikan gagal pada selector/tombol yang belum ada.
- [x] **Step 3:** Setelah Task 4, jalankan ulang `BASE_URL=http://127.0.0.1:8001 ... bash tests/E2E/ms-07-communication.sh` sampai lulus; jalankan juga E2E MS-04 dan MS-02 untuk regresi.
- [x] **Step 4:** Pastikan `agent-browser errors` kosong dan log server tidak memuat error.

### Task 6: Dokumentasi, quality gates, security review, dan PR

**Files:**

- Modify: `docs/product-decisions.md` (catatan implementasi MS-07)
- Modify: `docs/milestones.md` (centang checklist MS-07)
- Modify: `docs/superpowers/specs/2026-12-21-ms-07-communication.md`
- Modify: `docs/superpowers/plans/2026-12-21-ms-07-communication.md`

- [x] **Step 1:** Perbarui dokumen keputusan, milestone, spec, dan plan setelah semua verifikasi lulus.
- [x] **Step 2:** Jalankan quality gates: `bun run check`, `bun run types:check`, `composer lint:check`, `composer types:check`, `php artisan test --compact`, `bun run build`, `composer ci:check` (lewati yang tidak tersedia dan laporkan).
- [x] **Step 3:** Jalankan `security-audit` mode diff review; perbaiki temuan valid dan catat WARNING/temuan tersisa.
- [x] **Step 4:** Review diff akhir, commit, push branch `feat/ms-07-communication`, buka PR dengan base `dev-zapp`, dan cantumkan bukti perintah/exit code.

### Catatan Self-Review Plan

- Cakupan spec: OQ-05, tombol di dua halaman, pesan produk, privasi Buyer, validasi nomor/sanitasi URL, dan larangan in-app chat semuanya memiliki task/test.
- Tipe konsisten: `whatsapp_url: string | null` di Resource, tipe TS, dan E2E; helper `WhatsAppLink::build` dipakai kedua Resource.
- Review Focus terpetakan ke Unit (kontak invalid/encoding), Integration (privasi, update kontak, 404), Regression (kontrak lama), E2E (login state, mobile, page error).
- Tidak ada dependency atau perubahan komponen UI eksternal.
