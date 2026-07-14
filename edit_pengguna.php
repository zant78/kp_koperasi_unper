<?php
session_start();
if (!isset($_SESSION['login']) || strtolower($_SESSION['level']) !== 'manajer') {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

$id_pengguna = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pengguna = null;
$pesan_error = '';

if ($id_pengguna <= 0) {
    header('Location: kelola_pengguna.php');
    exit;
}

// Proses update data saat form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_pengguna_update = (int)$_POST['id_pengguna'];
    $nama_lengkap = $koneksi->real_escape_string(trim($_POST['nama_lengkap']));
    $username = $koneksi->real_escape_string(trim($_POST['username']));
    $email = $koneksi->real_escape_string(trim($_POST['email']));
    $password = $_POST['password']; // Bisa kosong
    $level = $_POST['level'];

    if (empty($nama_lengkap) || empty($username) || empty($email) || !in_array($level, ['Manajer', 'Kasir', 'Anggota', 'Pembeli'])) {
        $pesan_error = "Nama lengkap, username, email, dan level harus diisi.";
    } else {
        // Cek duplikasi username (jika username diubah)
        $stmt_check = $koneksi->prepare("SELECT id_pengguna FROM pengguna WHERE username = ? AND id_pengguna != ?");
        $stmt_check->bind_param("si", $username, $id_pengguna_update);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $pesan_error = "Username '<strong>" . htmlspecialchars($username) . "</strong>' sudah digunakan.";
        } else {
            if (!empty($password)) {
                // Jika password diisi, update password
                $password_hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt_update = $koneksi->prepare("UPDATE pengguna SET nama_lengkap = ?, username = ?, email = ?, password = ?, level = ? WHERE id_pengguna = ?");
                $stmt_update->bind_param("sssssi", $nama_lengkap, $username, $email, $password_hashed, $level, $id_pengguna_update);
            } else {
                // Jika password kosong, jangan update password
                $stmt_update = $koneksi->prepare("UPDATE pengguna SET nama_lengkap = ?, username = ?, email = ?, level = ? WHERE id_pengguna = ?");
                $stmt_update->bind_param("ssssi", $nama_lengkap, $username, $email, $level, $id_pengguna_update);
            }

            if ($stmt_update->execute()) {
                $_SESSION['pesan'] = "✅ Data pengguna **" . htmlspecialchars($nama_lengkap) . "** berhasil diperbarui!";
                header('Location: kelola_pengguna.php');
                exit;
            } else {
                $pesan_error = "🛑 Gagal memperbarui pengguna: " . $stmt_update->error;
            }
            $stmt_update->close();
        }
        $stmt_check->close();
    }
}

// Ambil data pengguna untuk ditampilkan di form
$stmt_get = $koneksi->prepare("SELECT nama_lengkap, username, email, level FROM pengguna WHERE id_pengguna = ?");
$stmt_get->bind_param("i", $id_pengguna);
$stmt_get->execute();
$result = $stmt_get->get_result();
if ($result->num_rows === 1) {
    $pengguna = $result->fetch_assoc();
} else {
    $_SESSION['pesan'] = "🛑 Pengguna tidak ditemukan.";
    header('Location: kelola_pengguna.php');
    exit;
}
$stmt_get->close();
$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengguna</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h2>✏️ Edit Data Pengguna</h2>
    </div>
    <a href="kelola_pengguna.php" class="nav-link">← Batal dan Kembali</a>
    <?php if ($pesan_error): ?><p class="msg-error"><?php echo $pesan_error; ?></p><?php endif; ?>

    <form method="POST" action="edit_pengguna.php?id=<?php echo $id_pengguna; ?>">
        <input type="hidden" name="id_pengguna" value="<?php echo $id_pengguna; ?>">
        <div class="form-group">
            <label for="nama_lengkap">Nama Lengkap:</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($pengguna['nama_lengkap']); ?>" required>
        </div>
        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($pengguna['username']); ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($pengguna['email'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label for="password">Password Baru:</label>
            <input type="password" id="password" name="password" placeholder="Kosongkan jika tidak ingin diubah">
        </div>
        <div class="form-group">
            <label for="level">Level:</label>
            <select id="level" name="level" required>
                <option value="Manajer" <?php echo ($pengguna['level'] == 'Manajer') ? 'selected' : ''; ?>>Manajer</option>
                <option value="Kasir" <?php echo ($pengguna['level'] == 'Kasir') ? 'selected' : ''; ?>>Kasir</option>
                <option value="Anggota" <?php echo ($pengguna['level'] == 'Anggota') ? 'selected' : ''; ?>>Anggota</option>
                <option value="Pembeli" <?php echo ($pengguna['level'] == 'Pembeli') ? 'selected' : ''; ?>>Pembeli</option>
            </select>
        </div>
        <button type="submit" class="btn-submit">Simpan Perubahan</button>
    </form>
</div>
</body>
</html>