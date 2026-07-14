<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
// Hanya Admin yang boleh mengakses halaman ini
if (strtolower($_SESSION['level']) !== 'manajer') {
    $_SESSION['pesan_error'] = "Anda tidak memiliki hak akses ke halaman ini.";
    header('Location: input_penjualan.php');
    exit;
}
include 'koneksi.php';

$sql_pengguna = "SELECT id_pengguna, nama_lengkap, username, level FROM pengguna ORDER BY nama_lengkap ASC";
$result_pengguna = $koneksi->query($sql_pengguna);

$pesan = '';
if (isset($_SESSION['pesan'])) {
    $pesan = $_SESSION['pesan'];
    unset($_SESSION['pesan']);
}

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Pengguna</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <script>
        function konfirmasiHapus(id) {
            if (confirm('Apakah Anda yakin ingin menghapus pengguna ini?')) {
                window.location.href = 'hapus_pengguna.php?id=' + id;
            }
        }
    </script>
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <a href="input_penjualan.php">🧾 Kembali ke Transaksi</a>
        <a href="tambah_pengguna.php">➕ Tambah Pengguna</a>
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2>👤 Kelola Data Pengguna</h2>
    </div>

    <?php if ($pesan): ?>
        <div class="<?php echo strpos($pesan, 'berhasil') !== false ? 'msg-success' : 'msg-error'; ?>">
            <?php echo $pesan; ?>
        </div>
    <?php endif; ?>

    <a href="tambah_pengguna.php" class="btn-add" style="margin-bottom: 20px; display: inline-block; text-decoration: none;">+ Tambah Pengguna Baru</a>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Lengkap</th>
                <th>Username</th>
                <th>Level</th>
                <th class="center-align">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; while ($data = $result_pengguna->fetch_assoc()): ?>
                <tr>
                    <td class="center-align"><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($data['nama_lengkap']); ?></td>
                    <td><?php echo htmlspecialchars($data['username']); ?></td>
                    <td><?php echo htmlspecialchars($data['level']); ?></td>
                    <td class="center-align">
                        <a href="edit_pengguna.php?id=<?php echo $data['id_pengguna']; ?>" class="action-link">Edit</a>
                        <?php if ($data['id_pengguna'] != $_SESSION['id_pengguna']): // Jangan tampilkan tombol hapus untuk diri sendiri ?>
                            | <a href="#" onclick="konfirmasiHapus(<?php echo $data['id_pengguna']; ?>)" class="action-link-delete">Hapus</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

</body>
</html>