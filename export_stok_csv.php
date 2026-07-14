<?php
session_start();
if (!isset($_SESSION['login'])) {
    exit('Akses ditolak. Silakan login terlebih dahulu.');
}
include 'koneksi.php';

// Query untuk mengambil semua data barang, diurutkan berdasarkan stok (paling sedikit di atas)
$sql = "SELECT 
    kode_barcode,
    nama_barang,
    stok,
    harga_jual,
    harga_promo,
    promo_mulai,
    promo_selesai,
    nama_vendor,
    contact_person
FROM 
    barang
ORDER BY 
    stok ASC, nama_barang ASC";

$result = $koneksi->query($sql);

// Set header HTTP untuk mengunduh file CSV
$filename = "laporan_stok_barang_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Buka output stream PHP
$output = fopen('php://output', 'w');

// Tulis baris header CSV
fputcsv($output, ['Kode Barcode', 'Nama Barang', 'Stok Saat Ini', 'Harga Jual', 'Harga Promo', 'Promo Mulai', 'Promo Selesai', 'Nama Vendor', 'Contact Person']);

// Loop melalui hasil query dan tulis setiap baris ke file CSV
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['kode_barcode'] ?? '',
            $row['nama_barang'],
            $row['stok'],
            $row['harga_jual'],
            $row['harga_promo'] ?? '',
            $row['promo_mulai'] ?? '',
            $row['promo_selesai'] ?? '',
            $row['nama_vendor'] ?? '',
            $row['contact_person'] ?? ''
        ]);
    }
}

fclose($output);
$koneksi->close();
exit;