<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

// --- PENGATURAN PAGINASI & PENCARIAN ---
$items_per_page = 10; // Jumlah barang per halaman
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$current_page = max(1, $current_page); // Pastikan halaman tidak kurang dari 1
$offset = ($current_page - 1) * $items_per_page;

// Ambil dan sanitasi query pencarian
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter_kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';

// --- PERSIAPKAN KONDISI PENCARIAN & FILTER ---
$conditions = [];
$params = [];
$types = "";

if (!empty($search_query)) {
    $conditions[] = "(nama_barang LIKE ? OR kode_barcode LIKE ? OR nama_vendor LIKE ?)";
    $search_param = "%" . $search_query . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if (!empty($filter_kategori)) {
    $conditions[] = "kategori = ?";
    $params[] = $filter_kategori;
    $types .= "s";
}

$where_sql = "";
if (count($conditions) > 0) {
    $where_sql = " WHERE " . implode(" AND ", $conditions);
}

// --- HITUNG TOTAL BARANG UNTUK PAGINASI ---
$sql_count = "SELECT COUNT(*) as total, SUM(stok) as total_stok FROM barang" . $where_sql;
$stmt_count = $koneksi->prepare($sql_count);
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$row_count = $stmt_count->get_result()->fetch_assoc();
$total_items = $row_count['total'];
$total_stok_filter = $row_count['total_stok'] ?? 0;
$total_pages = ceil($total_items / $items_per_page);
$stmt_count->close();

// --- AMBIL DATA BARANG UNTUK HALAMAN SAAT INI ---
$sql_barang = "SELECT id_barang, kode_barang, nama_barang, kategori, kode_barcode, harga_jual, stok, nama_vendor, gambar_barang FROM barang" . $where_sql . " ORDER BY stok ASC, nama_barang ASC LIMIT ? OFFSET ?";
$stmt_barang = $koneksi->prepare($sql_barang);

// Gabungkan parameter filter dengan limit/offset
$params_barang = $params;
$params_barang[] = $items_per_page;
$params_barang[] = $offset;
$types_barang = $types . "ii";

$stmt_barang->bind_param($types_barang, ...$params_barang);
$stmt_barang->execute();
$result_barang = $stmt_barang->get_result();

$pesan = '';
if (isset($_SESSION['pesan'])) {
    $pesan = $_SESSION['pesan'];
    unset($_SESSION['pesan']); // Hapus pesan setelah ditampilkan
}
$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Barang</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <script>
        function konfirmasiHapus(id) {
            if (confirm('PERINGATAN KERAS:\n\nMenghapus barang ini akan MENGHAPUS SEMUA DATA LAPORAN PENJUALAN dan RIWAYAT STOK yang terkait dengan barang ini.\n\nData yang dihapus tidak dapat dikembalikan.\n\nApakah Anda yakin ingin melanjutkan?')) {
                window.location.href = 'hapus_barang.php?id=' + id;
            }
        }
    </script>
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <?php if (strtolower($_SESSION['level']) !== 'pembeli'): ?>
            <a href="input_penjualan.php">🧾 Kembali ke Transaksi</a>
            <a href="tambah_barang.php">📦 Tambah Barang Baru</a>
            <a href="barang_masuk.php">📥 Barang Masuk (Stok)</a>
            <a href="barang_keluar.php">📤 Barang Keluar (Rusak)</a>
            <a href="laporan_stok.php">📋 Laporan Riwayat Stok</a>
        <?php endif; ?>
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2>🛠️ Kelola Data Barang Koperasi</h2>
    </div>

    <form method="GET" action="kelola_barang.php" class="search-form">
        <input type="text" name="q" placeholder="Cari nama, kode barang, atau barcode..." value="<?php echo htmlspecialchars($search_query); ?>">
        <select name="kategori" onchange="this.form.submit()" style="padding: 10px; border: 1px solid #ccc; border-radius: 5px; margin-right: 5px;">
            <option value="">Semua Kategori</option>
            <option value="Makanan" <?php echo ($filter_kategori == 'Makanan') ? 'selected' : ''; ?>>Makanan</option>
            <option value="Minuman" <?php echo ($filter_kategori == 'Minuman') ? 'selected' : ''; ?>>Minuman</option>
            <option value="Perawatan" <?php echo ($filter_kategori == 'Perawatan') ? 'selected' : ''; ?>>Perawatan</option>
            <option value="Lainnya" <?php echo ($filter_kategori == 'Lainnya') ? 'selected' : ''; ?>>Lainnya</option>
        </select>
        <button type="submit">Cari</button>
        <?php if (!empty($search_query) || !empty($filter_kategori)): ?>
            <a href="kelola_barang.php" class="clear-search">Reset</a>
        <?php endif; ?>
    </form>

    <?php if ($pesan): ?>
        <div class="<?php echo strpos($pesan, 'berhasil') !== false ? 'msg-success' : 'msg-error'; ?>">
            <?php echo $pesan; ?>
        </div>
    <?php endif; ?>

    <div class="action-group">
        <a href="cetak_laporan_barang.php" class="export-button" style="text-decoration: none;" target="_blank">🖨️ Cetak / Simpan PDF Stok</a>
    </div>

    <?php if ($result_barang && $result_barang->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Gambar</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Kode Barcode</th>
                    <th>Vendor</th>
                    <th class="right-align">Harga Jual</th>
                    <th class="center-align">Stok</th>
                    <th class="center-align">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = $offset + 1; while ($data = $result_barang->fetch_assoc()): ?>
                    <tr>
                        <td class="center-align"><?php echo $no++; ?></td>
                        <td class="center-align">
                            <img src="<?php echo !empty($data['gambar_barang']) ? 'assets/uploads/barang/' . $data['gambar_barang'] : 'assets/img/placeholder.png'; ?>" 
                                 alt="<?php echo htmlspecialchars($data['nama_barang']); ?>" 
                                 class="item-thumbnail">
                        </td>
                        <td><strong><?php echo htmlspecialchars($data['kode_barang'] ?? '-'); ?></strong></td>
                        <td><?php echo htmlspecialchars($data['nama_barang']); ?></td>
                        <td><?php echo htmlspecialchars($data['kategori'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($data['kode_barcode']); ?></td>
                        <td><?php echo htmlspecialchars($data['nama_vendor'] ?? '-'); ?></td>
                        <td class="right-align">Rp <?php echo number_format($data['harga_jual'], 0, ',', '.'); ?></td>
                        <td class="center-align"><?php echo $data['stok']; ?></td>
                        <td class="center-align">
                            <?php if (strtolower($_SESSION['level']) !== 'pembeli'): ?>
                                <a href="edit_barang.php?id=<?php echo $data['id_barang']; ?>" class="action-link">Edit</a>
                            <?php endif; ?>
                            <?php if (strtolower($_SESSION['level']) === 'manajer'): ?>
                                <a href="#" onclick="konfirmasiHapus(<?php echo $data['id_barang']; ?>)" class="action-link-delete">Hapus</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($current_page > 1): ?>
                    <a href="?page=<?php echo $current_page - 1; ?>&q=<?php echo urlencode($search_query); ?>&kategori=<?php echo urlencode($filter_kategori); ?>">« Sebelumnya</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&q=<?php echo urlencode($search_query); ?>&kategori=<?php echo urlencode($filter_kategori); ?>" class="<?php echo ($i == $current_page) ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($current_page < $total_pages): ?>
                    <a href="?page=<?php echo $current_page + 1; ?>&q=<?php echo urlencode($search_query); ?>&kategori=<?php echo urlencode($filter_kategori); ?>">Selanjutnya »</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="grand-total-box" style="margin-top: 20px; justify-content: flex-end;">
            <span>Total Stok <?php echo !empty($filter_kategori) ? "(" . htmlspecialchars($filter_kategori) . ")" : "(Semua)"; ?>: <?php echo number_format($total_stok_filter, 0, ',', '.'); ?> Unit</span>
        </div>

    <?php else: ?>
        <?php if (!empty($search_query) || !empty($filter_kategori)): ?>
            <p style="text-align: center; padding: 20px;">Tidak ada barang yang cocok dengan filter yang dipilih.</p>
        <?php else: ?>
            <p style="text-align: center; padding: 20px;">Belum ada data barang yang ditambahkan.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>