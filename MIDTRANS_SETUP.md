# Panduan Setup Midtrans Sandbox - BeliLapak

Panduan ini menjelaskan langkah demi langkah menghubungkan **BeliLapak** dengan **Midtrans Sandbox** untuk simulasi pembayaran online (mode uji coba, tanpa uang asli).

> Untuk pengaturan ongkos kirim otomatis, lihat juga [`RAJAONGKIR_SETUP.md`](RAJAONGKIR_SETUP.md).

---

## 1. Persyaratan Awal
1. Pastikan **Composer** sudah terpasang dan jalankan perintah berikut dari folder root `BeliLapak`:
   ```bash
   composer install
   ```
   Pastikan folder `vendor/` dan file `vendor/autoload.php` sudah ada (`midtrans/midtrans-php` terpasang).
2. Pastikan database `belilapak_db` sudah dibuat dengan mengimpor [`database/belilapak_db.sql`](database/belilapak_db.sql).

---

## 2. Mengambil API Key di Midtrans Dashboard (Sandbox)
1. Masuk ke [Midtrans Dashboard](https://dashboard.sandbox.midtrans.com/) (pastikan mode berada di **Sandbox**, bukan Production).
2. Buka menu **Settings** → **Access Keys**.
3. Catat dua kunci utama berikut:
   - **Server Key** (biasanya diawali `SB-Mid-server-...`) — dipakai oleh backend PHP (`PaymentController.php`).
   - **Client Key** (biasanya diawali `SB-Mid-client-...`) — dipakai oleh popup `Snap.js` di browser.
4. *(Opsional)* **Signature Secret Key** juga bisa disalin jika ingin memverifikasi webhook secara ketat.

> **Penting (Keamanan):**
> - Jangan pernah membalik posisi `Server Key` dan `Client Key`.
> - Jangan pernah menuliskan API key ke file yang di-commit ke GitHub. Simpan hanya di file `.env` (atau `src/config/api_config.php`), karena keduanya sudah masuk ke `.gitignore`.

---

## 3. Memasang API Key ke File `.env`
1. Jika belum ada, salin `.env.example` menjadi `.env` di folder root `BeliLapak`:
   ```bash
   cp .env.example .env
   ```
2. Buka file `.env` lalu isi bagian Midtrans:
   ```env
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxxxxxxxxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxxxxxxxxxxxx
   MIDTRANS_SIGNATURE_KEY=
   MIDTRANS_IS_PRODUCTION=false
   MIDTRANS_NOTIFICATION_URL=http://localhost/BeliLapak/src/payment_notification.php
   ```
   - `MIDTRANS_IS_PRODUCTION` **wajib `false`** untuk mode Sandbox.
   - File `src/config/api_config.php` (atau `api_config.example.php`) akan otomatis membaca nilai dari `.env` melalui `src/config/env.php`.

---

## 4. Menjalankan & Menguji Pembayaran
1. Nyalakan **Apache** dan **MySQL** melalui XAMPP atau Laragon.
2. Buka browser ke: `http://localhost/BeliLapak/`
3. Login sebagai pembeli, pilih produk yang stoknya tersedia, lalu masuk ke **Checkout**.
4. Pilih tujuan pengiriman & kurir, lalu klik **Lanjut ke Pembayaran**:
   - Sistem membuat pesanan dengan status awal `pending`.
   - Backend (`PaymentController::prepareOrderPayment`) meminta Snap Token ke Midtrans.
   - Popup pembayaran **Midtrans Snap** akan muncul di layar.
5. **Cara Simulasi Bayar di Sandbox:**
   - Pilih salah satu metode pembayaran (misalnya **Virtual Account BCA/BRI/BNI** atau **QRIS**).
   - Salin nomor Virtual Account / URL simulasi yang tampil di popup, lalu buka **[Midtrans Sandbox Payment Simulator](https://simulator.sandbox.midtrans.com/)** untuk menyimulasikan pembayaran sukses.
   - Setelah simulasi berhasil, status pembayaran di BeliLapak akan berubah menjadi **Dibayar** (`settlement` di database).

---

## 5. Penjelasan Status Pembayaran & Webhook di Localhost
Midtrans secara normal mengirim notifikasi webhook ke `src/payment_notification.php`. Namun, server Midtrans **tidak dapat mengirim webhook ke `http://localhost/...`** di komputer pribadi.

BeliLapak sudah menyediakan **dua mekanisme**:
1. **Otomatis saat uji lokal (tanpa ngrok):** Halaman `checkout`, `payment_finish`, `my_orders`, `order_detail`, dan `order_list` melakukan sinkronisasi langsung ke API status Midtrans (`checkStatus`, `pollStatus`, `syncPendingOrders`) sehingga status tetap dapat berubah menjadi **Dibayar** setelah simulasi sukses. Anda juga dapat menekan tombol **Cek Status Pembayaran** di halaman **Pesanan Saya**.
2. **Webhook otomatis real-time (dengan HTTPS tunnel seperti ngrok):**
   - Jalankan `ngrok http 80` (atau port Apache Anda).
   - Ubah `MIDTRANS_NOTIFICATION_URL` di `.env` menjadi `https://<domain-ngrok>/BeliLapak/src/payment_notification.php`.
   - Masukkan URL HTTPS yang sama pada **Midtrans Dashboard** → **Settings** → **Configuration** → **Payment Notification URL**.

---

## 6. Pemecahan Masalah (Troubleshooting)
| Masalah | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| Error `401 Unauthorized` | `MIDTRANS_SERVER_KEY` salah, kedaluwarsa, atau tertukar dengan `Client Key`. | Periksa kembali key di **Settings → Access Keys** Sandbox dan pastikan tidak ada spasi di `.env`. |
| Popup Snap tidak muncul | `MIDTRANS_CLIENT_KEY` salah atau koneksi internet terblokir. | Cek `MIDTRANS_CLIENT_KEY` di `.env` dan buka Console browser (F12) untuk melihat pesan error `snap.js`. |
| Status masih `Pending` | Simulasi di [Midtrans Simulator](https://simulator.sandbox.midtrans.com/) belum dibayar. | Selesaikan pembayaran di simulator, lalu klik **Cek Status Pembayaran** di menu **Pesanan**. |
| Error `Library Midtrans belum ditemukan` | Folder `vendor/` belum terpasang. | Jalankan `composer install` di folder root `BeliLapak`. |

---

## Referensi
- Dokumentasi Resmi Midtrans Snap: https://docs.midtrans.com/docs/snap-snap-integration-guide
- SDK PHP Resmi Midtrans: https://github.com/Midtrans/midtrans-php
- Simulator Pembayaran Sandbox: https://simulator.sandbox.midtrans.com/
