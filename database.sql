-- Database: db_eorder_coffee
-- PRD E-Order Coffee Versi 1.1

CREATE DATABASE IF NOT EXISTS `db_eorder_coffee`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_eorder_coffee`;

-- 6.1 Tabel Users
CREATE TABLE IF NOT EXISTS `users` (
  `id_user` INT NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `role` ENUM('admin', 'kasir', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
  `tanggal_daftar` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6.2 Tabel Produk
CREATE TABLE IF NOT EXISTS `produk` (
  `id_produk` INT NOT NULL AUTO_INCREMENT,
  `nama_produk` VARCHAR(100) NOT NULL,
  `harga` DECIMAL(12, 2) NOT NULL,
  `stok` INT NOT NULL DEFAULT 0,
  `gambar` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_produk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6.3 Tabel Pesanan
CREATE TABLE IF NOT EXISTS `pesanan` (
  `id_pesanan` INT NOT NULL AUTO_INCREMENT,
  `id_user` INT NOT NULL,
  `nama_pelanggan` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `subtotal_produk` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `kode_voucher` VARCHAR(40) NULL DEFAULT NULL,
  `diskon` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `total_harga` DECIMAL(12, 2) NOT NULL,
  `metode_pembayaran` VARCHAR(60) NOT NULL DEFAULT 'Bayar di Kasir',
  `status_pembayaran` ENUM('Belum Lunas', 'Menunggu Verifikasi', 'Lunas') NOT NULL DEFAULT 'Belum Lunas',
  `catatan_pembayaran` VARCHAR(150) NOT NULL DEFAULT '',
  `status_pesanan` ENUM('Pending', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Pending',
  `tanggal_pesan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pesanan`),
  KEY `idx_pesanan_user` (`id_user`),
  KEY `idx_pesanan_status` (`status_pesanan`),
  CONSTRAINT `fk_pesanan_user`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6.5 Tabel Vouchers & Klaim Voucher Pelanggan
CREATE TABLE IF NOT EXISTS `vouchers` (
  `id_voucher` INT NOT NULL AUTO_INCREMENT,
  `kode_voucher` VARCHAR(40) NOT NULL,
  `judul` VARCHAR(100) NOT NULL,
  `deskripsi` VARCHAR(255) NOT NULL DEFAULT '',
  `tipe_diskon` ENUM('persen', 'nominal') NOT NULL DEFAULT 'nominal',
  `nilai_diskon` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `min_belanja` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `maks_diskon` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `kuota` INT NOT NULL DEFAULT 100,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `berlaku_hingga` DATE NULL DEFAULT NULL,
  PRIMARY KEY (`id_voucher`),
  UNIQUE KEY `uq_vouchers_kode` (`kode_voucher`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_vouchers` (
  `id_klaim` INT NOT NULL AUTO_INCREMENT,
  `id_user` INT NOT NULL,
  `id_voucher` INT NOT NULL,
  `sudah_dipakai` TINYINT(1) NOT NULL DEFAULT 0,
  `diklaim_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dipakai_pada` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id_klaim`),
  UNIQUE KEY `uq_user_voucher` (`id_user`, `id_voucher`),
  CONSTRAINT `fk_uv_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_uv_voucher` FOREIGN KEY (`id_voucher`) REFERENCES `vouchers` (`id_voucher`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6.4 Tabel Detail_Pesanan
CREATE TABLE IF NOT EXISTS `detail_pesanan` (
  `id_detail` INT NOT NULL AUTO_INCREMENT,
  `id_pesanan` INT NOT NULL,
  `id_produk` INT NOT NULL,
  `harga_satuan` DECIMAL(12, 2) NOT NULL,
  `jumlah` INT NOT NULL,
  `subtotal` DECIMAL(12, 2) NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `idx_detail_pesanan` (`id_pesanan`),
  KEY `idx_detail_produk` (`id_produk`),
  CONSTRAINT `fk_detail_pesanan`
    FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_detail_produk`
    FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Data Pengguna Default
-- Password masing-masing:
-- admin     -> admin123
-- kasir     -> kasir123
-- pelanggan -> pelanggan123
INSERT INTO `users` (`nama`, `username`, `password`, `no_hp`, `role`) VALUES
('Administrator Kedai', 'admin', '$2y$10$ahF1XevjINDnZZo1C68Miugz6mm4NvCPI6IUUjn4Om3kdvPf/.YzC', '081234567890', 'admin'),
('Kasir Utama', 'kasir', '$2y$10$aGD6x7/fWsYJ50piMXfi/.GLgaNBs7BRztMYyDsi2DfL0zr/78Y9.', '081298765432', 'kasir'),
('Budi Santoso', 'pelanggan', '$2y$10$QWW1fRT1DEXOTMKndn6EU.mzKOisZRauxWPiRrqtqP.hqZ02670Ta', '081355556666', 'pelanggan')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`), `password` = VALUES(`password`);

-- Seed Data Produk Kopi Awal
INSERT INTO `produk` (`nama_produk`, `harga`, `stok`, `gambar`) VALUES
('Espresso Single Shot', 15000.00, 35, 'assets/img/espresso.jpg'),
('Iced Americano', 20000.00, 40, 'assets/img/americano.jpg'),
('Hot Cappuccino', 25000.00, 30, 'assets/img/cappuccino.jpg'),
('Caffe Latte', 26000.00, 28, 'assets/img/caffe-latte.jpg'),
('Kopi Susu Gula Aren', 22000.00, 50, 'assets/img/kopi-susu-gula-aren.svg'),
('Caramel Macchiato', 29000.00, 20, 'assets/img/caramel-macchiato.jpg'),
('Iced Cafe Mocha', 28000.00, 25, 'assets/img/mocha.jpg'),
('Signature Matcha Latte', 27000.00, 0, 'assets/img/matcha-latte.jpg');
