<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

// --- FILTER DATA ---
$tanggal_mulai = isset($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : '';
$tanggal_selesai = isset($_GET['tanggal_selesai']) ? $_GET['tanggal_selesai'] : '';
$jenis_transaksi = isset($_GET['jenis']) ? $_GET['jenis'] : '';

// --- QUERY DATA ---
$sql = "SELECT r.*, b.nama_barang, b.kode_barcode, u.nama_lengkap 
        FROM riwayat_stok r
        JOIN barang b ON r.id_barang = b.id_barang
        LEFT JOIN pengguna u ON r.id_pengguna = u.id_pengguna";

$conditions = [];
$params = [];
$types = "";

if (!empty($tanggal_mulai)) {
    $conditions[] = "DATE(r.tanggal) >= ?";
    $params[] = $tanggal_mulai;
    $types .= "s";
}
if (!empty($tanggal_selesai)) {
    $conditions[] = "DATE(r.tanggal) <= ?";
    $params[] = $tanggal_selesai;
    $types .= "s";
}
if (!empty($jenis_transaksi)) {
    $conditions[] = "r.jenis_transaksi = ?";
    $params[] = $jenis_transaksi;
    $types .= "s";
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY r.tanggal DESC";

$stmt = $koneksi->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Riwayat Stok</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <a href="kelola_barang.php">← Kembali ke Kelola Barang</a>
        <a href="barang_masuk.php">📥 Input Barang Masuk</a>
        <a href="barang_keluar.php">📤 Input Barang Keluar</a>
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2>📋 Laporan Riwayat Stok (Masuk & Keluar)</h2>
    </div>

    <form method="GET" action="laporan_stok.php" class="filter-form" style="margin-bottom: 20px; display: flex; gap: 10px; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label for="tanggal_mulai">Dari Tanggal:</label>
            <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="<?php echo htmlspecialchars($tanggal_mulai); ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="tanggal_selesai">Sampai Tanggal:</label>
            <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="<?php echo htmlspecialchars($tanggal_selesai); ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="jenis">Jenis:</label>
            <select id="jenis" name="jenis" style="padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                <option value="">Semua</option>
                <option value="masuk" <?php echo ($jenis_transaksi == 'masuk') ? 'selected' : ''; ?>>Masuk (Restock)</option>
                <option value="keluar" <?php echo ($jenis_transaksi == 'keluar') ? 'selected' : ''; ?>>Keluar (Rusak/Lainnya)</option>
            </select>
        </div>
        <button type="submit" style="padding: 10px 20px;">Filter</button>
        <a href="laporan_stok.php" class="clear-search" style="padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px;">Reset</a>
        <a href="cetak_laporan_riwayat.php?tanggal_mulai=<?php echo htmlspecialchars($tanggal_mulai); ?>&tanggal_selesai=<?php echo htmlspecialchars($tanggal_selesai); ?>&jenis=<?php echo htmlspecialchars($jenis_transaksi); ?>" style="padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;" target="_blank">🖨️ Cetak / Simpan PDF</a>
    </form>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Waktu</th>
                <th>Nama Barang</th>
                <th class="center-align">Jenis</th>
                <th class="center-align">Jumlah</th>
                <th>Keterangan</th>
                <th>Oleh</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td class="center-align"><?php echo $no++; ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal'])); ?></td>
                <td><?php echo htmlspecialchars($row['nama_barang']); ?> <br> <small style="color:#888;"><?php echo htmlspecialchars($row['kode_barcode']); ?></small></td>
                <td class="center-align">
                    <span style="padding: 5px 10px; border-radius: 5px; color: white; background-color: <?php echo ($row['jenis_transaksi'] == 'masuk') ? '#28a745' : '#dc3545'; ?>;">
                        <?php echo ucfirst($row['jenis_transaksi']); ?>
                    </span>
                </td>
                <td class="center-align"><strong><?php echo $row['jumlah']; ?></strong></td>
                <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                <td><?php echo htmlspecialchars($row['nama_lengkap'] ?? 'Sistem'); ?></td>
            </tr>
            <?php endwhile; ?>
            <?php if ($result->num_rows == 0): ?>
                <tr><td colspan="7" class="center-align">Tidak ada data riwayat stok.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>