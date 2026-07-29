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
$user_id = $_SESSION['id_akun'];

// Enforce admin-only access
if ($active_role != 'admin') {
    header("Location: dashboard.php");
    exit;
}

// 1. Handle Insert Account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_akun'])) {
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = mysqli_real_escape_string($conn, trim($_POST['password']));
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Check if email already exists
    $chk = mysqli_query($conn, "SELECT COUNT(*) AS total FROM akun WHERE email = '$email'");
    $chk_row = mysqli_fetch_assoc($chk);
    if ($chk_row['total'] > 0) {
        header("Location: pengguna.php?pesan=email_duplikat");
        exit;
    }
    
    $query = "INSERT INTO akun (nama, email, password, role) VALUES ('$nama', '$email', '$password', '$role')";
    if (mysqli_query($conn, $query)) {
        header("Location: pengguna.php?pesan=tambah_sukses");
        exit;
    } else {
        header("Location: pengguna.php?pesan=error");
        exit;
    }
}

// 2. Handle Edit Account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_akun'])) {
    $id = (int)$_POST['id_akun'];
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = mysqli_real_escape_string($conn, trim($_POST['password']));
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Check for email duplicates (excluding this account)
    $chk = mysqli_query($conn, "SELECT COUNT(*) AS total FROM akun WHERE email = '$email' AND id_akun != $id");
    $chk_row = mysqli_fetch_assoc($chk);
    if ($chk_row['total'] > 0) {
        header("Location: pengguna.php?pesan=email_duplikat");
        exit;
    }
    
    // Safety check: Prevent active admin from demoting their own role
    if ($id == $user_id && $role != 'admin') {
        header("Location: pengguna.php?pesan=self_demote");
        exit;
    }
    
    $query = "UPDATE akun SET nama = '$nama', email = '$email', password = '$password', role = '$role' WHERE id_akun = $id";
    if (mysqli_query($conn, $query)) {
        // If editing self, update active session name
        if ($id == $user_id) {
            $_SESSION['nama'] = $nama;
            $_SESSION['email'] = $email;
        }
        header("Location: pengguna.php?pesan=edit_sukses");
        exit;
    } else {
        header("Location: pengguna.php?pesan=error");
        exit;
    }
}

// 3. Handle Delete Account
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Safety check: Prevent active admin from deleting themselves
    if ($id == $user_id) {
        header("Location: pengguna.php?pesan=self_delete");
        exit;
    }
    
    $query = "DELETE FROM akun WHERE id_akun = $id";
    if (mysqli_query($conn, $query)) {
        header("Location: pengguna.php?pesan=hapus_sukses");
        exit;
    } else {
        header("Location: pengguna.php?pesan=error");
        exit;
    }
}

// Fetch all accounts
$query_select = "SELECT * FROM akun ORDER BY role ASC, id_akun ASC";
$res_select = mysqli_query($conn, $query_select);
$accounts = [];
if ($res_select) {
    while ($r = mysqli_fetch_assoc($res_select)) {
        $accounts[] = $r;
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengguna - Shafa Laundry Portal</title>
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
                        <a href="layanan.php" class="sidebar-link">
                            <i class="fa-solid fa-jug-detergent"></i> Layanan
                        </a>
                    </li>
                    <li>
                        <a href="pengguna.php" class="sidebar-link active">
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
                        <h2>Manajemen Pengguna (Akun)</h2>
                        <p>Kelola kredensial login kasir, admin, dan owner sistem informasi Shafa Laundry.</p>
                    </div>
                </div>
                <div class="dashboard-header-right">
                    <button class="btn btn-primary" onclick="openCreateModal()"><i class="fa-solid fa-user-plus"></i> Buat Akun Baru</button>
                </div>
            </header>
            
            <!-- Toast notices -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'tambah_sukses'): ?>
                <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-circle-check"></i> Akun pengguna baru berhasil didaftarkan!
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'edit_sukses'): ?>
                <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-circle-check"></i> Data profil pengguna berhasil diperbarui!
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'hapus_sukses'): ?>
                <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-trash-can"></i> Akun pengguna berhasil dihapus dari sistem!
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'email_duplikat'): ?>
                <div style="background-color: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-triangle-exclamation"></i> Gagal Menyimpan! Alamat email ini sudah terdaftar di sistem.
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'self_delete'): ?>
                <div style="background-color: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-circle-xmark"></i> Dilarang Keras! Anda tidak boleh menghapus akun Anda sendiri yang sedang aktif log in.
                </div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'self_demote'): ?>
                <div style="background-color: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); padding: 16px; border-radius: var(--radius); font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-circle-xmark"></i> Tindakan Dicegah! Anda tidak diperbolehkan menurunkan role (hak akses) Anda sendiri.
                </div>
            <?php endif; ?>
            
            <!-- Table Block -->
            <div class="dashboard-block">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th># ID</th>
                                <th>Nama Lengkap</th>
                                <th>E-mail Login</th>
                                <th>Kata Sandi</th>
                                <th>Hak Akses (Role)</th>
                                <th style="text-align: right;">Aksi Panel</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($accounts as $a): ?>
                                <tr>
                                    <td style="font-weight: 700; color: var(--muted);">USR-<?= str_pad($a['id_akun'], 3, '0', STR_PAD_LEFT) ?></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div class="user-avatar-initial" style="width: 32px; height: 32px; font-size: 12px;">
                                                <?= strtoupper(substr($a['nama'], 0, 1)) ?>
                                            </div>
                                            <div style="font-weight: 600; color: var(--dark);"><?= htmlspecialchars($a['nama']) ?></div>
                                        </div>
                                    </td>
                                    <td style="font-weight: 500;"><?= htmlspecialchars($a['email']) ?></td>
                                    <td style="font-family: monospace; color: var(--muted); font-size: 13px;">
                                        <?= ($a['id_akun'] == $user_id || $active_role == 'admin') ? htmlspecialchars($a['password']) : '••••••••' ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $role_badge = 'pending';
                                        if($a['role'] == 'admin') $role_badge = 'finish';
                                        else if($a['role'] == 'kasir') $role_badge = 'process';
                                        else if($a['role'] == 'owner') $role_badge = 'wash';
                                        ?>
                                        <span class="badge badge-<?= $role_badge ?>" style="text-transform: uppercase;">
                                            <?= htmlspecialchars($a['role']) ?>
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; gap: 8px;">
                                            <button class="btn btn-outline" style="padding: 8px; border-radius: 8px;" onclick="openEditModal(<?= htmlspecialchars(json_encode($a)) ?>)" title="Edit Pengguna">
                                                <i class="fa-solid fa-user-pen" style="color: var(--accent);"></i>
                                            </button>
                                            
                                            <?php if ($a['id_akun'] != $user_id): ?>
                                                <a href="pengguna.php?action=hapus&id=<?= $a['id_akun'] ?>" class="btn btn-outline" style="padding: 8px; border-radius: 8px;" onclick="return confirm('Apakah Anda yakin ingin menghapus akun ini secara permanen dari sistem?')" title="Hapus Pengguna">
                                                    <i class="fa-solid fa-trash-can" style="color: var(--danger);"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-outline" style="padding: 8px; border-radius: 8px; opacity: 0.4; cursor: not-allowed;" title="Tidak dapat menghapus diri sendiri" disabled>
                                                    <i class="fa-solid fa-trash-can" style="color: var(--muted);"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        </main>
    </div>

    <!-- 1. Create User Modal -->
    <div class="modal-overlay" id="createModal">
        <div class="modal-card" style="max-width: 480px;">
            <button class="modal-close" onclick="closeCreateModal()">&times;</button>
            <h3 style="font-size: 22px; margin-bottom: 8px; color: var(--accent);"><i class="fa-solid fa-user-plus"></i> Daftarkan Akun Baru</h3>
            <p style="color: var(--muted); font-size: 13px; margin-bottom: 20px;">Daftarkan akun login karyawan Shafa Laundry baru dengan hak akses yang ditentukan.</p>
            
            <form action="pengguna.php" method="POST">
                <input type="hidden" name="tambah_akun" value="1">
                
                <div class="form-group">
                    <label for="c_nama">Nama Lengkap Karyawan</label>
                    <input type="text" name="nama" id="c_nama" class="form-control" placeholder="Contoh: Rina Marlina" required>
                </div>
                
                <div class="form-group">
                    <label for="c_email">Alamat E-mail</label>
                    <input type="email" name="email" id="c_email" class="form-control" placeholder="rina@gmail.com" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="c_password">Kata Sandi Akun</label>
                        <input type="password" name="password" id="c_password" class="form-control" placeholder="Min 5 karakter" required>
                    </div>
                    <div class="form-group">
                        <label for="c_role">Hak Akses Sistem</label>
                        <select name="role" id="c_role" class="form-control" required>
                            <option value="kasir" selected>Kasir (Input cucian)</option>
                            <option value="admin">Administrator (Full akses)</option>
                            <option value="owner">Owner (Hanya lihat grafik)</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; border-radius: var(--radius);"><i class="fa-solid fa-circle-check"></i> Simpan Akun Karyawan</button>
            </form>
        </div>
    </div>

    <!-- 2. Edit User Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-card" style="max-width: 480px;">
            <button class="modal-close" onclick="closeEditModal()">&times;</button>
            <h3 style="font-size: 22px; margin-bottom: 8px; color: var(--accent);"><i class="fa-solid fa-user-pen"></i> Perbarui Akun Pengguna</h3>
            <p style="color: var(--muted); font-size: 13px; margin-bottom: 20px;">Sesuaikan nama, email, password, atau hak akses akun karyawan Shafa Laundry.</p>
            
            <form action="pengguna.php" method="POST">
                <input type="hidden" name="edit_akun" value="1">
                <input type="hidden" name="id_akun" id="e_id">
                
                <div class="form-group">
                    <label for="e_nama">Nama Lengkap Karyawan</label>
                    <input type="text" name="nama" id="e_nama" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="e_email">Alamat E-mail</label>
                    <input type="email" name="email" id="e_email" class="form-control" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="e_password">Kata Sandi Baru</label>
                        <input type="text" name="password" id="e_password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="e_role">Hak Akses Sistem</label>
                        <select name="role" id="e_role" class="form-control" required>
                            <option value="kasir">Kasir (Input cucian)</option>
                            <option value="admin">Administrator (Full akses)</option>
                            <option value="owner">Owner (Hanya lihat grafik)</option>
                        </select>
                    </div>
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
        
        function openEditModal(account) {
            document.getElementById('e_id').value = account.id_akun;
            document.getElementById('e_nama').value = account.nama;
            document.getElementById('e_email').value = account.email;
            document.getElementById('e_password').value = account.password;
            document.getElementById('e_role').value = account.role;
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
