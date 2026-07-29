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

// Enforce admin-only access
if ($active_role != 'admin') {
    header("Location: dashboard.php");
    exit;
}

// 1. Handle Insert Service
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_layanan'])) {
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $harga = (int)$_POST['harga'];
    $satuan = mysqli_real_escape_string($conn, trim($_POST['satuan']));
    $durasi = mysqli_real_escape_string($conn, trim($_POST['durasi']));
    
    $query = "INSERT INTO layanan (nama, harga, satuan, durasi) VALUES ('$nama', $harga, '$satuan', '$durasi')";
    if (mysqli_query($conn, $query)) {
        header("Location: layanan.php?pesan=tambah_sukses");
        exit;
    } else {
        header("Location: layanan.php?pesan=error");
        exit;
    }
}

// 2. Handle Edit Service
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_layanan'])) {
    $id = (int)$_POST['id_layanan'];
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $harga = (int)$_POST['harga'];
    $satuan = mysqli_real_escape_string($conn, trim($_POST['satuan']));
    $durasi = mysqli_real_escape_string($conn, trim($_POST['durasi']));
    
    $query = "UPDATE layanan SET nama = '$nama', harga = $harga, satuan = '$satuan', durasi = '$durasi' WHERE id_layanan = $id";
    if (mysqli_query($conn, $query)) {
        header("Location: layanan.php?pesan=edit_sukses");
        exit;
    } else {
        header("Location: layanan.php?pesan=error");
        exit;
    }
}

// 3. Handle Delete Service
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Check if there are active transactions using this service
    $chk = mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi WHERE id_layanan = $id");
    $chk_row = mysqli_fetch_assoc($chk);
    if ($chk_row['total'] > 0) {
        header("Location: layanan.php?pesan=constraint_error");
        exit;
    }
    
    $query = "DELETE FROM layanan WHERE id_layanan = $id";
    if (mysqli_query($conn, $query)) {
        header("Location: layanan.php?pesan=hapus_sukses");
        exit;
    } else {
        header("Location: layanan.php?pesan=error");
        exit;
    }
}

// Fetch all services
$query_select = "SELECT * FROM layanan ORDER BY id_layanan ASC";
$res_select = mysqli_query($conn, $query_select);
$services = [];
if ($res_select) {
    while ($r = mysqli_fetch_assoc($res_select)) {
        $services[] = $r;
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layanan - Shafa Laundry Portal</title>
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
                        <a href="pelanggan.php" class="sidebar-link">
                            <i class="fa-solid fa-users"></i> Pelanggan
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if ($active_role == 'admin'): ?>
                    <li>
                        <a href="layanan.php" class="sidebar-link active">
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
                        <h2>Daftar Tarif Layanan</h2>
                        <p>Atur katalog jenis jasa cuci laundry, skema tarif satuan/kiloan, serta durasi pengerjaan standard.</p>
                    </div>
                </div>
                <div class="dashboard-header-right">
                    <button class="btn btn-primary" onclick="openCreateModal()"><i class="fa-solid fa-plus"></i> Tambah Layanan Baru</button>
                </div>
            </header>
            
            <!-- Toast notices -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'tambah_sukses'): ?>
                <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-circle-check"></i> Layanan baru berhasil dimasukkan ke katalog!
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'edit_sukses'): ?>
                <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-circle-check"></i> Detail data layanan berhasil disimpan dan diperbarui!
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'hapus_sukses'): ?>
                <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-trash-can"></i> Layanan telah dihapus permanen dari katalog!
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'constraint_error'): ?>
                <div style="background-color: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-triangle-exclamation"></i> Gagal Menghapus! Layanan ini masih aktif digunakan dalam transaksi pelanggan.
                </div>
            <?php endif; ?>
            
            <!-- Table Block -->
            <div class="dashboard-block">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th># ID</th>
                                <th>Nama Jasa Layanan</th>
                                <th>Tarif Cuci</th>
                                <th>Satuan Hitung</th>
                                <th>Estimasi Durasi</th>
                                <th style="text-align: right;">Aksi Panel</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($services)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--muted); padding: 40px;">Belum ada catalog layanan tersimpan di database.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($services as $s): ?>
                                    <tr>
                                        <td style="font-weight: 700; color: var(--muted);">LY-<?= str_pad($s['id_layanan'], 3, '0', STR_PAD_LEFT) ?></td>
                                        <td style="font-weight: 700; color: var(--dark);"><?= htmlspecialchars($s['nama']) ?></td>
                                        <td style="font-weight: 800; color: var(--accent); font-size: 15px;">Rp <?= number_format($s['harga'], 0, ',', '.') ?></td>
                                        <td>
                                            <span style="font-weight: 600; background: var(--light); padding: 4px 10px; border-radius: 4px; font-size: 12px; text-transform: uppercase;">
                                                / <?= htmlspecialchars($s['satuan']) ?>
                                            </span>
                                        </td>
                                        <td><i class="fa-solid fa-clock" style="color: var(--muted); margin-right: 4px;"></i> <?= htmlspecialchars($s['durasi']) ?></td>
                                        <td style="text-align: right;">
                                            <div style="display: inline-flex; gap: 8px;">
                                                <button class="btn btn-outline" style="padding: 8px; border-radius: 8px;" onclick="openEditModal(<?= htmlspecialchars(json_encode($s)) ?>)" title="Edit Layanan">
                                                    <i class="fa-solid fa-pen-to-square" style="color: var(--accent);"></i>
                                                </button>
                                                <a href="layanan.php?action=hapus&id=<?= $s['id_layanan'] ?>" class="btn btn-outline" style="padding: 8px; border-radius: 8px;" onclick="return confirm('Apakah Anda yakin ingin menghapus layanan ini dari katalog?')" title="Hapus Layanan">
                                                    <i class="fa-solid fa-trash-can" style="color: var(--danger);"></i>
                                                </a>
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

    <!-- 1. Add Service Modal -->
    <div class="modal-overlay" id="createModal">
        <div class="modal-card" style="max-width: 480px;">
            <button class="modal-close" onclick="closeCreateModal()">&times;</button>
            <h3 style="font-size: 22px; margin-bottom: 8px; color: var(--accent);"><i class="fa-solid fa-folder-plus"></i> Tambah Layanan Baru</h3>
            <p style="color: var(--muted); font-size: 13px; margin-bottom: 20px;">Tambahkan produk/jenis laundry baru ke dalam katalog tarif Shafa Laundry.</p>
            
            <form action="layanan.php" method="POST">
                <input type="hidden" name="tambah_layanan" value="1">
                
                <div class="form-group">
                    <label for="c_nama">Nama Jasa Layanan</label>
                    <input type="text" name="nama" id="c_nama" class="form-control" placeholder="Contoh: Cuci Karpet Bulu" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="c_harga">Tarif Jasa (Rp)</label>
                        <input type="number" name="harga" id="c_harga" class="form-control" placeholder="Tarif angka saja, cth: 20000" required>
                    </div>
                    <div class="form-group">
                        <label for="c_satuan">Satuan Hitung</label>
                        <select name="satuan" id="c_satuan" class="form-control" required>
                            <option value="kg" selected>Kilogram (kg)</option>
                            <option value="pcs">Keping/Pcs (pcs)</option>
                            <option value="m²">Meter Persegi (m²)</option>
                            <option value="psg">Pasang (psg)</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="c_durasi">Estimasi Durasi Pengerjaan</label>
                    <input type="text" name="durasi" id="c_durasi" class="form-control" placeholder="Contoh: 3 Hari atau 24 Jam" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; border-radius: var(--radius);"><i class="fa-solid fa-circle-check"></i> Simpan Layanan</button>
            </form>
        </div>
    </div>

    <!-- 2. Edit Service Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-card" style="max-width: 480px;">
            <button class="modal-close" onclick="closeEditModal()">&times;</button>
            <h3 style="font-size: 22px; margin-bottom: 8px; color: var(--accent);"><i class="fa-solid fa-pen-to-square"></i> Perbarui Layanan</h3>
            <p style="color: var(--muted); font-size: 13px; margin-bottom: 20px;">Perbarui data tarif, satuan, atau estimasi durasi katalog Shafa Laundry.</p>
            
            <form action="layanan.php" method="POST">
                <input type="hidden" name="edit_layanan" value="1">
                <input type="hidden" name="id_layanan" id="e_id">
                
                <div class="form-group">
                    <label for="e_nama">Nama Jasa Layanan</label>
                    <input type="text" name="nama" id="e_nama" class="form-control" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="e_harga">Tarif Jasa (Rp)</label>
                        <input type="number" name="harga" id="e_harga" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="e_satuan">Satuan Hitung</label>
                        <select name="satuan" id="e_satuan" class="form-control" required>
                            <option value="kg">Kilogram (kg)</option>
                            <option value="pcs">Keping/Pcs (pcs)</option>
                            <option value="m²">Meter Persegi (m²)</option>
                            <option value="psg">Pasang (psg)</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="e_durasi">Estimasi Durasi Pengerjaan</label>
                    <input type="text" name="durasi" id="e_durasi" class="form-control" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; border-radius: var(--radius);"><i class="fa-solid fa-circle-check"></i> Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <!-- Javascript logic -->
    <script>
        function openCreateModal() {
            document.getElementById('createModal').classList.add('active');
        }
        function closeCreateModal() {
            document.getElementById('createModal').classList.remove('active');
        }
        
        function openEditModal(service) {
            document.getElementById('e_id').value = service.id_layanan;
            document.getElementById('e_nama').value = service.nama;
            document.getElementById('e_harga').value = service.harga;
            document.getElementById('e_satuan').value = service.satuan;
            document.getElementById('e_durasi').value = service.durasi;
            document.getElementById('editModal').classList.add('active');
        }
        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }
        
        function toggleSidebar() {
            document.querySelector('.dashboard-sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>
