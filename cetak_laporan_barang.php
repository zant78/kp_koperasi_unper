<?php
session_start();
if (!isset($_SESSION['login'])) {
    exit('Akses ditolak. Silakan login terlebih dahulu.');
}
include 'koneksi.php';

// Query data barang
$sql = "SELECT kode_barcode, nama_barang, kategori, stok, harga_jual, nama_vendor FROM barang ORDER BY stok ASC, nama_barang ASC";
$result = $koneksi->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok Barang</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        h2, h3 { text-align: center; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 5px; text-align: left; }
        th { background-color: #f2f2f2; text-align: center; }
        .center { text-align: center; }
        .right { text-align: right; }
        @media print {
            @page { size: landscape; margin: 10mm; } /* Cetak Landscape */
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">

    <div style="border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; display: flex; align-items: center; justify-content: center;">
        <img src="assets/img/background.png" style="height: 80px; width: auto; margin-right: 20px;" alt="Logo Koperasi">
        <div style="text-align: center;">
            <h2 style="margin: 0;">KOPERASI MAHASISWA UNIVERSITAS PERJUANGAN</h2>
            <h3 style="margin: 5px 0;">LAPORAN STOK BARANG</h3>
            <p style="margin: 0;">Per Tanggal: <?php echo date('d F Y'); ?></p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th>Kode Barcode</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Vendor</th>
                <th>Harga Jual</th>
                <th>Stok</th>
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
                <td><?php echo htmlspecialchars($row['kode_barcode']); ?></td>
                <td><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                <td><?php echo htmlspecialchars($row['kategori'] ?? '-'); ?></td>
                <td><?php echo htmlspecialchars($row['nama_vendor'] ?? '-'); ?></td>
                <td class="right">Rp <?php echo number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                <td class="center"><?php echo $row['stok']; ?></td>
            </tr>
            <?php 
                endwhile;
            else:
            ?>
            <tr><td colspan="7" class="center">Tidak ada data barang.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="no-print" style="margin-top: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer;">Cetak / Simpan PDF</button>
    </div>

</body>
</html>
<?php $koneksi->close(); ?>