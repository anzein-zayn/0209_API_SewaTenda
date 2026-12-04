-- SewaTenda: skema basis data MySQL 8
-- 5 entitas utama + tabel users + refresh_tokens
CREATE DATABASE IF NOT EXISTS sewatenda
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sewatenda;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','staf') NOT NULL DEFAULT 'admin',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kategori (
  id_kategori INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  deskripsi TEXT NULL,
  ikon VARCHAR(100) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS unit_alat (
  id_unit INT AUTO_INCREMENT PRIMARY KEY,
  id_kategori INT NOT NULL,
  nama_unit VARCHAR(150) NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  kondisi ENUM('baik','rusak_ringan','rusak_berat') NOT NULL DEFAULT 'baik',
  harga_per_hari DECIMAL(12,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_unit_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori(id_kategori) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pelanggan (
  id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(150) NOT NULL,
  no_telepon VARCHAR(30) NOT NULL,
  alamat TEXT NULL,
  catatan TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transaksi (
  id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
  id_pelanggan INT NOT NULL,
  id_unit INT NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,
  tanggal_sewa DATE NOT NULL,
  tanggal_kembali_rencana DATE NOT NULL,
  total_biaya DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('disewa','dikembalikan','terlambat') NOT NULL DEFAULT 'disewa',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_trx_pelanggan FOREIGN KEY (id_pelanggan)
    REFERENCES pelanggan(id_pelanggan) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_trx_unit FOREIGN KEY (id_unit)
    REFERENCES unit_alat(id_unit) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengembalian (
  id_pengembalian INT AUTO_INCREMENT PRIMARY KEY,
  id_transaksi INT NOT NULL UNIQUE,
  tanggal_aktual DATE NOT NULL,
  terlambat_hari INT NOT NULL DEFAULT 0,
  denda DECIMAL(12,2) NOT NULL DEFAULT 0,
  status_denda ENUM('belum_bayar','lunas') NOT NULL DEFAULT 'belum_bayar',
  catatan TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_kembali_trx FOREIGN KEY (id_transaksi)
    REFERENCES transaksi(id_transaksi) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS refresh_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  token VARCHAR(512) NOT NULL,
  revoked TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rt_user FOREIGN KEY (id_user)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun awal: admin@sewatenda.id / admin123 (bcrypt cost 10)
INSERT INTO users (nama, email, password, role) VALUES
  ('Admin SewaTenda', 'admin@sewatenda.id',
   '$2b$10$pJS16UJLOSnSBqOMTLc1u.ApWN.p432QiFsYdpIGsmo5o6mTshlQy', 'admin')
ON DUPLICATE KEY UPDATE email = email;

-- Kategori alat pendakian
INSERT INTO kategori (nama, deskripsi, ikon) VALUES
  ('Tenda', 'Tenda dome, flysheet, dan tarp', 'tent'),
  ('Carrier', 'Carrier 40L sampai 80L', 'backpack'),
  ('Sleeping Bag', 'Sleeping bag dan blanket', 'sleep'),
  ('Matras', 'Matras dan ground sheet', 'mat'),
  ('Headlamp', 'Headlamp dan senter', 'light')
ON DUPLICATE KEY UPDATE nama = nama;

-- Contoh unit alat
INSERT INTO unit_alat (id_kategori, nama_unit, stok, kondisi, harga_per_hari) VALUES
  (1, 'Tenda Dome 4P', 12, 'baik', 35000.00),
  (1, 'Tenda Dome 2P', 8, 'baik', 25000.00),
  (2, 'Carrier 60L', 6, 'baik', 30000.00),
  (3, 'Sleeping Bag -5C', 10, 'baik', 20000.00),
  (4, 'Matras Gulung', 15, 'baik', 10000.00),
  (5, 'Headlamp LED', 20, 'baik', 15000.00);
