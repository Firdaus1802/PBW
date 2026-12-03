CREATE DATABASE IF NOT EXISTS `db_kas_mahasiswa` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_kas_mahasiswa`;

DROP TABLE IF EXISTS `kredit_paylater`;
DROP TABLE IF EXISTS `savings_goals`;
DROP TABLE IF EXISTS `budget_settings`;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id_user` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `recovery_hash` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kategori` (
  `id_kategori` INT NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `jenis` ENUM('Pemasukan', 'Pengeluaran') NOT NULL,
  `icon` VARCHAR(50) DEFAULT 'bi-tag',
  `warna` VARCHAR(20) DEFAULT '#007AFF',
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transaksi` (
  `id_transaksi` INT NOT NULL AUTO_INCREMENT,
  `id_user` INT NOT NULL DEFAULT 1,
  `id_kategori` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `judul` VARCHAR(150) NOT NULL,
  `jenis` ENUM('Pemasukan', 'Pengeluaran') NOT NULL,
  `jumlah` DECIMAL(12,2) NOT NULL,
  `catatan` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transaksi`),
  KEY `fk_transaksi_user` (`id_user`),
  KEY `fk_transaksi_kategori` (`id_kategori`),
  KEY `idx_transaksi_user_tanggal` (`id_user`, `tanggal`),
  KEY `idx_transaksi_user_kategori` (`id_user`, `id_kategori`),
  CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`id_user`) 
    REFERENCES `users` (`id_user`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_transaksi_kategori` FOREIGN KEY (`id_kategori`) 
    REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id_user`, `username`, `password`, `nama_lengkap`) VALUES
(1, 'admin', '$2y$10$1Zeb6yV0L3w2l3A55sPBgeAVcS8gxoYiTEYQS5Yy7RvEnVF4cYAgC', 'Firdaus Dhuha Prabowo');

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `jenis`, `icon`, `warna`) VALUES
(1, 'Uang Saku / Kiriman Ortu', 'Pemasukan', 'bi-wallet2', '#34C759'),
(2, 'Gaji / Project Freelance', 'Pemasukan', 'bi-laptop', '#007AFF'),
(3, 'Beasiswa / Prestasi', 'Pemasukan', 'bi-award', '#5856D6'),
(4, 'Makanan & Minuman', 'Pengeluaran', 'bi-cup-hot', '#FF9500'),
(5, 'Kuliah & Buku Pelajaran', 'Pengeluaran', 'bi-book', '#AF52DE'),
(6, 'Transportasi & Bensin', 'Pengeluaran', 'bi-fuel-pump', '#5AC8FA'),
(7, 'Kos & Kebutuhan Harian', 'Pengeluaran', 'bi-house-door', '#FF3B30'),
(8, 'Hiburan & Ngopi', 'Pengeluaran', 'bi-controller', '#FF2D55');

CREATE TABLE `budget_settings` (
  `id_user` INT NOT NULL,
  `limit_bulanan` DECIMAL(12,2) NOT NULL DEFAULT 1500000.00,
  PRIMARY KEY (`id_user`),
  CONSTRAINT `fk_budget_user` FOREIGN KEY (`id_user`)
    REFERENCES `users` (`id_user`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `savings_goals` (
  `id_user` INT NOT NULL,
  `nama_target` VARCHAR(100) NOT NULL DEFAULT 'Dana Darurat',
  `target_nominal` DECIMAL(12,2) NOT NULL DEFAULT 2000000.00,
  PRIMARY KEY (`id_user`),
  CONSTRAINT `fk_goal_user` FOREIGN KEY (`id_user`)
    REFERENCES `users` (`id_user`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `budget_settings` (`id_user`, `limit_bulanan`) VALUES (1, 1500000.00);
INSERT INTO `savings_goals` (`id_user`, `nama_target`, `target_nominal`) VALUES (1, 'Dana Darurat', 2000000.00);

CREATE TABLE IF NOT EXISTS `tagihan_rutin` (
  `id_tagihan` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `nama_tagihan` varchar(100) NOT NULL,
  `nominal` decimal(12,2) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `hari_jatuh_tempo` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_tagihan`),
  KEY `idx_tagihan_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kategori_budget` (
  `id_user` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `limit_kategori` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_user`, `id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `wallets` (
  `id_wallet` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `nama_wallet` varchar(60) NOT NULL,
  `saldo_awal` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_wallet`),
  KEY `idx_wallets_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `debts` (
  `id_debt` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `nama_pihak` varchar(100) NOT NULL,
  `jenis` ENUM('Hutang', 'Piutang') NOT NULL DEFAULT 'Piutang',
  `nominal` decimal(12,2) NOT NULL,
  `status` ENUM('Belum Lunas', 'Lunas') NOT NULL DEFAULT 'Belum Lunas',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_debt`),
  KEY `idx_debts_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
