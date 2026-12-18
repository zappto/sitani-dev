# SITANI Mobile-First Design Spec

Status: Implemented di branch `mobile-first`, disinkronkan dengan `dev-zapp`; location picker memakai bottom sheet dan terverifikasi dengan E2E mobile dan quality gate.
Tanggal: 18 Desember 2026
Sumber desain: `docs/design-tokens.md`, PRD SITANI v1.0, dan skill `antislop-layoutmobile`.

## 1. Intent

Mengubah UI yang sudah ter-commit di branch `mobile-first` menjadi mobile-first. Target utama adalah pengguna mobile di Indonesia. Desktop tetap berfungsi sebagai enhancement.

Design Read: marketplace pertanian untuk pengguna mobile, visual bersih dan informatif, dial ENERGY 2 / RHYTHM 2 / MOTION 1.

Prinsip:

- Layout mobile adalah layout dasar, bukan desktop yang dikecilkan.
- Aksi utama dalam jangkauan jempol.
- Informasi produk, harga, stok, lokasi, dan status terbaca tanpa zoom.
- Tidak ada horizontal overflow di 360px sampai 430px.
- Target sentuh minimal 44px dengan jarak antar target.
- `resources/js/components/ui/*` tidak diubah; primitif tetap shadcn/ui dan mapcn.

## 2. Scope

### In scope (UI yang ada di branch `08e8277`)

- App shell: `AppSidebarLayout`, top bar mobile, bottom navigation, bottom sheet akun.
- Auth: login, register, lupa kata sandi, reset kata sandi, konfirmasi kata sandi, verifikasi email, two-factor challenge.
- Dashboard.
- Settings: profile (termasuk location picker) dan security (password, 2FA, passkey).
- Seller: pendaftaran seller, profil seller, halaman publik seller.
- Location picker dan map components.
- Token layout, safe area, dan tipografi Poppins.

### Non-Goals

- Tidak menambah fitur marketplace baru atau mengubah aturan bisnis/API/database.
- Tidak mengubah `resources/js/components/ui/*`.
- Tidak menambah dependency UI baru; bottom sheet memakai `Sheet` shadcn `side="bottom"`.
- Tidak membuat dark mode.
- Tidak mengerjakan WIP MS-03/MS-04 yang berada di worktree lain.

## 3. Target Viewport dan Breakpoints

- Mobile utama: 360px, 390px, 430px.
- Tablet: 640px sampai 1023px.
- Desktop: 1024px ke atas, sidebar desktop boleh tampil.
- Base style mobile; `sm:`, `md:`, `lg:` hanya menambah ruang atau kolom.

## 4. Layout System

### 4.1 Token dan Dasar

- Font Poppins 400/500/600/700.
- Warna memakai token light mode yang ada.
- `viewport-fit=cover` pada meta viewport.
- Utility padding bawah `env(safe-area-inset-bottom)` untuk bottom nav dan sheet.
- Kontrol interaktif minimal 44px; input auth dan form utama 48px pada mobile.
- Container konten mobile: lebar penuh, padding horizontal 16px.
- Fokus keyboard memakai ring yang ada dan tetap terlihat.

### 4.2 App Shell Mobile

- Top bar sticky 56px: wordmark SITANI, judul halaman, tombol avatar `data-test="sidebar-menu-button"`.
- Bottom navigation fixed 64px + safe area, maksimal 4 item:
    - Beranda ke dashboard.
    - Katalog hanya jika route tersedia; pada branch ini gunakan tautan nyata yang ada (Beranda, Jual/Profil Seller, Profil, Akun).
    - Jual di SITANI untuk buyer yang belum seller; Profil Seller untuk seller aktif.
    - Akun membuka bottom sheet.
- Item aktif memakai `primary-strong` dan indikator visual.
- Bottom sheet akun memakai `Sheet` `side="bottom"`, sudut atas membulat, drag handle visual, padding safe area, info user, tautan Profil, Keamanan, dan Logout `data-test="logout-button"`.
- Sheet ditutup lewat Escape, tombol tutup, light dismiss, dan tombol kembali browser.
- Desktop `lg:` memakai sidebar shadcn yang ada; top bar dan bottom nav mobile disembunyikan.
- Guest pada halaman publik (misalnya profil seller publik): top bar berisi logo dan tautan Masuk; bottom nav tidak menampilkan tautan yang membutuhkan login.

### 4.3 Auth

- `AuthCardLayout` mobile-first: padding 16px, `min-h-dvh`, card lebar penuh sampai `max-w-md`, sudut 12px.
- Input dan tombol submit minimal 48px, teks 16px mobile.
- Semua halaman auth tetap berfungsi dan memiliki `data-test` yang sama.

### 4.4 Dashboard

- Sapaan memakai nama pengguna asli dan badge peran.
- Kartu aksi cepat hanya berisi tautan nyata yang tersedia: Profil Seller/Jual, Keamanan, Profil.
- Tidak ada angka statistik palsu.

### 4.5 Settings

- Tab horizontal mobile minimal 44px (Profil, Keamanan); desktop memakai sidebar settings.
- Form satu kolom; tombol simpan lebar penuh mobile.
- Location picker menampilkan field pemicu; detail peta dan pencarian ada di bottom sheet dengan tinggi peta 220-260px di mobile, tidak overflow.
- Kartu hapus akun dan tombol bahaya full-width.

### 4.6 Seller dan Location

- Halaman seller: kartu status, form, tombol aksi ditumpuk vertikal mobile; dua kolom hanya `sm:` ke atas.
- Halaman publik seller: header kartu vertikal; grid produk 1 kolom mobile, 2 kolom `sm:`, 3 kolom `lg:`.
- Location picker berupa tombol pemicu (`location-trigger`) yang membuka bottom sheet berisi combobox alamat auto-search, peta, GPS, dan reverse geocoding.
- Di dalam sheet, perubahan adalah draft; `Batal` membuang draft, `Tetapkan Lokasi` (`location-confirm-button`) menyimpan alamat dan koordinat ke hidden input `address`/`location`, `latitude`, `longitude`, lalu menutup sheet.
- Field opsional yang sudah terisi menampilkan aksi `Hapus lokasi` (`location-clear-button`).
- Location combobox full-width, daftar saran `max-h-60 overflow-y-auto`, opsi minimal 44px.
- Map mobile 220-260px, container `overflow-hidden`; sheet `max-h-[92dvh]`, body scrollable, dan padding bawah mengikuti safe area.

## 5. Komponen dan Transisi

- Menggunakan primitif shadcn yang ada: `Button`, `Input`, `Label`, `Card`, `Badge`, `Sheet`, `Dialog`, `Avatar`, `Separator`, `Skeleton`, `Spinner`, `Select`.
- App-level wrapper baru hanya untuk top bar, bottom nav, dan account sheet.
- Animasi sheet memakai animasi bawaan `Sheet`; motion minimal dan reduced-motion dihormati.
- Semua tombol ikon memiliki accessible name; semua input memiliki label.

## 6. Acceptance Criteria

- Viewport 390x844: login, register, dashboard, settings profile, settings security, seller register, seller profile, dan halaman publik seller tidak memiliki horizontal overflow.
- Pengguna login melihat top bar dan bottom nav; sidebar desktop tidak muncul di bawah 1024px.
- Bottom nav menuju halaman nyata; item aktif terlihat jelas.
- Tombol avatar membuka bottom sheet akun; Escape dan light dismiss menutup sheet; Logout berfungsi.
- Kontrol utama minimal 44px (input auth 48px).
- Test E2E mobile-first lulus dan test E2E lama tetap lulus.
- `bun run check`, `bun run types:check`, `bun run build`, dan `php artisan test` lulus.

## 7. MS-03/MS-04 Extension

Setelah sinkronisasi dengan `dev-zapp`, UI MS-03 (kategori Admin dan manajemen produk Seller) serta MS-04 (katalog publik, pencarian, detail produk) mengikuti pola mobile-first yang sama:

- Bottom navigation pengguna login: Beranda, Katalog, Jual/Produk Saya, dan Akun. Sidebar desktop menambah Katalog, Produk Saya/Jual sesuai peran, dan Kategori untuk Admin.
- Bottom sheet akun menambah tautan Kategori untuk Admin; Profil dan Keamanan tetap.
- Profil Seller aktif memiliki tautan `Kelola Produk`; profil publik Seller menampilkan foto produk (atau placeholder) dalam grid 1/2/3 kolom.
- Katalog: kartu produk satu kolom di mobile dengan foto 4/3, informasi ringkas, target sentuh 44px, pencarian dan tombol full-width 48px di mobile, pagination mempertahankan query.
- Detail produk: gambar 4/3, informasi berurutan, action bar fixed di bawah pada mobile dengan safe-area (Pesan Produk dan Hubungi Penjual), bottom navigation disembunyikan di halaman detail agar tidak tumpang tindih; desktop memakai layout dua kolom tanpa action bar fixed.
- Daftar/form produk Seller dan kategori Admin: satu kolom di mobile, tombol aksi/tambah/simpan full-width minimal 48px, dua kolom hanya `sm:`. Dialog nonaktifkan produk memakai bottom sheet yang sama.
- Semua form produk dan Seller memakai location picker bottom sheet yang sama; E2E MS-03/MS-04 disesuaikan ke alur `location-trigger` dan `location-confirm-button`.
- Kriteria tambahan: halaman katalog, detail produk, daftar/form produk Seller, dan kategori Admin bebas overflow horizontal pada 390px; E2E `ms-03` dan `ms-04` lulus bersama seluruh suite mobile-first.
