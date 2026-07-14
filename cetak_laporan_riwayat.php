<?php
session_start();
if (!isset($_SESSION['login'])) {
    exit('Akses ditolak. Silakan login terlebih dahulu.');
}
include 'koneksi.php';

// Filter
$tanggal_mulai = isset($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : '';
$tanggal_selesai = isset($_GET['tanggal_selesai']) ? $_GET['tanggal_selesai'] : '';
$jenis_transaksi = isset($_GET['jenis']) ? $_GET['jenis'] : '';

// Query
$sql = "SELECT r.tanggal, b.nama_barang, b.kode_barcode, r.jenis_transaksi, r.jumlah, r.keterangan, u.nama_lengkap 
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
    <title>Laporan Riwayat Stok</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        h2, h3 { text-align: center; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 5px; text-align: left; }
        th { background-color: #f2f2f2; text-align: center; }
        .center { text-align: center; }
        @media print {
            @page { size: landscape; margin: 10mm; }
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">

    <div style="border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; display: flex; align-items: center; justify-content: center;">
        <img src="assets/img/background.png" style="height: 80px; width: auto; margin-right: 20px;" alt="Logo Koperasi">
        <div style="text-align: center;">
            <h2 style="margin: 0;">KOPERASI MAHASISWA UNIVERSITAS PERJUANGAN</h2>
            <h3 style="margin: 5px 0;">LAPORAN RIWAYAT KELUAR MASUK BARANG</h3>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th>Waktu</th>
                <th>Nama Barang</th>
                <th>Jenis</th>
                <th>Jumlah</th>
                <th>Keterangan</th>
                <th>Oleh</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            if ($result && $result->num_rows > 0):
                while ($row = $result->fetch_assoc()): 
            ?>
            <tr>
                <td class="center"><?php echo $no++; ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal'])); ?></td>
                <td><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                <td class="center"><?php echo ucfirst($row['jenis_transaksi']); ?></td>
                <td class="center"><?php echo $row['jumlah']; ?></td>
                <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                <td><?php echo htmlspecialchars($row['nama_lengkap'] ?? 'Sistem'); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="7" class="center">Tidak ada data riwayat.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>