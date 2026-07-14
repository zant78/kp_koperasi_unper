<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
include 'koneksi.php';

$id_barang = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$barang = null;
$pesan_error = '';

// Ambil data barang untuk ditampilkan di form
if ($id_barang > 0) {
    $stmt = $koneksi->prepare("SELECT kode_barang, nama_barang, kategori, kode_barcode, harga_jual, harga_promo, promo_mulai, promo_selesai, stok, nama_vendor, contact_person, gambar_barang FROM barang WHERE id_barang = ?");
    $stmt->bind_param("i", $id_barang);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $barang = $result->fetch_assoc();
    } else {
        $_SESSION['pesan'] = "🛑 Barang tidak ditemukan.";
        header('Location: kelola_barang.php');
        exit;
    }
    $stmt->close();
}

// Proses update data saat form disubmit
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
    $id_barang_update = (int)$_POST['id_barang'];

    // --- LOGIKA UPLOAD GAMBAR ---
    $nama_file_gambar = null;
    if (isset($_FILES['gambar_barang']) && $_FILES['gambar_barang']['error'] == 0) {
        $target_dir = "assets/uploads/barang/";

        // Cek apakah direktori ada, jika tidak, buat secara rekursif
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
            $stmt_check = $koneksi->prepare("SELECT id_barang FROM barang WHERE kode_barang = ? AND id_barang != ?");
            $stmt_check->bind_param("si", $kode_barang, $id_barang_update);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $pesan_error = "Kode barang '<strong>" . htmlspecialchars($kode_barang) . "</strong>' sudah digunakan.";
            }
            $stmt_check->close();
        }

        // Cek duplikasi kode barcode sebelum update (kecuali punya sendiri)
        if (empty($pesan_error) && !empty($kode_barcode)) {
            $stmt_check = $koneksi->prepare("SELECT id_barang FROM barang WHERE kode_barcode = ? AND id_barang != ?");
            $stmt_check->bind_param("si", $kode_barcode, $id_barang_update);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $pesan_error = "Kode barcode '<strong>" . htmlspecialchars($kode_barcode) . "</strong>' sudah digunakan oleh barang lain.";
            }
            $stmt_check->close();
        }

        if (empty($pesan_error)) {
            // Jika harga promo kosong, set ke NULL untuk database
            $harga_promo_db = $harga_promo === 0.0 ? null : $harga_promo;
            $kode_barang_db = !empty($kode_barang) ? $kode_barang : null;
            // Jika kode barcode kosong, set ke NULL untuk database
            $kode_barcode_db = !empty($kode_barcode) ? $kode_barcode : null;
            $nama_vendor_db = !empty($nama_vendor) ? $nama_vendor : null;
            $contact_person_db = !empty($contact_person) ? $contact_person : null;

            if ($nama_file_gambar) {
                $stmt = $koneksi->prepare("UPDATE barang SET kode_barang = ?, nama_barang = ?, kategori = ?, kode_barcode = ?, harga_jual = ?, harga_promo = ?, promo_mulai = ?, promo_selesai = ?, stok = ?, nama_vendor = ?, contact_person = ?, gambar_barang = ? WHERE id_barang = ?");
                $stmt->bind_param("ssssddssisssi", $kode_barang_db, $nama_barang, $kategori, $kode_barcode_db, $harga_jual, $harga_promo_db, $promo_mulai, $promo_selesai, $stok, $nama_vendor_db, $contact_person_db, $nama_file_gambar, $id_barang_update);
            } else {
                $stmt = $koneksi->prepare("UPDATE barang SET kode_barang = ?, nama_barang = ?, kategori = ?, kode_barcode = ?, harga_jual = ?, harga_promo = ?, promo_mulai = ?, promo_selesai = ?, stok = ?, nama_vendor = ?, contact_person = ? WHERE id_barang = ?");
                $stmt->bind_param("ssssddssissi", $kode_barang_db, $nama_barang, $kategori, $kode_barcode_db, $harga_jual, $harga_promo_db, $promo_mulai, $promo_selesai, $stok, $nama_vendor_db, $contact_person_db, $id_barang_update);
            }
            
            if ($stmt->execute()) {
                // --- LOG AKTIVITAS: EDIT BARANG ---
                $id_pengguna_log = $_SESSION['id_pengguna'];
                $aktivitas_log = "Mengedit data barang: " . $nama_barang;
                $stmt_log = $koneksi->prepare("INSERT INTO log_aktivitas (id_pengguna, aktivitas) VALUES (?, ?)");
                $stmt_log->bind_param("is", $id_pengguna_log, $aktivitas_log);
                $stmt_log->execute();
                // ----------------------------------

                $_SESSION['pesan'] = "✅ Data barang **" . htmlspecialchars($nama_barang) . "** berhasil diperbarui!";
                header('Location: kelola_barang.php');
                exit;
            } else {
                $pesan_error = "🛑 Gagal memperbarui barang: " . $stmt->error;
            }
            $stmt->close();
        }
    }
    // Jika ada error, muat ulang data dari POST agar pengguna tidak perlu mengetik ulang
    if ($pesan_error) {
        $barang = ['kode_barang' => $_POST['kode_barang'], 'nama_barang' => $_POST['nama_barang'], 'kategori' => $_POST['kategori'], 'kode_barcode' => $_POST['kode_barcode'], 'harga_jual' => $_POST['harga_jual'], 'harga_promo' => $_POST['harga_promo'], 'promo_mulai' => $_POST['promo_mulai'], 'promo_selesai' => $_POST['promo_selesai'], 'stok' => $_POST['stok'], 'nama_vendor' => $_POST['nama_vendor'], 'contact_person' => $_POST['contact_person']];
    }
}

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<div class="container">
    <div class="header">
        <h2>✏️ Edit Data Barang</h2>
    </div>

    <a href="kelola_barang.php" class="nav-link">← Batal dan Kembali</a>

    <?php if ($pesan_error): ?>
        <p class="msg-error"><?php echo $pesan_error; ?></p>
    <?php endif; ?>

    <?php if ($barang): ?>
    <form method="POST" action="edit_barang.php?id=<?php echo $id_barang; ?>" enctype="multipart/form-data">
        <input type="hidden" name="id_barang" value="<?php echo $id_barang; ?>">
        <div class="form-group">
            <label for="kategori">Kategori:</label>
            <select id="kategori" name="kategori" required onchange="updateKodePrefix()">
                <option value="Makanan" <?php echo ($barang['kategori'] == 'Makanan') ? 'selected' : ''; ?>>Makanan</option>
                <option value="Minuman" <?php echo ($barang['kategori'] == 'Minuman') ? 'selected' : ''; ?>>Minuman</option>
                <option value="Perawatan" <?php echo ($barang['kategori'] == 'Perawatan') ? 'selected' : ''; ?>>Perawatan</option>
                <option value="Lainnya" <?php echo ($barang['kategori'] == 'Lainnya') ? 'selected' : ''; ?>>Lainnya</option>
            </select>
        </div>
        <div class="form-group">
            <label for="kode_barang">Kode Barang (Internal):</label>
            <div style="display: flex; gap: 10px;">
                <input type="text" id="kode_barang" name="kode_barang" value="<?php echo htmlspecialchars($barang['kode_barang'] ?? ''); ?>" placeholder="Contoh: MK-001" style="flex: 1;">
                <button type="button" onclick="buatKodeBarangOtomatis()" style="padding: 10px; background-color: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap;">Buat Kode</button>
            </div>
        </div>
        <div class="form-group">
            <label for="nama_barang">Nama Barang:</label>
            <input type="text" id="nama_barang" name="nama_barang" value="<?php echo htmlspecialchars($barang['nama_barang']); ?>" required>
        </div>
        <div class="form-group">
            <label for="gambar_barang">Gambar Barang:</label>
            <?php if (!empty($barang['gambar_barang'])): ?>
                <div style="margin-bottom: 10px;">
                    <img src="assets/uploads/barang/<?php echo htmlspecialchars($barang['gambar_barang']); ?>" alt="Gambar Saat Ini" style="max-width: 150px; border-radius: 8px; border: 1px solid #ddd;">
                </div>
            <?php endif; ?>
            <input type="file" id="gambar_barang" name="gambar_barang" accept="image/*">
            <small style="color: #666;">Biarkan kosong jika tidak ingin mengubah gambar.</small>
        </div>
        <div class="form-group">
            <label for="kode_barcode">Kode Barcode:</label>
            <input type="text" id="kode_barcode" name="kode_barcode" value="<?php echo htmlspecialchars($barang['kode_barcode']); ?>">
        </div>
        <div class="form-group">
            <label for="harga_jual">Harga Jual (Rp):</label>
            <!-- Input yang terlihat oleh pengguna -->
            <input type="text" id="harga_jual_display" value="<?php echo number_format($barang['harga_jual'], 0, ',', '.'); ?>" required>
            <!-- Input tersembunyi yang akan dikirim ke server -->
            <input type="hidden" id="harga_jual" name="harga_jual" value="<?php echo $barang['harga_jual']; ?>">
        </div>
        <div class="form-group">
            <label for="harga_promo">Harga Promo (Opsional):</label>
            <input type="text" id="harga_promo_display" value="<?php echo !empty($barang['harga_promo']) ? number_format($barang['harga_promo'], 0, ',', '.') : ''; ?>" placeholder="Kosongkan jika tidak ada promo">
            <input type="hidden" id="harga_promo" name="harga_promo" value="<?php echo $barang['harga_promo'] ?? ''; ?>">
        </div>
        <div class="form-group">
            <label for="promo_mulai">Tanggal Mulai Promo (Opsional):</label>
            <input type="date" id="promo_mulai" name="promo_mulai" value="<?php echo htmlspecialchars($barang['promo_mulai'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="promo_selesai">Tanggal Selesai Promo (Opsional):</label>
            <input type="date" id="promo_selesai" name="promo_selesai" value="<?php echo htmlspecialchars($barang['promo_selesai'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="stok">Stok:</label>
            <input type="number" id="stok" name="stok" value="<?php echo $barang['stok']; ?>" min="0" required>
        </div>

        <hr style="margin: 20px 0;">

        <div class="form-group">
            <label for="nama_vendor">Nama Vendor/Perusahaan (Opsional):</label>
            <input type="text" id="nama_vendor" name="nama_vendor" value="<?php echo htmlspecialchars($barang['nama_vendor'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="contact_person">Contact Person Vendor (Opsional):</label>
            <input type="text" id="contact_person" name="contact_person" value="<?php echo htmlspecialchars($barang['contact_person'] ?? ''); ?>">
        </div>
        <button type="submit" class="btn-submit">Simpan Perubahan</button>
    </form>
    <?php endif; ?>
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
        // Ini menjaga agar nomor urut tidak berubah jika hanya kategori yang diganti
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