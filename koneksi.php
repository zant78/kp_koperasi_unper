<?php
// Konfigurasi Database (Sesuaikan dengan setup XAMPP/server Anda)
$host = "localhost"; // Cek di panel hosting, kadang perlu alamat IP atau hostname spesifik (misal: sql302.epizy.com)
$user = "root";      // GANTI dengan 'MySQL Username' dari panel hosting (misal: epiz_34567890)
$pass = "";          // GANTI dengan 'MySQL Password' atau password akun hosting Anda
$db_name = "koperasi_penjualan"; // GANTI dengan nama database lengkap di hosting (misal: epiz_34567890_koperasi)

// Membuat koneksi menggunakan mysqli
$koneksi = new mysqli($host, $user, $pass, $db_name);

// Cek koneksi
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// Mengatur karakter set ke utf8
$koneksi->set_charset("utf8");
?>