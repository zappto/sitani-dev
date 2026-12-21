# Backup, Recovery, dan Penanganan Error Dasar SITANI

Dokumen ini menjelaskan prosedur operasional minimum untuk melindungi data SITANI dan memulihkan layanan. Prosedur ini melengkapi NFR-REL-03 (backup) dan NFR-REL-04 (recovery) pada PRD.

## Komponen yang Dicadangkan

| Komponen            | Lokasi                         | Isi                                                                           |
| ------------------- | ------------------------------ | ----------------------------------------------------------------------------- |
| Database            | PostgreSQL database `sitani`   | Pengguna, seller, produk, pesanan, riwayat status, laporan, audit, notifikasi |
| File publik         | `storage/app/public/`          | Foto produk yang disimpan di disk `public`                                    |
| Konfigurasi rahasia | `.env` dan secret manager      | `APP_KEY`, kredensial database, `GEOAPIFY_API_KEY`, kredensial admin awal     |
| Kode aplikasi       | Repositori Git dan image/rilis | Artefak aplikasi dan dependency yang terkunci (`composer.lock`, `bun.lock`)   |

Jangan menyimpan `.env` atau `APP_KEY` di repositori, tiket, chat, atau log. Backup konfigurasi harus melalui secret manager atau media terenkripsi terpisah.

## Backup Berkala

Jalankan backup harian dan sebelum deployment besar. Contoh perintah dengan PostgreSQL lokal:

```bash
mkdir -p backups
pg_dump -Fc -h 127.0.0.1 -p 55432 -U sitani -d sitani \
  -f "backups/sitani-$(date +%F-%H%M).dump"

tar -czf "backups/storage-$(date +%F-%H%M).tar.gz" storage/app/public
sha256sum backups/sitani-*.dump backups/storage-*.tar.gz > backups/SHA256SUMS
```

Catatan:

- Isi `PGPASSWORD` melalui environment atau `.pgpass` yang aman, bukan ditulis langsung di perintah atau riwayat shell.
- Untuk deployment container, jalankan `pg_dump` di dalam container database atau arahkan host/port ke database yang benar.
- Simpan backup di lokasi berbeda dari server aplikasi, enkripsi saat transit dan saat disimpan, lalu uji restore secara berkala.
- Rekomendasi target operasional: RPO harian (maksimal kehilangan data 24 jam) dan RTO 2 jam. Angka ini adalah target usulan dan perlu dikonfirmasi pemilik produk sebelum dijadikan SLA.

## Prosedur Restore

1. Aktifkan mode pemeliharaan agar tidak ada transaksi baru:

```bash
php artisan down --retry=60
```

2. Hentikan worker queue dan proses aplikasi yang menulis ke database.
3. Restore database ke database kosong atau database target:

```bash
pg_restore --clean --if-exists --no-owner \
  -h 127.0.0.1 -p 55432 -U sitani -d sitani \
  backups/sitani-YYYY-MM-DD-HHMM.dump
```

4. Restore file publik:

```bash
tar -xzf backups/storage-YYYY-MM-DD-HHMM.tar.gz -C .
php artisan storage:link --force
```

5. Pastikan konfigurasi dan `APP_KEY` berasal dari secret manager yang benar. `APP_KEY` yang berbeda akan membuat session, data terenkripsi, dan token lama tidak dapat dibaca.
6. Jalankan migrasi yang belum diterapkan dan bersihkan cache konfigurasi bila diperlukan:

```bash
php artisan migrate --force
php artisan config:clear
php artisan cache:clear
```

7. Jalankan pemeriksaan kesehatan dan alur asap:

```bash
curl -fsS http://127.0.0.1:8000/up
php artisan queue:restart
```

8. Buka aplikasi, login dengan akun uji, buka katalog, buat satu pesanan uji bila memungkinkan, lalu periksa `storage/logs/laravel.log`.
9. Matikan mode pemeliharaan:

```bash
php artisan up
```

## Penanganan Error Dasar

- Pastikan produksi memakai `APP_DEBUG=false`, `LOG_LEVEL=warning`, HTTPS, `SESSION_ENCRYPT=true`, dan `SESSION_SECURE_COOKIE=true`.
- Log aplikasi berada di `storage/logs/laravel.log`. Jangan mencatat password, token, cookie, atau data pribadi pengguna.
- Kegagalan job queue tercatat di tabel `failed_jobs`; periksa dengan `php artisan queue:failed`, perbaiki penyebab, lalu `php artisan queue:retry` atau `php artisan queue:flush` setelah verifikasi.
- Halaman error aplikasi menampilkan pesan umum. Error boundary React menyediakan tombol "Coba lagi" untuk memulihkan area konten tanpa memuat ulang seluruh aplikasi.
- Jika terjadi error berulang pada satu halaman, catat waktu, URL, dan pesan log tanpa data sensitif, lalu periksa migrasi, koneksi database, dan disk storage.
- Jika database tidak dapat diakses, pulihkan koneksi terlebih dahulu sebelum menjalankan restore; jangan menimpa database yang masih aktif tanpa backup terbaru.
- Setelah insiden selesai, catat kronologi, dampak, langkah pemulihan, dan tindakan pencegahan di catatan operasional.

## Verifikasi Backup

Backup belum dianggap valid sampai pernah direstore. Lakukan uji restore berkala ke database terpisah, lalu jalankan test suite atau pemeriksaan `/up` dan alur utama sebelum menyatakan backup layak dipakai.
