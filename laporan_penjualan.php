<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

// Ambil dan validasi tanggal filter dari URL
$tanggal_mulai = isset($_GET['tanggal_mulai']) && !empty($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : '';
$tanggal_selesai = isset($_GET['tanggal_selesai']) && !empty($_GET['tanggal_selesai']) ? $_GET['tanggal_selesai'] : '';

$sql_laporan = "SELECT 
    p.id_penjualan, 
    p.tanggal_penjualan, 
    p.id_harian, p.total_bayar,
    p.waktu_input,
    u.nama_lengkap as nama_kasir
FROM 
    penjualan p
LEFT JOIN 
    pengguna u ON p.id_pengguna = u.id_pengguna
";

$conditions = [];
$params = [];
$types = '';

// Logika baru: Tentukan rentang tanggal untuk daftar transaksi dan grand total
if (!empty($tanggal_mulai) || !empty($tanggal_selesai)) {
    // Jika pengguna memfilter, gunakan filter tersebut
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
} else {
    // Jika tidak ada filter, default ke minggu ini (Senin - Minggu)
    $conditions[] = "p.tanggal_penjualan BETWEEN ? AND ?";
    $params[] = $tanggal_mulai;
    $params[] = date('Y-m-d', strtotime('sunday this week'));
    $types = 'ss';
}

if (count($conditions) > 0) {
    $sql_laporan .= " WHERE " . implode(' AND ', $conditions);
}

$sql_laporan .= " ORDER BY p.waktu_input DESC";

$stmt = $koneksi->prepare($sql_laporan);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result_laporan = $stmt->get_result();

// --- PERSIAPAN DATA UNTUK GRAFIK PENJUALAN HARIAN (BAR CHART) ---
$bar_chart_labels = [];
$bar_chart_data = [];

$bar_chart_conditions = [];
$bar_chart_params = [];
$bar_chart_types = '';

// Logika baru: Tentukan rentang tanggal untuk grafik
if (!empty($tanggal_mulai) || !empty($tanggal_selesai)) {
    // Jika pengguna memfilter, gunakan filter tersebut untuk grafik
    $bar_chart_conditions = $conditions;
    $bar_chart_params = $params;
    $bar_chart_types = $types;
} else {
    // Jika tidak ada filter, default ke minggu ini (Senin - Minggu)
    $start_of_week = date('Y-m-d', strtotime('monday this week'));
    $end_of_week = date('Y-m-d', strtotime('sunday this week'));

    $bar_chart_conditions[] = "p.tanggal_penjualan BETWEEN ? AND ?";
    $bar_chart_params[] = $start_of_week;
    $bar_chart_params[] = $end_of_week;
    $bar_chart_types = 'ss';
}

$sql_bar_chart = "SELECT 
    tanggal_penjualan, 
    SUM(total_bayar) as total_harian 
FROM 
    penjualan p";

if (count($bar_chart_conditions) > 0) {
    $sql_bar_chart .= " WHERE " . implode(' AND ', $bar_chart_conditions);
}

$sql_bar_chart .= " GROUP BY tanggal_penjualan ORDER BY tanggal_penjualan ASC";

$stmt_bar_chart = $koneksi->prepare($sql_bar_chart);
if (!empty($bar_chart_params)) {
    $stmt_bar_chart->bind_param($bar_chart_types, ...$bar_chart_params);
}
$stmt_bar_chart->execute();
$result_bar_chart = $stmt_bar_chart->get_result();

while ($row = $result_bar_chart->fetch_assoc()) {
    $bar_chart_labels[] = date('d M Y', strtotime($row['tanggal_penjualan']));
    $bar_chart_data[] = $row['total_harian'];
}

// --- PERSIAPAN DATA UNTUK GRAFIK BARANG TERLARIS (PIE CHART) ---
$pie_chart_labels = [];
$pie_chart_data = [];

// Baca titik waktu reset dari file
$reset_point_file = 'barang_terlaris_reset_point.txt';
$reset_timestamp = file_exists($reset_point_file) ? (int)file_get_contents($reset_point_file) : 0;
$reset_date = date('Y-m-d H:i:s', $reset_timestamp);

$sql_pie_chart = "SELECT 
    b.nama_barang, 
    SUM(dp.jumlah_beli) as total_terjual 
FROM detail_penjualan dp
JOIN barang b ON dp.id_barang = b.id_barang
JOIN penjualan p ON dp.id_penjualan = p.id_penjualan";

$pie_conditions = $conditions; // Salin kondisi filter tanggal
$pie_params = $params;
$pie_types = $types;

$pie_conditions[] = "p.waktu_input > ?"; // Tambahkan kondisi reset
$pie_params[] = $reset_date;
$pie_types .= 's';

if (count($pie_conditions) > 0) {
    $sql_pie_chart .= " WHERE " . implode(' AND ', $pie_conditions);
}
$sql_pie_chart .= " GROUP BY b.id_barang, b.nama_barang ORDER BY total_terjual DESC LIMIT 5"; // Ambil 5 terlaris
$stmt_pie_chart = $koneksi->prepare($sql_pie_chart);
if (!empty($pie_params)) {
    $stmt_pie_chart->bind_param($pie_types, ...$pie_params);
}
$stmt_pie_chart->execute();
$result_pie_chart = $stmt_pie_chart->get_result();

while ($row = $result_pie_chart->fetch_assoc()) {
    $pie_chart_labels[] = $row['nama_barang'];
    $pie_chart_data[] = $row['total_terjual'];
}
$grand_total_penjualan = 0;
$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Hasil Penjualan Koperasi</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <!-- 1. Sertakan Chart.js dari CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <a href="input_penjualan.php">🧾 Input Baru</a>
        <?php if (in_array(strtolower($_SESSION['level']), ['manajer', 'kasir', 'anggota'])): ?>
            <a href="kelola_barang.php">🛠️ Kelola Barang</a>
            <a href="tambah_barang.php">📦 Tambah Barang</a>
        <?php endif; ?>
        <?php if (strtolower($_SESSION['level']) == 'manajer'): ?>
            <a href="kelola_pengguna.php">👤 Kelola Pengguna</a>
            <a href="log_aktivitas.php">📜 Log Aktivitas</a>
            <a href="backup_db.php" onclick="return confirm('Anda yakin ingin mengunduh backup database?')">💾 Backup Database</a>
            <a href="#" onclick="konfirmasiResetTerlaris()">🔄 Reset Barang Terlaris</a>
            <a href="#" onclick="konfirmasiResetLaporan()" style="color: #ffc107;">⚠️ Reset Semua Data</a>
        <?php endif; ?>
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2>📈 Laporan Hasil Penjualan Koperasi</h2>
    </div>

    <form method="GET" action="laporan_penjualan.php" class="filter-form">
        <div class="form-group">
            <label for="tanggal_mulai">Dari Tanggal:</label>
            <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="<?php echo htmlspecialchars($tanggal_mulai); ?>">
        </div>
        <div class="form-group">
            <label for="tanggal_selesai">Sampai Tanggal:</label>
            <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="<?php echo htmlspecialchars($tanggal_selesai); ?>">
        </div>
        <button type="submit">Filter</button>
        <a href="laporan_penjualan.php" class="clear-filter">Reset</a>
        <a href="cetak_laporan_penjualan.php?tanggal_mulai=<?php echo htmlspecialchars($tanggal_mulai); ?>&tanggal_selesai=<?php echo htmlspecialchars($tanggal_selesai); ?>" class="export-button" target="_blank">🖨️ Cetak / Simpan PDF</a>
    </form>

    <!-- 2. Tambahkan Canvas untuk Grafik -->
    <?php if (!empty($bar_chart_data) || !empty($pie_chart_data)): ?>
    <div class="charts-wrapper">
        <?php if (!empty($bar_chart_data)): ?>
        <div class="chart-container">
            <canvas id="salesChart"></canvas>
        </div>
        <?php endif; ?>
        <?php if (!empty($pie_chart_data)): ?>
        <div class="chart-container">
            <canvas id="pieChart"></canvas>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php 
    if ($result_laporan && $result_laporan->num_rows > 0):
        // 1. Kelompokkan transaksi berdasarkan Bulan -> Tanggal
        $grouped_data = [];
        while ($data = $result_laporan->fetch_assoc()):
            $grand_total_penjualan += $data['total_bayar'];
            $month_key = date('Y-m', strtotime($data['tanggal_penjualan']));
            $date_key = $data['tanggal_penjualan'];
            $grouped_data[$month_key][$date_key][] = $data;
        endwhile;

        // 2. Tampilkan data dikelompokkan per bulan
        $is_first = true;
        foreach ($grouped_data as $month_key => $dates_in_month):
            // Hitung total per bulan
            $total_per_bulan = 0;
            foreach ($dates_in_month as $txs) {
                $total_per_bulan += array_sum(array_column($txs, 'total_bayar'));
            }
            
            // Format Nama Bulan (Indonesia)
            $bulan_indo = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
            $month_num = date('m', strtotime($month_key . '-01'));
            $year_num = date('Y', strtotime($month_key . '-01'));
            $nama_bulan = $bulan_indo[$month_num] . ' ' . $year_num;
    ?>
        <div class="month-group" style="margin-bottom: 25px;">
            <div class="month-header-bar" style="background: #4e73df; color: white; padding: 10px 15px; border-radius: 5px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 1.1rem;">📅 <?php echo $nama_bulan; ?></h3>
                <span style="font-weight: bold;">Total Bulan Ini: Rp <?php echo number_format($total_per_bulan, 0, ',', '.'); ?></span>
            </div>

        <?php 
        foreach ($dates_in_month as $date => $transactions):
            $total_harian = array_sum(array_column($transactions, 'total_bayar'));
            $is_expanded = $is_first ? 'expanded' : '';
            $is_first = false;
        ?>
        <div class="accordion-item <?php echo $is_expanded; ?>">
            <button class="accordion-header">
                <span>🗓️ Transaksi Tanggal: <strong><?php echo date('d F Y', strtotime($date)); ?></strong></span>
                <span class="accordion-total">Total Harian: Rp <?php echo number_format($total_harian, 0, ',', '.'); ?></span>
            </button>
            <div class="accordion-content">
                <table>
                    <thead>
                        <tr><th>No.</th><th>ID Transaksi</th><th>Waktu</th><th>Kasir</th><th class="right-align">Total Bayar</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($transactions as $data): ?>
                        <tr>
                            <td class="center-align"><?php echo $no++; ?></td>
                            <td class="center-align"><?php echo date('my', strtotime($data['tanggal_penjualan'])) . '-' . $data['id_harian']; ?></td>
                            <td><?php echo date('H:i:s', strtotime($data['waktu_input'])); ?></td>
                            <td><?php echo htmlspecialchars($data['nama_kasir'] ?? 'N/A'); ?></td>
                            <td class="right-align">Rp <?php echo number_format($data['total_bayar'], 0, ',', '.'); ?></td>
                            <td class="center-align action-cell">
                                <a href="detail_penjualan.php?id=<?php echo $data['id_penjualan']; ?>">Detail</a> |
                                <a href="cetak_struk.php?id=<?php echo $data['id_penjualan']; ?>" target="_blank">Cetak</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
        
        </div> <!-- End month-group -->
    <?php endforeach; ?>

        <!-- Tampilkan Grand Total di paling bawah -->
        <div class="grand-total-box">
            <span>GRAND TOTAL KESELURUHAN</span>
            <span>Rp <?php echo number_format($grand_total_penjualan, 0, ',', '.'); ?></span>
        </div>

    <?php else: ?>
        <?php if ($tanggal_mulai || $tanggal_selesai): ?>
            <p style="text-align: center; padding: 20px; border: 1px dashed #ccc;">Tidak ada data transaksi pada rentang tanggal yang dipilih.</p>
        <?php else: ?>
            <p style="text-align: center; padding: 20px; border: 1px dashed #ccc;">Belum ada data transaksi penjualan yang tercatat.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>


<!-- 3. Tambahkan skrip untuk membuat grafik -->
<script>
    // Script untuk Accordion
    document.querySelectorAll('.accordion-header').forEach(button => {
        button.addEventListener('click', () => {
            const accordionItem = button.parentElement;
            accordionItem.classList.toggle('expanded');
        });
    });

    function konfirmasiResetTerlaris() {
        if (confirm("Anda yakin ingin mereset data 'Barang Terlaris'? Perhitungan akan dimulai ulang dari sekarang.")) {
            window.location.href = 'reset_barang_terlaris.php';
        }
    }
</script>

<script>
    function konfirmasiResetLaporan() {
        const konfirmasi1 = confirm("PERINGATAN: Anda akan menghapus SEMUA data transaksi penjualan.");
        if (konfirmasi1) {
            const konfirmasi2 = confirm("Tindakan ini TIDAK DAPAT DIBATALKAN. Apakah Anda benar-benar yakin ingin melanjutkan?");
            if (konfirmasi2) {
                window.location.href = 'hapus_laporan.php';
            }
        }
    }
</script>

<script>
    // Pastikan ada data sebelum mencoba membuat grafik
    const barChartLabels = <?php echo json_encode($bar_chart_labels); ?>;
    const barChartData = <?php echo json_encode($bar_chart_data); ?>;
    const pieChartLabels = <?php echo json_encode($pie_chart_labels); ?>;
    const pieChartData = <?php echo json_encode($pie_chart_data); ?>;

    if (barChartLabels.length > 0 && barChartData.length > 0) {
        const ctx = document.getElementById('salesChart').getContext('2d');
        const salesChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: barChartLabels,
                datasets: [{
                    label: 'Total Penjualan Harian (Rp)',
                    data: barChartData,
                    backgroundColor: 'rgba(0, 123, 255, 0.5)',
                    borderColor: 'rgba(0, 123, 255, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            // Format angka di sumbu Y sebagai mata uang Rupiah
                            callback: function(value, index, values) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }

    if (pieChartLabels.length > 0 && pieChartData.length > 0) {
        const pieCtx = document.getElementById('pieChart').getContext('2d');
        const pieChart = new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: pieChartLabels,
                datasets: [{
                    label: 'Jumlah Terjual',
                    data: pieChartData,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(255, 206, 86, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(153, 102, 255, 0.7)',
                        'rgba(255, 159, 64, 0.7)'
                    ],
                    borderColor: 'rgba(255, 255, 255, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' }, title: { display: true, text: 'Barang Terlaris' } }
            }
        });
    }
</script>

</body>
</html>