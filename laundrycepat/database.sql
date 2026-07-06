-- MySQL Script to set up laundrycepat database
CREATE DATABASE IF NOT EXISTS `laundrycepat` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `laundrycepat`;

-- 1. tabel_users
CREATE TABLE IF NOT EXISTS `tabel_users` (
  `id_user` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer'
) ENGINE=InnoDB;

-- 2. tabel_pelanggan
CREATE TABLE IF NOT EXISTS `tabel_pelanggan` (
  `id_pelanggan` INT AUTO_INCREMENT PRIMARY KEY,
  `id_user` INT NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  FOREIGN KEY (`id_user`) REFERENCES `tabel_users`(`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. tabel_layanan
CREATE TABLE IF NOT EXISTS `tabel_layanan` (
  `id_layanan` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_layanan` VARCHAR(100) NOT NULL,
  `harga` DECIMAL(10,2) NOT NULL,
  `estimasi` VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

---- 4. tabel_pesanan
CREATE TABLE IF NOT EXISTS `tabel_pesanan` (
  `id_pesanan` INT AUTO_INCREMENT PRIMARY KEY,
  `id_pelanggan` INT NOT NULL,
  `id_layanan` INT,
  `berat` DECIMAL(5,2) NOT NULL,
  `total_harga` DECIMAL(10,2) NOT NULL,
  `tanggal` DATE NOT NULL,

  `status` ENUM(
    'diterima',
    'dicuci',
    'diproses',
    'selesai'
  ) NOT NULL DEFAULT 'diterima',

  
  `proses` ENUM(
    'Pesanan Dibuat',
    'Cucian Diterima',
    'Proses Pencucian',
    'Pengeringan',
    'Penyetrikaan',
    'Siap Diambil / Diantar',
    'Selesai'
  ) NOT NULL DEFAULT 'Pesanan Dibuat',

 `no_transaksi` VARCHAR(50) NOT NULL UNIQUE,
  `antar_jemput` TINYINT(1) NOT NULL DEFAULT 0,
  `lokasi_antar` VARCHAR(255) DEFAULT NULL,
  `catatan` TEXT,
  `jadwal_pickup` DATE,

  FOREIGN KEY (`id_pelanggan`) 
  REFERENCES `tabel_pelanggan`(`id_pelanggan`) 
  ON DELETE CASCADE,

  FOREIGN KEY (`id_layanan`) 
  REFERENCES `tabel_layanan`(`id_layanan`) 
  ON DELETE SET NULL

) ENGINE=InnoDB;

-- 5. tabel_pembayaran
CREATE TABLE IF NOT EXISTS `tabel_pembayaran` (
  `id_pembayaran` INT AUTO_INCREMENT PRIMARY KEY,
  `id_pesanan` INT NOT NULL,
  `metode` ENUM('cash', 'transfer', 'e-wallet') NOT NULL DEFAULT 'cash',
  `jumlah` DECIMAL(10,2) NOT NULL,
  `status` ENUM('belum bayar', 'sudah bayar') NOT NULL DEFAULT 'belum bayar',
  FOREIGN KEY (`id_pesanan`) REFERENCES `tabel_pesanan`(`id_pesanan`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed default services (tabel_layanan)
INSERT INTO `tabel_layanan` (`nama_layanan`, `harga`, `estimasi`) VALUES
('Cuci Kering', 6000.00, '2 Hari'),
('Cuci Setrika', 8000.00, '2 Hari'),
('Express', 12000.00, '1 Hari (24 Jam)'),
('Laundry Sepatu', 25000.00, '3 Hari'),
('Laundry Karpet', 15000.00, '4 Hari');
