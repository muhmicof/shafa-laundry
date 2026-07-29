CREATE DATABASE IF NOT EXISTS shafa_laundry;
USE shafa_laundry;

-- 1. Tabel Akun (Pengguna)
DROP TABLE IF EXISTS akun;
CREATE TABLE akun (
    id_akun INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(100) NOT NULL,
    role ENUM('admin', 'kasir', 'owner') NOT NULL
) ENGINE=InnoDB;

-- Seed Akun
INSERT INTO akun (nama, email, password, role) VALUES
('Admin Shafa', 'admin@gmail.com', '12345', 'admin'),
('Kasir Shafa', 'kasir@gmail.com', '12345', 'kasir'),
('Owner Shafa', 'owner@gmail.com', '12345', 'owner');

-- 2. Tabel Layanan
DROP TABLE IF EXISTS layanan;
CREATE TABLE layanan (
    id_layanan INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    harga INT NOT NULL,
    satuan VARCHAR(20) NOT NULL, -- 'kg', 'pcs', 'm²', 'psg'
    durasi VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

-- Seed Layanan sesuai brosur/screenshot
INSERT INTO layanan (nama, harga, satuan, durasi) VALUES
('Laundry Kiloan', 8000, 'kg', '2 Hari'),
('Laundry Satuan', 15000, 'pcs', '2 Hari'),
('Cuci Karpet', 20000, 'm²', '3 Hari'),
('Cuci Sepatu', 35000, 'psg', '3 Hari');

-- 3. Tabel Transaksi
DROP TABLE IF EXISTS transaksi;
CREATE TABLE transaksi (
    id_transaksi VARCHAR(50) PRIMARY KEY,
    nama_pelanggan VARCHAR(100) NOT NULL,
    email VARCHAR(100) NULL,
    no_hp VARCHAR(30) NOT NULL,
    id_layanan INT NOT NULL,
    berat_jumlah DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    total_harga INT NOT NULL,
    status ENUM('Pending', 'Diproses', 'Dicuci', 'Disetrika', 'Selesai', 'Diambil') DEFAULT 'Pending',
    tanggal_masuk DATE NOT NULL,
    tanggal_selesai DATE NULL,
    catatan TEXT NULL,
    FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO transaksi (id_transaksi, nama_pelanggan, email, no_hp, id_layanan, berat_jumlah, total_harga, status, tanggal_masuk, tanggal_selesai, catatan) VALUES
('SL-2005-001', 'Muh Alwi', 'alwi@gmail.com', '081234567891', 1, 5.00, 40000, 'Diambil', '2026-05-10', '2026-05-12', 'Pakaian harian, wangi lavender'),
('SL-2005-002', 'Rahma Rohila', 'rahma@gmail.com', '081234567892', 4, 2.00, 70000, 'Selesai', '2026-05-15', '2026-05-18', 'Sneakers putih cuci premium'),
('SL-2005-003', 'Zidane', 'zidane@gmail.com', '081234567893', 3, 6.00, 120000, 'Disetrika', '2026-05-18', '2026-05-21', 'Karpet bulu tebal'),
('SL-2005-004', 'Rina Marlina', 'rina@gmail.com', '081234567894', 2, 3.00, 45000, 'Dicuci', '2026-05-19', '2026-05-21', 'Gaun pesta brokat'),
('SL-2005-005', 'Ferry Kurniawan', 'ferry@gmail.com', '081234567895', 1, 4.00, 32000, 'Diproses', '2026-05-20', '2026-05-22', 'Kiloan express standard'),
('SL-2005-006', 'Dewi Lestari', 'dewi@gmail.com', '081234567896', 4, 1.00, 35000, 'Pending', '2026-05-20', '2026-05-23', 'Sepatu kulit hitam');
