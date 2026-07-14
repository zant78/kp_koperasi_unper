<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

$id_penjualan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_penjualan === 0) {
    die("ID Penjualan tidak valid.");
}

// Ambil data header penjualan, termasuk uang bayar dan kembalian
$stmt_penjualan = $koneksi->prepare("SELECT p.id_penjualan, p.id_harian, p.tanggal_penjualan, p.total_bayar, p.uang_bayar, p.kembalian, p.waktu_input, u.nama_lengkap 
                                     FROM penjualan p 
                                     LEFT JOIN pengguna u ON p.id_pengguna = u.id_pengguna 
                                     WHERE p.id_penjualan = ?");
$stmt_penjualan->bind_param("i", $id_penjualan);
$stmt_penjualan->execute();
$result_penjualan = $stmt_penjualan->get_result();
$penjualan = $result_penjualan->fetch_assoc();

if (!$penjualan) {
    die("Data transaksi tidak ditemukan.");
}

// Ambil data detail penjualan
$stmt_detail = $koneksi->prepare("SELECT dp.jumlah_beli, dp.harga_satuan, dp.subtotal, b.nama_barang 
                                   FROM detail_penjualan dp 
                                   JOIN barang b ON dp.id_barang = b.id_barang 
                                   WHERE dp.id_penjualan = ?");
$stmt_detail->bind_param("i", $id_penjualan);
$stmt_detail->execute();
$result_detail = $stmt_detail->get_result();

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi #<?php echo $penjualan['id_penjualan']; ?></title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="struk-body">

<div class="container">
    <div class="header">
        <h2>📄 Detail Transaksi Penjualan</h2>
    </div>

    <div class="invoice-header">
        <img src="assets/img/background.png" alt="Logo Koperasi" class="logo">
        <h1>Koperasi Mahasiswa</h1>
        <p>Universitas Perjuangan<br>Jl. Perjuangan No. 1, Majalengka</p>
    </div>

    <div class="transaction-summary">
        <div class="summary-item">
            <strong>ID Transaksi:</strong>
            <span>#<?php echo date('dmy', strtotime($penjualan['tanggal_penjualan'])) . '-' . $penjualan['id_harian']; ?></span>
        </div>
        <div class="summary-item">
            <strong>Tanggal:</strong>
            <span><?php echo date('d F Y, H:i', strtotime($penjualan['waktu_input'])); ?></span>
        </div>
        <div class="summary-item">
            <strong>Kasir:</strong>
            <span><?php echo htmlspecialchars($penjualan['nama_lengkap']); ?></span>
        </div>
    </div>

    <h3>Barang yang Dibeli:</h3>
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Barang</th>
                <th class="right-align">Harga Satuan</th>
                <th class="center-align">Jumlah</th>
                <th class="right-align">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; while ($item = $result_detail->fetch_assoc()): ?>
            <tr>
                <td class="center-align"><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                <td class="right-align">Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                <td class="center-align"><?php echo $item['jumlah_beli']; ?></td>
                <td class="right-align">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="4">TOTAL BELANJA</td>
                <td class="right-align">Rp <?php echo number_format($penjualan['total_bayar'], 0, ',', '.'); ?></td>
            </tr>
            <tr class="total-row">
                <td colspan="4">UANG BAYAR (TUNAI)</td>
                <td class="right-align">Rp <?php echo number_format($penjualan['uang_bayar'], 0, ',', '.'); ?></td>
            </tr>
            <tr class="total-row">
                <td colspan="4">KEMBALIAN</td>
                <td class="right-align">Rp <?php echo number_format($penjualan['kembalian'], 0, ',', '.'); ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="print-actions">
        <button onclick="window.print()">Cetak Ulang</button>
        <a href="input_penjualan.php">Kembali ke Transaksi</a>
    </div>
</div>

<script>
    // Panggil dialog cetak secara otomatis saat halaman dimuat
    window.onload = function() {
        setTimeout(function() {
            window.print();
        }, 800); // Delay 0.8 detik agar halaman termuat sempurna sebelum cetak
    };

    // Otomatis tutup tab setelah dialog cetak ditutup (Selesai/Cancel)
    window.onafterprint = function() {
        window.close();
    };
</script>

</body>
</html>