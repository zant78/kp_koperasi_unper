<?php
// 1. Definisikan password yang ingin di-hash
$password_plain = 'admin123';

// 2. Gunakan fungsi password_hash() untuk membuat hash yang aman
//    PASSWORD_DEFAULT saat ini menggunakan algoritma bcrypt yang sangat kuat
$password_hashed = password_hash($password_plain, PASSWORD_DEFAULT);

// 3. Tampilkan hasilnya
echo "<h3>Password Hashing Result</h3>";
echo "Password Asli: <strong>" . htmlspecialchars($password_plain) . "</strong><br>";
echo "Kode Hash (untuk dimasukkan ke DB): <strong>" . htmlspecialchars($password_hashed) . "</strong><br><br>";
echo "Kode ini siap digunakan di tabel 'pengguna' Anda.";

?>