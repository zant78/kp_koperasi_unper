<?php
session_start();
include 'koneksi.php';

$error = '';

if (isset($_SESSION['login'])) {
    header('Location: input_penjualan.php');
    exit;
}

if (isset($_POST['login'])) {
    $username = $koneksi->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    $stmt = $koneksi->prepare("SELECT id_pengguna, password, nama_lengkap, level FROM pengguna WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['login'] = true;
            $_SESSION['id_pengguna'] = $user['id_pengguna'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['level'] = $user['level'];
            
            // --- LOG AKTIVITAS: LOGIN ---
            $id_pengguna_log = $user['id_pengguna'];
            $aktivitas_log = "Login ke sistem";
            $stmt_log = $koneksi->prepare("INSERT INTO log_aktivitas (id_pengguna, aktivitas) VALUES (?, ?)");
            $stmt_log->bind_param("is", $id_pengguna_log, $aktivitas_log);
            $stmt_log->execute();
            // ----------------------------

            // Redirect berdasarkan level
            if (strtolower($user['level']) === 'pembeli') {
                header('Location: katalog.php');
            } else {
                header('Location: input_penjualan.php');
            }
            exit;
        } else {
            $error = "Username atau password salah.";
        }
    } else {
        $error = "Username atau password salah.";
    }
    $stmt->close();
}
$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem Penjualan</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="login-page-body">
    <div class="login-box">
        <img src="assets/img/unper.png" alt="Logo Koperasi" class="login-logo">
        <h2>Login Koperasi Mahasiswa</h2>
        <?php if ($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>
        <form method="POST" action="login.php">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Masuk</button>
        </form>
    </div>
</body>
</html>