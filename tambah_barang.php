<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php'; 

// --- AUTO GENERATE KODE BARANG (Auto-Increment) ---
$kode_otomatis = "MK-001"; // Default jika belum ada data (Default Makanan)
$sql_last_code = "SELECT kode_barang FROM barang WHERE kode_barang LIKE 'MK-%' ORDER BY LENGTH(kode_barang) DESC, kode_barang DESC LIMIT 1";
$result_last = $koneksi->query($sql_last_code);

if ($result_last && $result_last->num_rows > 0) {
    $row_last = $result_last->fetch_assoc();
    $last_code = $row_last['kode_barang'];
    // Ambil angka dari string (misal KB-005 -> 5)
    $last_number = (int)substr($last_code, 3);
    $kode_otomatis = "KB-" . str_pad($last_number + 1, 3, "0", STR_PAD_LEFT);
}

$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kode_barang = $koneksi->real_escape_string(trim($_POST['kode_barang']));
    $nama_barang = $koneksi->real_escape_string($_POST['nama_barang']);
    $kategori = $koneksi->real_escape_string($_POST['kategori']);
    $harga_jual = (float)$_POST['harga_jual'];
    $harga_promo = !empty($_POST['harga_promo']) ? (float)$_POST['harga_promo'] : null;
    $kode_barcode = $koneksi->real_escape_string(trim($_POST['kode_barcode']));
    $promo_mulai = !empty($_POST['promo_mulai']) ? $_POST['promo_mulai'] : null;
    $promo_selesai = !empty($_POST['promo_selesai']) ? $_POST['promo_selesai'] : null;
    $stok = (int)$_POST['stok'];
    $nama_vendor = $koneksi->real_escape_string(trim($_POST['nama_vendor']));
    $contact_person = $koneksi->real_escape_string(trim($_POST['contact_person']));

    // --- LOGIKA UPLOAD GAMBAR ---
    $nama_file_gambar = null;
    if (isset($_FILES['gambar_barang']) && $_FILES['gambar_barang']['error'] == 0) {
        $target_dir = "assets/uploads/barang/";

        // SOLUSI: Cek apakah direktori ada, jika tidak, buat secara rekursif
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $nama_file_asli = basename($_FILES["gambar_barang"]["name"]);
        $tipe_file = strtolower(pathinfo($nama_file_asli, PATHINFO_EXTENSION));
        
        // Buat nama file unik untuk menghindari konflik
        $nama_file_gambar = uniqid('brg_', true) . '.' . $tipe_file;
        $target_file = $target_dir . $nama_file_gambar;

        // Validasi tipe file
        $allow_types = ['jpg', 'png', 'jpeg', 'gif', 'webp'];
        if (!in_array($tipe_file, $allow_types)) {
            $pesan_error = "Hanya file gambar (JPG, JPEG, PNG, GIF, WEBP) yang diizinkan.";
        } else {
            // Pindahkan file yang di-upload
            if (!move_uploaded_file($_FILES["gambar_barang"]["tmp_name"], $target_file)) {
                $pesan_error = "Terjadi kesalahan saat mengupload gambar.";
            }
        }
    }

    if (empty($nama_barang) || $harga_jual <= 0 || $stok < 0) {
        $pesan_error = "Semua field harus diisi dengan nilai yang valid.";
    } else if ($harga_promo !== null && $harga_promo >= $harga_jual) {
        $pesan_error = "Harga promo harus lebih rendah dari harga jual normal.";
    } else if ($harga_promo !== null && $harga_promo <= 0) {
        $pesan_error = "Harga promo harus lebih dari 0.";
    } else if (($promo_mulai && !$promo_selesai) || (!$promo_mulai && $promo_selesai)) {
        $pesan_error = "Tanggal mulai dan selesai promo harus diisi keduanya.";
    } else if ($promo_mulai && $promo_selesai && $promo_selesai < $promo_mulai) {
        $pesan_error = "Tanggal selesai promo tidak boleh sebelum tanggal mulai.";
    } else {
        // Cek duplikasi kode barang (Internal)
        if (!empty($kode_barang)) {
            $stmt_check = $koneksi->prepare("SELECT id_barang FROM barang WHERE kode_barang = ?");
            $stmt_check->bind_param("s", $kode_barang);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $pesan_error = "Kode barang '<strong>" . htmlspecialchars($kode_barang) . "</strong>' sudah digunakan.";
            }
            $stmt_check->close();
        }

        // Cek duplikasi kode barcode sebelum insert
        if (empty($pesan_error) && !empty($kode_barcode)) {
            $stmt_check = $koneksi->prepare("SELECT id_barang FROM barang WHERE kode_barcode = ?");
            $stmt_check->bind_param("s", $kode_barcode);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $pesan_error = "Kode barcode '<strong>" . htmlspecialchars($kode_barcode) . "</strong>' sudah digunakan oleh barang lain.";
            }
            $stmt_check->close();
        }

        if (empty($pesan_error)) { // Hanya proses jika tidak ada error sebelumnya
            $kode_barang_db = !empty($kode_barang) ? $kode_barang : null;
            $harga_promo_db = $harga_promo === 0.0 ? null : $harga_promo;
            $kode_barcode_db = !empty($kode_barcode) ? $kode_barcode : null;
            $nama_vendor_db = !empty($nama_vendor) ? $nama_vendor : null;
            $contact_person_db = !empty($contact_person) ? $contact_person : null;

            $stmt = $koneksi->prepare("INSERT INTO barang (kode_barang, nama_barang, kategori, kode_barcode, harga_jual, harga_promo, promo_mulai, promo_selesai, stok, nama_vendor, contact_person, gambar_barang) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssddssisss", $kode_barang_db, $nama_barang, $kategori, $kode_barcode_db, $harga_jual, $harga_promo_db, $promo_mulai, $promo_selesai, $stok, $nama_vendor_db, $contact_person_db, $nama_file_gambar);
        
            if ($stmt->execute()) {
                // --- LOG AKTIVITAS: TAMBAH BARANG ---
                $id_pengguna_log = $_SESSION['id_pengguna'];
                $aktivitas_log = "Menambahkan barang baru: " . $nama_barang;
                $stmt_log = $koneksi->prepare("INSERT INTO log_aktivitas (id_pengguna, aktivitas) VALUES (?, ?)");
                $stmt_log->bind_param("is", $id_pengguna_log, $aktivitas_log);
                $stmt_log->execute();
                // ------------------------------------

                $pesan_sukses = "✅ Barang **" . htmlspecialchars($nama_barang) . "** berhasil ditambahkan!";
            } else {
                $pesan_error = "🛑 Gagal menambahkan barang: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang Stok Baru</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="has-sidebar">

<div class="sidebar">
    <div class="sidebar-toggle">☰</div>
    <nav class="sidebar-nav">
        <a href="input_penjualan.php">🧾 Kembali ke Transaksi</a>
        <a href="kelola_barang.php">🛠️ Kelola Barang</a>
        <a href="logout.php" class="logout-link">🚪 Logout</a>
    </nav>
</div>

<div class="container">
    <div class="header">
        <h2>📦 Tambah Stok Barang Baru</h2>
    </div>

    <?php if ($pesan_sukses): ?>
        <p class="msg-success"><?php echo $pesan_sukses; ?></p>
    <?php endif; ?>
    <?php if ($pesan_error): ?>
        <p class="msg-error"><?php echo $pesan_error; ?></p>
    <?php endif; ?>

    <form method="POST" action="tambah_barang.php" enctype="multipart/form-data">
        <div class="form-group">
            <label for="kategori">Kategori:</label>
            <select id="kategori" name="kategori" required onchange="updateKodePrefix()">
                <option value="Makanan">Makanan</option>
                <option value="Minuman">Minuman</option>
                <option value="Perawatan">Perawatan</option>
                <option value="Lainnya">Lainnya</option>
            </select>
        </div>

        <div class="form-group">
            <label for="kode_barang">Kode Barang (Internal):</label>
            <div style="display: flex; gap: 10px;">
                <input type="text" id="kode_barang" name="kode_barang" value="<?php echo $kode_otomatis; ?>" placeholder="Contoh: MK-001 (Opsional)" style="flex: 1;">
                <button type="button" onclick="buatKodeBarangOtomatis()" style="padding: 10px; background-color: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap;">Buat Kode</button>
            </div>
        </div>

        <div class="form-group">
            <label for="nama_barang">Nama Barang:</label>
            <input type="text" id="nama_barang" name="nama_barang" required>
        </div>

        <div class="form-group">
            <label for="gambar_barang">Gambar Barang (Opsional):</label>
            <input type="file" id="gambar_barang" name="gambar_barang" accept="image/*">
        </div>
        
        <div class="form-group">
            <label for="kode_barcode">Kode Barcode:</label>
            <div style="display: flex; gap: 10px;">
                <input type="text" id="kode_barcode" name="kode_barcode" placeholder="Scan atau buat otomatis" style="flex: 1;">
                <button type="button" onclick="buatKodeOtomatis()" style="padding: 10px; background-color: #17a2b8; color: white; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap;">Buat Kode</button>
            </div>
            <small style="color: #666; font-size: 0.85em; margin-top: 5px; display: block;">Klik tombol jika barang tidak memiliki barcode bawaan.</small>
        </div>

        <div class="form-group">
            <label for="harga_jual">Harga Jual (Rp):</label>
            <!-- Input yang terlihat oleh pengguna -->
            <input type="text" id="harga_jual_display" placeholder="Contoh: 10000" required>
            <!-- Input tersembunyi yang akan dikirim ke server -->
            <input type="hidden" id="harga_jual" name="harga_jual">
        </div>
        
        <div class="form-group">
            <label for="harga_promo">Harga Promo (Opsional):</label>
            <!-- Input yang terlihat oleh pengguna -->
            <input type="text" id="harga_promo_display" placeholder="Kosongkan jika tidak ada promo">
            <!-- Input tersembunyi yang akan dikirim ke server -->
            <input type="hidden" id="harga_promo" name="harga_promo">
        </div>
        <div class="form-group">
            <label for="promo_mulai">Tanggal Mulai Promo (Opsional):</label>
            <input type="date" id="promo_mulai" name="promo_mulai">
        </div>
        <div class="form-group">
            <label for="promo_selesai">Tanggal Selesai Promo (Opsional):</label>
            <input type="date" id="promo_selesai" name="promo_selesai">
        </div>
        <div class="form-group">
            <label for="stok">Stok Awal:</label>
            <input type="number" id="stok" name="stok" min="0" required>
        </div>

        <hr style="margin: 20px 0;">

        <div class="form-group">
            <label for="nama_vendor">Nama Vendor/Perusahaan (Opsional):</label>
            <input type="text" id="nama_vendor" name="nama_vendor">
        </div>
        <div class="form-group">
            <label for="contact_person">Contact Person Vendor (Opsional):</label>
            <input type="text" id="contact_person" name="contact_person">
        </div>
        
        <button type="submit" class="btn-submit">Simpan Barang</button>
    </form>
</div>

<script>
    const hargaDisplay = document.getElementById('harga_jual_display');
    const hargaHidden = document.getElementById('harga_jual');
    const promoDisplay = document.getElementById('harga_promo_display');
    const promoHidden = document.getElementById('harga_promo');

    function getPrefix(kategori) {
        switch(kategori) {
            case 'Makanan': return 'MK';
            case 'Minuman': return 'MN';
            case 'Perawatan': return 'PR';
            case 'Lainnya': return 'LN';
            default: return 'KB';
        }
    }

    function updateKodePrefix() {
        const kategori = document.getElementById('kategori').value;
        const prefix = getPrefix(kategori);
        const inputKode = document.getElementById('kode_barang');
        // Jika format saat ini adalah XX-Angka, ganti XX dengan prefix baru
        if (/^[A-Z]{2}-\d+$/.test(inputKode.value)) {
            const parts = inputKode.value.split('-');
            inputKode.value = prefix + '-' + parts[1];
        }
    }

    function buatKodeBarangOtomatis() {
        const kategori = document.getElementById('kategori').value;
        const prefix = getPrefix(kategori);
        const random = Math.floor(10000 + Math.random() * 90000);
        document.getElementById('kode_barang').value = prefix + '-' + random;
    }

    function buatKodeOtomatis() {
        // Membuat kode unik: TahunBulanTanggalJamMenitDetik + 2 digit acak
        const now = new Date();
        const timestamp = now.getFullYear().toString() + 
                        (now.getMonth() + 1).toString().padStart(2, '0') + 
                        now.getDate().toString().padStart(2, '0') + 
                        now.getHours().toString().padStart(2, '0') + 
                        now.getMinutes().toString().padStart(2, '0') + 
                        now.getSeconds().toString().padStart(2, '0');
        const random = Math.floor(Math.random() * 99).toString().padStart(2, '0');
        document.getElementById('kode_barcode').value = timestamp + random;
    }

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

    hargaDisplay.addEventListener('input', function() {
        formatCurrency(hargaDisplay, hargaHidden);
    });

    promoDisplay.addEventListener('input', function() {
        formatCurrency(promoDisplay, promoHidden);
    });

    // Pastikan saat form disubmit, nilai yang dikirim adalah angka mentah
    document.querySelector('form').addEventListener('submit', function() {
        if (hargaDisplay.value) {
            hargaHidden.value = hargaDisplay.value.replace(/[^0-9]/g, '');
        }
        if (promoDisplay.value) {
            promoHidden.value = promoDisplay.value.replace(/[^0-9]/g, '');
        }
    });
</script>

</body>
</html>