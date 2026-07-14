<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

$pesan_sukses = '';
$pesan_error = '';

// Ambil daftar barang
$sql_barang = "SELECT id_barang, nama_barang, stok FROM barang ORDER BY nama_barang ASC";
$result_barang = $koneksi->query($sql_barang);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_barang = (int)$_POST['id_barang'];
    $jumlah = (int)$_POST['jumlah'];
    $keterangan = $koneksi->real_escape_string($_POST['keterangan']);
    $id_pengguna = $_SESSION['id_pengguna'];

    if ($id_barang && $jumlah > 0) {
        // Cek stok saat ini
        $stmt_cek = $koneksi->prepare("SELECT stok FROM barang WHERE id_barang = ?");
        $stmt_cek->bind_param("i", $id_barang);
        $stmt_cek->execute();
        $stok_sekarang = $stmt_cek->get_result()->fetch_assoc()['stok'];

        if ($stok_sekarang >= $jumlah) {
            $koneksi->begin_transaction();
            try {
                // 1. Kurangi Stok di Tabel Barang
                $stmt_update = $koneksi->prepare("UPDATE barang SET stok = stok - ? WHERE id_barang = ?");
                $stmt_update->bind_param("ii", $jumlah, $id_barang);
                $stmt_update->execute();

                // 2. Catat di Riwayat Stok
                $stmt_history = $koneksi->prepare("INSERT INTO riwayat_stok (id_barang, jenis_transaksi, jumlah, keterangan, id_pengguna) VALUES (?, 'keluar', ?, ?, ?)");
                $stmt_history->bind_param("iisi", $id_barang, $jumlah, $keterangan, $id_pengguna);
                $stmt_history->execute();

                $koneksi->commit();
                $pesan_sukses = "✅ Stok berhasil dikurangi sebanyak $jumlah unit.";
            } catch (Exception $e) {
                $koneksi->rollback();
                $pesan_error = "Gagal memproses: " . $e->getMessage();
            }
        } else {
            $pesan_error = "Stok tidak mencukupi. Sisa stok: $stok_sekarang.";
        }
    } else {
        $pesan_error = "Mohon pilih barang dan masukkan jumlah yang valid.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Barang Keluar</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <a href="kelola_barang.php">← Kembali ke Kelola Barang</a>
        <a href="barang_masuk.php">📥 Input Barang Masuk</a>
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2>📤 Input Barang Keluar (Rusak/Lainnya)</h2>
    </div>

    <?php if ($pesan_sukses): ?><p class="msg-success"><?php echo $pesan_sukses; ?></p><?php endif; ?>
    <?php if ($pesan_error): ?><p class="msg-error"><?php echo $pesan_error; ?></p><?php endif; ?>

    <form method="POST" action="barang_keluar.php">
        <div class="form-group">
            <label for="id_barang">Pilih Barang:</label>
            <input type="text" id="cari_barang" placeholder="🔍 Ketik nama barang untuk mencari..." style="margin-bottom: 5px;" autocomplete="off">
            <select id="id_barang" name="id_barang" required>
                <option value="">-- Pilih Barang --</option>
                <?php 
                if ($result_barang) {
                    $result_barang->data_seek(0);
                    while ($row = $result_barang->fetch_assoc()) {
                        echo "<option value='" . $row['id_barang'] . "'>" . htmlspecialchars($row['nama_barang']) . " (Stok: " . $row['stok'] . ")</option>";
                    }
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="jumlah">Jumlah Keluar:</label>
            <input type="number" id="jumlah" name="jumlah" min="1" required placeholder="Contoh: 2">
        </div>

        <div class="form-group">
            <label for="keterangan">Alasan Keluar:</label>
            <select id="keterangan" name="keterangan" required>
                <option value="Rusak">Barang Rusak</option>
                <option value="Kadaluarsa">Kadaluarsa / Expired</option>
                <option value="Hilang">Hilang</option>
                <option value="Konsumsi Sendiri">Konsumsi Internal</option>
                <option value="Lainnya">Lainnya</option>
            </select>
        </div>

        <button type="submit" class="btn-submit" style="background-color: #dc3545;">Simpan Stok Keluar</button>
    </form>
</div>

<script>
    // Fitur Pencarian Sederhana untuk Dropdown
    document.getElementById('cari_barang').addEventListener('keyup', function() {
        let keyword = this.value.toLowerCase();
        let select = document.getElementById('id_barang');
        let options = select.getElementsByTagName('option');
        
        for (let i = 0; i < options.length; i++) {
            let text = options[i].text.toLowerCase();
            // Tampilkan jika cocok atau jika itu adalah opsi default (value kosong)
            if (text.includes(keyword) || options[i].value === "") {
                options[i].style.display = '';
            } else {
                options[i].style.display = 'none';
            }
        }
    });
</script>

</body>
</html>