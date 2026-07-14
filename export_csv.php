<?php
session_start();
if (!isset($_SESSION['login'])) {
    exit('Akses ditolak. Silakan login terlebih dahulu.');
}
include 'koneksi.php';

// Ambil filter tanggal yang sama dari URL
$tanggal_mulai = isset($_GET['tanggal_mulai']) && !empty($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : '';
$tanggal_selesai = isset($_GET['tanggal_selesai']) && !empty($_GET['tanggal_selesai']) ? $_GET['tanggal_selesai'] : '';

// Bangun query yang sama persis dengan di halaman laporan
$sql = "SELECT 
    p.id_penjualan, 
    p.tanggal_penjualan, 
    p.waktu_input,
    u.nama_lengkap as nama_kasir,
    p.total_bayar
FROM 
    penjualan p
LEFT JOIN 
    pengguna u ON p.id_pengguna = u.id_pengguna
";

$conditions = [];
$params = [];
$types = '';

if ($tanggal_mulai) {
    $conditions[] = "p.tanggal_penjualan >= ?";
    $params[] = $tanggal_mulai;
    $types .= 's';
}
if ($tanggal_selesai) {
    $conditions[] = "p.tanggal_penjualan <= ?";
    $params[] = $tanggal_selesai;
    $types .= 's';
}

if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

$sql .= " ORDER BY p.waktu_input ASC"; // Urutkan dari yang terlama ke terbaru untuk ekspor

$stmt = $koneksi->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Set header HTTP untuk mengunduh file CSV
$filename = "laporan_penjualan_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Buka output stream PHP
$output = fopen('php://output', 'w');

// Tulis baris header CSV
fputcsv($output, ['ID Transaksi', 'Tanggal', 'Waktu', 'Kasir', 'Total Bayar']);

// Loop melalui hasil query dan tulis setiap baris ke file CSV
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['id_penjualan'],
            date('d/m/Y', strtotime($row['tanggal_penjualan'])),
            date('H:i:s', strtotime($row['waktu_input'])),
            $row['nama_kasir'] ?? 'N/A',
            $row['total_bayar'] // Ekspor sebagai angka mentah tanpa format
        ]);
    }
}

fclose($output);
$koneksi->close();
exit;