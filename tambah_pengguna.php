<?php
session_start();
if (!isset($_SESSION['login']) || strtolower($_SESSION['level']) !== 'manajer') {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

$pesan_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_lengkap = $koneksi->real_escape_string(trim($_POST['nama_lengkap']));
    $username = $koneksi->real_escape_string(trim($_POST['username']));
    $password = $_POST['password'];
    $email = $koneksi->real_escape_string(trim($_POST['email']));
    $level = $_POST['level'];

    if (empty($nama_lengkap) || empty($username) || empty($password) || empty($email) || !in_array($level, ['Manajer', 'Kasir', 'Anggota', 'Pembeli'])) {
        $pesan_error = "Semua field wajib diisi dengan benar.";
    } else {
        // Cek apakah username sudah ada
        $stmt_check = $koneksi->prepare("SELECT id_pengguna FROM pengguna WHERE username = ?");
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $pesan_error = "Username '<strong>" . htmlspecialchars($username) . "</strong>' sudah digunakan. Silakan pilih username lain.";
        } else {
            $password_hashed = password_hash($password, PASSWORD_DEFAULT);

            $stmt_insert = $koneksi->prepare("INSERT INTO pengguna (nama_lengkap, username, email, password, level) VALUES (?, ?, ?, ?, ?)");
            $stmt_insert->bind_param("sssss", $nama_lengkap, $username, $email, $password_hashed, $level);

            if ($stmt_insert->execute()) {
                $_SESSION['pesan'] = "✅ Pengguna **" . htmlspecialchars($nama_lengkap) . "** berhasil ditambahkan!";
                header('Location: kelola_pengguna.php');
                exit;
            } else {
                $pesan_error = "🛑 Gagal menambahkan pengguna: " . $stmt_insert->error;
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}
$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pengguna Baru</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<div class="container">
    <div class="header">
        <h2>➕ Tambah Pengguna Baru</h2>
    </div>

    <a href="kelola_pengguna.php" class="nav-link">← Batal dan Kembali</a>

    <?php if ($pesan_error): ?>
        <p class="msg-error"><?php echo $pesan_error; ?></p>
    <?php endif; ?>

    <form method="POST" action="tambah_pengguna.php">
        <div class="form-group">
            <label for="nama_lengkap">Nama Lengkap:</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" required>
        </div>
        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
            <label for="level">Level:</label>
            <select id="level" name="level" required>
                <option value="Manajer">Manajer</option>
                <option value="Kasir">Kasir</option>
                <option value="Anggota">Anggota</option>
                <option value="Pembeli">Pembeli</option>
            </select>
        </div>
        <button type="submit" class="btn-submit">Simpan Pengguna</button>
    </form>
</div>

</body>
</html>