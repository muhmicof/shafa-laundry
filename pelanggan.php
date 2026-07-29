<?php
session_start();
include 'koneksi.php';

// Enforce authentication
if (!isset($_SESSION['login']) || !isset($_SESSION['role'])) {
    header("Location: login.php?pesan=belum_login");
    exit;
}

$active_role = $_SESSION['role'];
$user_name = $_SESSION['nama'];

// Block Owner from accessing customer panel directly if not permitted (Owner can see, but Kasir & Admin are primary)
if ($active_role != 'admin' && $active_role != 'kasir') {
    header("Location: dashboard.php");
    exit;
}

// Fetch unique customers from transactions with aggregated statistics (Total laundry count and total money spent)
$search_query = "";
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, trim($_GET['search']));
    $search_query = "HAVING name LIKE '%$search%' OR phone LIKE '%$search%'";
}

$query = "SELECT nama_pelanggan AS name, no_hp AS phone, email, 
                 COUNT(id_transaksi) AS total_orders, 
                 SUM(total_harga) AS total_spent 
          FROM transaksi 
          GROUP BY no_hp 
          $search_query 
          ORDER BY total_orders DESC";
          
$res = mysqli_query($conn, $query);
$customers = [];
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $customers[] = $r;
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pelanggan - Shafa Laundry Portal</title>
    <!-- FontAwesome, CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/modern-landing.css">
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
                        <a href="transaksi.php" class="sidebar-link">
                            <i class="fa-solid fa-receipt"></i> Transaksi
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if ($active_role == 'admin' || $active_role == 'kasir'): ?>
                    <li>
                        <a href="pelanggan.php" class="sidebar-link active">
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
                        <h2>Direktori Pelanggan</h2>
                        <p>Daftar pelanggan aktif Shafa Laundry, jumlah cucian yang diproses, serta akumulasi biaya belanja.</p>
                    </div>
                </div>
                <div class="dashboard-header-right">
                    <a href="transaksi.php" class="btn btn-primary"><i class="fa-solid fa-square-plus"></i> Input Transaksi Baru</a>
                </div>
            </header>
            
            <!-- Filters Bar -->
            <div class="dashboard-block" style="padding: 20px; margin-bottom: 24px;">
                <form method="GET" style="display: flex; gap: 16px; align-items: center;">
                    <div style="flex: 1; min-width: 240px; position: relative;">
                        <input type="text" name="search" class="form-control" placeholder="Cari Nama Pelanggan / No HP..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" style="padding-left: 36px; background-color: var(--light);">
                        <i class="fa-solid fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 14px;"></i>
                    </div>
                    
                    <button type="submit" class="btn btn-outline" style="padding: 11px 20px;"><i class="fa-solid fa-filter"></i> Cari</button>
                    <?php if (isset($_GET['search'])): ?>
                        <a href="pelanggan.php" class="btn btn-outline" style="padding: 11px 20px; color: var(--danger); border-color: rgba(239,68,68,0.2);"><i class="fa-solid fa-xmark"></i> Reset</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Table Block -->
            <div class="dashboard-block">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Informasi Kontak</th>
                                <th style="text-align: center;">Frekuensi Laundry</th>
                                <th style="text-align: right;">Total Biaya Belanja</th>
                                <th style="text-align: right;">Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customers)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: var(--muted); padding: 40px;">Belum ada pelanggan terdaftar. Data pelanggan otomatis terekam setelah transaksi diinputkan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($customers as $c): ?>
                                    <tr>
                                        <!-- Pelanggan Info -->
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 12px;">
                                                <div class="user-avatar-initial" style="width: 36px; height: 36px; font-size: 14px; background-color: var(--accent-light); color: var(--accent);">
                                                    <?= strtoupper(substr($c['name'], 0, 1)) ?>
                                                </div>
                                                <div style="font-weight: 700; color: var(--dark);"><?= htmlspecialchars($c['name']) ?></div>
                                            </div>
                                        </td>
                                        
                                        <!-- Kontak -->
                                        <td>
                                            <div style="font-weight: 500; font-size: 13px; color: var(--dark);"><i class="fa-solid fa-phone" style="color: var(--muted); margin-right: 4px;"></i> <?= htmlspecialchars($c['phone']) ?></div>
                                            <div style="font-size: 11px; color: var(--muted); margin-top: 2px;"><i class="fa-solid fa-envelope" style="color: var(--muted); margin-right: 4px;"></i> <?= htmlspecialchars($c['email'] ?: '-') ?></div>
                                        </td>
                                        
                                        <!-- Frekuensi -->
                                        <td style="text-align: center; font-weight: 700; color: var(--accent);">
                                            <?= number_format($c['total_orders']) ?>x
                                        </td>
                                        
                                        <!-- Total Spent -->
                                        <td style="text-align: right; font-weight: 800; color: var(--success); font-size: 15px;">
                                            Rp <?= number_format($c['total_spent'], 0, ',', '.') ?>
                                        </td>
                                        
                                        <!-- Quick Action -->
                                        <td style="text-align: right;">
                                            <a href="https://api.whatsapp.com/send?phone=<?= preg_replace('/^0/', '62', $c['phone']) ?>&text=Halo%20<?= urlencode($c['name']) ?>%2C%20terima%20kasih%20telah%20menjadi%20pelanggan%20setia%20Shafa%20Laundry!" target="_blank" class="btn btn-outline" style="padding: 6px 12px; font-size: 12px; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; border-color: rgba(16, 185, 129, 0.3); color: var(--success);" title="Kirim WA Cepat">
                                                <i class="fa-brands fa-whatsapp"></i> Chat WhatsApp
                                            </a>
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

    <script>
        function toggleSidebar() {
            document.querySelector('.dashboard-sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>
