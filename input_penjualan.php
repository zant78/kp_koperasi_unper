<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}

// Pembeli tidak boleh mengakses halaman transaksi, alihkan ke daftar barang
if (strtolower($_SESSION['level']) === 'pembeli') {
    header('Location: kelola_barang.php');
    exit;
}

include 'koneksi.php';

$barang_list = [];
$sql_barang = "SELECT 
    id_barang, 
    nama_barang, 
    stok,
    -- Logika untuk menentukan harga aktif
    IF(harga_promo > 0 AND CURDATE() BETWEEN promo_mulai AND promo_selesai, harga_promo, harga_jual) AS harga_aktif,
    -- Flag untuk menandai apakah promo aktif
    IF(harga_promo > 0 AND CURDATE() BETWEEN promo_mulai AND promo_selesai, 1, 0) AS is_promo,
    gambar_barang
FROM barang 
WHERE stok > 0 ORDER BY nama_barang ASC";
$result = $koneksi->query($sql_barang);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $barang_list[] = $row;
    }
} else {
    $error_message = "❌ Tidak ada data barang yang memiliki stok tersedia. Silakan cek data master.";
}

$koneksi->close();
$barang_json = json_encode($barang_list);

// Cek apakah ada data form yang gagal diproses dari session
$pesan_error_transaksi = '';
$form_data = null;
if (isset($_SESSION['pesan_error_transaksi'])) {
    $pesan_error_transaksi = $_SESSION['pesan_error_transaksi'];
    unset($_SESSION['pesan_error_transaksi']);
}
if (isset($_SESSION['form_data_transaksi'])) {
    $form_data = $_SESSION['form_data_transaksi'];
    unset($_SESSION['form_data_transaksi']);
}
$form_data_json = json_encode($form_data);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Transaksi Penjualan Koperasi</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <?php if (in_array(strtolower($_SESSION['level']), ['manajer', 'kasir', 'anggota'])): ?>
            <a href="tambah_barang.php">📦 Tambah Barang</a>
            <a href="kelola_barang.php">🛠️ Kelola Barang</a>
        <?php endif; ?>
        <?php if (strtolower($_SESSION['level']) == 'manajer'): ?>
            <a href="kelola_pengguna.php">👤 Kelola Pengguna</a>
        <?php endif; ?>
        <?php if (in_array(strtolower($_SESSION['level']), ['manajer', 'anggota'])): ?>
            <a href="profil.php">⚙️ Profil Saya</a>
        <?php endif; ?>
        <a href="laporan_penjualan.php">📈 Lihat Laporan</a>
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2>🧾 Formulir Transaksi Penjualan Koperasi</h2>
    </div>

    <?php if ($pesan_error_transaksi): ?>
        <p class="msg-error"><?php echo $pesan_error_transaksi; ?></p>
    <?php endif; ?>

    <?php 
    // Hanya tampilkan form transaksi untuk Manajer dan Kasir
    if (!in_array(strtolower($_SESSION['level']), ['manajer', 'kasir', 'anggota'])): 
    ?>
        <div class="info-box" style="text-align: center; margin-top: 30px;">
            <p>Anda tidak memiliki hak akses untuk melakukan transaksi.</p>
        </div>
    <?php else: ?>
        <form action="proses_penjualan.php" method="POST">
            <div class="scan-area">
                <div class="scan-controls">
                    <label for="scan-input">Scan Barcode / Cari Barang</label>
                    <div style="display: flex; gap: 10px;">
                        <input type="text" id="scan-input" placeholder="Scan barcode atau ketik nama barang..." autofocus style="flex-grow: 1;">
                        <button type="button" id="btn-cari-barang" class="btn-add" style="margin-top: 0; white-space: nowrap;">Cari / Tambah</button>
                    </div>
                </div>
                <div id="scan-feedback"></div>
            </div>
            <div class="item-list-header">
                <h3>Detail Barang</h3>
                <button type="button" class="btn-manual" onclick="addItemRow()">+ Tambah Manual</button>
            </div>
            <div id="item-list">
                <!-- Baris barang akan ditambahkan di sini oleh JavaScript -->
            </div>

            <hr style="margin-top: 25px; margin-bottom: 25px;">

            <div class="total-section">
                <label>Total Belanja:</label>
                <span id="total-bayar-display">Rp 0</span>
            </div>

            <div class="payment-section">
                <div class="form-group">
                    <label for="uang_bayar_display">Uang Bayar (Rp):</label>
                    <input type="text" id="uang_bayar_display" placeholder="Masukkan jumlah uang yang dibayar" required>
                    <input type="hidden" id="uang_bayar" name="uang_bayar">
                </div>
            </div>

            <button type="submit" class="btn-add btn-submit">Proses Transaksi Penjualan</button>
        </form>
    <?php endif; ?>
</div>

<!-- MODAL PILIHAN BARANG -->
<div id="selectionModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <h3>Pilih Barang</h3>
        <p>Ditemukan beberapa barang dengan nama yang mirip:</p>
        <ul id="searchResultsList" class="search-results-list"></ul>
    </div>
</div>

<script>
    const items = <?php echo $barang_json; ?>; 
    const itemListDiv = document.getElementById('item-list');
    const oldFormData = <?php echo $form_data_json; ?>;
    const scanInput = document.getElementById('scan-input');
    const btnCari = document.getElementById('btn-cari-barang');
    let rowCount = 0;

    function createItemSelect() {
        const select = document.createElement('select');
        select.name = 'id_barang[]';
        select.required = true;
        
        let defaultOption = document.createElement('option');
        defaultOption.value = "";
        defaultOption.textContent = "Pilih Barang";
        select.appendChild(defaultOption);
        
        items.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id_barang;

            let hargaAktif = parseFloat(item.harga_aktif);
            let isPromo = parseInt(item.is_promo);
            option.setAttribute('data-harga', hargaAktif);
            // Sertakan path lengkap ke gambar di data-attribute
            option.setAttribute('data-gambar', item.gambar_barang ? `assets/uploads/barang/${item.gambar_barang}` : 'assets/img/placeholder.png');

            if (isPromo) {
                option.textContent = `${item.nama_barang} (Promo! Rp ${hargaAktif.toLocaleString('id-ID')})`;
            } else {
                option.textContent = `${item.nama_barang} (Rp ${hargaAktif.toLocaleString('id-ID')})`;
            }
            select.appendChild(option);
        });
        return select;
    }

    // Fungsi untuk menambah baris barang, baik dari scan maupun manual
    function addItemRow(selectedItem = null, quantity = 1) {
        rowCount++;
        
        const row = document.createElement('div');
        row.classList.add('item-row');
        row.id = 'row-' + rowCount;

        const img = document.createElement('img');
        img.className = 'item-thumbnail';
        img.alt = 'Gambar Barang';
        // Set placeholder default, akan diupdate nanti
        img.src = 'assets/img/placeholder.png';


        const inputQty = document.createElement('input');
        inputQty.type = 'number';
        inputQty.name = 'jumlah_beli[]';
        inputQty.placeholder = 'Jumlah Beli';
        inputQty.min = '1';
        inputQty.value = quantity; 
        inputQty.required = true;
        inputQty.oninput = updateTotal; // Panggil updateTotal saat jumlah diubah

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.textContent = 'Hapus';
        removeButton.onclick = function() {
            if (itemListDiv.children.length > 1) {
                itemListDiv.removeChild(row);
                updateTotal(); // Panggil updateTotal saat item dihapus
            } else {
                alert('Minimal harus ada satu item penjualan.');
            }
        };

        if (selectedItem) {
            // Jika dari hasil scan atau dari data form lama
            const hiddenInputId = document.createElement('input');
            hiddenInputId.type = 'hidden';
            hiddenInputId.name = 'id_barang[]';
            hiddenInputId.value = selectedItem.id_barang;

            const itemNameDisplay = document.createElement('span');
            itemNameDisplay.className = 'item-name-display item-row-input'; // Tambahkan kelas agar stylenya sama
            
            let hargaAktif = parseFloat(selectedItem.harga_aktif);
            let isPromo = parseInt(selectedItem.is_promo);
            row.setAttribute('data-harga', hargaAktif); // Simpan harga di row
            img.src = selectedItem.gambar_url; // Gunakan URL yang sudah jadi dari server

            if (isPromo) {
                itemNameDisplay.textContent = `${selectedItem.nama_barang} (Promo! Rp ${hargaAktif.toLocaleString('id-ID')})`;
            } else {
                itemNameDisplay.textContent = `${selectedItem.nama_barang} (Rp ${hargaAktif.toLocaleString('id-ID')})`;
            }

            row.appendChild(img);
            row.appendChild(hiddenInputId);
            row.appendChild(itemNameDisplay);
            row.appendChild(inputQty);
            row.appendChild(removeButton);
        } else {
            // Jika tambah manual
            const selectElement = createItemSelect();
            selectElement.onchange = function() {
                const selectedOption = this.options[this.selectedIndex];
                row.setAttribute('data-harga', selectedOption.getAttribute('data-harga') || 0);
                img.src = selectedOption.getAttribute('data-gambar') || 'assets/img/placeholder.png';
                updateTotal();
            };
            // Jika ada data lama, set nilainya
            if (selectedItem && selectedItem.id_barang) {
                selectElement.value = selectedItem.id_barang;
            }
            row.appendChild(img);
            row.appendChild(selectElement);
            row.appendChild(inputQty);
            row.appendChild(removeButton);
        }

        itemListDiv.appendChild(row);
        updateTotal(); // Panggil updateTotal setiap kali baris baru ditambahkan
    }

    // Event listener untuk input scan
    scanInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault(); // Mencegah form tersubmit
            const barcode = scanInput.value.trim();
            if (barcode) {
                findItemByBarcode(barcode);
            }
        }
    });

    // Event listener untuk tombol cari manual
    btnCari.addEventListener('click', function() {
        const barcode = scanInput.value.trim();
        if (barcode) {
            findItemByBarcode(barcode);
        }
    });

    let feedbackTimer; // Timer untuk menyembunyikan notifikasi
    async function findItemByBarcode(barcode) {
        const feedbackDiv = document.getElementById('scan-feedback');
        
        // Hapus timer sebelumnya jika ada
        clearTimeout(feedbackTimer);

        try {
            const response = await fetch(`cari_barang_barcode.php?barcode=${barcode}`);
            const data = await response.json();

            if (data.error) {
                feedbackDiv.innerHTML = `❌ ${data.error}`;
                feedbackDiv.className = 'feedback-error visible';
            } else if (Array.isArray(data)) {
                // FIX: Hapus baris kosong default jika ada, sebelum menambahkan item hasil scan
                const rows = itemListDiv.querySelectorAll('.item-row');
                if (rows.length === 1) {
                    const select = rows[0].querySelector('select');
                    if (select && select.value === "") {
                        itemListDiv.removeChild(rows[0]);
                    }
                }

                if (data.length === 1) {
                    // Jika hanya 1 hasil, langsung tambahkan
                    addItemRow(data[0]);
                    feedbackDiv.innerHTML = `✅ Berhasil menambahkan: <strong>${data[0].nama_barang}</strong>`;
                    feedbackDiv.className = 'feedback-success visible';
                } else {
                    // Jika lebih dari 1 hasil, tampilkan modal pilihan
                    showSelectionModal(data);
                    feedbackDiv.classList.remove('visible'); // Sembunyikan feedback loading
                }
            }
        } catch (error) {
            feedbackDiv.innerHTML = 'Terjadi kesalahan jaringan.';
            feedbackDiv.className = 'feedback-error visible';
        } finally {
            // Atur timer untuk menyembunyikan notifikasi setelah 3 detik
            feedbackTimer = setTimeout(() => {
                feedbackDiv.classList.remove('visible');
            }, 3000);
            scanInput.value = ''; // Kosongkan input setelah proses
            scanInput.focus(); // Fokus kembali ke input untuk scan berikutnya
        }
    }

    // --- FUNGSI MODAL PILIHAN ---
    const modal = document.getElementById('selectionModal');
    const resultsList = document.getElementById('searchResultsList');

    function showSelectionModal(items) {
        resultsList.innerHTML = ''; // Bersihkan list sebelumnya
        
        items.forEach(item => {
            const li = document.createElement('li');
            li.className = 'search-result-item';
            
            let harga = parseFloat(item.harga_aktif).toLocaleString('id-ID');
            let promoLabel = parseInt(item.is_promo) ? '<span style="color:red; font-size:0.8em; font-weight:bold;">(PROMO)</span>' : '';

            li.innerHTML = `
                <img src="${item.gambar_url}" alt="${item.nama_barang}">
                <div class="search-result-info">
                    <h4>${item.nama_barang} ${promoLabel}</h4>
                    <p>Harga: Rp ${harga} | Stok: ${item.stok}</p>
                </div>
            `;
            
            li.onclick = function() {
                addItemRow(item);
                closeModal();
                // Beri feedback visual singkat
                const feedbackDiv = document.getElementById('scan-feedback');
                feedbackDiv.innerHTML = `✅ Berhasil menambahkan: <strong>${item.nama_barang}</strong>`;
                feedbackDiv.className = 'feedback-success visible';
                setTimeout(() => feedbackDiv.classList.remove('visible'), 3000);
            };
            resultsList.appendChild(li);
        });
        
        modal.style.display = "block";
    }

    function closeModal() {
        modal.style.display = "none";
        scanInput.focus();
    }

    // Tutup modal jika klik di luar konten
    window.onclick = function(event) {
        if (event.target == modal) {
            closeModal();
        }
    }

    // FIX: Reset tampilan saat halaman dimuat ulang (terutama dari tombol Back browser)
    window.addEventListener('pageshow', function() {
        if (modal) modal.style.display = "none";
        if (scanInput) scanInput.value = "";
    });

    // Logika untuk memuat ulang form
    document.addEventListener('DOMContentLoaded', function() {
        if (oldFormData && oldFormData.id_barang && oldFormData.jumlah_beli) {
            // Jika ada data lama dari transaksi yang gagal, muat ulang
            for (let i = 0; i < oldFormData.id_barang.length; i++) {
                const itemId = oldFormData.id_barang[i];
                const itemQty = oldFormData.jumlah_beli[i];
                const itemData = items.find(it => it.id_barang == itemId);
                if (itemData) {
                    addItemRow(itemData, itemQty);
                }
            }
        } else if (items.length > 0 && itemListDiv.children.length === 0) {
            // Jika tidak ada data lama, tambahkan satu baris kosong seperti biasa
            addItemRow(); 
        }
    });

    // Fungsi untuk menghitung dan menampilkan total bayar
    function updateTotal() {
        let grandTotal = 0;
        const rows = itemListDiv.querySelectorAll('.item-row');

        rows.forEach(row => {
            const harga = parseFloat(row.getAttribute('data-harga')) || 0;
            const qtyInput = row.querySelector('input[name="jumlah_beli[]"]');
            const qty = parseInt(qtyInput.value) || 0;
            
            grandTotal += harga * qty;
        });

        const totalDisplay = document.getElementById('total-bayar-display');
        totalDisplay.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(grandTotal);
    }

    // --- SCRIPT UNTUK FORMAT MATA UANG DI INPUT UANG BAYAR ---
    const bayarDisplay = document.getElementById('uang_bayar_display');
    const bayarHidden = document.getElementById('uang_bayar');

    function formatCurrency(displayInput, hiddenInput) {
        // 1. Ambil nilai input dan hapus semua karakter non-digit
        let rawValue = displayInput.value.replace(/[^0-9]/g, '');

        // 2. Simpan nilai mentah ke input tersembunyi
        hiddenInput.value = rawValue;

        // 3. Format nilai untuk ditampilkan
        if (rawValue) {
            // Format dengan pemisah ribuan (titik)
            let formattedValue = new Intl.NumberFormat('id-ID').format(rawValue);
            displayInput.value = formattedValue;
        } else {
            displayInput.value = '';
        }
    }

    bayarDisplay.addEventListener('input', function() {
        formatCurrency(bayarDisplay, bayarHidden);
    });

    // Pastikan saat form disubmit, nilai yang dikirim adalah angka mentah
    document.querySelector('form').addEventListener('submit', function() {
        if (bayarDisplay.value) {
            bayarHidden.value = bayarDisplay.value.replace(/[^0-9]/g, '');
        }
    });
</script>

</body>
</html>