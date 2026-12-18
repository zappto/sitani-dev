# SITANI Mobile-First Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Mengubah UI branch `mobile-first` menjadi mobile-first dengan bottom navigation, bottom sheet akun, form/kartu ramah sentuh, dan desktop responsif.

**Architecture:** Shell mobile-first dengan top bar sticky, bottom navigation fixed, dan bottom sheet akun memakai `Sheet` shadcn `side="bottom"`; sidebar desktop hanya pada `lg:`. Halaman auth, dashboard, settings, seller, dan location picker memakai token, spacing, target sentuh, dan komponen shadcn yang sama. Test E2E mobile berbasis `agent-browser` ditulis lebih dulu untuk tiap perubahan.

**Tech Stack:** Laravel 13, Inertia v3, React 19, TypeScript, Tailwind CSS v4, shadcn/ui, mapcn, Poppins, Pest, agent-browser.

**Spec:** `docs/superpowers/specs/2026-12-18-mobile-first-design.md`

## Global Constraints

- Target utama 360px, 390px, 430px; breakpoint tablet 640px; desktop sidebar 1024px.
- Target sentuh minimal 44px; input utama 48px di mobile.
- Jangan mengubah file di `resources/js/components/ui/*`.
- Jangan menambah dependency UI baru.
- Jangan mengubah aturan bisnis, API, atau skema database.
- Tidak ada tautan mati di navigasi.
- Semua perubahan perilaku/layout melalui siklus RED lalu GREEN.
- Base branch: `mobile-first` dari `08e8277`; jangan menyentuh worktree utama.

## Review Focus

- Layar 360px dengan teks Indonesia panjang: tidak boleh overflow atau memotong label.
- Bottom nav dan sticky CTA tidak boleh menutupi konten terakhir.
- Bottom sheet saat safe-area iOS aktif dan saat keyboard mobile terbuka.
- Guest di halaman publik tidak boleh melihat tautan akun yang membutuhkan login.
- Peran seller/admin harus melihat item navigasi yang benar.

---

### Task 1: Harness test mobile-first dan fondasi safe-area

**Files:**

- Create: `tests/E2E/ms-10-mobile-first.sh`
- Modify: `package.json` (script `test:e2e:mobile`)
- Modify: `resources/views/app.blade.php` (meta viewport `viewport-fit=cover`)
- Modify: `resources/css/app.css` (safe-area utilities, base touch)
- Test: `tests/E2E/ms-10-mobile-first.sh`

**Interfaces:**

- Consumes: `BASE_URL` default `http://127.0.0.1:8000`, akun hasil registrasi E2E.
- Produces: selector `data-test="mobile-topbar"`, `data-test="mobile-bottom-nav"`, `data-test="mobile-nav-item"`, `data-test="account-sheet"`, `data-test="sidebar-menu-button"`, `data-test="logout-button"`.

- [x] **Step 1: Tulis failing test mobile**

Buat `tests/E2E/ms-10-mobile-first.sh` dengan `agent-browser` viewport `390 844`:

- tidak ada `document.documentElement.scrollWidth > window.innerWidth` pada `/login`, `/dashboard`, `/settings/profile`, `/settings/security`, `/seller/register`, `/seller/profile`;
- bottom nav dan top bar terlihat di `/dashboard`, item nav minimal 44px;
- tombol avatar membuka `[data-test=account-sheet]`, Escape menutupnya;
- input email/login dan tombol Masuk minimal 44px di `/login`;
- tombol logout di sheet mengarah ke `/login`.
  Tambahkan `"test:e2e:mobile": "bash tests/E2E/ms-10-mobile-first.sh"` di `package.json`.

- [x] **Step 2: Jalankan RED**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`
Expected: FAIL karena top bar/bottom nav/account sheet belum ada.

- [x] **Step 3: Implementasi fondasi**

- `viewport-fit=cover` di meta viewport.
- Utility CSS safe-area dan base target sentuh di `app.css`, tanpa menghapus token/aturan lama.

- [x] **Step 4: Jalankan GREEN**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`
Expected: assertion fondasi PASS; assertion shell menyala setelah Task 2.

- [x] **Step 5: Commit**

```bash
git add tests/E2E/ms-10-mobile-first.sh package.json resources/views/app.blade.php resources/css/app.css
git commit -m "test: add mobile-first e2e baseline and safe-area foundation"
```

### Task 2: Mobile app shell, bottom navigation, bottom sheet akun

**Files:**

- Create: `resources/js/components/mobile/mobile-app-header.tsx`
- Create: `resources/js/components/mobile/mobile-bottom-nav.tsx`
- Create: `resources/js/components/mobile/mobile-account-sheet.tsx`
- Modify: `resources/js/layouts/app/app-sidebar-layout.tsx`
- Modify: `resources/js/components/nav-user.tsx` bila selector desktop perlu dipertahankan
- Test: `tests/E2E/ms-10-mobile-first.sh`

**Interfaces:**

- Consumes: `usePage().props.auth` berisi `user`, `isSeller`, `isAdmin`; route `dashboard()`, `seller.register`, `seller.profile.edit`, `profile.edit`, `security.edit`, `logout()`.
- Produces: `MobileAppHeader({ title?: string })`, `MobileBottomNav()`, `MobileAccountSheet({ open, onOpenChange })`; selector `data-test="mobile-topbar"`, `data-test="mobile-bottom-nav"`, `data-test="mobile-nav-item"`, `data-test="account-sheet"`.

- [x] **Step 1: Tambah failing test shell**

Assertion setelah login di 390x844: top bar dan bottom nav terlihat; sidebar desktop tidak terlihat; klik `[data-test=sidebar-menu-button]` membuka `[data-test=account-sheet]`; Escape menutup sheet; bottom nav mengarah ke route nyata; logout di sheet mengarah ke `/login`.

- [x] **Step 2: Jalankan RED**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`
Expected: FAIL.

- [x] **Step 3: Implementasi shell mobile-first**

- `MobileAppHeader`: sticky 56px, wordmark SITANI, judul, tombol avatar `data-test="sidebar-menu-button"`.
- `MobileBottomNav`: fixed 64px + safe-area, item 44px+, maksimal 4 item: Beranda, Jual/Profil Seller, Profil, Akun. Item Akun membuka sheet. Item aktif memakai `primary-strong` + indikator.
- `MobileAccountSheet`: `Sheet` `side="bottom"`, rounded top, drag handle visual, info user, tautan Profil, Keamanan, tombol Logout `data-test="logout-button"`.
- `AppSidebarLayout`: tampilkan shell mobile di bawah `lg:`; sidebar desktop hanya `lg:`; padding bawah main agar tidak tertutup bottom nav.
- Guest di halaman publik: top bar logo + tautan Masuk, tanpa item akun.
- Pertahankan `data-test="sidebar-menu-button"` dan `data-test="logout-button"` agar E2E lama lulus.

- [x] **Step 4: Jalankan GREEN**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile` dan `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:ms-01`
Expected: PASS.

- [x] **Step 5: Commit**

```bash
git add resources/js/components/mobile resources/js/layouts/app/app-sidebar-layout.tsx resources/js/components/nav-user.tsx tests/E2E/ms-10-mobile-first.sh
git commit -m "feat: add mobile-first app shell with bottom nav and account sheet"
```

### Task 3: Auth pages mobile-first

**Files:**

- Modify: `resources/js/layouts/auth/auth-card-layout.tsx`
- Modify: `resources/js/pages/auth/*.tsx`
- Modify: `resources/js/components/passkey-verify.tsx` hanya layout class
- Test: `tests/E2E/ms-10-mobile-first.sh`

**Interfaces:**

- Consumes: `AuthCardLayout`, selector `[data-test=login-button]`, `[data-test=register-user-button]`.
- Produces: auth mobile full-width dengan target sentuh 48px.

- [x] **Step 1: Tambah failing test auth**

Assertion 360x800 dan 390x844: `/login` dan `/register` tidak overflow; tinggi input email/password dan tombol minimal 44px; card muat dalam viewport.

- [x] **Step 2: Jalankan RED**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`
Expected: FAIL.

- [x] **Step 3: Implementasi auth mobile-first**

- `AuthCardLayout`: `min-h-dvh`, padding 16px, card lebar penuh max-w-md, padding card mobile hemat, safe-area.
- Input/PasswordInput halaman auth `h-12 text-base`; tombol submit `h-12 w-full`.
- Pertahankan `data-test` yang ada.

- [x] **Step 4: Jalankan GREEN**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`, `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:ms-01`
Expected: PASS.

- [x] **Step 5: Commit**

```bash
git add resources/js/layouts/auth/auth-card-layout.tsx resources/js/pages/auth resources/js/components/passkey-verify.tsx tests/E2E/ms-10-mobile-first.sh
git commit -m "feat: make auth flows mobile-first"
```

### Task 4: Dashboard dan settings mobile-first

**Files:**

- Modify: `resources/js/pages/dashboard.tsx`
- Modify: `resources/js/layouts/settings/layout.tsx`
- Modify: `resources/js/pages/settings/profile.tsx`
- Modify: `resources/js/pages/settings/security.tsx`
- Modify: `resources/js/components/delete-user.tsx`
- Modify: `resources/js/components/manage-two-factor.tsx`
- Modify: `resources/js/components/manage-passkeys.tsx` layout class
- Test: `tests/E2E/ms-10-mobile-first.sh`

**Interfaces:**

- Consumes: auth user, route `dashboard()`, `profile.edit`, `security.edit`, `seller.register`, `seller.profile.edit`.
- Produces: dashboard tanpa fake statistik; settings horizontal tabs `data-test="settings-tabs"` tinggi 44px.

- [x] **Step 1: Tambah failing test dashboard/settings**

Assertion 390px: `/dashboard`, `/settings/profile`, `/settings/security` tanpa overflow; tab settings minimal 44px; tombol simpan utama mudah dijangkau; map/profile tidak overflow.

- [x] **Step 2: Jalankan RED**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`
Expected: FAIL.

- [x] **Step 3: Implementasi dashboard/settings**

- Dashboard: sapaan nama asli + badge peran; kartu aksi cepat dengan tautan nyata (Jual/Profil Seller, Keamanan, Profil); tanpa angka palsu.
- Settings layout: tab horizontal mobile (`role=tablist`/nav) tinggi 44px; sidebar vertikal desktop `lg:`.
- Form profile/security satu kolom; tombol `h-12 w-full` mobile; map mobile 220-260px; delete user tombol full-width.

- [x] **Step 4: Jalankan GREEN**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`, `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:ms-01`, `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:ms-05`
Expected: PASS.

- [x] **Step 5: Commit**

```bash
git add resources/js/pages/dashboard.tsx resources/js/layouts/settings/layout.tsx resources/js/pages/settings resources/js/components/delete-user.tsx resources/js/components/manage-two-factor.tsx resources/js/components/manage-passkeys.tsx tests/E2E/ms-10-mobile-first.sh
git commit -m "feat: make dashboard and settings mobile-first"
```

### Task 5: Seller pages dan location picker mobile-first

**Files:**

- Modify: `resources/js/pages/seller/register.tsx`
- Modify: `resources/js/pages/seller/profile.tsx`
- Modify: `resources/js/pages/sellers/show.tsx`
- Modify: `resources/js/components/seller/seller-profile-fields.tsx`
- Create: `resources/js/components/location/location-sheet.tsx`
- Create: `resources/js/components/location/location-trigger-field.tsx`
- Modify: `resources/js/components/location/location-combobox.tsx`
- Modify: `resources/js/components/location/location-map-section.tsx`
- Modify: `resources/js/components/location/location-map.tsx`
- Modify: `resources/js/components/location/location-picker.tsx`
- Test: `tests/E2E/ms-01-auth-profile.sh`, `tests/E2E/ms-02-seller-profile.sh`, `tests/E2E/ms-05-location-picker.sh`, `tests/E2E/ms-10-mobile-first.sh`

**Interfaces:**

- Consumes: `data-test` location (`location-trigger`, `location-sheet`, `location-map`, `location-combobox-input`, `location-suggestion`, `location-marker`, `location-confirm-button`, `location-clear-button`), selector seller (`seller-status`, `activate-seller-button`, `update-seller-button`, `public-seller-link`).
- Produces: halaman seller/lokasi tanpa overflow di 390px; tombol dan field 44px+; kartu publik satu kolom mobile; location picker bottom sheet dengan draft state.

- [x] **Step 1: Tambah failing test seller/location**

Assertion 390px: `/seller/register`, `/seller/profile`, `/sellers/{id}` dan location picker tidak horizontal overflow; tombol aksi utama full-width/mudah dijangkau; daftar saran lokasi tidak melewati viewport.

- [x] **Step 2: Jalankan RED**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`
Expected: FAIL.

- [x] **Step 3: Implementasi seller/location**

- Form seller: satu kolom, field h-11/h-12, tombol aksi full-width mobile; status/tombol wrap.
- Halaman publik seller: header kartu vertikal; grid produk 1 kolom mobile, 2 `sm:`, 3 `lg:`.
- Location picker: field pemicu membuka bottom sheet berisi combobox, peta, GPS, reverse geocoding; draft dibatalkan oleh `Batal` dan disimpan oleh `Tetapkan Lokasi`; hidden input tetap `address`/`location`, `latitude`, `longitude`; field opsional punya `Hapus lokasi`.
- Pertahankan semua `data-test` existing; sesuaikan E2E lama ke alur bottom sheet dan viewport 390x844.

- [x] **Step 4: Jalankan GREEN**

Run: `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`, `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:ms-02`, `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:ms-05`
Expected: PASS.

- [x] **Step 5: Commit**

```bash
git add resources/js/pages/seller resources/js/pages/sellers resources/js/components/seller resources/js/components/location tests/E2E/ms-10-mobile-first.sh
git commit -m "feat: make seller and location picker mobile-first"
```

### Task 6: Verifikasi akhir, dokumentasi, commit

**Files:**

- Modify: `docs/superpowers/specs/2026-12-18-mobile-first-design.md` status
- Test: semua test yang ada

**Interfaces:**

- Consumes: hasil Task 1-5.
- Produces: bukti verifikasi dan commit final.

- [x] **Step 1: Jalankan seluruh quality gate**

Run:

- `bun run check`
- `bun run types:check`
- `bun run build`
- `podman exec -w /app/.worktrees/mobile-first sitani-dev_app_1 env APP_KEY="$(cat /tmp/opencode/mobile-app-key)" php artisan test`
- `BASE_URL=http://127.0.0.1:8002 bun run test:e2e:mobile`
- `BASE_URL=http://127.0.0.1:8002 bun run test:e2e` (hanya script yang relevan dengan branch ini)

Expected: semua exit 0; laporkan perintah, status, kegagalan.

- [x] **Step 2: Audit tampilan mobile**

Gunakan `agent-browser` di 360x800, 390x844, 430x932 untuk login, dashboard, settings, seller, halaman publik seller. Pastikan tidak ada overflow, tombol minimal 44px, bottom nav/sheet berfungsi, console bersih.

- [x] **Step 3: Update status spec dan commit**

Perbarui status spec; commit semua perubahan mobile-first di branch `mobile-first`.

### Pasca-sinkronisasi: perluasan mobile-first ke MS-03/MS-04

- [x] Gabungkan perubahan `dev-zapp` (termasuk location bottom sheet) ke branch worktree `mobile-first-ms04`.
- [x] Tambahkan navigasi Katalog pada bottom navigation, sidebar berbasis peran, dan tautan Kategori Admin di bottom sheet akun.
- [x] Sesuaikan halaman katalog, detail produk, manajemen produk Seller, dan kategori Admin agar mengikuti token, target sentuh, grid, dan bottom sheet mobile-first.
- [x] Sembunyikan bottom navigation pada detail produk agar action bar pemesanan mobile tidak bertumpuk.
- [x] Perbarui E2E `ms-03` dan `ms-04` ke alur location bottom sheet; jalankan seluruh E2E dan `composer ci:check`.
