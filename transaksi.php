<?php
session_start();
include 'koneksi.php';

if (!function_exists('getStatusBadgeClass')) {
    function getStatusBadgeClass($status) {
        if ($status === 'Pending') return 'pending';
        if ($status === 'Diproses') return 'process';
        if ($status === 'Dicuci') return 'wash';
        if ($status === 'Disetrika') return 'iron';
        if ($status === 'Selesai') return 'finish';
        if ($status === 'Diambil') return 'taken';
        return 'pending';
    }
}

// Enforce authentication
if (!isset($_SESSION['login']) || !isset($_SESSION['role'])) {
    header("Location: login.php?pesan=belum_login");
    exit;
}

$active_role = $_SESSION['role'];
$user_name = $_SESSION['nama'];

// 1. Handle Status Updates (Kasir & Admin ONLY)
if (isset($_GET['action']) && $_GET['action'] == 'update_status' && isset($_GET['id']) && isset($_GET['status'])) {
    if ($active_role == 'owner') {
        header("Location: transaksi.php?pesan=denied");
        exit;
    }
    
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $status = mysqli_real_escape_string($conn, $_GET['status']);
    
    $date_query = "";
    if ($status == 'Selesai' || $status == 'Diambil') {
        $date_query = ", tanggal_selesai = NOW()";
    } else {
        $date_query = ", tanggal_selesai = NULL";
    }
    
    $update = mysqli_query($conn, "UPDATE transaksi SET status = '$status' $date_query WHERE id_transaksi = '$id'");
    if ($update) {
        header("Location: transaksi.php?pesan=update_sukses");
        exit;
    } else {
        header("Location: transaksi.php?pesan=error");
        exit;
    }
}

// 2. Handle Insert Order (Kasir & Admin ONLY)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_transaksi'])) {
    if ($active_role == 'owner') {
        header("Location: transaksi.php?pesan=denied");
        exit;
    }
    
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama_pelanggan']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $no_hp = mysqli_real_escape_string($conn, trim($_POST['no_hp']));
    $id_layanan = (int)$_POST['id_layanan'];
    $berat = (float)$_POST['berat_jumlah'];
    $catatan = mysqli_real_escape_string($conn, trim($_POST['catatan']));
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Fetch rate
    $q_rate = mysqli_query($conn, "SELECT harga FROM layanan WHERE id_layanan = $id_layanan LIMIT 1");
    $rate_row = mysqli_fetch_assoc($q_rate);
    $rate = $rate_row['harga'];
    
    $total_harga = ceil($rate * $berat);
    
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
    
    $tanggal_selesai = ($status == 'Selesai') ? "NOW()" : "NULL";
    
    $query_insert = "INSERT INTO transaksi (id_transaksi, nama_pelanggan, email, no_hp, id_layanan, berat_jumlah, total_harga, status, tanggal_masuk, tanggal_selesai, catatan) 
                     VALUES ('$id_transaksi', '$nama', '$email', '$no_hp', $id_layanan, $berat, $total_harga, '$status', NOW(), $tanggal_selesai, '$catatan')";
                     
    $insert = mysqli_query($conn, $query_insert);
    if ($insert) {
        header("Location: transaksi.php?pesan=tambah_sukses");
        exit;
    } else {
        header("Location: transaksi.php?pesan=error");
        exit;
    }
}

// 3. Handle Deletion (Admin ONLY)
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    if ($active_role != 'admin') {
        header("Location: transaksi.php?pesan=denied");
        exit;
    }
    
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $delete = mysqli_query($conn, "DELETE FROM transaksi WHERE id_transaksi = '$id'");
    if ($delete) {
        header("Location: transaksi.php?pesan=hapus_sukses");
        exit;
    } else {
        header("Location: transaksi.php?pesan=error");
        exit;
    }
}

// 4. Fetch All Services for forms
$services = [];
$q_serv = mysqli_query($conn, "SELECT * FROM layanan");
if ($q_serv) {
    while ($r = mysqli_fetch_assoc($q_serv)) {
        $services[] = $r;
    }
}

// 5. Fetch Orders with Filters / Searches
$search_query = "";
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, trim($_GET['search']));
    $search_query = "AND (t.id_transaksi LIKE '%$search%' OR t.nama_pelanggan LIKE '%$search%' OR t.no_hp LIKE '%$search%')";
}

$status_filter = "";
if (isset($_GET['status_filter']) && $_GET['status_filter'] != '') {
    $st = mysqli_real_escape_string($conn, $_GET['status_filter']);
    $status_filter = "AND t.status = '$st'";
}

$query_select = "SELECT t.*, l.nama AS nama_layanan, l.harga AS harga_layanan, l.satuan AS satuan_layanan 
                 FROM transaksi t 
                 JOIN layanan l ON t.id_layanan = l.id_layanan 
                 WHERE 1=1 $search_query $status_filter 
                 ORDER BY t.tanggal_masuk DESC, t.id_transaksi DESC";
                 
$orders_result = mysqli_query($conn, $query_select);
$orders = [];
if ($orders_result) {
    while ($r = mysqli_fetch_assoc($orders_result)) {
        $orders[] = $r;
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Shafa Laundry Portal</title>
    <!-- FontAwesome, CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/modern-landing.css">
    <style>
        /* Invoice Printer Styles */
        .invoice-box {
            font-family: 'Courier New', Courier, monospace;
            max-width: 320px;
            margin: 0 auto;
            padding: 10px;
            border: 1px dashed #cbd5e1;
            color: #1e293b;
            background: #fff;
        }
        .invoice-header { text-align: center; margin-bottom: 12px; }
        .invoice-line { border-top: 1px dashed #475569; margin: 8px 0; }
        .invoice-row { display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 13px; }
        .invoice-total { font-weight: bold; font-size: 15px; }
    </style>
</head>
<body style="background-color: #f8fafc;">

    <div class="dashboard-layout">
        
        <!-- Sidebar Navigation -->
        <aside class="dashboard-sidebar">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; width: 100%;">
                <a href="dashboard.php" class="sidebar-logo" style="margin-bottom: 0;">
                    <i class="fa-solid fa-soap"></i> Shafa Laundry
                </a>
                <button onclick="toggleSidebar()" class="sidebar-close-btn" style="background: none; border: none; color: #94a3b8; font-size: 28px; cursor: pointer; display: none; padding: 0 8px;">&times;</button>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="dashboard.php" class="sidebar-link">
                        <i class="fa-solid fa-chart-pie"></i> Dashboard
                    </a>
                </li>
                
                <?php if ($active_role == 'admin' || $active_role == 'kasir' || $active_role == 'owner'): ?>
                    <li>
                        <a href="transaksi.php" class="sidebar-link active">
                            <i class="fa-solid fa-receipt"></i> Transaksi
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if ($active_role == 'admin' || $active_role == 'kasir'): ?>
                    <li>
                        <a href="pelanggan.php" class="sidebar-link">
                            <i class="fa-solid fa-users"></i> Pelanggan
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if ($active_role == 'admin'): ?>
                    <li>
                        <a href="layanan.php" class="sidebar-link">
                            <i class="fa-solid fa-jug-detergent"></i> Layanan
                        </a>
                    </li>
                    <li>
                        <a href="pengguna.php" class="sidebar-link">
                            <i class="fa-solid fa-user-gear"></i> Pengguna (Users)
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            
            <div class="sidebar-footer">
                <div class="user-avatar-initial">
                    <?= strtoupper(substr($user_name, 0, 1)) ?>
                </div>
                <div class="user-meta" style="flex: 1;">
                    <h5><?= htmlspecialchars($user_name) ?></h5>
                    <span><?= htmlspecialchars($active_role) ?> Portal</span>
                </div>
                <a href="logout.php" style="color: #94a3b8; font-size: 18px;" title="Keluar Sistem">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            </div>
        </aside>
        
        <!-- Main Panel Content -->
        <main class="dashboard-main">
            
            <!-- Header -->
            <header class="dashboard-header">
                <div class="dashboard-title-wrapper">
                    <button class="sidebar-toggle-btn" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title">
                        <h2>Manajemen Transaksi</h2>
                        <p>Kelola, saring, cari, input orderan baru, serta cetak bukti nota transaksi Shafa Laundry.</p>
                    </div>
                </div>
                <div class="dashboard-header-right">
                    <?php if ($active_role != 'owner'): ?>
                        <button class="btn btn-primary" onclick="openCreateModal()"><i class="fa-solid fa-plus"></i> Input Transaksi Baru</button>
                    <?php endif; ?>
                </div>
            </header>
            
            <!-- Toast notices -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'tambah_sukses'): ?>
                <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-circle-check"></i> Transaksi baru berhasil diinputkan ke sistem!
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'update_sukses'): ?>
                <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-circle-check"></i> Status pengerjaan laundry berhasil diperbarui!
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'hapus_sukses'): ?>
                <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-trash-can"></i> Data transaksi berhasil dihapus permanen!
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'denied'): ?>
                <div style="background-color: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-triangle-exclamation"></i> Akses Ditolak! Akun Anda tidak memiliki hak izin memodifikasi data ini.
                </div>
            <?php endif; ?>
            
            <!-- Filters Bar -->
            <div class="dashboard-block" style="padding: 20px; margin-bottom: 24px;">
                <form method="GET" style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 240px; position: relative;">
                        <input type="text" name="search" class="form-control" placeholder="Cari Pelanggan / ID Pesanan / No HP..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" style="padding-left: 36px; background-color: var(--light);">
                        <i class="fa-solid fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 14px;"></i>
                    </div>
                    
                    <div style="width: 180px;">
                        <select name="status_filter" class="form-control" onchange="this.form.submit()">
                            <option value="">-- Semua Status --</option>
                            <option value="Pending" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'Pending') ? 'selected' : '' ?>>Pending (Menunggu)</option>
                            <option value="Diproses" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'Diproses') ? 'selected' : '' ?>>Diproses (Diterima)</option>
                            <option value="Dicuci" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'Dicuci') ? 'selected' : '' ?>>Sedang Dicuci</option>
                            <option value="Disetrika" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'Disetrika') ? 'selected' : '' ?>>Sedang Disetrika</option>
                            <option value="Selesai" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'Selesai') ? 'selected' : '' ?>>Selesai Dicuci</option>
                            <option value="Diambil" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'Diambil') ? 'selected' : '' ?>>Sudah Diambil</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-outline" style="padding: 11px 20px;"><i class="fa-solid fa-sliders"></i> Saring</button>
                    <?php if (isset($_GET['search']) || isset($_GET['status_filter'])): ?>
                        <a href="transaksi.php" class="btn btn-outline" style="padding: 11px 20px; color: var(--danger); border-color: rgba(239,68,68,0.2);"><i class="fa-solid fa-xmark"></i> Hapus Filter</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Table Block -->
            <div class="dashboard-block">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Layanan & Rincian</th>
                                <th>Total Biaya</th>
                                <th>Tanggal</th>
                                <th>Status Pengerjaan</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: var(--muted); padding: 40px;">Tidak ditemukan data transaksi yang cocok dengan pencarian Anda.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orders as $o): ?>
                                    <tr>
                                        <!-- ID -->
                                        <td style="font-weight: 700; color: var(--accent);"><?= htmlspecialchars($o['id_transaksi']) ?></td>
                                        
                                        <!-- Pelanggan -->
                                        <td>
                                            <div style="font-weight: 600; color: var(--dark);"><?= htmlspecialchars($o['nama_pelanggan']) ?></div>
                                            <div style="font-size: 11px; color: var(--muted); margin-top: 2px;">
                                                <i class="fa-brands fa-whatsapp"></i> <?= htmlspecialchars($o['no_hp']) ?><br>
                                                <?php if($o['email']): ?><i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($o['email']) ?><?php endif; ?>
                                            </div>
                                        </td>
                                        
                                        <!-- Layanan -->
                                        <td>
                                            <div style="font-weight: 600;"><?= htmlspecialchars($o['nama_layanan']) ?></div>
                                            <div style="font-size: 12px; color: var(--muted); margin-top: 2px;">
                                                Timbangan: <strong><?= htmlspecialchars($o['berat_jumlah']) ?> <?= htmlspecialchars($o['satuan_layanan']) ?></strong><br>
                                                Rate: Rp <?= number_format($o['harga_layanan'], 0, ',', '.') ?>/<?= htmlspecialchars($o['satuan_layanan']) ?>
                                            </div>
                                            <?php if ($o['catatan']): ?>
                                                <div style="font-size: 11px; font-style: italic; color: #1d4ed8; background: #eff6ff; padding: 4px 8px; border-radius: 4px; margin-top: 6px; display: inline-block;">
                                                    <i class="fa-solid fa-comment"></i> "<?= htmlspecialchars($o['catatan']) ?>"
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- Total -->
                                        <td style="font-weight: 800; font-size: 15px; color: var(--accent);">
                                            Rp <?= number_format($o['total_harga'], 0, ',', '.') ?>
                                        </td>
                                        
                                        <!-- Tanggal -->
                                        <td style="font-size: 12px; line-height: 1.5; color: var(--muted);">
                                            Masuk: <strong style="color: var(--dark);"><?= date('d/m/y', strtotime($o['tanggal_masuk'])) ?></strong><br>
                                            Selesai: <strong style="color: var(--dark);"><?= $o['tanggal_selesai'] ? date('d/m/y', strtotime($o['tanggal_selesai'])) : '-' ?></strong>
                                        </td>
                                        
                                        <!-- Status Timeline / Badge -->
                                        <td>
                                            <div style="margin-bottom: 8px;">
                                                <span class="badge badge-<?= strtolower(getStatusBadgeClass($o['status'])) ?>">
                                                    <?= htmlspecialchars($o['status']) ?>
                                                </span>
                                            </div>
                                            
                                            <!-- Inline Fast Status Update links for Kasir/Admin -->
                                            <?php if ($active_role != 'owner'): ?>
                                                <div style="position: relative; display: inline-block;">
                                                    <button class="btn btn-outline" style="padding: 4px 8px; font-size: 11px; border-radius: 4px; display: flex; align-items: center; gap: 4px;" onclick="toggleStatusDropdown('<?= $o['id_transaksi'] ?>', event)">
                                                        Ubah Status <i class="fa-solid fa-caret-down"></i>
                                                    </button>
                                                    <div id="statusDropdown-<?= $o['id_transaksi'] ?>" style="display: none; position: absolute; left: 0; top: 24px; background: white; border: 1px solid var(--border); box-shadow: var(--shadow-md); border-radius: 8px; z-index: 50; width: 140px;">
                                                        <a href="transaksi.php?action=update_status&id=<?= $o['id_transaksi'] ?>&status=Pending" style="display: block; padding: 8px 12px; font-size: 12px; text-decoration: none; color: #d97706; font-weight: 500;">Pending</a>
                                                        <a href="transaksi.php?action=update_status&id=<?= $o['id_transaksi'] ?>&status=Diproses" style="display: block; padding: 8px 12px; font-size: 12px; text-decoration: none; color: #0284c7; font-weight: 500;">Diterima</a>
                                                        <a href="transaksi.php?action=update_status&id=<?= $o['id_transaksi'] ?>&status=Dicuci" style="display: block; padding: 8px 12px; font-size: 12px; text-decoration: none; color: #7e22ce; font-weight: 500;">Dicuci</a>
                                                        <a href="transaksi.php?action=update_status&id=<?= $o['id_transaksi'] ?>&status=Disetrika" style="display: block; padding: 8px 12px; font-size: 12px; text-decoration: none; color: #c026d3; font-weight: 500;">Disetrika</a>
                                                        <a href="transaksi.php?action=update_status&id=<?= $o['id_transaksi'] ?>&status=Selesai" style="display: block; padding: 8px 12px; font-size: 12px; text-decoration: none; color: #059669; font-weight: 500;">Selesai</a>
                                                        <a href="transaksi.php?action=update_status&id=<?= $o['id_transaksi'] ?>&status=Diambil" style="display: block; padding: 8px 12px; font-size: 12px; text-decoration: none; color: #475569; font-weight: 500;">Diambil</a>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- Actions -->
                                        <td style="text-align: right;">
                                            <div style="display: inline-flex; gap: 8px;">
                                                <?php
                                                $wa_message = "Halo *" . $o['nama_pelanggan'] . "*,\n\n"
                                                            . "Pesanan laundry Anda dengan ID *" . $o['id_transaksi'] . "* saat ini berstatus: *" . $o['status'] . "*.\n\n"
                                                            . "Anda dapat melacak status cucian secara real-time kapan saja melalui tautan berikut:\n"
                                                            . BASE_URL . "/index.php\n\n"
                                                            . "Terima kasih telah mempercayakan pakaian Anda di Shafa Laundry! ✨";
                                                $wa_url = "https://api.whatsapp.com/send?phone=" . preg_replace('/^0/', '62', $o['no_hp']) . "&text=" . urlencode($wa_message);
                                                ?>
                                                <a href="<?= $wa_url ?>" target="_blank" class="btn btn-outline" style="padding: 8px; border-radius: 8px; border-color: rgba(16, 185, 129, 0.3); color: var(--success);" title="Kirim Status WA">
                                                    <i class="fa-brands fa-whatsapp"></i>
                                                </a>
                                                
                                                <button class="btn btn-outline" style="padding: 8px; border-radius: 8px;" onclick="printInvoice(<?= htmlspecialchars(json_encode($o)) ?>)" title="Cetak Nota">
                                                    <i class="fa-solid fa-print" style="color: var(--accent);"></i>
                                                </button>
                                                
                                                <?php if ($active_role == 'admin'): ?>
                                                    <a href="transaksi.php?action=hapus&id=<?= $o['id_transaksi'] ?>" class="btn btn-outline" style="padding: 8px; border-radius: 8px;" onclick="return confirm('Apakah Anda yakin ingin menghapus data transaksi ini secara permanen?')" title="Hapus Transaksi">
                                                        <i class="fa-solid fa-trash-can" style="color: var(--danger);"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        </main>
    </div>

    <!-- 1. Input Transaksi Modal (Kasir & Admin ONLY) -->
    <div class="modal-overlay" id="createModal">
        <div class="modal-card">
            <button class="modal-close" onclick="closeCreateModal()">&times;</button>
            <h3 style="font-size: 22px; margin-bottom: 8px; color: var(--accent);"><i class="fa-solid fa-square-plus"></i> Input Transaksi Baru</h3>
            <p style="color: var(--muted); font-size: 13px; margin-bottom: 20px;">Masukkan data rincian cucian pelanggan untuk dicatat dalam database Shafa Laundry.</p>
            
            <form action="transaksi.php" method="POST">
                <input type="hidden" name="tambah_transaksi" value="1">
                
                <div class="form-group">
                    <label for="c_nama">Nama Lengkap Pelanggan</label>
                    <input type="text" name="nama_pelanggan" id="c_nama" class="form-control" placeholder="Contoh: Muh Alwi" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="c_phone">Nomor Telepon/WA</label>
                        <input type="tel" name="no_hp" id="c_phone" class="form-control" placeholder="Contoh: 08123456789" required>
                    </div>
                    <div class="form-group">
                        <label for="c_email">E-mail Pelanggan (Opsional)</label>
                        <input type="email" name="email" id="c_email" class="form-control" placeholder="budi@gmail.com">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="c_layanan">Pilih Layanan</label>
                        <select name="id_layanan" id="c_layanan" class="form-control" onchange="calculatePrice()" required>
                            <option value="">-- Pilih Layanan --</option>
                            <?php foreach ($services as $s): ?>
                                <option value="<?= $s['id_layanan'] ?>" data-harga="<?= $s['harga'] ?>" data-satuan="<?= $s['satuan'] ?>"><?= htmlspecialchars($s['nama']) ?> (Rp <?= number_format($s['harga'], 0, ',', '.') ?>/<?= htmlspecialchars($s['satuan']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="c_berat">Timbangan / Kuantitas (<span id="c_label_satuan">kg</span>)</label>
                        <input type="number" step="0.01" name="berat_jumlah" id="c_berat" class="form-control" placeholder="1.00" onkeyup="calculatePrice()" onchange="calculatePrice()" required>
                    </div>
                </div>
                
                <div class="form-row" style="align-items: center;">
                    <div class="form-group">
                        <label for="c_status">Status Awal</label>
                        <select name="status" id="c_status" class="form-control" required>
                            <option value="Pending">Pending (Menunggu)</option>
                            <option value="Diproses" selected>Diproses (Diterima)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label style="color: var(--muted); margin-bottom: 2px;">Total Estimasi Tarif</label>
                        <div style="font-size: 20px; font-weight: 800; color: var(--accent);" id="c_total_display">Rp 0</div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="c_catatan">Catatan Kain / Keterangan Khusus</label>
                    <textarea name="catatan" id="c_catatan" class="form-control" style="height: 60px; resize: none;" placeholder="Contoh: 5 Kemeja, wangi lavender setrika licin."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; border-radius: var(--radius);"><i class="fa-solid fa-circle-check"></i> Simpan Transaksi</button>
            </form>
        </div>
    </div>

    <!-- 2. Invoice Nota Modal (Cetak Thermal) -->
    <div class="modal-overlay" id="invoiceModal">
        <div class="modal-card" style="max-width: 380px; padding: 24px;">
            <button class="modal-close" onclick="closeInvoiceModal()">&times;</button>
            <h4 style="font-size: 16px; margin-bottom: 16px; text-align: center; color: var(--muted);"><i class="fa-solid fa-print"></i> Pratinjau Nota Belanja</h4>
            
            <div class="invoice-box" id="invoicePrintContent">
                <!-- Loaded dynamically -->
            </div>
            
            <div style="margin-top: 20px; display: flex; gap: 8px;">
                <button class="btn btn-outline" style="flex: 1;" onclick="closeInvoiceModal()">Tutup</button>
                <button class="btn btn-primary" style="flex: 1;" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Nota</button>
            </div>
        </div>
    </div>

    <!-- Javascript logic -->
    <script>
        function toggleStatusDropdown(id) {
            const dropdown = document.getElementById(`statusDropdown-${id}`);
            const isDisplayed = dropdown.style.display === 'block';
            
            // Close all dropdowns first
            document.querySelectorAll('[id^="statusDropdown-"]').forEach(d => {
                d.style.display = 'none';
            });
            
            if (!isDisplayed) {
                dropdown.style.display = 'block';
            }
        }

        // Close dropdowns if user clicks outside
        window.addEventListener('click', function(e) {
            if (!e.target.matches('button') && !e.target.matches('i')) {
                document.querySelectorAll('[id^="statusDropdown-"]').forEach(d => {
                    d.style.display = 'none';
                });
            }
        });

        function getStatusBadgeClass(status) {
            if (status === 'Pending') return 'pending';
            if (status === 'Diproses') return 'process';
            if (status === 'Dicuci') return 'wash';
            if (status === 'Disetrika') return 'iron';
            if (status === 'Selesai') return 'finish';
            if (status === 'Diambil') return 'taken';
            return 'pending';
        }

        // Create Modal Actions
        function openCreateModal() {
            document.getElementById('createModal').classList.add('active');
        }
        function closeCreateModal() {
            document.getElementById('createModal').classList.remove('active');
        }

        // Live Tariff Calculator
        function calculatePrice() {
            const select = document.getElementById('c_layanan');
            const weightInput = document.getElementById('c_berat');
            const display = document.getElementById('c_total_display');
            const labelSatuan = document.getElementById('c_label_satuan');
            
            const selectedOption = select.options[select.selectedIndex];
            if (!selectedOption || selectedOption.value === "") {
                display.innerText = "Rp 0";
                labelSatuan.innerText = "satuan";
                return;
            }
            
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

        // Invoice Printer Logic
        function printInvoice(order) {
            const printCard = document.getElementById('invoicePrintContent');
            const modal = document.getElementById('invoiceModal');
            
            const rawDate = new Date(order.tanggal_masuk);
            const formattedDate = rawDate.toLocaleDateString('id-ID', {
                year: 'numeric', month: 'long', day: 'numeric',
                hour: '2-digit', minute: '2-digit'
            });
            
            printCard.innerHTML = `
                <div class="invoice-header">
                    <h3 style="font-size: 16px; font-weight: bold; margin-bottom: 2px;">SHAFA LAUNDRY</h3>
                    <p style="font-size: 11px; margin: 0;">Jln. PLTU Tanjung Jati B, Tubanan, Jepara</p>
                    <p style="font-size: 11px; margin: 0;">Telp: +62 877-8572-5194</p>
                </div>
                <div class="invoice-line"></div>
                <div class="invoice-row">
                    <span>No. Nota:</span>
                    <span style="font-weight: bold;">${order.id_transaksi}</span>
                </div>
                <div class="invoice-row">
                    <span>Tanggal:</span>
                    <span>${formattedDate}</span>
                </div>
                <div class="invoice-row">
                    <span>Pelanggan:</span>
                    <span>${order.nama_pelanggan}</span>
                </div>
                <div class="invoice-row">
                    <span>Telepon:</span>
                    <span>${order.no_hp}</span>
                </div>
                <div class="invoice-line"></div>
                <div class="invoice-row" style="font-weight: bold;">
                    <span>Layanan</span>
                    <span>Total</span>
                </div>
                <div class="invoice-row">
                    <span>${order.nama_layanan}</span>
                    <span></span>
                </div>
                <div class="invoice-row" style="font-size: 12px; padding-left: 8px;">
                    <span>${order.berat_jumlah} ${order.satuan_layanan} x Rp ${parseInt(order.harga_layanan).toLocaleString('id-ID')}</span>
                    <span>Rp ${parseInt(order.total_harga).toLocaleString('id-ID')}</span>
                </div>
                ${order.catatan ? `
                <div class="invoice-row" style="font-size: 11px; font-style: italic; padding-left: 8px; margin-top: 4px;">
                    <span>* Catatan: ${order.catatan}</span>
                </div>` : ''}
                <div class="invoice-line"></div>
                <div class="invoice-row invoice-total">
                    <span>TOTAL BAYAR:</span>
                    <span>Rp ${parseInt(order.total_harga).toLocaleString('id-ID')}</span>
                </div>
                <div class="invoice-row">
                    <span>Status:</span>
                    <span style="font-weight: bold; text-transform: uppercase;">${order.status}</span>
                </div>
                <div class="invoice-line"></div>
                <div style="text-align: center; font-size: 11px; margin-top: 10px;">
                    <p>Terima kasih atas kepercayaan Anda!</p>
                    <p>Pakaian Anda adalah kebanggaan kami.</p>
                </div>
            `;
            
            modal.classList.add('active');
        }
        
        function closeInvoiceModal() {
            document.getElementById('invoiceModal').classList.remove('active');
        }
        
        function toggleSidebar() {
            document.querySelector('.dashboard-sidebar').classList.toggle('active');
        }

        function toggleStatusDropdown(orderId, event) {
            if (event) {
                event.stopPropagation();
            }
            const dropdown = document.getElementById('statusDropdown-' + orderId);
            const isOpen = dropdown.style.display === 'block';
            
            // Close all dropdowns first
            document.querySelectorAll('[id^="statusDropdown-"]').forEach(el => {
                el.style.display = 'none';
            });
            
            if (!isOpen) {
                dropdown.style.display = 'block';
            }
        }

        // Close all status dropdowns when clicking anywhere outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('[id^="statusDropdown-"]') && !e.target.closest('button')) {
                document.querySelectorAll('[id^="statusDropdown-"]').forEach(el => {
                    el.style.display = 'none';
                });
            }
        });
    </script>
</body>
</html>
