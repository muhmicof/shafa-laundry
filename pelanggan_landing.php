<?php
include 'koneksi.php';

$services = [];
$res = mysqli_query($conn, "SHOW TABLES LIKE 'layanan'");
if($res && mysqli_num_rows($res) > 0){
    $q = mysqli_query($conn, "SELECT * FROM layanan");
    while($r = mysqli_fetch_assoc($q)) $services[] = $r;
} else {
    $services = [
        ['nama'=>'Cuci Kering','harga'=>'Rp 8.000/kg','durasi'=>'2 hari','icon'=>'assets/icon-wash.svg'],
        ['nama'=>'Setrika Saja','harga'=>'Rp 4.000/kg','durasi'=>'1 hari','icon'=>'assets/icon-iron.svg'],
        ['nama'=>'Cuci Karpet','harga'=>'Rp 50.000/pcs','durasi'=>'3 hari','icon'=>'assets/icon-carpet.svg'],
    ];
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Shafa Laundry - Web Pelanggan</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/landing.css">
</head>
<body style="background:#f4f7fb;">

<header style="background:linear-gradient(180deg,#1e88e5,#1565c0);padding:14px;">
  <div style="max-width:1100px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;color:#fff;">
    <h2 style="margin:0;">Shafa Laundry</h2>
    <nav style="display:flex;gap:14px;align-items:center;">
      <a href="pelanggan_landing.php" style="color:#fff;text-decoration:none;">Beranda</a>
      <a href="#layanan" style="color:#fff;text-decoration:none;">Layanan</a>
      <a href="pelanggan_dashboard.php" style="color:#fff;text-decoration:none;">Lihat Pesanan</a>
      <a href="login.php" style="color:#fff;text-decoration:none;">Masuk</a>
    </nav>
  </div>
</header>

<main style="max-width:1100px;margin:24px auto;padding:0 18px;">
  <section class="landing-hero">
    <div class="col-left">
      <h1>Kenyamanan mencuci, cepat & terpercaya</h1>
      <p class="lead">Kelola pesanan Anda dengan mudah: lihat status, riwayat transaksi, dan update terbaru dari Shafa Laundry.</p>
      <div class="landing-cta">
        <a class="button" href="pelanggan_dashboard.php">Lihat Pesanan</a>
        <a class="secondary" href="#layanan">Lihat Layanan</a>
      </div>

      <div style="margin-top:18px;display:flex;gap:12px;flex-wrap:wrap;color:#374151">
        <div style="background:#fff;padding:12px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,0.06);">
          <strong>Jam Operasional</strong><div style="color:#6b7280">Senin - Sabtu, 08:00 - 18:00</div>
        </div>
        <div style="background:#fff;padding:12px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,0.06);">
          <strong>Kontak</strong><div style="color:#6b7280">0877-8572-5194</div>
        </div>
      </div>
    </div>

    <div class="col-right">
      <img src="assets/hero-landing.svg" alt="Hero" style="width:100%;border-radius:12px;box-shadow:0 10px 30px rgba(16,24,40,0.06);">
    </div>
  </section>

  <section id="layanan" style="margin-top:8px">
    <h3 style="margin-top:8px;margin-bottom:10px;">Layanan Kami</h3>
    <div class="services-grid">
      <?php foreach($services as $s): ?>
        <div class="service-card">
          <img src="<?=htmlspecialchars($s['icon'] ?? 'assets/icon-wash.svg')?>" alt="icon">
          <div>
            <h4><?=htmlspecialchars($s['nama'])?></h4>
            <p><?=htmlspecialchars($s['harga'] ?? '-')?> • <?=htmlspecialchars($s['durasi'] ?? '-')?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section style="margin-top:28px;">
    <h3 style="margin-bottom:8px;">Kenapa Pilih Kami?</h3>
    <p style="color:var(--muted);max-width:800px;">Proses terukur, pelayanan ramah, dan kualitas terjaga. Anda bisa cek status pesanan kapan saja dari dashboard pelanggan.</p>

    <div class="services-grid" style="margin-top:16px;">
      <div class="service-card" style="padding:18px;">
        <div>
          <h4 style="margin-bottom:6px;">Proses Terstandar</h4>
          <p>Cuci, pengeringan, dan penanganan sesuai SOP.</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;">
        <div>
          <h4 style="margin-bottom:6px;">Update Status Pesanan</h4>
          <p>Cek status di <b>Dashboard Pelanggan</b>.</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;">
        <div>
          <h4 style="margin-bottom:6px;">Estimasi Jelas</h4>
          <p>Durasi pengerjaan mengikuti panduan layanan.</p>
        </div>
      </div>
    </div>
  </section>

  <section id="alur" style="margin-top:28px;">
    <h3 style="margin-bottom:10px;">Cara Kerja (Pelanggan)</h3>
    <div class="services-grid">
      <div class="service-card" style="padding:18px;">
        <div>
          <h4 style="margin-bottom:6px;">1) Ajukan/Minta Pesanan</h4>
          <p>Koordinasikan detail pesanan ke admin via kontak/WhatsApp.</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;">
        <div>
          <h4 style="margin-bottom:6px;">2) Dapatkan ID Pesanan</h4>
          <p>Admin menginformasikan ID transaksi untuk pengecekan.</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;">
        <div>
          <h4 style="margin-bottom:6px;">3) Lihat Status</h4>
          <p>Masukkan ID/No HP/Email di dashboard pelanggan.</p>
        </div>
      </div>
    </div>
  </section>

  <section id="testimoni" style="margin-top:28px;">
    <h3 style="margin-bottom:10px;">Testimoni Pelanggan</h3>
    <div class="services-grid">
      <div class="service-card" style="padding:18px;align-items:flex-start;">
        <div>
          <h4 style="margin-bottom:6px;">“Hasilnya rapi banget!”</h4>
          <p>Setrika rapi dan wangi. Proses sesuai estimasi.</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;align-items:flex-start;">
        <div>
          <h4 style="margin-bottom:6px;">“Waktu pengerjaan jelas”</h4>
          <p>Bisa cek status pesanan jadi lebih tenang menunggu.</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;align-items:flex-start;">
        <div>
          <h4 style="margin-bottom:6px;">“Harga sesuai kantong”</h4>
          <p>Ramahan, harga transparan, dan kualitas terjaga.</p>
        </div>
      </div>
    </div>
  </section>

  <section id="faq" style="margin-top:28px;">
    <h3 style="margin-bottom:10px;">FAQ</h3>
    <div class="services-grid">
      <div class="service-card" style="padding:18px;align-items:flex-start;">
        <div>
          <h4 style="margin-bottom:6px;">Berapa lama pengerjaan?</h4>
          <p>Ikuti durasi tiap layanan (mis: 1–3 hari). Estimasi dapat berubah sesuai kondisi kain.</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;align-items:flex-start;">
        <div>
          <h4 style="margin-bottom:6px;">Bagaimana cara cek status?</h4>
          <p>Kunjungi <b>Dashboard Pelanggan</b> dan masukkan ID pesanan / No HP / Email.</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;align-items:flex-start;">
        <div>
          <h4 style="margin-bottom:6px;">Bagaimana kontaknya?</h4>
          <p>Hubungi WhatsApp di 0877-8572-5194 untuk koordinasi pesanan.</p>
        </div>
      </div>
    </div>
  </section>

  <section id="kontak" style="margin-top:28px;">
    <h3 style="margin-bottom:10px;">Kontak & Jam Operasional</h3>
    <div class="services-grid">
      <div class="service-card" style="padding:18px;">
        <div>
          <h4 style="margin-bottom:6px;">Jam Operasional</h4>
          <p>Senin - Sabtu, 08:00 - 18:00</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;">
        <div>
          <h4 style="margin-bottom:6px;">Telepon/WhatsApp</h4>
          <p>0877-8572-5194</p>
        </div>
      </div>
      <div class="service-card" style="padding:18px;">
        <div>
          <h4 style="margin-bottom:6px;">Keterangan</h4>
          <p>Untuk pengajuan/konfirmasi, hubungi admin. Untuk update status, gunakan dashboard.</p>
        </div>
      </div>
    </div>
  </section>

</main>

<footer class="footer">&copy; <?=date('Y')?> Shafa Laundry — Semua hak dilindungi.</footer>

</body>
</html>

