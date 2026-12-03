# Panduan Setup RajaOngkir (Komerce API v1) - BeliLapak

Panduan ini menjelaskan langkah demi langkah menghubungkan **BeliLapak** dengan **RajaOngkir (Komerce API v1)** untuk pencarian alamat tujuan dan perhitungan ongkos kirim otomatis saat checkout.

> Untuk pengaturan pembayaran online, lihat juga [`MIDTRANS_SETUP.md`](MIDTRANS_SETUP.md).

---

## 1. Persyaratan Awal
1. Ekstensi PHP **cURL** (`extension=curl`) aktif di `php.ini` (pada XAMPP/Laragon biasanya sudah aktif secara default).
2. File `.env` di folder root `BeliLapak` sudah dibuat (salin dari `.env.example` bila belum ada).

---

## 2. Mengambil API Key RajaOngkir (Komerce)
1. Daftar atau masuk ke portal **[RajaOngkir Komerce](https://rajaongkir.komerce.id/)** (atau dashboard developer Komerce Collaborator).
2. Buka menu pengaturan **API Key / Delivery API** pada dashboard akun Anda.
3. Salin **API Key** yang aktif.

> **Penting (Keamanan):**
> Jangan menuliskan API Key langsung ke file kode yang di-commit ke GitHub. Simpan hanya di file `.env` yang sudah masuk ke `.gitignore`.

---

## 3. Memasang Konfigurasi ke File `.env`
1. Buka file `.env` di folder root `BeliLapak`.
2. Isi variabel konfigurasi RajaOngkir berikut:
   ```env
   RAJAONGKIR_API_KEY=isi_api_key_rajaongkir_anda
   RAJAONGKIR_BASE_URL=https://rajaongkir.komerce.id/api/v1
   RAJAONGKIR_ORIGIN_ID=70196
   RAJAONGKIR_COURIERS=jne:jnt:sicepat:pos:tiki
   ```

### Penjelasan Setiap Variabel
| Variabel | Fungsi | Contoh / Default |
| :--- | :--- | :--- |
| `RAJAONGKIR_API_KEY` | Kunci autentikasi yang dikirim pada header HTTP `key: ...`. | `qbWUhg...` |
| `RAJAONGKIR_BASE_URL` | Base URL endpoint API RajaOngkir Komerce v1. | `https://rajaongkir.komerce.id/api/v1` |
| `RAJAONGKIR_ORIGIN_ID` | ID lokasi asal pengiriman toko UMKM (default: Bancaran, Bangkalan, Jawa Timur). | `70196` |
| `RAJAONGKIR_COURIERS` | Daftar kode kurir yang diaktifkan, dipisahkan tanda titik dua (`:`). | `jne:jnt:sicepat:pos:tiki` |

---

## 4. Cara Mengubah Lokasi Asal Toko (`RAJAONGKIR_ORIGIN_ID`)
Jika lokasi gudang/toko UMKM bukan di Bangkalan (`70196`):
1. Pastikan `RAJAONGKIR_API_KEY` sudah terisi di `.env`.
2. Jalankan Apache & MySQL, login ke BeliLapak sebagai pembeli, lalu buka URL pencarian lokasi di browser:
   ```text
   http://localhost/BeliLapak/src/index.php?action=shipping_destinations&q=nama_kota_atau_kecamatan
   ```
3. Catat nilai `"id"` dari kecamatan/kota asal toko pada respons JSON, lalu masukkan ke `RAJAONGKIR_ORIGIN_ID` di `.env`.

---

## 5. Cara Kerja Integrasi di BeliLapak
Integrasi ditangani oleh [`src/controllers/ShippingController.php`](src/controllers/ShippingController.php) dan dipanggil dari halaman checkout ([`src/views/shop/checkout.php`](src/views/shop/checkout.php)):
1. **Pencarian Tujuan (`action=shipping_destinations`):**
   - Ketika pembeli mengetik minimal 2 karakter (nama kota, kecamatan, atau kode pos), frontend memanggil endpoint `destination/domestic-destination` melalui backend.
2. **Perhitungan Berat Paket (`calculateCartWeight`):**
   - Total berat dihitung dari jumlah `(berat_gram × jumlah)` seluruh produk di keranjang (jika `berat_gram <= 0`, dipakai default `500` gram/unit; minimal total `100` gram).
3. **Perhitungan Tarif Kurir (`action=shipping_cost`):**
   - Setelah tujuan dipilih, backend mengirim permintaan `POST calculate/domestic-cost` dengan parameter `origin`, `destination`, `weight`, dan `courier`.
   - Daftar layanan kurir ditampilkan dan diurutkan dari tarif termurah. Layanan kargo jumbo (`<130`/`>130`/`>200` kg) disaring otomatis untuk paket di bawah `50.000` gram (`50 kg`).
4. **Validasi Server-Side saat Checkout:**
   - Pada `CheckoutController::process()`, ongkos kirim diverifikasi ulang melalui `ShippingController::findShippingOption()` agar tarif tidak bisa dimanipulasi dari browser.

---

## 6. Pemecahan Masalah (Troubleshooting)
| Masalah | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| `RAJAONGKIR_API_KEY belum diisi` | File `.env` belum dibuat atau `RAJAONGKIR_API_KEY` masih kosong/placeholder. | Salin `.env.example` ke `.env` dan isi `RAJAONGKIR_API_KEY` yang valid. |
| `Gagal terhubung ke RajaOngkir` | Tidak ada koneksi internet, SSL/cURL bermasalah, atau endpoint timeout (15 detik). | Pastikan komputer terhubung ke internet dan ekstensi `curl` PHP aktif. |
| `RajaOngkir error HTTP 401 / 403` | API Key tidak valid, belum aktif, atau kuota API habis. | Cek kembali API Key dan kuota pada dashboard RajaOngkir Komerce. |
| `Tidak ada layanan kurir tersedia` | Kode kurir di `RAJAONGKIR_COURIERS` tidak mendukung rute tersebut atau `RAJAONGKIR_ORIGIN_ID` tidak valid. | Pastikan `RAJAONGKIR_ORIGIN_ID` valid dan coba kurir standar seperti `jne:jnt:sicepat:pos:tiki`. |
