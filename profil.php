<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
// Tambahan: Kasir dan Pembeli tidak boleh mengakses halaman ini
if (strtolower($_SESSION['level']) === 'kasir') {
    header('Location: input_penjualan.php'); // Redirect ke halaman utama
    exit;
}
if (strtolower($_SESSION['level']) === 'pembeli') {
    header('Location: katalog.php'); // Redirect ke katalog
    exit;
}
include 'koneksi.php';

$pesan_error = '';
$pesan_sukses = '';
$id_pengguna = $_SESSION['id_pengguna'];

// Ambil data pengguna saat ini untuk ditampilkan di form
$stmt_user = $koneksi->prepare("SELECT nama_lengkap, username, email FROM pengguna WHERE id_pengguna = ?");
$stmt_user->bind_param("i", $id_pengguna);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil data dari form
    $nama_lengkap = $koneksi->real_escape_string(trim($_POST['nama_lengkap']));
    $email = $koneksi->real_escape_string(trim($_POST['email']));

    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password'];

    // Validasi dasar
    if (empty($nama_lengkap) || empty($email)) {
        $pesan_error = "Nama lengkap dan email wajib diisi.";
    } else {
        // Update informasi dasar (nama dan email)
        $stmt_update_profile = $koneksi->prepare("UPDATE pengguna SET nama_lengkap = ?, email = ? WHERE id_pengguna = ?");
        $stmt_update_profile->bind_param("ssi", $nama_lengkap, $email, $id_pengguna);
        $stmt_update_profile->execute();
        $stmt_update_profile->close();

        $pesan_sukses = "✅ Profil Anda berhasil diperbarui!";
        $_SESSION['nama_lengkap'] = $nama_lengkap; // Update nama di session

        // Proses perubahan password jika field diisi
        if (!empty($password_lama) || !empty($password_baru) || !empty($konfirmasi_password)) {
            if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
                $pesan_error = "Untuk mengubah password, semua field password wajib diisi.";
                $pesan_sukses = ''; // Hapus pesan sukses jika ada error password
            } elseif ($password_baru !== $konfirmasi_password) {
                $pesan_error = "Password baru dan konfirmasi password tidak cocok.";
                $pesan_sukses = '';
            } else {
                // Ambil password saat ini dari database
                $stmt_pass = $koneksi->prepare("SELECT password FROM pengguna WHERE id_pengguna = ?");
                $stmt_pass->bind_param("i", $id_pengguna);
                $stmt_pass->execute();
                $user_pass = $stmt_pass->get_result()->fetch_assoc();
                $stmt_pass->close();

                // Verifikasi password lama
                if ($user_pass && password_verify($password_lama, $user_pass['password'])) {
                    $password_baru_hashed = password_hash($password_baru, PASSWORD_DEFAULT);
                    $stmt_update_pass = $koneksi->prepare("UPDATE pengguna SET password = ? WHERE id_pengguna = ?");
                    $stmt_update_pass->bind_param("si", $password_baru_hashed, $id_pengguna);
                    $stmt_update_pass->execute();
                    $stmt_update_pass->close();
                    $pesan_sukses .= " Dan password Anda juga berhasil diperbarui!";
                } else {
                    $pesan_error = "Password lama yang Anda masukkan salah.";
                    $pesan_sukses = '';
                }
            }
        }

        // Muat ulang data pengguna setelah update
        $stmt_user = $koneksi->prepare("SELECT nama_lengkap, username, email FROM pengguna WHERE id_pengguna = ?");
        $stmt_user->bind_param("i", $id_pengguna);
        $stmt_user->execute();
        $user_data = $stmt_user->get_result()->fetch_assoc();
        $stmt_user->close();
    }
}

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <a href="input_penjualan.php">🧾 Kembali ke Transaksi</a>
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2>👤 Profil Saya</h2>
    </div>

    <?php if ($pesan_sukses): ?><p class="msg-success"><?php echo $pesan_sukses; ?></p><?php endif; ?>
    <?php if ($pesan_error): ?><p class="msg-error"><?php echo $pesan_error; ?></p><?php endif; ?>

    <form method="POST" action="profil.php">
        <h3>Informasi Akun</h3>
        <div class="form-group">
            <label for="nama_lengkap">Nama Lengkap:</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($user_data['nama_lengkap']); ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
        </div>
        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_data['username']); ?>" readonly style="background-color: #e9ecef;">
        </div>

        <hr style="margin: 30px 0;">
        <h3>Ubah Password (Opsional)</h3>
        <p style="font-size: 14px; color: #555; margin-top: -10px; margin-bottom: 15px;">Kosongkan bagian ini jika Anda tidak ingin mengubah password.</p>
        <div class="form-group">
            <label for="password_lama">Password Lama:</label>
            <input type="password" id="password_lama" name="password_lama">
        </div>
        <div class="form-group">
            <label for="password_baru">Password Baru:</label>
            <input type="password" id="password_baru" name="password_baru">
        </div>
        <div class="form-group">
            <label for="konfirmasi_password">Konfirmasi Password Baru:</label>
            <input type="password" id="konfirmasi_password" name="konfirmasi_password">
        </div>
        <button type="submit" class="btn-submit">Simpan Perubahan</button>
    </form>
</div>

</body>
</html>