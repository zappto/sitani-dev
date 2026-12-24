# SITANI — Feature Milestones

Dokumen ini memecah PRD SITANI v1.0 menjadi milestone per fitur. Sumber requirement tetap `SITANI - Technopreneurship.md`; ID `FR-*`, `BR-*`, `OQ-*`, dan `NFR-*` merujuk ke dokumen tersebut.

Status: `[x]` selesai, `[~]` sedang/parsial, `[ ]` belum, `[!]` terblokir keputusan.

Status MVP: **selesai** per 21 Desember 2026 pada `dev-zapp` (merge PR #25, MS-09). Fokus berikutnya adalah fase pasca-MVP (MS-11 sampai MS-18).

## Baseline repo saat ini

- Stack: Laravel 13, Inertia v3, React 19.3.1, TypeScript strict, ESLint type-aware, Vite+ formatter, mapcn/maplibre-gl, Geoapify, design token light mode di `resources/css/app.css`.
- Domain MVP tersedia: auth/akun, Seller/profil, kategori/produk, katalog/pencarian/lokasi, pesanan + riwayat + pembayaran manual, WhatsApp, admin/laporan, notifikasi/dashboard, hardening.
- Bukti MVP: `tests/Unit`, `tests/Feature`, `tests/Integration`, `tests/Regression`, `tests/E2E`, `docs/acceptance-matrix-ms-09.md`, dan `docs/operations/`.
- Quality gate tersedia: `bun run check` (format, ESLint, knip, jscpd), `bun run types:check`, `composer ci:check`; build/test PHP tidak dijalankan pada pembaruan dokumen ini.

## Ringkasan milestone

| Milestone             | Cakupan                                                                                                                          | Prioritas          | Status                                 |
| --------------------- | -------------------------------------------------------------------------------------------------------------------------------- | ------------------ | -------------------------------------- |
| MS-00..MS-09          | Fondasi, auth, Seller, produk/kategori, katalog/pencarian, pesanan, komunikasi, admin/laporan, notifikasi, hardening & rilis MVP | P0/P1              | `[x]` Selesai                          |
| MS-10                 | Mobile-first & UX hardening                                                                                                      | P0/P1              | `[x]` Selesai                          |
| MS-11                 | Rating & ulasan                                                                                                                  | Future / Phase 3   | `[x]` Selesai                          |
| MS-12                 | Dashboard & laporan penjualan Seller                                                                                             | Future / Phase 3   | `[x]` Selesai; tanpa payment gateway   |
| MS-13                 | Analytics lanjutan, rekomendasi produk & pencarian geografis lanjutan                                                            | Future / Phase 4   | `[x]` Selesai                          |
| MS-14                 | Integrasi kurir/notifikasi eksternal & optimasi performa                                                                         | Future / Phase 4   | `[ ]` Butuh keputusan vendor & budget  |
| MS-15                 | Payment Gateway, rekonsiliasi & komisi transaksi                                                                                 | Future / Phase 2   | `[ ]` Dikerjakan terakhir; butuh mitra |
| Backlog setelah MS-15 | Top Up saldo, Escrow/sengketa, promosi berbayar, paket langganan Seller                                                          | Future / Phase 2-3 | `[!]` Terblokir payment gateway        |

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

- [x] Filter kategori dan rentang harga (P1), state filter di URL, reset filter.
- [x] Pencarian lokasi: input koordinat manual/GPS atau map picker mapcn; simpan `latitude`/`longitude`. (map picker + Geoapify sudah tersedia di profil, Seller, dan form produk; pencarian lokasi katalog selesai)
- [x] Urutkan produk berdasarkan jarak terdekat (Haversine) di backend; fallback menampilkan wilayah lain bila hasil lokal kosong; produk tanpa koordinat di urutan akhir.
- [x] Halaman/profil Seller dan editor lokasi produk/seller memakai peta atau input alamat + koordinat. (profil, Seller, dan editor produk selesai)
- [x] Test: perhitungan jarak, fallback wilayah lain, filter, input koordinat tidak valid, dan kasus koordinat kosong.
- [x] Keputusan OQ-02 (sumber lokasi) dan OQ-03 (mode radius vs urutan jarak).

Definition of done: Buyer dapat mencari produk dari lokasi terdekat tanpa marketplace dibatasi ke satu wilayah; filter kategori/harga berfungsi (P1).

## MS-06 — Order Management (P0/P1)

Ref: FR-ORDER-01..05, FR-PAY-01, BR-01, BR-08..12, BR-15..20, NFR-REL-05.

- [x] Tabel `orders`, `order_items`, `order_status_histories`; snapshot nama, unit, harga, subtotal produk.
- [x] Checkout Buyer: pilih produk, jumlah > 0, cek stok, kurangi stok dalam `DB::transaction` + `lockForUpdate()`, buat `order_number` unik, status awal Pending.
- [x] Daftar dan detail pesanan Buyer: hanya pesanan miliknya.
- [x] Daftar dan detail pesanan Seller: hanya pesanan produknya.
- [x] State machine pesanan di server: Pending, Accepted, Processing, ReadyForPickup (opsional), Completed, Rejected, Cancelled; transisi tidak valid ditolak.
- [x] Seller dapat menerima/menolak/memproses/menyelesaikan; Buyer melihat status terbaru; riwayat perubahan tercatat di `order_status_histories`.
- [x] Pembatalan (P1): status yang diizinkan, pelaku/waktu tercatat, stok dikembalikan konsisten.
- [x] Riwayat pesanan (P1): tetap ada walau produk dinonaktifkan; filter status selesai/dibatalkan/ditolak.
- [x] Info pembayaran (P1): pencatatan sederhana status pembayaran tanpa payment gateway; pembayaran tetap kesepakatan di luar platform.
- [x] Idempotency key untuk create order; test overselling, akses lintas Buyer/Seller, transisi status, pembatalan, dan transaksi stok.
- [x] Keputusan OQ-04 (single seller), OQ-06 (kebijakan stok), OQ-07 (pembatalan), OQ-08 (kriteria selesai), OQ-09 (biaya kirim).

Definition of done: alur Buyer membuat pesanan sampai Seller menyelesaikan/menolak berjalan konsisten; stok dan status tidak dapat dimanipulasi dari client.

## MS-07 — Communication (P0)

Ref: FR-COMM-01.

- [x] Tentukan implementasi OQ-05: WhatsApp deep link dari kontak Seller atau in-app chat.
- [x] Tombol komunikasi di detail produk dan halaman Seller; pesan awal dapat memuat nama produk.
- [x] Kontak Seller tampil sesuai kebijakan privasi; tidak mengekspos kontak Buyer tanpa persetujuan.
- [x] Jika opsi WhatsApp: validasi format nomor dan sanitasi URL; jika in-app chat: tabel conversation/messages, otorisasi peserta, polling/notifikasi, moderasi.
- [x] Test: tombol hanya untuk user yang berhak, URL/nomor valid, akses percakapan ditolak untuk non-peserta.

Definition of done: Buyer dapat menghubungi Seller dan Seller dapat merespons sesuai mekanisme yang dipilih, tanpa membocorkan data pribadi berlebih.

## MS-08 — Administration & Reports (P0/P1)

Ref: FR-ADMIN-01..04.

- [x] Dashboard Admin.
- [x] Manajemen pengguna (P0): daftar, detail, aksi pengelolaan akun (usulan: suspend/aktifkan), pencatatan tindakan penting.
- [x] Manajemen Seller: daftar/status Seller, tindakan suspend/aktivasi (mengikuti OQ-01).
- [x] Manajemen produk (P1): daftar produk, informasi Seller, moderasi/takedown, pencatatan tindakan.
- [x] Manajemen kategori (P1): tambah, ubah, nonaktifkan kategori.
- [x] Laporan (P1): tabel `reports`, form lapor Buyer/Seller, daftar dan penanganan laporan Admin, status dan catatan penanganan.
- [x] Test otorisasi admin, audit tindakan, dan moderasi.

Definition of done: Admin dapat mengelola pengguna, Seller, produk, kategori, dan laporan sesuai kewenangan; seluruh aksi sensitif tercatat.

## MS-09 — Notifications, Dashboard, Hardening & MVP Release (P1/P0)

Ref: MVP acceptance Bab 9.3, completion/release criteria Bab 17, NFR.

- [x] Dashboard Buyer dan Seller (ringkasan pesanan/produk; data dari props Inertia, tanpa query berat).
- [x] Notifikasi aktivitas (P1): pesanan baru dan perubahan status; desain setelah keputusan kanal notifikasi.
- [x] Loading, empty, error state di semua tampilan data; error boundary per area utama dengan retry.
- [x] Responsif mobile/desktop, aksesibilitas (label, keyboard, alt, fokus, kontras), toast feedback.
- [x] Security hardening: rate limit login/reset/upload/write, validasi server, policy ownership, sanitasi upload, tidak ada secret di client.
- [x] Performance: indexing, pagination server, eager loading terbatas, ukur p75 LCP/INP/CLS, bundle size.
- [x] Backup/recovery dan penanganan error dasar terdokumentasi.
- [x] Uji acceptance matrix Bab 17.2: P0 test, hak akses, konsistensi stok/pesanan, desktop/mobile.
- [x] Release readiness Bab 17.3: alur registrasi sampai pemesanan dapat diuji calon pengguna.

Definition of done: seluruh FR P0 memiliki test dan lulus; acceptance criteria Bab 9.3/17 terpenuhi; tidak ada bug kritis pada alur utama.

## MS-10 — Mobile-first & UX Hardening (P0/P1) — selesai

Ref: NFR-UX-01..05, PRD Bab 11, `docs/superpowers/specs/2026-12-18-mobile-first-design.md`.

- [x] Layout mobile-first dan navigasi mobile.
- [x] Location picker bottom sheet di mobile.
- [x] Empty/loading/error state dan error boundary.
- [x] E2E `tests/E2E/ms-10-mobile-first.sh` dan regresi terkait lulus.
- [x] Bukti di `docs/acceptance-matrix-ms-09.md`.

Definition of done: halaman utama bebas overflow horizontal di viewport mobile dan seluruh alur utama tetap berfungsi di desktop/mobile.

## MS-11 — Rating & Ulasan (Future/Phase 3) — selesai

Ref: PRD Bab 10 Phase 3, R-04.

- [x] Tetapkan aturan: hanya Buyer dengan pesanan `completed`, satu ulasan per item/order, rentang rating, panjang teks, dan kebijakan moderasi.
- [x] Tabel ulasan + agregat rating produk/Seller yang dihitung di database.
- [x] UI tulis ulasan dan tampilan rating; tidak ada ulasan palsu atau data pribadi.
- [x] Moderasi/laporan ulasan oleh Admin dan audit tindakan.
- [x] Test: ulasan sebelum selesai, duplikat, IDOR, rating tidak valid, dan take-down.
- [x] Bukti: `docs/superpowers/specs/2026-12-22-ms-11-ratings-reviews.md`, Unit/Integration/Regression/E2E lulus.

Definition of done: ulasan hanya berasal dari transaksi selesai, agregat akurat, dan pelanggaran dapat dimoderasi.

## MS-12 — Dashboard & Laporan Penjualan Seller (Future/Phase 3) — selesai

Ref: PRD Bab 10 Phase 3, Bab 13.

- [x] Tetapkan metrik laporan (omzet, jumlah pesanan, produk terlaris), periode (`7d`/`30d`/`90d`, default `30d`), dan batas ukuran respons (top 5, dua query agregat).
- [x] Dashboard penjualan Seller: ringkasan penjualan, pesanan, produk terlaris dengan query agregasi database dan batas waktu/ukuran.
- [x] Laporan dapat difilter periode; export (opsional) tidak disertakan sehingga tidak ada endpoint export yang perlu dibatasi.
- [x] Hanya Seller aktif yang dapat melihat data miliknya; akses lintas penjual ditolak dan tidak membocorkan PII.
- [x] Test: otorisasi Seller, akses lintas penjual, laporan kosong, periode tidak valid, batas periode, produk terlaris, privasi, dan query performance.
- [x] Bukti: `docs/superpowers/specs/2026-12-23-ms-12-seller-sales-report.md`, `docs/superpowers/plans/2026-12-23-ms-12-seller-sales-report.md`, Unit/Integration/Regression/E2E lulus.

Definition of done: Seller melihat laporan penjualannya sendiri dengan batas aman; fitur ini tidak bergantung pada payment gateway.

## MS-13 — Analytics Lanjutan, Rekomendasi Produk & Pencarian Geografis Lanjutan (Future/Phase 4)

Ref: PRD Bab 10 Phase 4, Bab 13, OQ-02/OQ-03 lanjutan.

- [x] Tetapkan metrik bisnis/operasional, retensi data, consent, dan anonimisasi; jangan kumpulkan PII tanpa dasar.
- [x] Pipeline analitik/metrik agregat dengan batas resource; tidak membebani request user.
- [x] Rekomendasi produk (jika dipakai) punya fallback deterministik, evaluasi kualitas, dan tidak memakai data pribadi tanpa persetujuan.
- [x] Tingkatkan pencarian geografis (indeks/strategi spasi) dan ukur dampak performa di database.
- [x] Eksperimen/rekomendasi tidak boleh mengubah harga, stok, atau hak akses.
- [x] Test: query berat, fallback, data kosong, privasi, dan regresi pencarian.

Bukti: `docs/superpowers/specs/2026-12-23-ms-13-analytics-recommendations-geo.md` (termasuk hasil `EXPLAIN (ANALYZE, BUFFERS)`), `docs/superpowers/plans/2026-12-23-ms-13-analytics-recommendations-geo.md`, Unit/Integration/Regression/E2E lulus.

Definition of done: fitur analitik/rekomendasi/geografis terbukti terukur, aman privasi, dan tidak memperlambat alur transaksi.

## MS-14 — Integrasi Eksternal & Optimasi Performa (Future/Phase 4)

Ref: PRD Bab 10 Phase 4, Bab 12.

- [ ] Tetapkan kebutuhan integrasi kurir/notifikasi eksternal, vendor, biaya, kontrak, dan API key di server.
- [ ] Adapter untuk layanan eksternal dengan timeout, retry terbatas, idempotency, dan pemantauan kegagalan.
- [ ] Optimasi gambar/CDN, bundle frontend, query/index database, cache data aman, dan queue untuk tugas lambat.
- [ ] Ukur baseline p75 LCP/INP/CLS dan performa endpoint sebelum/sesudah; jangan klaim skor tanpa pengukuran.
- [ ] Uji beban, backup/restore, dan review keamanan sebelum rilis.

Definition of done: integrasi eksternal stabil dan terikat anggaran; target performa terukur dan tidak ada regresi kritis.

## MS-15 — Payment Gateway, Rekonsiliasi & Komisi (Future/Phase 2, dikerjakan terakhir)

Ref: PG-06, FR-PAY-01, BR-18, OQ-13, PRD Bab 10 Phase 2, Bab 12.

Milestone pembayaran ditempatkan di akhir urutan bernomor. Fitur yang bergantung padanya tidak dijadwalkan sebelum milestone ini selesai.

- [!] Pilih penyedia payment gateway dan setujui biaya, kontrak, serta aspek legal; API key disimpan di server, bukan `VITE_*`.
- [ ] Skema pembayaran: status pembayaran eksplisit (`unpaid`, `pending`, `paid`, `expired`, `failed`, `refunded`), payment records, dan idempotency key.
- [ ] Adapter provider: buat pembayaran per pesanan, verifikasi signature callback/webhook, timeout, retry aman, dan rate limit.
- [ ] Sinkronisasi status pembayaran ke pesanan tanpa mengubah state machine pesanan diam-diam; audit setiap perubahan.
- [ ] Riwayat transaksi Buyer/Seller dan notifikasi pembayaran; hanya field yang dibutuhkan.
- [ ] Aturan komisi transaksi (OQ-13) dihitung di server, disimpan di ledger/records, dan tidak dapat dimanipulasi client.
- [ ] Test: callback palsu/duplikat, nominal salah, pesanan tidak ditemukan, IDOR, timeout provider, refund, dan rekonsiliasi.
- [ ] Wajib review legal/keamanan sebelum mengaktifkan di produksi.

Definition of done: pembayaran digital tercatat konsisten dengan order, callback terverifikasi, tidak ada double-credit/double-charge, dan komisi dapat diaudit.

## Backlog setelah Payment Gateway (terblokir MS-15, belum dijadwalkan)

Milestone berikut bergantung pada payment gateway dan keputusan produk/mitra. Jangan mulai sebelum MS-15 selesai dan keputusan terkait tersedia.

### Top Up Saldo

Ref: FR-PAY-02, OQ-14.

- [ ] Tentukan model saldo dan ledger immutable (integer minor unit), batas minimal/maksimal, expiry, biaya, dan kebijakan refund.
- [ ] Endpoint Top Up membuat permintaan pembayaran ke provider; saldo hanya bertambah setelah pembayaran terverifikasi.
- [ ] Semua mutasi saldo punya catatan transaksi dan referensi unik; callback duplikat idempotent.
- [ ] UI pilih nominal, riwayat mutasi, status pending/gagal; validasi server.
- [ ] Test: nominal 0/negatif/di luar batas, callback ganda, pembayaran kedaluwarsa, akses saldo pengguna lain.

Definition of done: saldo pengguna hanya berubah dari transaksi terverifikasi dan seluruh mutasi dapat ditelusuri.

### Escrow, Refund & Sengketa

Ref: FR-PAY-03, BR-18, R-10, OQ-14.

- [!] Pilih penyedia escrow-capable dan selesaikan tinjauan legal/regulasi; SITANI tidak menyimpan dana pengguna secara mandiri.
- [ ] Kontrak status escrow: ditahan, dilepas, dikembalikan, disengketakan; transisi hanya dari server.
- [ ] Pelepasan dana mengikuti aturan penyelesaian pesanan; pembatalan/refund mengikuti kesepakatan dan ketentuan provider.
- [ ] Alur sengketa: Buyer/Seller mengajukan bukti, Admin meninjau, keputusan tercatat di audit dan notifikasi.
- [ ] Test: transisi ilegal, release ganda, refund sebagian/penuh, sengketa, otorisasi, dan rekonsiliasi dengan provider.
- [ ] Review keamanan dan legal sebelum rilis.

Definition of done: dana ditahan/dilepas melalui provider sesuai ketentuan, sengketa terselesaikan dengan jejak audit, dan tidak ada dana yang dikelola langsung oleh SITANI.

### Promosi Produk Berbayar

Ref: PRD Bab 10 Phase 3, PG-07.

- [ ] Tetapkan model harga, durasi, posisi tampil, kuota, dan kebijakan refund promosi.
- [ ] Seller dapat membeli promosi produk melalui payment gateway MS-15.
- [ ] Promosi punya periode aktif, status, dan audit; produk yang diturunkan Admin tidak boleh tampil sebagai promosi.
- [ ] Penandaan promosi jelas dan tidak menyesatkan; moderasi Admin tersedia.
- [ ] Test: pembayaran gagal, promosi kedaluwarsa, double-spend, produk nonaktif, dan otorisasi Seller.

Definition of done: promosi berbayar hanya aktif setelah pembayaran valid, dapat dihentikan Admin, dan tercatat untuk audit/rekonsiliasi.

### Paket Langganan Seller

Ref: PRD Bab 10 Phase 3.

- [ ] Tetapkan paket, harga, fitur yang diberikan, dan batas pemakaian.
- [ ] Entitlement paket divalidasi di server untuk fitur yang dibatasi; downgrade tidak menghapus data historis.
- [ ] Billing langganan melalui MS-15, status aktif/kedaluwarsa, invoice sederhana, dan audit.
- [ ] Test: otorisasi Seller, entitlement, pembayaran gagal/kedaluwarsa, dan downgrade.

Definition of done: fitur berbayar mengikuti entitlement yang sah dan billing tercatat untuk audit.

## Status keputusan

- OQ-01 sampai OQ-12 sudah diputuskan dan dicatat di [docs/product-decisions.md](product-decisions.md).
- OQ-13 (komisi) dan OQ-14 (Top Up/Escrow) belum diputuskan; keduanya menahan MS-15 dan backlog setelah payment gateway sampai ada keputusan produk, mitra, dan tinjauan legal.
- Payment gateway berada di akhir urutan milestone bernomor (MS-15). Top Up, Escrow, promosi berbayar, dan paket langganan berada di backlog setelah MS-15 dan belum diberi nomor urut implementasi.
- Keputusan baru yang wajib ditetapkan sebelum milestone terkait dimulai: aturan ulasan, metrik laporan penjualan, consent data analitik, serta vendor kurir/notifikasi. Requirement yang belum terdefinisi = STOP.
