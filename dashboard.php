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

// 1. Fetch KPI Metrics
$total_orders = 0;
$active_orders = 0;
$completed_orders = 0;
$total_revenue = 0;

// Total Orders
$q1 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi");
if ($q1) {
    $row = mysqli_fetch_assoc($q1);
    $total_orders = $row['total'];
}

// Active Orders (Pending, Diproses, Dicuci, Disetrika)
$q2 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi WHERE status IN ('Pending', 'Diproses', 'Dicuci', 'Disetrika')");
if ($q2) {
    $row = mysqli_fetch_assoc($q2);
    $active_orders = $row['total'];
}

// Completed Orders (Selesai, Diambil)
$q3 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi WHERE status IN ('Selesai', 'Diambil')");
if ($q3) {
    $row = mysqli_fetch_assoc($q3);
    $completed_orders = $row['total'];
}

// Total Revenue
$q4 = mysqli_query($conn, "SELECT SUM(total_harga) AS total FROM transaksi");
if ($q4) {
    $row = mysqli_fetch_assoc($q4);
    $total_revenue = $row['total'] ?? 0;
}

// 2. Fetch Recent Transactions (Limit 5)
$recent_transactions = [];
$q_recent = mysqli_query($conn, "SELECT t.*, l.nama AS nama_layanan, l.satuan AS satuan_layanan 
                                 FROM transaksi t 
                                 JOIN layanan l ON t.id_layanan = l.id_layanan 
                                 ORDER BY t.tanggal_masuk DESC, t.id_transaksi DESC 
                                 LIMIT 5");
if ($q_recent) {
    while ($r = mysqli_fetch_assoc($q_recent)) {
        $recent_transactions[] = $r;
    }
}

// 3. Fetch Services List (for sidebar summary)
$services_summary = [];
$q_serv = mysqli_query($conn, "SELECT * FROM layanan LIMIT 4");
if ($q_serv) {
    while ($r = mysqli_fetch_assoc($q_serv)) {
        $services_summary[] = $r;
    }
}

// 4. Fetch Chart Data (Revenue Trend for Owner)
$chart_dates = [];
$chart_revenues = [];
$q_chart = mysqli_query($conn, "SELECT tanggal_masuk, SUM(total_harga) AS daily_revenue 
                                FROM transaksi 
                                GROUP BY tanggal_masuk 
                                ORDER BY tanggal_masuk ASC 
                                LIMIT 7");
if ($q_chart) {
    while ($r = mysqli_fetch_assoc($q_chart)) {
        $chart_dates[] = date('d M', strtotime($r['tanggal_masuk']));
        $chart_revenues[] = (int)$r['daily_revenue'];
    }
}

// 5. Fetch Donut Chart Data (Revenue by Service Type)
$donut_labels = [];
$donut_shares = [];
$q_donut = mysqli_query($conn, "SELECT l.nama AS service_name, SUM(t.total_harga) AS service_revenue 
                                FROM transaksi t 
                                JOIN layanan l ON t.id_layanan = l.id_layanan 
                                GROUP BY l.nama");
if ($q_donut) {
    while ($r = mysqli_fetch_assoc($q_donut)) {
        $donut_labels[] = $r['service_name'];
        $donut_shares[] = (int)$r['service_revenue'];
    }
}

// Ensure array compatibility for Chart.js
$chart_dates_json = json_encode($chart_dates);
$chart_revenues_json = json_encode($chart_revenues);
$donut_labels_json = json_encode($donut_labels);
$donut_shares_json = json_encode($donut_shares);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Shafa Laundry Portal</title>
    <!-- FontAwesome, Outfit & Inter, CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/modern-landing.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <a href="dashboard.php" class="sidebar-link active">
                        <i class="fa-solid fa-chart-pie"></i> Dashboard
                    </a>
                </li>
                
                <!-- Links accessible to Kasir and Admin -->
                <?php if ($active_role == 'admin' || $active_role == 'kasir' || $active_role == 'owner'): ?>
                    <li>
                        <a href="transaksi.php" class="sidebar-link">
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
                
                <!-- Links accessible ONLY to Admin -->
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
            
            <!-- Sidebar Footer User Profile -->
            <div class="sidebar-footer">
                <div class="user-avatar-initial">
                    <?= strtoupper(substr($user_name, 0, 1)) ?>
                </div>
                <div class="user-meta" style="flex: 1;">
                    <h5><?= htmlspecialchars($user_name) ?></h5>
                    <span><?= htmlspecialchars($active_role) ?> Portal</span>
                </div>
                <a href="logout.php" style="color: #94a3b8; font-size: 18px; transition: color 0.2s;" title="Keluar Sistem">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            </div>
        </aside>
        
        <!-- Main Panel Content -->
        <main class="dashboard-main">
            
            <!-- Top Dashboard Header -->
            <header class="dashboard-header">
                <div class="dashboard-title-wrapper">
                    <button class="sidebar-toggle-btn" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title">
                        <h2>Selamat Datang Kembali!</h2>
                        <p>Halo <strong><?= htmlspecialchars($user_name) ?></strong>, Anda masuk sebagai <span style="text-transform: uppercase; font-size: 11px; font-weight: 700; background: var(--accent-light); color: var(--accent); padding: 2px 8px; border-radius: 4px;"><?= $active_role ?></span>.</p>
                    </div>
                </div>
                <div class="dashboard-header-right">
                    <div style="text-align: right;">
                        <p style="font-size: 14px; font-weight: 600; color: var(--dark);"><?= date('l, d F Y') ?></p>
                        <p style="font-size: 12px; color: var(--muted);">Shafa Laundry System</p>
                    </div>
                </div>
            </header>
            
            <!-- KPI Metrics Section -->
            <section class="metrics-grid">
                <!-- KPI 1: Total Orders -->
                <div class="metric-card">
                    <div class="metric-icon icon-blue">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <div class="metric-info">
                        <p>Total Pesanan</p>
                        <h3><?= number_format($total_orders) ?></h3>
                    </div>
                </div>
                <!-- KPI 2: Active Orders -->
                <div class="metric-card">
                    <div class="metric-icon icon-orange">
                        <i class="fa-solid fa-spinner"></i>
                    </div>
                    <div class="metric-info">
                        <p>Sedang Diproses</p>
                        <h3><?= number_format($active_orders) ?></h3>
                    </div>
                </div>
                <!-- KPI 3: Completed Orders -->
                <div class="metric-card">
                    <div class="metric-icon icon-green">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div class="metric-info">
                        <p>Selesai Dicuci</p>
                        <h3><?= number_format($completed_orders) ?></h3>
                    </div>
                </div>
                <!-- KPI 4: Total Revenue (Hidden/Customized for Kasir) -->
                <div class="metric-card">
                    <div class="metric-icon icon-purple">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                    <div class="metric-info">
                        <p><?= ($active_role == 'kasir') ? 'Kas Masuk Laundry' : 'Total Pendapatan' ?></p>
                        <h3>Rp <?= number_format($total_revenue, 0, ',', '.') ?></h3>
                    </div>
                </div>
            </section>
            
            <!-- Dynamic Dashboard Content (Graphs for Owner, Management Lists for Admin/Kasir) -->
            <?php if ($active_role == 'owner'): ?>
                <!-- Owner Analytics Layout -->
                <div class="dashboard-grid-2">
                    <!-- Revenue Trends Chart -->
                    <div class="dashboard-block">
                        <div class="block-header">
                            <h3><i class="fa-solid fa-chart-line" style="color: var(--accent); margin-right: 6px;"></i> Tren Pendapatan Laundry (7 Hari Terakhir)</h3>
                            <span style="font-size: 12px; color: var(--muted); font-weight: 500;">Aktif</span>
                        </div>
                        <div style="height: 320px; position: relative;">
                            <canvas id="revenueTrendChart"></canvas>
                        </div>
                    </div>
                    <!-- Services Share Doughnut -->
                    <div class="dashboard-block">
                        <div class="block-header">
                            <h3><i class="fa-solid fa-chart-pie" style="color: var(--success); margin-right: 6px;"></i> Kontribusi Layanan</h3>
                        </div>
                        <div style="height: 320px; position: relative; display: flex; align-items: center; justify-content: center;">
                            <canvas id="serviceShareChart"></canvas>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Default Grid representing Recent Activity and Quick Actions -->
            <div class="dashboard-grid-2" style="grid-template-columns: <?= ($active_role == 'owner') ? '1fr' : '1.3fr 0.7fr' ?>;">
                <!-- Recent Orders Block -->
                <div class="dashboard-block">
                    <div class="block-header">
                        <h3><i class="fa-solid fa-clock-rotate-left" style="color: var(--accent); margin-right: 6px;"></i> 5 Transaksi Terakhir</h3>
                        <a href="transaksi.php" class="btn btn-outline" style="padding: 6px 14px; font-size: 12px; border-radius: 6px;">Lihat Semua</a>
                    </div>
                    
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID Pesanan</th>
                                    <th>Pelanggan</th>
                                    <th>Layanan</th>
                                    <th>Total Biaya</th>
                                    <th>Status</th>
                                    <th>Tgl Masuk</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_transactions)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: var(--muted); padding: 24px;">Belum ada data transaksi tersimpan di database.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_transactions as $t): ?>
                                        <tr>
                                            <td style="font-weight: 700; color: var(--accent);"><?= htmlspecialchars($t['id_transaksi']) ?></td>
                                            <td>
                                                <div style="font-weight: 600;"><?= htmlspecialchars($t['nama_pelanggan']) ?></div>
                                                <div style="font-size: 11px; color: var(--muted);"><?= htmlspecialchars($t['no_hp']) ?></div>
                                            </td>
                                            <td><?= htmlspecialchars($t['nama_layanan']) ?> (<?= htmlspecialchars($t['berat_jumlah']) ?> <?= htmlspecialchars($t['satuan_layanan']) ?>)</td>
                                            <td style="font-weight: 700; color: var(--dark);">Rp <?= number_format($t['total_harga'], 0, ',', '.') ?></td>
                                            <td>
                                                <span class="badge badge-<?= strtolower(getStatusBadgeClass($t['status'])) ?>">
                                                    <?= htmlspecialchars($t['status']) ?>
                                                </span>
                                            </td>
                                            <td style="color: var(--muted); font-size: 13px;"><?= date('d/m/y', strtotime($t['tanggal_masuk'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Quick Panel / Settings Box (For Admin & Kasir) -->
                <?php if ($active_role != 'owner'): ?>
                    <div class="dashboard-block">
                        <div class="block-header" style="margin-bottom: 16px;">
                            <h3><i class="fa-solid fa-bolt" style="color: var(--warning); margin-right: 6px;"></i> Akses Pintar</h3>
                        </div>
                        
                        <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 24px;">
                            <a href="transaksi.php?action=tambah" class="btn btn-primary" style="justify-content: flex-start; padding: 12px 20px; border-radius: var(--radius); font-size: 14px; width: 100%;">
                                <i class="fa-solid fa-plus"></i> Buat Pesanan Baru
                            </a>
                            <a href="pelanggan.php" class="btn btn-outline" style="justify-content: flex-start; padding: 12px 20px; border-radius: var(--radius); font-size: 14px; width: 100%;">
                                <i class="fa-solid fa-user-plus"></i> Tambah Pelanggan
                            </a>
                        </div>
                        
                        <h4 style="font-size: 14px; font-weight: 700; margin-bottom: 12px; border-top: 1px solid var(--border); padding-top: 16px;"><i class="fa-solid fa-tags" style="color: var(--muted); margin-right: 4px;"></i> Tarif Layanan Aktif</h4>
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <?php foreach ($services_summary as $serv): ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; background: var(--light); padding: 10px 14px; border-radius: var(--radius); font-size: 13px;">
                                    <span style="font-weight: 600;"><?= htmlspecialchars($serv['nama']) ?></span>
                                    <span style="font-weight: 700; color: var(--accent);">Rp <?= number_format($serv['harga'], 0, ',', '.') ?>/<?= htmlspecialchars($serv['satuan']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <!-- JavaScript badge helper and Chart setup -->
    <script>
        function getStatusBadgeClass(status) {
            if (status === 'Pending') return 'pending';
            if (status === 'Diproses') return 'process';
            if (status === 'Dicuci') return 'wash';
            if (status === 'Disetrika') return 'iron';
            if (status === 'Selesai') return 'finish';
            if (status === 'Diambil') return 'taken';
            return 'pending';
        }

        <?php if ($active_role == 'owner'): ?>
            // 1. Line Chart Setup (Revenue Trend)
            const trendCtx = document.getElementById('revenueTrendChart').getContext('2d');
            const dates = <?= $chart_dates_json ?>;
            const revenues = <?= $chart_revenues_json ?>;

            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: dates.length ? dates : ['No Data'],
                    datasets: [{
                        label: 'Pendapatan Harian (Rp)',
                        data: revenues.length ? revenues : [0],
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#2563eb',
                        pointBorderColor: 'white',
                        pointBorderWidth: 2,
                        pointRadius: 6,
                        pointHoverRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });

            // 2. Donut Chart Setup (Revenue Contribution by Service)
            const donutCtx = document.getElementById('serviceShareChart').getContext('2d');
            const donutLabels = <?= $donut_labels_json ?>;
            const donutShares = <?= $donut_shares_json ?>;

            new Chart(donutCtx, {
                type: 'doughnut',
                data: {
                    labels: donutLabels.length ? donutLabels : ['No Data'],
                    datasets: [{
                        data: donutShares.length ? donutShares : [1],
                        backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#a855f7'],
                        borderWidth: 2,
                        borderColor: 'white'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 12, font: { weight: 600 } }
                        }
                    },
                    cutout: '65%'
                }
            });
        <?php endif; ?>
        function toggleSidebar() {
            document.querySelector('.dashboard-sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>
