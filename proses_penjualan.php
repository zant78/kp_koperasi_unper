<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php'; 

$pesan_output = "";
$status_sukses = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $uang_bayar = isset($_POST['uang_bayar']) ? (float)$_POST['uang_bayar'] : 0;

    if (empty($_POST['id_barang']) || empty($_POST['jumlah_beli']) || $uang_bayar <= 0) {
        $pesan_output = "Mohon isi detail barang, jumlah beli, dan uang bayar.";
    } else {
        $id_barang_array = $_POST['id_barang'];
        $jumlah_beli_array = $_POST['jumlah_beli'];
        $tanggal_penjualan = date("Y-m-d");
        $total_transaksi = 0;
        $id_pengguna = $_SESSION['id_pengguna']; // Ambil ID pengguna dari session
        $data_detail = [];

        $koneksi->begin_transaction();

        try {
            if (count($id_barang_array) !== count($jumlah_beli_array)) {
                throw new Exception("Data input tidak konsisten.");
            }

            for ($i = 0; $i < count($id_barang_array); $i++) {
                $id_barang = (int)$id_barang_array[$i];
                $jumlah = (int)$jumlah_beli_array[$i];
                
                if ($id_barang == 0 || $jumlah <= 0) continue; 
                
                $stmt_barang = $koneksi->prepare("SELECT 
                    nama_barang, 
                    stok, 
                    IF(harga_promo > 0 AND CURDATE() BETWEEN promo_mulai AND promo_selesai, harga_promo, harga_jual) AS harga_aktif
                FROM barang 
                WHERE id_barang = ? FOR UPDATE");

                $stmt_barang->bind_param("i", $id_barang);
                $stmt_barang->execute();
                $result = $stmt_barang->get_result();
                
                if ($result->num_rows === 0) {
                    throw new Exception("Barang dengan ID $id_barang tidak ditemukan.");
                }

                $barang = $result->fetch_assoc();
                $nama_barang = $barang['nama_barang'];
                $harga_satuan = $barang['harga_aktif'];
                $stok_saat_ini = $barang['stok'];
                
                if ($jumlah > $stok_saat_ini) {
                    throw new Exception("Stok **$nama_barang** tidak mencukupi. Sisa stok: $stok_saat_ini.");
                }

                $subtotal = $harga_satuan * $jumlah;
                $total_transaksi += $subtotal;
                
                $data_detail[] = [
                    'id_barang' => $id_barang,
                    'nama_barang' => $nama_barang, // Tambahkan nama barang
                    'jumlah' => $jumlah,
                    'harga_satuan' => $harga_satuan,
                    'subtotal' => $subtotal
                ];
            }

            if ($total_transaksi <= 0) {
                throw new Exception("Total transaksi harus lebih dari nol.");
            }

            if ($uang_bayar < $total_transaksi) {
                throw new Exception("Uang bayar (Rp " . number_format($uang_bayar, 0, ',', '.') . ") kurang dari total transaksi (Rp " . number_format($total_transaksi, 0, ',', '.') . ").");
            }
            $kembalian = $uang_bayar - $total_transaksi;

            // --- LOGIKA BARU: HITUNG ID HARIAN ---
            $stmt_id_harian = $koneksi->prepare("SELECT MAX(id_harian) as max_id FROM penjualan WHERE tanggal_penjualan = ?");
            $stmt_id_harian->bind_param("s", $tanggal_penjualan);
            $stmt_id_harian->execute();
            $result_id = $stmt_id_harian->get_result()->fetch_assoc();
            $id_harian_baru = ($result_id['max_id'] ?? 0) + 1;
            $stmt_id_harian->close();
            // --- AKHIR LOGIKA BARU ---

            $stmt_penjualan = $koneksi->prepare("INSERT INTO penjualan (tanggal_penjualan, id_harian, total_bayar, uang_bayar, kembalian, id_pengguna) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_penjualan->bind_param("siddii", $tanggal_penjualan, $id_harian_baru, $total_transaksi, $uang_bayar, $kembalian, $id_pengguna);
            if (!$stmt_penjualan->execute()) {
                throw new Exception("Gagal menyimpan header penjualan: " . $stmt_penjualan->error);
            }
            $id_penjualan_baru = $koneksi->insert_id; 

            foreach ($data_detail as $detail) {
                $stmt_detail = $koneksi->prepare("INSERT INTO detail_penjualan (id_penjualan, id_barang, jumlah_beli, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt_detail->bind_param("iiidd", $id_penjualan_baru, $detail['id_barang'], $detail['jumlah'], $detail['harga_satuan'], $detail['subtotal']);
                
                if (!$stmt_detail->execute()) {
                    throw new Exception("Gagal menyimpan detail penjualan: " . $stmt_detail->error);
                }
                
                $stmt_stok = $koneksi->prepare("UPDATE barang SET stok = stok - ? WHERE id_barang = ?");
                $stmt_stok->bind_param("ii", $detail['jumlah'], $detail['id_barang']);
                
                if (!$stmt_stok->execute()) {
                    throw new Exception("Gagal mengupdate stok barang: " . $stmt_stok->error);
                }
            }

            $koneksi->commit();
            $status_sukses = true;
            $total_formatted = number_format($total_transaksi, 0, ',', '.');
            $bayar_formatted = number_format($uang_bayar, 0, ',', '.');
            $kembalian_formatted = number_format($kembalian, 0, ',', '.');
            $pesan_output = "✅ Transaksi **berhasil**! \n\nTotal Belanja: **Rp $total_formatted**\nUang Bayar: **Rp $bayar_formatted**\nKembalian: **Rp $kembalian_formatted**";

        } catch (Exception $e) {
            $koneksi->rollback();
            // Alih-alih menampilkan halaman error, simpan pesan dan data form ke session
            $_SESSION['pesan_error_transaksi'] = "🛑 **ERROR**: " . $e->getMessage();
            $_SESSION['form_data_transaksi'] = $_POST; // Simpan semua data yang diinput
            
            // Arahkan kembali ke halaman input
            header('Location: input_penjualan.php');
            exit;
        }
    }
    
    $koneksi->close();

} else {
    $pesan_output = "Akses tidak valid. Transaksi harus melalui form input.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Proses Penjualan</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <div class="container" style="max-width: 600px; text-align: center;">
        <h2>Hasil Pemrosesan Transaksi</h2>
        <?php if ($status_sukses): ?>
            <h3>Barang yang Dibeli:</h3>
            <table>
                <thead>
                    <tr>
                        <th>Nama Barang</th>
                        <th class="right-align">Harga Satuan</th>
                        <th class="center-align">Jumlah</th>
                        <th class="right-align">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data_detail as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                        <td class="right-align">Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                        <td class="center-align"><?php echo $item['jumlah']; ?></td>
                        <td class="right-align">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3">TOTAL BELANJA</td>
                        <td class="right-align">Rp <?php echo number_format($total_transaksi, 0, ',', '.'); ?></td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3">UANG BAYAR (TUNAI)</td>
                        <td class="right-align">Rp <?php echo number_format($uang_bayar, 0, ',', '.'); ?></td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3">KEMBALIAN</td>
                        <td class="right-align">Rp <?php echo number_format($kembalian, 0, ',', '.'); ?></td>
                    </tr>
                </tfoot>
            </table>

            <div class="action-buttons">
                <a href="cetak_struk.php?id=<?php echo $id_penjualan_baru; ?>" target="_blank" class="btn-print">🖨️ Cetak Struk & Lanjutkan</a>
                <a href="input_penjualan.php" class="btn-add">Transaksi Baru (Tanpa Cetak)</a>
            </div>

            <script>
                // Otomatis buka jendela cetak struk di tab baru saat halaman dimuat
                window.onload = function() {
                    window.open('cetak_struk.php?id=<?php echo $id_penjualan_baru; ?>', '_blank');
                };
            </script>

        <?php else: ?>
            <div class="msg-error">
                <?php echo nl2br($pesan_output); ?>
            </div>
            <a href="input_penjualan.php" class="back-link" style="margin-top: 20px;">Kembali ke Formulir</a>
        <?php endif; ?>
    </div>
</body>
</html>