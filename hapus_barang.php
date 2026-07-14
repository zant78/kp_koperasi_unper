<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

$id_barang = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_barang > 0) {
    // 1. Keamanan: Pastikan hanya Manajer yang bisa menghapus
    if (strtolower($_SESSION['level']) !== 'manajer') {
        $_SESSION['pesan'] = "🛑 Akses Ditolak: Hanya Manajer yang dapat menghapus barang.";
        header('Location: kelola_barang.php');
        exit;
    }

    // Ambil nama barang sebelum dihapus untuk keperluan Log Aktivitas
    $nama_barang_log = "Barang ID $id_barang";
    $stmt_get = $koneksi->prepare("SELECT nama_barang, kode_barcode FROM barang WHERE id_barang = ?");
    $stmt_get->bind_param("i", $id_barang);
    $stmt_get->execute();
    $res_get = $stmt_get->get_result();
    if ($row_get = $res_get->fetch_assoc()) {
        $nama_barang_log = $row_get['nama_barang'] . " (" . ($row_get['kode_barcode'] ?: 'Tanpa Barcode') . ")";
    }
    $stmt_get->close();

    // 2. Hapus Paksa Data Terkait (Detail Penjualan & Riwayat Stok)
    // Hapus riwayat transaksi barang ini (detail_penjualan)
    $stmt_del_detail = $koneksi->prepare("DELETE FROM detail_penjualan WHERE id_barang = ?");
    $stmt_del_detail->bind_param("i", $id_barang);
    $stmt_del_detail->execute();
    $stmt_del_detail->close();

    // Hapus riwayat stok barang ini (riwayat_stok)
    $stmt_del_riwayat = $koneksi->prepare("DELETE FROM riwayat_stok WHERE id_barang = ?");
    $stmt_del_riwayat->bind_param("i", $id_barang);
    $stmt_del_riwayat->execute();
    $stmt_del_riwayat->close();

    // 3. Hapus Barang Utama
    $stmt_delete = $koneksi->prepare("DELETE FROM barang WHERE id_barang = ?");
    $stmt_delete->bind_param("i", $id_barang);
    if ($stmt_delete->execute()) {
        // Catat ke Log Aktivitas
        $id_pengguna_log = $_SESSION['id_pengguna'];
        $aktivitas = "Menghapus barang: " . $nama_barang_log;
        $stmt_log = $koneksi->prepare("INSERT INTO log_aktivitas (id_pengguna, aktivitas) VALUES (?, ?)");
        $stmt_log->bind_param("is", $id_pengguna_log, $aktivitas);
        $stmt_log->execute();
        $stmt_log->close();

        $_SESSION['pesan'] = "✅ Barang beserta seluruh riwayat laporan penjualannya berhasil dihapus.";
    } else {
        $_SESSION['pesan'] = "🛑 Gagal menghapus barang: " . $stmt_delete->error;
    }
    $stmt_delete->close();
} else {
    $_SESSION['pesan'] = "🛑 ID Barang tidak valid.";
}

$koneksi->close();

// Redirect kembali ke halaman kelola barang
header('Location: kelola_barang.php');
exit;