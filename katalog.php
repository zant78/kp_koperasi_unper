<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

// --- PENGATURAN PAGINASI & PENCARIAN ---
$items_per_page = 12; // Jumlah barang per halaman (Grid biasanya lebih banyak)
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$current_page = max(1, $current_page);
$offset = ($current_page - 1) * $items_per_page;

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter_kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';

// --- QUERY DATA ---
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

// Hitung Total
$sql_count = "SELECT COUNT(*) as total FROM barang" . $where_sql;
$stmt_count = $koneksi->prepare($sql_count);
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$total_items = $stmt_count->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);
$stmt_count->close();

// Ambil Data Barang
$sql_barang = "SELECT *, 
    IF(harga_promo > 0 AND CURDATE() BETWEEN promo_mulai AND promo_selesai, harga_promo, harga_jual) AS harga_aktif,
    IF(harga_promo > 0 AND CURDATE() BETWEEN promo_mulai AND promo_selesai, 1, 0) AS is_promo
    FROM barang" . $where_sql . " ORDER BY stok DESC, nama_barang ASC LIMIT ? OFFSET ?";
$stmt_barang = $koneksi->prepare($sql_barang);

$params_barang = $params;
$params_barang[] = $items_per_page;
$params_barang[] = $offset;
$types_barang = $types . "ii";

$stmt_barang->bind_param($types_barang, ...$params_barang);
$stmt_barang->execute();
$result_barang = $stmt_barang->get_result();

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Barang Koperasi</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2><img src="assets/img/background.png" alt="Icon" style="height: 50px; width: 50px; object-fit: cover; border-radius: 50%; vertical-align: middle; margin-right: 10px; border: 2px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1);"> Katalog Barang Koperasi</h2>
        <p class="header-info">Temukan berbagai kebutuhan Anda di sini</p>
    </div>

    <!-- Search Form -->
    <form method="GET" action="katalog.php" class="search-form" style="display: flex; justify-content: center; margin-bottom: 20px; gap: 10px;">
        <input type="text" name="q" placeholder="🔍 Cari nama barang..." value="<?php echo htmlspecialchars($search_query); ?>" style="padding: 12px 20px; border: 1px solid #d1d3e2; border-radius: 50px; width: 100%; max-width: 400px; outline: none;">
        <!-- Input hidden untuk menjaga kategori saat mencari teks -->
        <input type="hidden" name="kategori" value="<?php echo htmlspecialchars($filter_kategori); ?>">
        <button type="submit" style="padding: 10px 25px; background: var(--primary-gradient); color: white; border: none; border-radius: 50px; cursor: pointer; font-weight: bold; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">Cari</button>
    </form>

    <!-- Category Tabs -->
    <div class="category-tabs">
        <?php
        // Array kategori dengan ikon
        $categories = [
            '' => ['label' => 'Semua', 'icon' => '🔍'], 
            'Makanan' => ['label' => 'Makanan', 'icon' => '🍔'], 
            'Minuman' => ['label' => 'Minuman', 'icon' => '🥤'], 
            'Perawatan' => ['label' => 'Perawatan', 'icon' => '✨'], 
            'Lainnya' => ['label' => 'Lainnya', 'icon' => '📦']
        ];
        
        foreach ($categories as $key => $data):
            $label = $data['label'];
            $icon = $data['icon'];
            $active_class = ($filter_kategori == $key) ? 'active' : '';
            // Buat URL yang mempertahankan query pencarian (q) saat ganti tab
            $url = "?kategori=" . urlencode($key);
            if (!empty($search_query)) {
                $url .= "&q=" . urlencode($search_query);
            }
        ?>
            <a href="<?php echo $url; ?>" class="category-tab <?php echo $active_class; ?>">
                <span style="font-size: 1.1em;"><?php echo $icon; ?></span>
                <?php echo $label; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($result_barang && $result_barang->num_rows > 0): ?>
        <div class="catalog-grid">
            <?php while ($item = $result_barang->fetch_assoc()): ?>
                <div class="product-card">
                    <?php if ($item['is_promo']): ?>
                        <div class="promo-badge">PROMO</div>
                    <?php endif; ?>
                    
                    <div class="product-image-container">
                        <img src="<?php echo !empty($item['gambar_barang']) ? 'assets/uploads/barang/' . $item['gambar_barang'] : 'assets/img/placeholder.png'; ?>" 
                             alt="<?php echo htmlspecialchars($item['nama_barang']); ?>">
                    </div>
                    
                    <div class="product-info">
                        <div class="product-category"><?php echo htmlspecialchars($item['kategori']); ?></div>
                        <h3 class="product-title"><?php echo htmlspecialchars($item['nama_barang']); ?></h3>
                        
                        <div class="product-price">
                            Rp <?php echo number_format($item['harga_aktif'], 0, ',', '.'); ?>
                            <?php if ($item['is_promo']): ?>
                                <span style="font-size: 0.8em; text-decoration: line-through; color: #999; font-weight: normal;">
                                    Rp <?php echo number_format($item['harga_jual'], 0, ',', '.'); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="product-stock <?php echo $item['stok'] == 0 ? 'empty' : ''; ?>">
                            <?php echo $item['stok'] > 0 ? "Stok: Ada" : "Stok: Tidak Ada"; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination" style="margin-top: 30px; text-align: center;">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&q=<?php echo urlencode($search_query); ?>&kategori=<?php echo urlencode($filter_kategori); ?>" class="<?php echo ($i == $current_page) ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <p style="text-align: center; padding: 40px; color: #666;">Barang tidak ditemukan.</p>
    <?php endif; ?>
</div>

</body>
</html>