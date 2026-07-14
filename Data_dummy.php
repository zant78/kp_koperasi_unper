<?php
session_start();

// Keamanan: Pastikan hanya Manajer yang bisa mengakses
if (!isset($_SESSION['login']) || strtolower($_SESSION['level']) !== 'manajer') {
    die("Akses ditolak. Hanya pengguna dengan level 'Manajer' yang dapat menjalankan skrip ini.");
}

set_time_limit(300); // Tingkatkan batas waktu eksekusi menjadi 5 menit

include 'koneksi.php';

echo "<pre style='font-family: monospace; background-color: #f4f4f4; padding: 15px; border-radius: 5px; border: 1px solid #ccc;'>";
echo "Memulai proses pembuatan data penjualan dummy untuk 3 bulan terakhir...\n\n";

// 1. Ambil data master yang diperlukan
$barang_result = $koneksi->query("SELECT id_barang, harga_jual, stok FROM barang WHERE stok > 0");
$barang_list = [];
while ($row = $barang_result->fetch_assoc()) {
    $barang_list[] = $row;
}

$pengguna_result = $koneksi->query("SELECT id_pengguna FROM pengguna WHERE level IN ('Manajer', 'Kasir')");
$pengguna_list = [];
while ($row = $pengguna_result->fetch_assoc()) {
    $pengguna_list[] = $row['id_pengguna'];
}

if (count($barang_list) === 0 || count($pengguna_list) === 0) {
    die("GAGAL: Tidak ada cukup data barang (dengan stok > 0) atau pengguna (Kasir/Manajer) untuk membuat data dummy.");
}

echo "Ditemukan " . count($barang_list) . " barang dengan stok dan " . count($pengguna_list) . " pengguna kasir/manajer.\n\n";

$total_transaksi_dibuat = 0;

// 2. Loop untuk 90 hari ke belakang
for ($i = 89; $i >= 0; $i--) {
    $current_date = (new DateTime())->sub(new DateInterval("P{$i}D"));
    $tanggal_penjualan = $current_date->format('Y-m-d');

    // Tentukan apakah akan ada transaksi pada hari ini (misal: 90% kemungkinan)
    if (rand(1, 100) > 10) {
        $jumlah_transaksi_harian = rand(2, 15); // Jumlah transaksi acak per hari
        $id_harian_counter = 0;

        echo "--------------------------------------------------\n";
        echo "Membuat data untuk tanggal: $tanggal_penjualan ($jumlah_transaksi_harian transaksi)\n";
        echo "--------------------------------------------------\n";

        for ($j = 0; $j < $jumlah_transaksi_harian; $j++) {
            $koneksi->begin_transaction();
            try {
                $id_harian_counter++;
                $grand_total = 0;
                $id_pengguna = $pengguna_list[array_rand($pengguna_list)];
                
                // Waktu acak pada hari itu (jam 9 pagi - 8 malam)
                $random_hour = rand(9, 20);
                $random_minute = rand(0, 59);
                $random_second = rand(0, 59);
                $waktu_input = (clone $current_date)->setTime($random_hour, $random_minute, $random_second)->format('Y-m-d H:i:s');

                // 3. Masukkan header penjualan (total masih 0)
                $stmt_penjualan = $koneksi->prepare(
                    "INSERT INTO penjualan (tanggal_penjualan, id_harian, total_bayar, uang_bayar, kembalian, id_pengguna, waktu_input) VALUES (?, ?, 0, 0, 0, ?, ?)"
                );
                $stmt_penjualan->bind_param("siis", $tanggal_penjualan, $id_harian_counter, $id_pengguna, $waktu_input);
                $stmt_penjualan->execute();
                $id_penjualan = $koneksi->insert_id;
                $stmt_penjualan->close();

                // 4. Buat detail item transaksi
                $jumlah_item_dibeli = rand(1, 5);
                $items_in_transaction = [];

                for ($k = 0; $k < $jumlah_item_dibeli; $k++) {
                    // Filter barang yang masih punya stok dan belum ada di transaksi ini
                    $available_items = array_filter($barang_list, function($barang) use ($items_in_transaction) {
                        return $barang['stok'] > 0 && !in_array($barang['id_barang'], array_column($items_in_transaction, 'id_barang'));
                    });

                    if (count($available_items) === 0) continue; // Lanjut jika tidak ada barang tersedia

                    $random_barang_key = array_rand($available_items);
                    $selected_barang = $available_items[$random_barang_key];
                    $id_barang = $selected_barang['id_barang'];
                    
                    // Jumlah beli acak, tapi tidak lebih dari stok yang ada
                    $jumlah_beli = rand(1, min(3, $selected_barang['stok']));
                    
                    $harga_satuan = (float)$selected_barang['harga_jual'];
                    $subtotal = $jumlah_beli * $harga_satuan;
                    $grand_total += $subtotal;

                    // Masukkan detail penjualan
                    $stmt_detail = $koneksi->prepare(
                        "INSERT INTO detail_penjualan (id_penjualan, id_barang, jumlah_beli, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt_detail->bind_param("iiidd", $id_penjualan, $id_barang, $jumlah_beli, $harga_satuan, $subtotal);
                    $stmt_detail->execute();
                    $stmt_detail->close();

                    // Kurangi stok di tabel barang
                    $stmt_stok = $koneksi->prepare("UPDATE barang SET stok = stok - ? WHERE id_barang = ?");
                    $stmt_stok->bind_param("ii", $jumlah_beli, $id_barang);
                    $stmt_stok->execute();
                    $stmt_stok->close();

                    // Update stok di array lokal agar tidak dijual lagi jika habis
                    foreach ($barang_list as &$barang_item) {
                        if ($barang_item['id_barang'] == $id_barang) {
                            $barang_item['stok'] -= $jumlah_beli;
                            break;
                        }
                    }
                    unset($barang_item);

                    $items_in_transaction[] = ['id_barang' => $id_barang];
                }

                // 5. Finalisasi header penjualan dengan total yang benar
                if ($grand_total > 0) {
                    $uang_bayar = ceil($grand_total / 5000) * 5000; // Bulatkan ke atas ke 5000 terdekat
                    if ($uang_bayar < $grand_total) $uang_bayar += 5000;
                    $kembalian = $uang_bayar - $grand_total;

                    $stmt_update_penjualan = $koneksi->prepare(
                        "UPDATE penjualan SET total_bayar = ?, uang_bayar = ?, kembalian = ? WHERE id_penjualan = ?"
                    );
                    $stmt_update_penjualan->bind_param("dddi", $grand_total, $uang_bayar, $kembalian, $id_penjualan);
                    $stmt_update_penjualan->execute();
                    $stmt_update_penjualan->close();
                    
                    $total_transaksi_dibuat++;
                    echo "  [OK] Transaksi #$id_penjualan (ID Harian: $id_harian_counter) dibuat. Total: Rp " . number_format($grand_total) . "\n";
                } else {
                    // Hapus header jika tidak ada item yang berhasil ditambahkan
                    $koneksi->query("DELETE FROM penjualan WHERE id_penjualan = $id_penjualan");
                }

                $koneksi->commit();
            } catch (Exception $e) {
                $koneksi->rollback();
                echo "  [GAGAL] Gagal membuat transaksi: " . $e->getMessage() . "\n";
            }
        }
    }
}

echo "\n======================================================\n";
echo "PROSES SELESAI! Total $total_transaksi_dibuat transaksi dummy berhasil dibuat.\n";
echo "======================================================\n";

$koneksi->close();
echo "</pre>";

?>