<?php
session_start();
if (!isset($_SESSION['login']) || strtolower($_SESSION['level']) !== 'manajer') {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

$id_pengguna = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_pengguna > 0) {
    // Mencegah pengguna menghapus akunnya sendiri
    if ($id_pengguna == $_SESSION['id_pengguna']) {
        $_SESSION['pesan'] = "🛑 Anda tidak dapat menghapus akun Anda sendiri.";
    } else {
        $stmt = $koneksi->prepare("DELETE FROM pengguna WHERE id_pengguna = ?");
        $stmt->bind_param("i", $id_pengguna);
        if ($stmt->execute()) {
            $_SESSION['pesan'] = "✅ Pengguna berhasil dihapus.";
        } else {
            $_SESSION['pesan'] = "🛑 Gagal menghapus pengguna: " . $stmt->error;
        }
        $stmt->close();
    }
} else {
    $_SESSION['pesan'] = "🛑 ID Pengguna tidak valid.";
}

$koneksi->close();
header('Location: kelola_pengguna.php');
exit;