# BeliLapak

BeliLapak adalah aplikasi e-commerce untuk UMKM yang menjual berbagai produk fashion seperti kaos, kemeja, celana, jaket, batik, sepatu, dan produk outfit lainnya.

## Mata Kuliah
Proyek Perangkat Lunak (PPL)

## Deskripsi Singkat
Aplikasi BeliLapak dirancang untuk membantu proses penjualan produk fashion UMKM secara online. Pembeli dapat melihat katalog produk, mencari dan memfilter kategori, memasukkan produk ke keranjang, melakukan checkout, menghitung ongkos kirim secara dinamis (RajaOngkir/Komerce), melakukan pembayaran sandbox (Midtrans Snap), dan memantau status pesanan. Di sisi penjual/admin, tersedia pengelolaan produk (tambah, ubah, hapus), pengelolaan stok, pengelolaan status pesanan, serta komponen komputasional untuk membantu keputusan restock dan pemantauan produk terlaris.

## Anggota Kelompok & Peran
1. `akmal` - Product Owner / System Analyst
2. `matsna` - Scrum Master / Project Manager
3. `ika` - UI/UX Designer
4. `waqidi` - Backend Developer
5. `fuad` - Frontend Developer
6. `putra` - QA / Tester & Dokumentasi / Branding

## Fitur Utama
- Pengelolaan produk (tambah, ubah, hapus produk, harga, stok, berat, gambar) oleh admin
- Pengelolaan stok & peringatan restock otomatis
- Katalog produk, filter kategori, pencarian, dan detail produk
- Keranjang belanja (tambah, ubah jumlah +/-, hapus item)
- Checkout & perhitungan ongkos kirim sandbox (RajaOngkir Komerce API v1)
- Pembayaran online sandbox (Midtrans Snap + webhook notifikasi + sinkronisasi status)
- Daftar & detail status pesanan (pembeli & admin)
- Komponen komputasional sederhana (`src/models/AnalyticsModel.php`):
  1. **Rule-Based System (Peringatan Restock)**: `JIKA stok <= 0 MAKA "Habis - Segera Restock"`, `JIKA stok < 5 MAKA "Segera Restock"`, `JIKA stok <= 10 MAKA "Menipis"`, `SELAINNYA "Tersedia"`.
  2. **Simple Moving Average (SMA-3 Minggu)**: memperkirakan kebutuhan stok minggu depan dari rata-rata penjualan 3 minggu terakhir `(W1 + W2 + W3) / 3` dan memberi saran jumlah restock.
  3. **Scoring Sederhana (5 Produk Terlaris)**: menghitung peringkat 5 produk dengan jumlah terjual tertinggi pada Dashboard Admin dan menandai badge **Terlaris** di katalog.

## Cara Menjalankan Aplikasi
1. **Prasyarat**: Pastikan PHP (>= 8.0), MySQL/MariaDB (XAMPP atau Laragon), dan Composer sudah terpasang.
2. **Pasang Dependensi**: Jalankan perintah berikut dari folder root `BeliLapak`:
   ```bash
   composer install
   ```
3. **Buat Database**:
   - Nyalakan service **Apache** dan **MySQL** di XAMPP/Laragon.
   - Buka phpMyAdmin (atau klien MySQL) lalu impor file [`database/belilapak_db.sql`](database/belilapak_db.sql) untuk membuat database `belilapak_db` beserta tabel `users`, `products`, `orders`, dan `order_details`.
4. **Konfigurasi Environment & API Key**:
   - Salin `.env.example` menjadi `.env` di folder root `BeliLapak`, lalu isi kredensial database serta API key Sandbox **Midtrans** dan **RajaOngkir (Komerce)**:
     ```bash
     cp .env.example .env
     ```
   - Jika diperlukan, salin `src/config/api_config.example.php` menjadi `src/config/api_config.php` (konstanta otomatis membaca nilai dari `.env`).
   - File `.env` dan `src/config/api_config.php` sudah masuk dalam `.gitignore` sehingga API key tidak ikut ter-commit ke repositori.
5. **Jalankan Aplikasi**:
   - Letakkan folder proyek pada `htdocs/BeliLapak` (XAMPP) atau `www/BeliLapak` (Laragon).
   - Akses melalui browser: `http://localhost/BeliLapak/`
   - Panduan lengkap pengaturan API pihak ketiga:
     - Pembayaran Midtrans Sandbox: [`MIDTRANS_SETUP.md`](MIDTRANS_SETUP.md)
     - Pengiriman RajaOngkir (Komerce API v1): [`RAJAONGKIR_SETUP.md`](RAJAONGKIR_SETUP.md)
