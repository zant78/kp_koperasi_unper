<?php
session_start();
// Hanya Manajer yang boleh melihat log aktivitas
if (!isset($_SESSION['login']) || strtolower($_SESSION['level']) !== 'manajer') {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

// Konfigurasi Paginasi
$items_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page);
$offset = ($page - 1) * $items_per_page;

// Hitung total data
$sql_count = "SELECT COUNT(*) as total FROM log_aktivitas";
$result_count = $koneksi->query($sql_count);
$total_items = $result_count->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Ambil data log dengan join ke tabel pengguna
$sql = "SELECT l.id_log, l.waktu, l.aktivitas, p.nama_lengkap, p.level 
        FROM log_aktivitas l 
        LEFT JOIN pengguna p ON l.id_pengguna = p.id_pengguna 
        ORDER BY l.waktu DESC 
        LIMIT ? OFFSET ?";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("ii", $items_per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas Sistem</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <a href="laporan_penjualan.php">📈 Kembali ke Laporan</a>
        <a href="kelola_pengguna.php">👤 Kelola Pengguna</a>
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2>📜 Log Aktivitas Pengguna</h2>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th style="width: 20%;">Waktu</th>
                <th style="width: 20%;">Pengguna</th>
                <th style="width: 10%;">Level</th>
                <th>Aktivitas</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = $offset + 1;
            if ($result->num_rows > 0):
                while ($row = $result->fetch_assoc()): 
            ?>
            <tr>
                <td class="center-align"><?php echo $no++; ?></td>
                <td><?php echo date('d/m/Y H:i:s', strtotime($row['waktu'])); ?></td>
                <td>
                    <strong><?php echo htmlspecialchars($row['nama_lengkap'] ?? 'Pengguna Terhapus'); ?></strong>
                </td>
                <td class="center-align">
                    <span style="padding: 3px 8px; border-radius: 4px; font-size: 0.85em; background-color: #eaecf4; color: #5a5c69;">
                        <?php echo htmlspecialchars($row['level'] ?? '-'); ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($row['aktivitas']); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="5" class="center-align">Belum ada aktivitas tercatat.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
        <div class="pagination" style="margin-top: 20px; text-align: center;">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="<?php echo ($i == $page) ? 'active' : ''; ?>" style="display: inline-block; padding: 8px 12px; margin: 0 2px; border: 1px solid #ddd; text-decoration: none; border-radius: 4px; <?php echo ($i == $page) ? 'background-color: #4e73df; color: white;' : 'background-color: white; color: #333;'; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>