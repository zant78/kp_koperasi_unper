<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['login'])) {
    echo json_encode(['error' => 'Sesi tidak valid. Silakan login kembali.']);
    exit;
}

include 'koneksi.php';

$barcode = isset($_GET['barcode']) ? trim($_GET['barcode']) : '';

if (empty($barcode)) {
    echo json_encode(['error' => 'Kode barcode tidak boleh kosong.']);
    exit;
}

$search_keyword = "%" . $barcode . "%";

$stmt = $koneksi->prepare("SELECT 
    id_barang, 
    nama_barang, 
    stok,
    -- Logika untuk menentukan harga aktif
    IF(harga_promo > 0 AND CURDATE() BETWEEN promo_mulai AND promo_selesai, harga_promo, harga_jual) AS harga_aktif,
    -- Flag untuk menandai apakah promo aktif dan path gambar
    IF(harga_promo > 0 AND CURDATE() BETWEEN promo_mulai AND promo_selesai, 1, 0) AS is_promo,
    gambar_barang
FROM barang 
WHERE kode_barcode = ? OR nama_barang LIKE ? LIMIT 10");
$stmt->bind_param("ss", $barcode, $search_keyword);
$stmt->execute();
$result = $stmt->get_result();

$matches = [];
if ($result->num_rows > 0) {
    while ($barang = $result->fetch_assoc()) {
        if ($barang['stok'] > 0) {
            // Buat URL gambar yang lengkap di sisi server
            $barang['gambar_url'] = !empty($barang['gambar_barang']) 
                ? 'assets/uploads/barang/' . $barang['gambar_barang'] 
                : 'assets/img/placeholder.png';
            $matches[] = $barang;
        }
    }
}

if (count($matches) > 0) {
    echo json_encode($matches);
} else {
    echo json_encode(['error' => 'Barang dengan kode/nama "' . htmlspecialchars($barcode) . '" tidak ditemukan.']);
}

$stmt->close();
$koneksi->close();