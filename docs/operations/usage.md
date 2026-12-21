# Panduan Penggunaan Dasar SITANI

Panduan singkat untuk calon penguji dan pengguna MVP.

## Peran Pengguna

- **Guest**: dapat melihat katalog, mencari produk, membuka detail produk, dan melihat profil Seller. Untuk memesan atau menghubungi Seller, Guest diarahkan ke login.
- **Buyer**: pengguna terdaftar. Dapat mengelola profil, membuat pesanan, memantau status, membatalkan pesanan pada status yang diizinkan, dan menerima notifikasi perubahan status.
- **Seller**: Buyer yang telah mengaktifkan profil Seller. Dapat menambah, mengubah, menonaktifkan produk, mengelola harga/stok, dan memproses pesanan masuk.
- **Admin**: mengelola pengguna, Seller, produk, kategori, laporan, dan memantau ringkasan platform.

## Alur Singkat

1. **Daftar dan verifikasi email**: buka `/register`, isi nama, email, dan kata sandi, lalu verifikasi email melalui tautan yang dikirim sistem.
2. **Aktifkan Seller**: buka menu "Jual di SITANI", lengkapi nama usaha, kontak, dan lokasi. Seller langsung aktif sesuai keputusan produk OQ-01.
3. **Tambah produk**: buka "Produk Saya" lalu "Tambah Produk". Isi nama, kategori, deskripsi, harga, satuan, stok, lokasi, dan foto (JPG/PNG/WebP, maksimal 2 MB).
4. **Cari produk**: buka katalog `/products`, gunakan kata kunci, kategori, rentang harga, atau lokasi untuk mengurutkan produk terdekat.
5. **Pesan produk**: buka detail produk, tekan "Pesan Produk", tentukan jumlah, lalu kirim pesanan. Stok dikurangi saat pesanan dibuat.
6. **Proses pesanan**: Seller membuka "Pesanan Masuk", menerima atau menolak pesanan, memproses, dan menandai selesai. Buyer melihat status terbaru di "Pesanan Saya".
7. **Notifikasi**: ikon/menu "Notifikasi" menampilkan pesanan baru untuk Seller dan perubahan status untuk Buyer. Notifikasi dapat ditandai dibaca satu per satu atau semua sekaligus.
8. **Komunikasi**: tombol "Hubungi Penjual" membuka WhatsApp menggunakan kontak Seller. Kontak Buyer tidak ditampilkan ke publik.
9. **Dashboard**: `/dashboard` menampilkan ringkasan pesanan Buyer, ringkasan produk/pesanan Seller (bila aktif), pesanan terbaru, dan notifikasi terbaru.

## Pengujian Lokal

Perintah yang tersedia di repositori:

```bash
bun run check
bun run types:check
php artisan test --compact
bun run build
bash tests/E2E/ms-09-release-readiness.sh
```

E2E membutuhkan server lokal, database yang sudah dimigrasi dan di-seed (`CategorySeeder`, `AdminUserSeeder`), `storage:link`, serta `BASE_URL` yang mengarah ke server tersebut. Lihat `docs/operations/backup-recovery.md` untuk prosedur operasional.
