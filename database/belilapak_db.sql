-- Skema Database BeliLapak (E-Commerce UMKM)
-- Digunakan untuk inisialisasi awal database belilapak_db

CREATE DATABASE IF NOT EXISTS `belilapak_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `belilapak_db`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
  `alamat` TEXT NULL,
  `no_telp` VARCHAR(25) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nama_produk` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NULL,
  `harga` INT NOT NULL DEFAULT 0,
  `stok` INT NOT NULL DEFAULT 0,
  `berat_gram` INT NOT NULL DEFAULT 500,
  `gambar` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `tanggal_pesanan` DATETIME NOT NULL,
  `total_belanja` INT NOT NULL DEFAULT 0,
  `ongkos_kirim` INT NOT NULL DEFAULT 0,
  `kurir` VARCHAR(80) NOT NULL,
  `status_pembayaran` ENUM('pending', 'settlement', 'expire', 'cancel') NOT NULL DEFAULT 'pending',
  `status_pesanan` ENUM('menunggu konfirmasi', 'diproses', 'dikirim', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'diproses',
  `nama_penerima` VARCHAR(100) NOT NULL,
  `no_telp_penerima` VARCHAR(25) NOT NULL,
  `alamat_pengiriman` TEXT NOT NULL,
  `metode_pembayaran` VARCHAR(50) NOT NULL DEFAULT 'midtrans',
  `payment_token` TEXT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_details` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `jumlah` INT NOT NULL DEFAULT 1,
  `harga_satuan` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_order_details_order` (`order_id`),
  KEY `idx_order_details_product` (`product_id`),
  CONSTRAINT `fk_order_details_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akun admin default (password: admin123)
INSERT INTO `users` (`nama`, `email`, `password`, `role`, `alamat`, `no_telp`)
SELECT 'Admin BeliLapak', 'admin@belilapak.local', '$2y$10$8W78hV0PgExJ0kWPBmQwI.G1rTXXHudabc8Bm41QUG2wFgXGre5J.', 'admin', 'Bangkalan, Jawa Timur', '081234567890'
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'admin@belilapak.local');

-- Contoh produk awal sesuai aset gambar di src/static/uploads/uploads/
INSERT INTO `products` (`nama_produk`, `deskripsi`, `harga`, `stok`, `berat_gram`, `gambar`)
SELECT 'Kaos Polos Putih Premium', 'Kaos cotton combed 30s nyaman dipakai sehari-hari.', 75000, 18, 250, 'kaos-polos-putih.jpg'
WHERE NOT EXISTS (SELECT 1 FROM `products` WHERE `nama_produk` = 'Kaos Polos Putih Premium');

INSERT INTO `products` (`nama_produk`, `deskripsi`, `harga`, `stok`, `berat_gram`, `gambar`)
SELECT 'Kemeja Flanel Kotak', 'Kemeja flanel bahan lembut cocok untuk kasual maupun semi-formal.', 145000, 4, 350, 'kemeja-flanel.jpg'
WHERE NOT EXISTS (SELECT 1 FROM `products` WHERE `nama_produk` = 'Kemeja Flanel Kotak');

INSERT INTO `products` (`nama_produk`, `deskripsi`, `harga`, `stok`, `berat_gram`, `gambar`)
SELECT 'Celana Chino Slim Fit', 'Celana chino katun stretch nyaman untuk kerja atau santai.', 165000, 12, 450, 'celana-chino.jpg'
WHERE NOT EXISTS (SELECT 1 FROM `products` WHERE `nama_produk` = 'Celana Chino Slim Fit');

INSERT INTO `products` (`nama_produk`, `deskripsi`, `harga`, `stok`, `berat_gram`, `gambar`)
SELECT 'Jaket Bomber Klasik', 'Jaket bomber tahan angin dengan lapisan dalam halus.', 225000, 3, 600, 'jaket-bomber.jpg'
WHERE NOT EXISTS (SELECT 1 FROM `products` WHERE `nama_produk` = 'Jaket Bomber Klasik');

INSERT INTO `products` (`nama_produk`, `deskripsi`, `harga`, `stok`, `berat_gram`, `gambar`)
SELECT 'Sepatu Sneakers Kasual', 'Sneakers ringan dengan sol empuk untuk aktivitas harian.', 275000, 9, 850, 'sepatu-sneakers.jpg'
WHERE NOT EXISTS (SELECT 1 FROM `products` WHERE `nama_produk` = 'Sepatu Sneakers Kasual');
