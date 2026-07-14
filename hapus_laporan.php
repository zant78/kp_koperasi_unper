<?php
session_start();

// 1. Keamanan: Pastikan hanya Manajer yang bisa mengakses
if (!isset($_SESSION['login']) || strtolower($_SESSION['level']) !== 'manajer') {
    $_SESSION['pesan'] = "🛑 Anda tidak memiliki hak akses untuk melakukan tindakan ini.";
    header('Location: laporan_penjualan.php');
    exit;
}

include 'koneksi.php';

$koneksi->begin_transaction();

try {
    // 2. Kosongkan tabel detail_penjualan terlebih dahulu
    $koneksi->query("DELETE FROM detail_penjualan");

    // 3. Kosongkan tabel penjualan
    $koneksi->query("DELETE FROM penjualan");

    // 4. Atur ulang Auto Increment agar ID kembali ke 1
    $koneksi->query("ALTER TABLE penjualan AUTO_INCREMENT = 1");
    $koneksi->query("ALTER TABLE detail_penjualan AUTO_INCREMENT = 1");

    // Jika semua berhasil, commit transaksi
    $koneksi->commit();
    $_SESSION['pesan'] = "✅ Semua data laporan penjualan berhasil dihapus dan direset.";

} catch (mysqli_sql_exception $e) {
    // Jika ada error, batalkan semua perubahan
    $koneksi->rollback();
    $_SESSION['pesan'] = "🛑 Gagal mereset laporan: " . $e->getMessage();
}

$koneksi->close();
header('Location: laporan_penjualan.php');
exit;