<?php
include 'koneksi.php';

$services = [];
$services_from_db = [];

$res = mysqli_query($conn, "SHOW TABLES LIKE 'layanan'");
if($res && mysqli_num_rows($res) > 0){
    $q = mysqli_query($conn, "SELECT * FROM layanan");
    while($r = mysqli_fetch_assoc($q)) $services_from_db[] = $r;
}

if(!empty($services_from_db)){
    $services = $services_from_db;
} else {
    // fallback services
    $services = [
        ['nama' => 'Cuci Kering', 'harga' => 'Rp 8.000/kg', 'durasi' => '2 hari'],
        ['nama' => 'Cuci Basah', 'harga' => 'Rp 6.000/kg', 'durasi' => '1 hari'],
        ['nama' => 'Setrika Saja', 'harga' => 'Rp 4.000/kg', 'durasi' => '1 hari'],
        ['nama' => 'Cuci Karpet', 'harga' => 'Rp 50.000/pcs', 'durasi' => '3 hari'],
    ];
}

$status_result = null;
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_status'])){
    $query = mysqli_real_escape_string($conn, trim($_POST['query']));

    $res2 = mysqli_query($conn, "SHOW TABLES LIKE 'transaksi'");
    if($res2 && mysqli_num_rows($res2) > 0){
        $q2 = mysqli_query($conn, "SELECT * FROM transaksi WHERE id_transaksi='$query' OR no_hp='$query' OR email='$query' LIMIT 1");
        if($q2 && mysqli_num_rows($q2) > 0) $status_result = mysqli_fetch_assoc($q2);
        else $status_result = false;
    } else {
        $status_result = 'no_table';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard Pelanggan - Shafa Laundry</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
    .hero{display:flex;gap:30px;align-items:center;margin-bottom:20px}
    .hero .welcome{flex:1}
    .services{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-top:20px}
    .service{background:white;padding:16px;border-radius:12px;box-shadow:0 6px 18px rgba(0,0,0,0.06)}
    .status-box{background:white;padding:16px;border-radius:12px;box-shadow:0 6px 18px rgba(0,0,0,0.06);}
    .check-form{display:flex;gap:8px}
    .check-form input{flex:1}
    .img-washer{max-width:220px;border-radius:12px}
    </style>
</head>
<body>

<div class="main" style="margin-left:0;max-width:1100px;margin:30px auto;padding:20px;">
    <div class="navbar" style="margin-bottom:18px;">
        <h2>Dashboard Pelanggan</h2>
        <p>Layanan cepat dan terpercaya — cek status pesanan Anda di sini.</p>
    </div>

    <div class="hero">
        <div class="welcome">
            <h3>Selamat datang di Shafa Laundry</h3>
            <p>Lihat layanan kami atau masukkan ID pesanan / nomor HP / email untuk mengecek status.</p>

            <div class="status-box" style="margin-top:12px;">
                <form method="POST" class="check-form">
                    <input type="text" name="query" placeholder="Masukkan ID pesanan / No HP / Email" required>
                    <button type="submit" name="check_status">Cek Status</button>
                </form>

                <?php if($status_result === 'no_table'): ?>
                    <p style="margin-top:10px;color:#666">Tidak ada data transaksi di sistem. Hubungi admin untuk info lebih lanjut.</p>
                <?php elseif($status_result === false): ?>
                    <p style="margin-top:10px;color:#e53935">Tidak ditemukan pesanan dengan data tersebut.</p>
                <?php elseif(is_array($status_result)): ?>
                    <div style="margin-top:10px;">
                        <strong>ID:</strong> <?=htmlspecialchars($status_result['id_transaksi'] ?? '-')?><br>
                        <strong>Nama:</strong> <?=htmlspecialchars($status_result['nama_pelanggan'] ?? '-')?><br>
                        <strong>Status:</strong> <?=htmlspecialchars($status_result['status'] ?? '-')?><br>
                        <strong>Total:</strong> <?=htmlspecialchars($status_result['total'] ?? '-')?><br>

                        <form method="POST" action="send_notification.php" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
                            <input type="hidden" name="id_transaksi" value="<?=htmlspecialchars($status_result['id_transaksi'])?>">
                            <input type="hidden" name="email" value="<?=htmlspecialchars($status_result['email'] ?? '')?>">
                            <input type="hidden" name="no_hp" value="<?=htmlspecialchars($status_result['no_hp'] ?? '')?>">
                            <input type="text" name="message" placeholder="Pesan singkat untuk pelanggan" value="Status pesanan Anda: <?=htmlspecialchars($status_result['status'] ?? '')?>" style="flex:1;min-width:220px;padding:8px;border-radius:8px;border:1px solid #ddd">
                            <label style="display:flex;align-items:center;gap:6px"><input type="checkbox" name="send_email" value="1" checked> Email</label>
                            <label style="display:flex;align-items:center;gap:6px"><input type="checkbox" name="send_sms" value="1"> SMS</label>
                            <button type="submit" style="padding:8px 12px;border-radius:8px;background:#1e88e5;color:#fff;border:none;">Kirim Notifikasi</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <img class="img-washer" src="assets/washer.svg" alt="Washer">
        </div>
    </div>

    <div>
        <h3>Daftar Layanan</h3>
        <div class="services">
            <?php foreach($services as $s): ?>
                <div class="service">
                    <h4><?=htmlspecialchars($s['nama'])?></h4>
                    <p><strong>Harga:</strong> <?=htmlspecialchars($s['harga'] ?? '-')?></p>
                    <p><strong>Estimasi:</strong> <?=htmlspecialchars($s['durasi'] ?? '-')?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

</body>
</html>
