<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

$id_penjualan = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$header_penjualan = null;
$detail_penjualan = [];
$total_item = 0;
$error_msg = null;

if ($id_penjualan > 0) {
    $stmt_header = $koneksi->prepare("
        SELECT 
            p.id_penjualan, p.id_harian, p.tanggal_penjualan, p.total_bayar, p.uang_bayar, p.kembalian, p.waktu_input,
            u.nama_lengkap as nama_kasir
        FROM 
            penjualan p
        LEFT JOIN pengguna u ON p.id_pengguna = u.id_pengguna
        WHERE p.id_penjualan = ?
    ");
    $stmt_header->bind_param("i", $id_penjualan);
    $stmt_header->execute();
    $result_header = $stmt_header->get_result();
    if ($result_header->num_rows > 0) {
        $header_penjualan = $result_header->fetch_assoc();
    } else {
        $error_msg = "Transaksi tidak ditemukan.";
    }
    $stmt_header->close();

    $stmt_detail = $koneksi->prepare("
        SELECT 
            dp.jumlah_beli, 
            dp.harga_satuan, 
            dp.subtotal, 
            b.nama_barang
        FROM detail_penjualan dp
        JOIN barang b ON dp.id_barang = b.id_barang
        WHERE dp.id_penjualan = ?
    ");
    $stmt_detail->bind_param("i", $id_penjualan);
    $stmt_detail->execute();
    $result_detail = $stmt_detail->get_result();
    while ($row = $result_detail->fetch_assoc()) {
        $detail_penjualan[] = $row;
        $total_item += $row['jumlah_beli'];
    }
    $stmt_detail->close();
} else {
    $error_msg = "ID Transaksi tidak valid.";
}

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi #<?php echo $id_penjualan; ?></title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<div class="container">
    <div class="header">
        <h2>🧾 Detail Penjualan</h2>
    </div>

    <a href="laporan_penjualan.php" class="back-link">← Kembali ke Laporan Penjualan</a>

    <?php if ($error_msg): ?>
        <p class="msg-error"><?php echo $error_msg; ?></p>
    <?php elseif ($header_penjualan): ?>
        <div class="transaction-summary">
            <div class="summary-item">
                <strong>ID Transaksi:</strong>
                <span>#<?php echo date('dmy', strtotime($header_penjualan['tanggal_penjualan'])) . '-' . $header_penjualan['id_harian']; ?></span>
            </div>
            <div class="summary-item">
                <strong>Tanggal:</strong>
                <span><?php echo date('d F Y, H:i', strtotime($header_penjualan['waktu_input'])); ?></span>
            </div>
            <div class="summary-item">
                <strong>Kasir:</strong>
                <span><?php echo htmlspecialchars($header_penjualan['nama_kasir'] ?? 'N/A'); ?></span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="center-align">#</th>
                    <th>Nama Barang</th>
                    <th class="center-align">Qty</th>
                    <th class="right-align">Harga Satuan</th>
                    <th class="right-align">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($detail_penjualan as $detail): ?>
                    <tr>
                        <td class="center-align"><?php echo $no++; ?></td>
                        <td><?php echo $detail['nama_barang']; ?></td>
                        <td class="center-align"><?php echo $detail['jumlah_beli']; ?></td>
                        <td class="right-align">Rp <?php echo number_format($detail['harga_satuan'], 0, ',', '.'); ?></td>
                        <td class="right-align">Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="4">UANG BAYAR (TUNAI)</td>
                    <td class="right-align">Rp <?php echo number_format($header_penjualan['uang_bayar'], 0, ',', '.'); ?></td>
                </tr>
                <tr class="total-row">
                    <td colspan="4">KEMBALIAN</td>
                    <td class="right-align">Rp <?php echo number_format($header_penjualan['kembalian'], 0, ',', '.'); ?></td>
                </tr>
            </tfoot>
        </table>
    <?php endif; ?>

</div>
</body>
</html>