<?php
session_start();

// Keamanan: Pastikan hanya Manajer yang bisa mengakses
if (!isset($_SESSION['login']) || strtolower($_SESSION['level']) !== 'manajer') {
    $_SESSION['pesan'] = "🛑 Anda tidak memiliki hak akses untuk melakukan tindakan ini.";
    header('Location: laporan_penjualan.php');
    exit;
}

// Tentukan nama file untuk menyimpan titik reset
$reset_point_file = 'barang_terlaris_reset_point.txt';

// Tulis timestamp saat ini ke dalam file. Ini akan menimpa isinya.
file_put_contents($reset_point_file, time());

$_SESSION['pesan'] = "✅ Data 'Barang Terlaris' telah berhasil direset. Perhitungan akan dimulai dari sekarang.";
header('Location: laporan_penjualan.php');
exit;