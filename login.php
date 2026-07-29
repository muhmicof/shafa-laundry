<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Shafa Laundry Portal</title>
    <!-- FontAwesome & Custom CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/modern-landing.css">
</head>
<body class="login-body">

    <div class="login-wrapper">
        <div style="text-align: center; margin-bottom: 24px;">
            <a href="index.php" style="text-decoration: none; font-size: 32px; font-weight: 800; color: var(--accent); font-family: var(--font-title); display: inline-flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-soap"></i> Shafa
            </a>
        </div>
        
        <h2>Portal Log In</h2>
        <p>Gunakan kredensial akun Anda untuk mengakses sistem Shafa Laundry</p>

        <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'gagal'): ?>
            <div style="background-color: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); padding: 12px; border-radius: var(--radius); font-size: 13px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-triangle-exclamation"></i> Login gagal! E-mail atau password salah.
            </div>
        <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'logout'): ?>
            <div style="background-color: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); padding: 12px; border-radius: var(--radius); font-size: 13px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-circle-check"></i> Anda telah berhasil keluar sistem.
            </div>
        <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'belum_login'): ?>
            <div style="background-color: var(--warning-light); color: var(--warning); border: 1px solid rgba(245, 158, 11, 0.2); padding: 12px; border-radius: var(--radius); font-size: 13px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-circle-exclamation"></i> Silakan log in untuk masuk ke dashboard.
            </div>
        <?php endif; ?>

        <form action="proses_login.php" method="POST">
            <div class="form-group">
                <label for="email"><i class="fa-solid fa-envelope" style="color: var(--muted); margin-right: 4px;"></i> Alamat Email</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="Contoh: kasir@gmail.com" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 28px;">
                <label for="password"><i class="fa-solid fa-lock" style="color: var(--muted); margin-right: 4px;"></i> Kata Sandi</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; border-radius: var(--radius); font-size: 15px;">
                Masuk Sistem <i class="fa-solid fa-arrow-right-to-bracket" style="margin-left: 4px;"></i>
            </button>
        </form>

        <div style="margin-top: 32px; border-top: 1px solid var(--border); padding-top: 20px; text-align: center;">
            <p style="font-size: 12px; color: var(--muted); margin-bottom: 12px;">Akun demo cepat login:</p>
            <div style="display: flex; justify-content: center; gap: 8px; flex-wrap: wrap;">
                <span style="font-size: 11px; padding: 4px 8px; background: #e2e8f0; border-radius: 4px; color: var(--dark); cursor: pointer;" onclick="quickFill('admin@gmail.com')">Admin</span>
                <span style="font-size: 11px; padding: 4px 8px; background: #e2e8f0; border-radius: 4px; color: var(--dark); cursor: pointer;" onclick="quickFill('kasir@gmail.com')">Kasir</span>
                <span style="font-size: 11px; padding: 4px 8px; background: #e2e8f0; border-radius: 4px; color: var(--dark); cursor: pointer;" onclick="quickFill('owner@gmail.com')">Owner</span>
            </div>
        </div>

        <a href="index.php" style="display: block; text-align: center; margin-top: 24px; font-size: 13px; color: var(--accent); text-decoration: none; font-weight: 600;">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
        </a>
    </div>

    <script>
        function quickFill(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = '12345';
        }
    </script>
</body>
</html>
