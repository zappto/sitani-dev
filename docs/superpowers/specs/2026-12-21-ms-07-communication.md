# Spec MS-07 - Communication

Status: Selesai diimplementasikan
Milestone: MS-07 (Communication, P0)
Referensi PRD: FR-COMM-01, BR-15, NFR-SEC-05, NFR-SEC-06
Referensi aturan: `AGENTS.md`, `docs/rules/laravel-rules.md`, `docs/rules/typescript-rules.md`, `docs/rules/react-rules.md`, `docs/design-tokens.md`
Prasyarat: MS-00..MS-06 (auth, Seller, produk, katalog, pencarian lokasi, pesanan)
Keputusan: `docs/product-decisions.md` (OQ-05)

## Tujuan

Menyediakan komunikasi Buyer dan Seller melalui WhatsApp deep link dari kontak usaha Seller pada halaman detail produk dan profil Seller publik, tanpa membuka percakapan, tabel pesan, atau data kontak Buyer di platform. Format nomor dan URL divalidasi serta dibentuk di server sebagai satu-satunya sumber kebenaran.

Definisi selesai:

1. OQ-05 terdokumentasi dan diterapkan sebagai WhatsApp deep link; tidak ada in-app chat pada MVP.
2. Halaman detail produk menampilkan tombol komunikasi untuk Seller dengan kontak valid; pesan awal memuat nama produk.
3. Halaman profil Seller publik menampilkan tombol komunikasi dengan pesan awal umum; tombol hanya mengarah ke WhatsApp bila kontak Seller valid.
4. Guest yang menekan tombol komunikasi diarahkan ke login; pengguna aktif yang sudah login mendapat tautan `https://wa.me/...` dengan `target="_blank"` dan `rel="noopener noreferrer"`.
5. Nomor WhatsApp dinormalisasi dan divalidasi di server; kontak tidak valid menghasilkan `whatsapp_url: null` tanpa tombol mati.
6. Pesan di-encode dan URL selalu memakai host tetap `https://wa.me`; tidak ada input pengguna yang menjadi host, skema, atau query tambahan.
7. Kontak Buyer, email, nama akun pribadi, atau data privat Seller lain tidak pernah masuk ke URL komunikasi atau props publik.
8. Test Unit, Regression, Integration, dan E2E lulus tanpa suppression; Pint, PHPStan, ESLint, TypeScript, `bun run check`, dan build lulus.

## Ruang Lingkup

### Termasuk

- Helper murni server `App\Support\WhatsAppLink::build(string $contact, string $message): ?string`.
- Kolom prop `whatsapp_url` pada Resource detail produk dan profil Seller publik.
- Normalisasi nomor: trim, hapus satu awalan `+`, wajib 8-15 digit angka, awalan `0` diganti `62`, lalu bentuk `https://wa.me/{nomor}?text={rawurlencode(pesan)}`.
- Tombol komunikasi pada `resources/js/pages/products/show.tsx` dan `resources/js/pages/sellers/show.tsx`.
- Tipe TypeScript `whatsapp_url: string | null` pada data Seller/produk.
- Penghapusan helper client `resources/js/lib/whatsapp.ts` setelah server menjadi satu-satunya sumber URL.
- Test Unit, Regression, Integration, dan E2E untuk komunikasi.
- Pembaruan `docs/product-decisions.md` dan checklist MS-07 di `docs/milestones.md`.

### Tidak Termasuk

- In-app chat, tabel conversation/messages, polling, notifikasi, moderasi, atau read receipt.
- Integrasi WhatsApp Business API atau pengiriman pesan otomatis.
- Perubahan kontak Buyer pada detail pesanan Seller (MS-06).
- Perubahan aturan validasi kontak Seller di luar format yang sudah berlaku (MS-02).
- Perubahan pada `resources/js/components/ui/*` atau file generated Wayfinder secara manual.

## Keputusan Desain

| Keputusan           | Nilai                                                                   | Alasan                                                                                                             |
| ------------------- | ----------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| OQ-05               | WhatsApp deep link dari kontak Seller; tanpa in-app chat                | Implementasi MVP paling ringan, tidak menambah tabel, moderasi, atau realtime; sesuai `docs/product-decisions.md`. |
| Sumber URL          | Server, lewat `WhatsAppLink::build()`                                   | Validasi dan sanitasi berada di trust boundary; PHP Unit test dapat menguji aturan tanpa browser.                  |
| Bentuk URL          | `https://wa.me/{nomor}?text={rawurlencode($message)}`                   | Host dan skema tetap; parameter pesan ter-encode; tidak menerima URL dari input pengguna.                          |
| Nomor valid         | Setelah trim dan satu `+` opsional dihapus: 8-15 digit `0-9`            | Konsisten dengan validasi `SellerProfileRequest` MS-02 dan normalisasi client sebelumnya.                          |
| Normalisasi awalan  | Awalan `0` diganti `62`; selain itu angka dipertahankan                 | Nomor lokal Indonesia menjadi format internasional; nomor `+62...`/`62...` tidak berubah.                          |
| Kontak tidak valid  | `whatsapp_url = null`                                                   | Data lama atau factory invalid tidak boleh menghasilkan tautan berbahaya; UI menampilkan pesan ketersediaan.       |
| Pesan detail produk | `Halo, saya ingin bertanya tentang {nama produk} di SITANI.`            | Memenuhi FR-COMM-01 bahwa pesan awal dapat memuat nama produk.                                                     |
| Pesan profil Seller | `Halo, saya ingin bertanya tentang produk Anda di SITANI.`              | Tidak ada produk tunggal di halaman Seller; tidak memuat data Buyer.                                               |
| Visibilitas tombol  | Guest: tautan ke login; pengguna login aktif: tautan WhatsApp eksternal | Konsisten dengan perilaku MS-04/MS-06; Guest belum boleh memulai alur terautentikasi.                              |
| Kontak tampil       | Kontak usaha Seller tetap tampil sebagai informasi publik Seller        | Sudah menjadi kontrak publik MS-02; bukan kontak pribadi pembeli.                                                  |

## Data dan Kontrak Props

Tidak ada perubahan skema database. Data komunikasi diturunkan dari `seller_profiles.contact` yang sudah tervalidasi.

### Helper `WhatsAppLink`

`App\Support\WhatsAppLink::build(string $contact, string $message): ?string`

1. Trim `$contact`.
2. Bila diawali `+`, hapus satu karakter pertama.
3. Tolak bila sisa string bukan 8-15 digit angka `0-9`.
4. Bila diawali `0`, ganti `0` pertama dengan `62`.
5. Kembalikan `https://wa.me/{nomor}?text=` + `rawurlencode($message)`.

Contoh:

| Kontak                                         | Pesan              | Hasil                                                           |
| ---------------------------------------------- | ------------------ | --------------------------------------------------------------- |
| `081234567890`                                 | `Halo`             | `https://wa.me/6281234567890?text=Halo`                         |
| `+6281234567890`                               | `Halo`             | `https://wa.me/6281234567890?text=Halo`                         |
| `+081234567890`                                | `Halo`             | `https://wa.me/6281234567890?text=Halo`                         |
| `abc`, `123`, `+62 812`, `javascript:alert(1)` | apa saja           | `null`                                                          |
| `081234567890`                                 | `Halo & tanya? #1` | `https://wa.me/6281234567890?text=Halo%20%26%20tanya%3F%20%231` |

### `ProductDetailResource`

Field `product.seller` tetap memuat `id`, `seller_name`, `description`, `contact`, `location`, `profile_url`, dan ditambah:

- `whatsapp_url: string | null` - URL dari `WhatsAppLink::build($seller->contact, "Halo, saya ingin bertanya tentang {$product->name} di SITANI.")`.

Bila profil Seller tidak ada atau kontak tidak valid, `whatsapp_url` bernilai `null` (dan `seller` tetap `null` bila profil tidak ada). Field privat tidak ditambah.

### `SellerProfileResource`

Field yang sudah ada tetap; ditambah `whatsapp_url: string | null` dari `WhatsAppLink::build($seller->contact, 'Halo, saya ingin bertanya tentang produk Anda di SITANI.')`. Nilai ini dipakai halaman profil publik; halaman profil milik Seller boleh mengabaikannya.

### Tipe TypeScript

- `ProductSeller` mendapat `whatsapp_url: string | null`.
- `SellerProfile` mendapat `whatsapp_url: string | null` (sehingga `PublicSellerProfile` mewarisinya).

### UI `products/show`

- Guest: tombol `Pesan Produk` (bila `is_orderable`) dan `Hubungi Penjual` tetap mengarah ke login; `data-test="whatsapp-contact-link"` dipertahankan.
- Pengguna login: bila `product.seller?.whatsapp_url` tidak null, tampilkan tautan `Hubungi Penjual` dengan `href` tersebut, `target="_blank"`, `rel="noopener noreferrer"`, `data-test="whatsapp-contact-link"`.
- Bila `whatsapp_url` null, tampilkan teks `Kontak penjual belum tersedia.` tanpa tombol mati.
- Tidak ada lagi perhitungan URL WhatsApp di client.

### UI `sellers/show`

- Tombol `Hubungi Penjual` (`data-test="seller-whatsapp-contact-link"`) ditempatkan pada bagian informasi Seller.
- Guest dengan `whatsapp_url` valid: tautan ke login; dengan `whatsapp_url` null: teks `Kontak penjual belum tersedia.` (`data-test="seller-contact-unavailable"`).
- Pengguna login dengan `whatsapp_url` valid: tautan `https://wa.me/...` dengan `target="_blank"` dan `rel="noopener noreferrer"`.
- Kontak usaha, lokasi, nama usaha, dan daftar produk aktif tetap tampil seperti kontrak MS-02/MS-04.
- Target sentuh tombol minimal 44px pada mobile; tidak overflow horizontal pada 390px.

## Keamanan dan Privasi

- `WhatsAppLink` hanya menghasilkan URL dengan skema `https` dan host tetap `wa.me`; tidak menerima host, path, atau URL dari input.
- Nomor divalidasi ketat dengan regex anchored `/\A[0-9]{8,15}\z/` setelah trim dan penghapusan satu `+`; input berisi huruf, spasi, tanda hubung, titik, `:` atau query ditolak.
- Pesan di-encode dengan `rawurlencode` sehingga karakter `&`, `?`, `#`, spasi, kutip, dan unicode tidak dapat menambah parameter atau mengubah URL.
- Pesan hanya dibentuk dari nama produk atau teks konstan; tidak memuat nama, email, telepon, atau alamat pengguna yang sedang login.
- Resource publik tidak mengekspos email, nama akun pribadi, `user_id`, atau nomor telepon akun User; hanya `seller_profiles.contact` sebagai kontak usaha.
- Tidak ada endpoint percakapan baru sehingga tidak ada akses percakapan non-peserta; seluruh komunikasi berlangsung di aplikasi WhatsApp milik pengguna.
- Guest tidak mendapat anchor langsung ke WhatsApp dari UI; tombol mengarah ke login sesuai perilaku MS-04.

## Seam Pengujian

| Seam                                                                                      | Jenis                                        | Yang ditangkap                                                                                                          | Yang tidak ditangkap                                          |
| ----------------------------------------------------------------------------------------- | -------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------- |
| `WhatsAppLink::build()`                                                                   | Unit (Pest)                                  | Normalisasi awalan, batas 8-15 digit, penolakan karakter berbahaya, encoding pesan, host tetap                          | Validasi HTTP, database, rendering                            |
| `GET /products/{product}`, `GET /sellers/{sellerProfile}`, Resource, update profil Seller | Integration (Pest, PostgreSQL `sitani_test`) | `whatsapp_url` valid/null, pesan memuat nama produk, kontak berubah, privasi Seller/Buyer, produk nonaktif/suspended    | Interaksi browser nyata                                       |
| Perilaku MS-01..06 yang terdampak kontak/katalog/Seller                                   | Regression (Pest)                            | Kontrak field lama tetap, nomor valid tetap menghasilkan URL, data privat tidak bocor, `Pesan Produk` tetap ke checkout | Rendering React                                               |
| Browser Guest dan Buyer pada detail produk + profil Seller                                | E2E (bash + agent-browser)                   | Tombol, href WhatsApp/login, target/rel, pesan produk, update kontak, layout mobile, tidak ada page error               | Semua kombinasi input invalid di form dan screen reader nyata |

## Kriteria Penerimaan

1. `WhatsAppLink::build()` mengubah `081234567890`, `+6281234567890`, dan `+081234567890` menjadi `https://wa.me/6281234567890?...`; menolak string kosong, huruf, spasi, 7 digit, 16 digit, dan skema berbahaya dengan `null`.
2. Pesan dengan spasi, `&`, `?`, `#`, kutip, atau unicode ter-encode dan tidak menambah parameter di luar `text`.
3. `GET /products/{product}` publik mengirim `product.seller.whatsapp_url` yang memuat nomor Seller ternormalisasi dan nama produk; bila kontak Seller tidak valid, nilainya `null`.
4. `GET /sellers/{sellerProfile}` publik mengirim `seller.whatsapp_url` yang memuat nomor Seller ternormalisasi; kontak tidak valid menghasilkan `null`.
5. Detail produk/profil Seller tidak mengekspos email, nama akun pribadi, `user_id`, atau data kontak Buyer; `whatsapp_url` tidak memuat email/telepon/ nama akun pengguna yang sedang login.
6. Setelah Seller memperbarui kontak di `PATCH /seller/profile`, respons publik berikutnya memakai nomor baru dan nomor lama tidak muncul.
7. Produk nonaktif, Seller suspended, dan akun suspended tetap 404/terblokir seperti MS-02/MS-04.
8. UI detail produk: Guest melihat `Pesan Produk`/`Hubungi Penjual` mengarah ke login; pengguna login melihat tautan WhatsApp valid dengan nama produk di pesan; kontak invalid menampilkan pesan belum tersedia.
9. UI profil Seller: Guest melihat tombol komunikasi mengarah ke login; pengguna login melihat tautan WhatsApp valid; tombol memenuhi target sentuh dan tidak overflow pada 390px.
10. Test Unit, Regression, Integration, dan E2E lulus tanpa suppression; Pint, PHPStan, ESLint, TypeScript, `bun run check`, `composer ci:check`, dan build lulus.

## Asumsi dan Risiko

- WhatsApp deep link membuka aplikasi/web WhatsApp pengguna; platform tidak mengetahui apakah pesan terkirim dan tidak menyimpan riwayat percakapan.
- Pesan produk dan profil Seller dibentuk dari data publik; perubahan nama produk setelah halaman dimuat tidak mengubah URL sampai reload.
- Nomor Seller yang secara format valid namun bukan nomor WhatsApp aktif tetap menghasilkan URL; verifikasi aktivitas nomor berada di luar cakupan platform.
- E2E menggunakan database development bersama; data uji memakai nama dan email unik per run.
- Test PHP membutuhkan PostgreSQL `sitani_test`; E2E membutuhkan server lokal dan `agent-browser`.
- Helper client lama dihapus; seluruh consumer yang tersisa harus memakai `whatsapp_url` dari Resource.
