<?php
session_start();
if (!isset($_SESSION['login'])) {
    exit('Akses ditolak. Silakan login terlebih dahulu.');
}
include 'koneksi.php';

// --- FILTER DATA (Sama seperti di laporan_stok.php) ---
$tanggal_mulai = isset($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : '';
$tanggal_selesai = isset($_GET['tanggal_selesai']) ? $_GET['tanggal_selesai'] : '';
$jenis_transaksi = isset($_GET['jenis']) ? $_GET['jenis'] : '';

// --- QUERY DATA ---
$sql = "SELECT r.tanggal, b.nama_barang, b.kode_barcode, r.jenis_transaksi, r.jumlah, r.keterangan, u.nama_lengkap 
        FROM riwayat_stok r
        JOIN barang b ON r.id_barang = b.id_barang
        LEFT JOIN pengguna u ON r.id_pengguna = u.id_pengguna";

$conditions = [];
$params = [];
$types = "";

if (!empty($tanggal_mulai)) {
    $conditions[] = "DATE(r.tanggal) >= ?";
    $params[] = $tanggal_mulai;
    $types .= "s";
}
if (!empty($tanggal_selesai)) {
    $conditions[] = "DATE(r.tanggal) <= ?";
    $params[] = $tanggal_selesai;
    $types .= "s";
}
if (!empty($jenis_transaksi)) {
    $conditions[] = "r.jenis_transaksi = ?";
    $params[] = $jenis_transaksi;
    $types .= "s";
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY r.tanggal DESC";

$stmt = $koneksi->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Set header HTTP untuk mengunduh file CSV
$filename = "laporan_riwayat_stok_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Buka output stream PHP
$output = fopen('php://output', 'w');

// Tulis baris header CSV
fputcsv($output, ['Waktu', 'Nama Barang', 'Kode Barcode', 'Jenis Transaksi', 'Jumlah', 'Keterangan', 'Oleh Pengguna']);

// Loop melalui hasil query dan tulis setiap baris ke file CSV
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['tanggal'],
            $row['nama_barang'],
            $row['kode_barcode'],
            ucfirst($row['jenis_transaksi']),
            $row['jumlah'],
            $row['keterangan'],
            $row['nama_lengkap'] ?? 'Sistem'
        ]);
    }
}

fclose($output);
$koneksi->close();
exit;