# SITANI — Feature Milestones

Dokumen ini memecah PRD SITANI v1.0 menjadi milestone per fitur. Sumber requirement tetap `SITANI - Technopreneurship.md`; ID `FR-*`, `BR-*`, `OQ-*`, dan `NFR-*` merujuk ke dokumen tersebut.

Status: `[x]` selesai, `[~]` sedang/parsial, `[ ]` belum, `[!]` terblokir keputusan.

## Baseline repo saat ini

- Stack: Laravel 13.47, Inertia v3, React 19.3.1, TypeScript strict, ESLint type-aware, Vite+ formatter, mapcn/maplibre-gl.
- Sudah tersedia dari starter kit: registrasi, login, logout, reset password, verifikasi email, 2FA, passkey, profil settings, dashboard placeholder.
- Belum ada domain SITANI: seller, kategori, produk, katalog, pencarian lokasi, pesanan, komunikasi, laporan, admin.
- Quality gate frontend yang tersedia: `bun run check`, `bun run types:check`. Build/test PHP belum dapat diverifikasi lokal karena PHP/Composer tidak tersedia.

## Ringkasan milestone

| Milestone | Cakupan                                           | Prioritas | PRD                         |
| --------- | ------------------------------------------------- | --------- | --------------------------- |
| MS-00     | Fondasi domain, peran, dan akses                  | P0        | FR-AUTH-04, FR-ADMIN-01     |
| MS-01     | Authentication & Account                          | P0        | FR-AUTH-01..04              |
| MS-02     | Seller Management                                 | P0        | FR-SELLER-01..02            |
| MS-03     | Category & Product Management                     | P0/P1     | FR-PROD-01..05, FR-ADMIN-03 |
| MS-04     | Catalog & Product Discovery                       | P0        | FR-SEARCH-01, 02, 05        |
| MS-05     | Filter & Location Search                          | P0/P1     | FR-SEARCH-03..04            |
| MS-06     | Order Management                                  | P0/P1     | FR-ORDER-01..05, FR-PAY-01  |
| MS-07     | Communication                                     | P0        | FR-COMM-01                  |
| MS-08     | Administration & Reports                          | P0/P1     | FR-ADMIN-01..04             |
| MS-09     | Notifications, Dashboard, Hardening & MVP Release | P1        | NFR, Bab 17                 |

## MS-00 — Fondasi domain, peran, dan akses (P0)

Tujuan: menyiapkan model akses dan data dasar yang dipakai semua milestone.

- [x] Tambah kolom profil yang diperlukan: `phone`, `address`, `latitude`, `longitude` (nullable) pada `users`.
- [x] Tambah `role` (Buyer/Admin) dan `status` akun (active/suspended) dengan enum/backed enum; default Buyer.
- [x] Middleware/gate admin; seeder akun admin (kredensial tidak di-hardcode di source).
- [x] Policy dasar untuk ownership (profil, produk, pesanan).
- [x] Dokumentasikan keputusan OQ-01, OQ-02, OQ-03, OQ-04, OQ-05, OQ-06, OQ-07, OQ-08 sebelum fitur terkait dimulai.
- [x] Test otorisasi dasar: guest ditolak dari route privat, buyer tidak bisa akses route admin, user tidak bisa mengubah data user lain.

Keputusan produk OQ-01..OQ-08: [docs/product-decisions.md](product-decisions.md).

## MS-01 — Authentication & Account (P0)

Ref: FR-AUTH-01..04.

- [x] Registrasi pengguna: validasi, email unik, password hashed, error.
- [x] Login/logout: verifikasi kredensial, sesi, pesan error.
- [x] Reset password, verifikasi email, 2FA, passkey (starter kit).
- [x] Manajemen profil: nama, email, kontak, lokasi; perlu kolom tambahan MS-00 dan validasi.
- [x] Pastikan user tidak dapat melihat/mengubah profil pengguna lain.
- [x] Test fitur auth dan profil baru.

Definition of done: alur register -> login -> update profil -> logout berjalan; email duplikat, kredensial salah, dan akses lintas user ditolak; semua test lulus.

## MS-02 — Seller Management (P0)

Ref: FR-SELLER-01..02, BR-03, BR-04.

- [x] Tabel `seller_profiles` (user_id unik, seller_name, description, contact, location, latitude, longitude, status).
- [x] Halaman pendaftaran/aktivasi Seller; status Seller terlihat pengguna.
- [x] Gate route produk/pesanan seller hanya untuk Seller aktif.
- [x] Halaman profil Seller publik: identitas usaha, kontak, lokasi, daftar produk aktif.
- [x] Test: Buyer belum aktif ditolak dari manajemen produk; Seller hanya mengelola produk sendiri.
- [x] Keputusan OQ-01 (aktivasi otomatis vs approval Admin) dan OQ-10 (verifikasi Seller).

Definition of done: Buyer dapat mengajukan/aktivasi Seller sesuai keputusan OQ-01; profil Seller tampil di halaman publik; route Seller terproteksi.

## MS-03 — Category & Product Management (P0/P1)

Ref: FR-PROD-01..05, FR-ADMIN-03, BR-04..07.

- [x] Tabel `categories` dan seeder kategori awal (beras/pangan, sayuran, buah, perkebunan, lainnya).
- [x] CRUD kategori Admin (P1) dan daftar kategori untuk form produk.
- [x] Tabel `products` (seller_id, category_id, name, description, price, unit, stock, image, location, status).
- [x] Seller: tambah produk (validasi field wajib, upload gambar, lokasi, kategori).
- [x] Seller: edit produk; ownership policy; tidak bisa mengubah produk Seller lain.
- [x] Seller: hapus/nonaktifkan produk dengan konfirmasi; produk nonaktif tidak tampil di katalog; snapshot pesanan historis aman.
- [x] Manajemen harga dan stok; stok 0 tidak dapat dipesan.
- [x] Halaman Seller: product list, add product, edit product.
- [x] Test CRUD, validasi, upload, ownership, dan efek produk nonaktif.

Definition of done: Seller aktif dapat membuat/mengubah/menonaktifkan produk; Buyer/guest tidak dapat mengakses route manajemen produk; produk aktif siap dikonsumsi katalog.

## MS-04 — Catalog & Product Discovery (P0)

Ref: FR-SEARCH-01, FR-SEARCH-02, FR-SEARCH-05, BR-05..08.

- [x] Halaman katalog publik: daftar produk aktif saja, pagination server, card berisi foto, nama, harga, satuan, lokasi, stok/ketersediaan.
- [x] Pencarian kata kunci berdasarkan nama/kata kunci; hanya produk aktif; empty state jelas.
- [x] Halaman detail produk: foto, nama, deskripsi, harga, satuan, stok, lokasi, informasi Seller, tombol komunikasi/pesan.
- [x] Guest dapat mengakses katalog, pencarian, dan detail; aksi pesan mengarahkan ke login.
- [x] Eager loading relasi Seller/kategori; query hanya field yang dipakai.
- [x] Test: produk nonaktif tidak bocor ke katalog/pencarian/detail publik; empty state dan pagination.

Definition of done: Buyer dapat menemukan produk aktif lewat katalog dan kata kunci, membuka detail, dan melihat informasi Seller.

## MS-05 — Filter & Location Search (P0/P1)

Ref: FR-SEARCH-03..04, BR-13..14, FR-PROD-02/05.

- [ ] Filter kategori dan rentang harga (P1), state filter di URL, reset filter.
- [~] Pencarian lokasi: input koordinat manual/GPS atau map picker mapcn; simpan `latitude`/`longitude`. (map picker + Geoapify sudah tersedia di profil, Seller, dan form produk; katalog MS-04 siap, pencarian lokasi katalog belum)
- [ ] Urutkan produk berdasarkan jarak terdekat (Haversine) di backend; fallback menampilkan wilayah lain bila hasil lokal kosong; produk tanpa koordinat di urutan akhir.
- [x] Halaman/profil Seller dan editor lokasi produk/seller memakai peta atau input alamat + koordinat. (profil, Seller, dan editor produk selesai)
- [ ] Test: perhitungan jarak, fallback wilayah lain, filter, input koordinat tidak valid, dan kasus koordinat kosong.
- [x] Keputusan OQ-02 (sumber lokasi) dan OQ-03 (mode radius vs urutan jarak).

Definition of done: Buyer dapat mencari produk dari lokasi terdekat tanpa marketplace dibatasi ke satu wilayah; filter kategori/harga berfungsi (P1).

## MS-06 — Order Management (P0/P1)

Ref: FR-ORDER-01..05, FR-PAY-01, BR-01, BR-08..12, BR-15..20, NFR-REL-05.

- [ ] Tabel `orders`, `order_items`, `order_status_histories`; snapshot nama, unit, harga, subtotal produk.
- [ ] Checkout Buyer: pilih produk, jumlah > 0, cek stok, kurangi stok dalam `DB::transaction` + `lockForUpdate()`, buat `order_number` unik, status awal Pending.
- [ ] Daftar dan detail pesanan Buyer: hanya pesanan miliknya.
- [ ] Daftar dan detail pesanan Seller: hanya pesanan produknya.
- [ ] State machine pesanan di server: Pending, Accepted, Processing, ReadyForPickup (opsional), Completed, Rejected, Cancelled; transisi tidak valid ditolak.
- [ ] Seller dapat menerima/menolak/memproses/menyelesaikan; Buyer melihat status terbaru; riwayat perubahan tercatat di `order_status_histories`.
- [ ] Pembatalan (P1): status yang diizinkan, pelaku/waktu tercatat, stok dikembalikan konsisten.
- [ ] Riwayat pesanan (P1): tetap ada walau produk dinonaktifkan; filter status selesai/dibatalkan/ditolak.
- [ ] Info pembayaran (P1): pencatatan sederhana status pembayaran tanpa payment gateway; pembayaran tetap kesepakatan di luar platform.
- [ ] Idempotency key untuk create order; test overselling, akses lintas Buyer/Seller, transisi status, pembatalan, dan transaksi stok.
- [ ] Keputusan OQ-04 (single seller), OQ-06 (kebijakan stok), OQ-07 (pembatalan), OQ-08 (kriteria selesai), OQ-09 (biaya kirim).

Definition of done: alur Buyer membuat pesanan sampai Seller menyelesaikan/menolak berjalan konsisten; stok dan status tidak dapat dimanipulasi dari client.

## MS-07 — Communication (P0)

Ref: FR-COMM-01.

- [ ] Tentukan implementasi OQ-05: WhatsApp deep link dari kontak Seller atau in-app chat.
- [ ] Tombol komunikasi di detail produk dan halaman Seller; pesan awal dapat memuat nama produk.
- [ ] Kontak Seller tampil sesuai kebijakan privasi; tidak mengekspos kontak Buyer tanpa persetujuan.
- [ ] Jika opsi WhatsApp: validasi format nomor dan sanitasi URL; jika in-app chat: tabel conversation/messages, otorisasi peserta, polling/notifikasi, moderasi.
- [ ] Test: tombol hanya untuk user yang berhak, URL/nomor valid, akses percakapan ditolak untuk non-peserta.

Definition of done: Buyer dapat menghubungi Seller dan Seller dapat merespons sesuai mekanisme yang dipilih, tanpa membocorkan data pribadi berlebih.

## MS-08 — Administration & Reports (P0/P1)

Ref: FR-ADMIN-01..04.

- [ ] Dashboard Admin.
- [ ] Manajemen pengguna (P0): daftar, detail, aksi pengelolaan akun (usulan: suspend/aktifkan), pencatatan tindakan penting.
- [ ] Manajemen Seller: daftar/status Seller, tindakan suspend/aktivasi (mengikuti OQ-01).
- [ ] Manajemen produk (P1): daftar produk, informasi Seller, moderasi/takedown, pencatatan tindakan.
- [ ] Manajemen kategori (P1): tambah, ubah, nonaktifkan kategori.
- [ ] Laporan (P1): tabel `reports`, form lapor Buyer/Seller, daftar dan penanganan laporan Admin, status dan catatan penanganan.
- [ ] Test otorisasi admin, audit tindakan, dan moderasi.

Definition of done: Admin dapat mengelola pengguna, Seller, produk, kategori, dan laporan sesuai kewenangan; seluruh aksi sensitif tercatat.

## MS-09 — Notifications, Dashboard, Hardening & MVP Release (P1/P0)

Ref: MVP acceptance Bab 9.3, completion/release criteria Bab 17, NFR.

- [ ] Dashboard Buyer dan Seller (ringkasan pesanan/produk; data dari props Inertia, tanpa query berat).
- [ ] Notifikasi aktivitas (P1): pesanan baru dan perubahan status; desain setelah keputusan kanal notifikasi.
- [ ] Loading, empty, error state di semua tampilan data; error boundary per area utama dengan retry.
- [ ] Responsif mobile/desktop, aksesibilitas (label, keyboard, alt, fokus, kontras), toast feedback.
- [ ] Security hardening: rate limit login/reset/upload/write, validasi server, policy ownership, sanitasi upload, tidak ada secret di client.
- [ ] Performance: indexing, pagination server, eager loading terbatas, ukur p75 LCP/INP/CLS, bundle size.
- [ ] Backup/recovery dan penanganan error dasar terdokumentasi.
- [ ] Uji acceptance matrix Bab 17.2: P0 test, hak akses, konsistensi stok/pesanan, desktop/mobile.
- [ ] Release readiness Bab 17.3: alur registrasi sampai pemesanan dapat diuji calon pengguna.

Definition of done: seluruh FR P0 memiliki test dan lulus; acceptance criteria Bab 9.3/17 terpenuhi; tidak ada bug kritis pada alur utama.

## Backlog di luar MVP (Future)

- FR-PAY-02 Top Up saldo (Future).
- FR-PAY-03 Escrow dan payment gateway (Future, butuh mitra dan tinjauan legal).
- Promosi produk berbayar, paket langganan Seller, analitik lanjutan, rekomendasi AI, integrasi kurir, manajemen logistik (Future).

## Keputusan terbuka PRD

| ID    | Pertanyaan                                                     | Menahan milestone |
| ----- | -------------------------------------------------------------- | ----------------- |
| OQ-01 | Aktivasi Seller otomatis atau approval Admin                   | MS-02, MS-08      |
| OQ-02 | Sumber lokasi: GPS, alamat manual, atau kombinasi              | MS-05             |
| OQ-03 | Jarak: radius atau urutan jarak                                | MS-05             |
| OQ-04 | Satu pesanan satu Seller atau multi-seller                     | MS-06             |
| OQ-05 | Komunikasi: WhatsApp atau in-app chat                          | MS-07             |
| OQ-06 | Stok dipotong saat order, direservasi, atau setelah konfirmasi | MS-06             |
| OQ-07 | Siapa yang dapat membatalkan dan pada status apa               | MS-06             |
| OQ-08 | Kriteria pesanan selesai                                       | MS-06             |
| OQ-09 | Biaya pengiriman dicatat atau tidak                            | MS-06             |
| OQ-10 | Verifikasi Seller                                              | MS-02             |
| OQ-11 | Kategori dan satuan terstandarisasi atau fleksibel             | MS-03             |
| OQ-12 | Kebijakan produk mudah rusak                                   | MS-03             |
| OQ-13 | Perhitungan komisi                                             | Future            |
| OQ-14 | Mekanisme Top Up/Escrow                                        | Future            |
