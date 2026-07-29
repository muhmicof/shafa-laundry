<?php
session_start();
include 'koneksi.php';

// Enforce authentication (Only Kasir, Admin, or Owner can confirm orders)
if (!isset($_SESSION['login']) || !isset($_SESSION['role'])) {
    header("Location: login.php?pesan=belum_login");
    exit;
}

$active_role = $_SESSION['role'];
$user_name = $_SESSION['nama'];

// Get parameters from WhatsApp click
$nama = mysqli_real_escape_string($conn, trim($_GET['nama'] ?? ''));
$no_hp = mysqli_real_escape_string($conn, trim($_GET['no_hp'] ?? ''));
$id_layanan = (int)($_GET['id_layanan'] ?? 0);
$catatan = mysqli_real_escape_string($conn, trim($_GET['catatan'] ?? ''));

// Fetch Service details
$service_name = "-";
$service_harga = 0;
$service_satuan = "kg";
if ($id_layanan > 0) {
    $q_serv = mysqli_query($conn, "SELECT * FROM layanan WHERE id_layanan = $id_layanan LIMIT 1");
    if ($q_serv && mysqli_num_rows($q_serv) > 0) {
        $serv = mysqli_fetch_assoc($q_serv);
        $service_name = $serv['nama'];
        $service_harga = $serv['harga'];
        $service_satuan = $serv['satuan'];
    }
}

$success_message = "";
$error_message = "";

// Handle submission/confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_pesanan'])) {
    $nama_post = mysqli_real_escape_string($conn, trim($_POST['nama_pelanggan']));
    $no_hp_post = mysqli_real_escape_string($conn, trim($_POST['no_hp']));
    $email_post = mysqli_real_escape_string($conn, trim($_POST['email']));
    $id_layanan_post = (int)$_POST['id_layanan'];
    $berat_post = (float)$_POST['berat_jumlah'];
    $catatan_post = mysqli_real_escape_string($conn, trim($_POST['catatan']));
    
    // Fetch rate
    $q_rate = mysqli_query($conn, "SELECT harga FROM layanan WHERE id_layanan = $id_layanan_post LIMIT 1");
    if ($q_rate && mysqli_num_rows($q_rate) > 0) {
        $rate_row = mysqli_fetch_assoc($q_rate);
        $rate = $rate_row['harga'];
    } else {
        $rate = 0;
    }
    
    $total_harga = ceil($rate * $berat_post);
    
    // Generate order ID: SL-YYMMDD-XXX
    $date_prefix = 'SL-' . date('ymd');
    $q_last = mysqli_query($conn, "SELECT id_transaksi FROM transaksi WHERE id_transaksi LIKE '$date_prefix%' ORDER BY id_transaksi DESC LIMIT 1");
    if ($q_last && mysqli_num_rows($q_last) > 0) {
        $last_row = mysqli_fetch_assoc($q_last);
        $last_id = $last_row['id_transaksi'];
        $last_num = (int)substr($last_id, -3);
        $next_num = $last_num + 1;
    } else {
        $next_num = 1;
    }
    
    $id_transaksi = $date_prefix . '-' . str_pad($next_num, 3, '0', STR_PAD_LEFT);
    
    $query_insert = "INSERT INTO transaksi (id_transaksi, nama_pelanggan, email, no_hp, id_layanan, berat_jumlah, total_harga, status, tanggal_masuk, tanggal_selesai, catatan) 
                     VALUES ('$id_transaksi', '$nama_post', '$email_post', '$no_hp_post', $id_layanan_post, $berat_post, $total_harga, 'Diproses', NOW(), NULL, '$catatan_post')";
                     
    if (mysqli_query($conn, $query_insert)) {
        // Redirect with success parameter
        header("Location: transaksi.php?pesan=tambah_sukses");
        exit;
    } else {
        $error_message = "Gagal memproses konfirmasi pesanan ke database: " . mysqli_error($conn);
    }
}

// Fetch all services for dropdown editing
$all_services = [];
$q_all = mysqli_query($conn, "SELECT * FROM layanan");
if ($q_all) {
    while ($r = mysqli_fetch_assoc($q_all)) {
        $all_services[] = $r;
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pesanan WhatsApp - Shafa Laundry</title>
    <!-- FontAwesome, CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/modern-landing.css">
    <style>
        .confirmation-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        }
        .confirmation-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 580px;
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.08);
        }
    </style>
</head>
<body>

    <div class="confirmation-container">
        <div class="confirmation-card">
            
            <div style="text-align: center; margin-bottom: 24px;">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #eff6ff; color: var(--accent); font-size: 28px; margin-bottom: 16px;">
                    <i class="fa-brands fa-whatsapp"></i>
                </div>
                <h2 style="font-size: 24px; font-weight: 800; color: var(--dark);">Konfirmasi Pesanan WhatsApp</h2>
                <p style="color: var(--muted); font-size: 14px; margin-top: 4px;">Harap tinjau detail pemesanan pelanggan sebelum memasukkannya ke database.</p>
            </div>
            
            <?php if (!empty($error_message)): ?>
                <div style="background-color: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 20px;">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?= $error_message ?>
                </div>
            <?php endif; ?>
            
            <form action="konfirmasi_wa.php" method="POST">
                <input type="hidden" name="konfirmasi_pesanan" value="1">
                
                <div class="form-group">
                    <label for="c_nama">Nama Pelanggan</label>
                    <input type="text" name="nama_pelanggan" id="c_nama" class="form-control" value="<?= htmlspecialchars($nama) ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="c_phone">Nomor Telepon/WA</label>
                        <input type="tel" name="no_hp" id="c_phone" class="form-control" value="<?= htmlspecialchars($no_hp) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="c_email">E-mail Pelanggan (Opsional)</label>
                        <input type="email" name="email" id="c_email" class="form-control" placeholder="Hubungkan email pelanggan">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="c_layanan">Layanan Terpilih</label>
                        <select name="id_layanan" id="c_layanan" class="form-control" onchange="calculatePrice()" required>
                            <?php foreach ($all_services as $s): ?>
                                <option value="<?= $s['id_layanan'] ?>" data-harga="<?= $s['harga'] ?>" data-satuan="<?= $s['satuan'] ?>" <?= ($s['id_layanan'] == $id_layanan) ? 'selected' : '' ?>><?= htmlspecialchars($s['nama']) ?> (Rp <?= number_format($s['harga'], 0, ',', '.') ?>/<?= htmlspecialchars($s['satuan']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="c_berat">Timbangan / Berat (<span id="c_label_satuan"><?= $service_satuan ?></span>)</label>
                        <input type="number" step="0.01" name="berat_jumlah" id="c_berat" class="form-control" value="1.00" onkeyup="calculatePrice()" onchange="calculatePrice()" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="c_catatan">Catatan / Alamat Penjemputan</label>
                    <textarea name="catatan" id="c_catatan" class="form-control" style="height: 60px; resize: none;" required><?= htmlspecialchars($catatan) ?></textarea>
                </div>
                
                <div style="background: var(--light); padding: 16px 20px; border-radius: var(--radius); display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                    <div>
                        <span style="font-size: 13px; color: var(--muted); font-weight: 500;">Estimasi Total Tarif</span>
                        <h4 style="font-size: 22px; font-weight: 800; color: var(--accent);" id="c_total_display">Rp <?= number_format($service_harga, 0, ',', '.') ?></h4>
                    </div>
                    <span style="font-size: 11px; background: var(--accent-light); color: var(--accent); padding: 4px 10px; border-radius: 6px; font-weight: 700; text-transform: uppercase;">STATUS: DIPROSES</span>
                </div>
                
                <div style="display: flex; gap: 12px;">
                    <a href="dashboard.php" class="btn btn-outline" style="flex: 1; text-align: center; text-decoration: none;">Batal</a>
                    <button type="submit" class="btn btn-primary" style="flex: 2;"><i class="fa-solid fa-circle-check"></i> Konfirmasi & Simpan</button>
                </div>
            </form>
            
        </div>
    </div>

    <!-- Live Calculator Script -->
    <script>
        function calculatePrice() {
            const select = document.getElementById('c_layanan');
            const weightInput = document.getElementById('c_berat');
            const display = document.getElementById('c_total_display');
            const labelSatuan = document.getElementById('c_label_satuan');
            
            const selectedOption = select.options[select.selectedIndex];
            if (!selectedOption) return;
            
            const harga = parseInt(selectedOption.getAttribute('data-harga'));
            const satuan = selectedOption.getAttribute('data-satuan');
            labelSatuan.innerText = satuan;
            
            const berat = parseFloat(weightInput.value);
            if (isNaN(berat) || berat <= 0) {
                display.innerText = "Rp 0";
                return;
            }
            
            const total = Math.ceil(harga * berat);
            display.innerText = "Rp " + total.toLocaleString('id-ID');
        }
        
        // Execute calculator on load
        window.addEventListener('DOMContentLoaded', calculatePrice);
    </script>
</body>
</html>
