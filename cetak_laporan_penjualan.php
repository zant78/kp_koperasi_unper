<?php
session_start();
if (!isset($_SESSION['login'])) {
    exit('Akses ditolak. Silakan login terlebih dahulu.');
}
include 'koneksi.php';

// Ambil filter
$tanggal_mulai = isset($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : '';
$tanggal_selesai = isset($_GET['tanggal_selesai']) ? $_GET['tanggal_selesai'] : '';

// Query Laporan
$sql = "SELECT p.id_penjualan, p.id_harian, p.tanggal_penjualan, p.waktu_input, u.nama_lengkap as nama_kasir, p.total_bayar
        FROM penjualan p
        LEFT JOIN pengguna u ON p.id_pengguna = u.id_pengguna";

$conditions = [];
$params = [];
$types = '';

if ($tanggal_mulai) {
    $conditions[] = "p.tanggal_penjualan >= ?";
    $params[] = $tanggal_mulai;
    $types .= 's';
}
if ($tanggal_selesai) {
    $conditions[] = "p.tanggal_penjualan <= ?";
    $params[] = $tanggal_selesai;
    $types .= 's';
}

if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

$sql .= " ORDER BY p.waktu_input ASC";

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
    <title>Laporan Penjualan</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        h2, h3 { text-align: center; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 5px; text-align: left; }
        th { background-color: #f2f2f2; text-align: center; }
        .center { text-align: center; }
        .right { text-align: right; }
        @media print {
            @page { size: portrait; margin: 10mm; }
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">

    <div style="border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; display: flex; align-items: center; justify-content: center;">
        <img src="assets/img/background.png" style="height: 80px; width: auto; margin-right: 20px;" alt="Logo Koperasi">
        <div style="text-align: center;">
            <h2 style="margin: 0;">KOPERASI MAHASISWA UNIVERSITAS PERJUANGAN</h2>
            <h3 style="margin: 5px 0;">LAPORAN PENJUALAN</h3>
            <?php if($tanggal_mulai || $tanggal_selesai): ?>
                <p style="margin: 0;">Periode: <?php echo ($tanggal_mulai ? date('d/m/Y', strtotime($tanggal_mulai)) : 'Awal') . ' s/d ' . ($tanggal_selesai ? date('d/m/Y', strtotime($tanggal_selesai)) : 'Akhir'); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th>ID Transaksi</th>
                <th>Tanggal & Waktu</th>
                <th>Kasir</th>
                <th>Total Bayar</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            $grand_total = 0;
            if ($result && $result->num_rows > 0):
                while ($row = $result->fetch_assoc()): 
                    $grand_total += $row['total_bayar'];
            ?>
            <tr>
                <td class="center"><?php echo $no++; ?></td>
                <td class="center"><?php echo date('dmy', strtotime($row['tanggal_penjualan'])) . '-' . $row['id_harian']; ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($row['waktu_input'])); ?></td>
                <td><?php echo htmlspecialchars($row['nama_kasir'] ?? '-'); ?></td>
                <td class="right">Rp <?php echo number_format($row['total_bayar'], 0, ',', '.'); ?></td>
            </tr>
            <?php endwhile; ?>
            <tr>
                <th colspan="4" class="right">GRAND TOTAL</th>
                <th class="right">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></th>
            </tr>
            <?php else: ?>
            <tr><td colspan="5" class="center">Tidak ada data penjualan.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>