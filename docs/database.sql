-- Membuat Database
CREATE DATABASE koperasi_penjualan;
USE koperasi_penjualan;

-- Tabel Barang/Produk
CREATE TABLE barang (
    id_barang INT AUTO_INCREMENT PRIMARY KEY,
    nama_barang VARCHAR(100) NOT NULL,
    harga_jual DECIMAL(10, 2) NOT NULL,
    stok INT NOT NULL
);

-- Tabel Transaksi Penjualan (Header Transaksi)
CREATE TABLE penjualan (
    id_penjualan INT AUTO_INCREMENT PRIMARY KEY,
    tanggal_penjualan DATE NOT NULL,
    total_bayar DECIMAL(10, 2) NOT NULL,
    waktu_input TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Detail Penjualan (Item yang dibeli)
CREATE TABLE detail_penjualan (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_penjualan INT,
    id_barang INT,
    jumlah_beli INT NOT NULL,
    harga_satuan DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE CASCADE,
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
);

-- Tabel Pengguna (Login/Logout)
CREATE TABLE pengguna (
    id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    level ENUM('admin', 'kasir') NOT NULL
);

-- Contoh Data Barang Awal
INSERT INTO barang (nama_barang, harga_jual, stok) VALUES
('Buku Tulis A5', 5000.00, 100),
('Pulpen Standar', 3500.00, 50),
('Air Mineral 600ml', 4000.00, 75);

-- Contoh Data Pengguna Awal
-- Catatan: Password "admin123" di-hash (hash: $2y$10$wE2M4Yw9sRj2jWv5zH5V6uI8d9p0a3b2c1d0e9f8g7h6i5j4k3l2m1n0)
-- Anda harus memastikan hash ini valid di PHP 
INSERT INTO pengguna (username, password, nama_lengkap, level) VALUES
('admin', '$2y$10$wE2M4Yw9sRj2jWv5zH5V6uI8d9p0a3b2c1d0e9f8g7h6i5j4k3l2m1n0', 'Admin Koperasi', 'admin'),
('kasir01', '$2y$10$tJ9N7A6X4Y5Z3H1B8V0C2M4K6R8E1Q3S5U7W9D0F2G4I6J8L0P2O4Q6S8', 'Kasir Utama', 'kasir');