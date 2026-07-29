<?php
include 'koneksi.php';

// Fetch services from database for the services section
$services = [];
$q = mysqli_query($conn, "SELECT * FROM layanan");
if ($q && mysqli_num_rows($q) > 0) {
    while ($r = mysqli_fetch_assoc($q)) {
        $services[] = $r;
    }
} else {
    // Fallback if table is empty
    $services = [
        ['id_layanan' => 1, 'nama' => 'Laundry Kiloan', 'harga' => 8000, 'satuan' => 'kg', 'durasi' => '2 Hari'],
        ['id_layanan' => 2, 'nama' => 'Laundry Satuan', 'harga' => 15000, 'satuan' => 'pcs', 'durasi' => '2 Hari'],
        ['id_layanan' => 3, 'nama' => 'Cuci Karpet', 'harga' => 20000, 'satuan' => 'm²', 'durasi' => '3 Hari'],
        ['id_layanan' => 4, 'nama' => 'Cuci Sepatu', 'harga' => 35000, 'satuan' => 'psg', 'durasi' => '3 Hari'],
    ];
}

// Endpoint handling for AJAX order tracking
if (isset($_GET['action']) && $_GET['action'] == 'track' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    $track_id = mysqli_real_escape_string($conn, trim($_GET['id']));
    
    $query = "SELECT t.*, l.nama AS nama_layanan, l.harga AS harga_layanan, l.satuan AS satuan_layanan 
              FROM transaksi t 
              JOIN layanan l ON t.id_layanan = l.id_layanan 
              WHERE t.id_transaksi = '$track_id' OR t.no_hp = '$track_id' OR t.email = '$track_id' 
              LIMIT 1";
              
    $res = mysqli_query($conn, $query);
    if ($res && mysqli_num_rows($res) > 0) {
        $data = mysqli_fetch_assoc($res);
        // Format prices and dates
        $data['formatted_total'] = 'Rp ' . number_format($data['total_harga'], 0, ',', '.');
        $data['formatted_tanggal_masuk'] = date('d F Y', strtotime($data['tanggal_masuk']));
        $data['formatted_tanggal_selesai'] = $data['tanggal_selesai'] ? date('d F Y', strtotime($data['tanggal_selesai'])) : '-';
        $data['success'] = true;
        echo json_encode($data);
    } else {
        echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan. Cek kembali ID Pesanan / No HP / Email Anda.']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shafa Laundry - Bersih, Wangi, Rapi & Terpercaya</title>
    <meta name="description" content="Shafa Laundry melayani jasa laundry kiloan, satuan, cuci karpet, dan cuci sepatu dengan proses cepat, wangi tahan lama, dan status pesanan yang bisa dipantau langsung.">
    <!-- FontAwesome & Custom CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/modern-landing.css">
</head>
<body>

    <!-- Header Section -->
    <header>
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <i class="fa-solid fa-soap"></i> Shafa Laundry
            </a>
            <nav>
                <a href="#home" class="active">Home</a>
                <a href="#services">Services</a>
                <a href="#pricing">Pricing</a>
                <a href="#contact">Contact Us</a>
            </nav>
            <div class="nav-buttons">
                <button class="btn btn-secondary" onclick="scrollToSection('tracking-box')">Track Order</button>
                <a href="login.php" class="btn btn-primary">Sign In</a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="container hero" id="home">
        <div class="hero-content">
            <span class="btn-pill-info">Layanan Express Terpercaya</span>
            <h1>Shafa Laundry</h1>
            <p>Kiloan Premium dan Standar. Bersih, wangi, dan rapi dalam waktu singkat untuk mendukung gaya hidup produktif Anda.</p>
            <div class="hero-actions">
                <button class="btn btn-primary" onclick="openOrderModal()"><i class="fa-solid fa-cart-shopping"></i> Pesan Sekarang</button>
                <button class="btn btn-outline" onclick="scrollToSection('tracking-box')"><i class="fa-solid fa-magnifying-glass"></i> Cek Pesanan</button>
            </div>
            <div class="hero-badge-container">
                <div class="hero-badge">
                    <strong>99.8%</strong>
                    <span>Pelanggan Puas</span>
                </div>
                <div class="hero-badge">
                    <strong>< 24 Jam</strong>
                    <span>Layanan Express</span>
                </div>
            </div>
        </div>
        <div class="hero-image">
            <!-- Representing a modern washer illustration with vector/CSS layout -->
            <svg viewBox="0 0 500 500" width="100%" height="100%" style="max-width: 420px;">
                <defs>
                    <linearGradient id="blueGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#3b82f6" />
                        <stop offset="100%" stop-color="#1d4ed8" />
                    </linearGradient>
                    <filter id="shadow" x="-10%" y="-10%" width="120%" height="120%">
                        <feDropShadow dx="0" dy="8" stdDeviation="12" flood-color="#0f172a" flood-opacity="0.1" />
                    </filter>
                </defs>
                <!-- Outer Ring -->
                <circle cx="250" cy="250" r="210" fill="url(#blueGrad)" opacity="0.05" />
                <circle cx="250" cy="250" r="180" fill="url(#blueGrad)" opacity="0.1" />
                <!-- Washing Machine Body -->
                <rect x="130" y="100" width="240" height="320" rx="30" fill="white" stroke="#e2e8f0" stroke-width="8" filter="url(#shadow)" />
                <!-- Top Panel -->
                <rect x="150" y="125" width="200" height="35" rx="8" fill="#f8fafc" />
                <!-- Control Knobs -->
                <circle cx="175" cy="142" r="8" fill="#cbd5e1" />
                <circle cx="200" cy="142" r="5" fill="#cbd5e1" />
                <!-- Digital Display -->
                <rect x="290" y="132" width="45" height="20" rx="4" fill="#0f172a" />
                <text x="312" y="146" fill="#10b981" font-family="monospace" font-size="12" font-weight="bold" text-anchor="middle">24m</text>
                <!-- Door Frame -->
                <circle cx="250" cy="285" r="90" fill="#e2e8f0" />
                <circle cx="250" cy="285" r="80" fill="#cbd5e1" />
                <!-- Door Glass (Water effect) -->
                <circle cx="250" cy="285" r="68" fill="#eff6ff" />
                <!-- Water wave -->
                <path d="M 190 295 Q 220 280 250 295 T 310 295 A 68 68 0 0 1 190 295 Z" fill="#93c5fd" opacity="0.8" />
                <path d="M 185 310 Q 215 300 245 310 T 305 310 A 68 68 0 0 1 185 310 Z" fill="#60a5fa" opacity="0.8" />
                <!-- Clothes in washer -->
                <circle cx="230" cy="310" r="20" fill="#f472b6" opacity="0.9" />
                <circle cx="270" cy="300" r="18" fill="#fb7185" opacity="0.8" />
                <circle cx="245" cy="280" r="22" fill="#38bdf8" opacity="0.9" />
                <!-- Glass Reflection Highlight -->
                <path d="M 200 240 A 68 68 0 0 1 290 240" fill="none" stroke="white" stroke-width="4" stroke-linecap="round" opacity="0.5" />
            </svg>
        </div>
    </section>

    <!-- Tracking Section -->
    <section class="container tracking-container" id="tracking-box">
        <div class="tracking-card">
            <h3 style="text-align: center; margin-bottom: 16px; font-size: 20px;">Lacak Status Laundry Anda</h3>
            <form id="trackForm" class="tracking-form" onsubmit="trackOrder(event)">
                <div class="search-input-wrapper">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="trackInput" placeholder="Masukkan ID Pesanan / No HP / Email (cth: SL-2005-001)" required>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-search"></i> Lacak Laundry</button>
            </form>
            <div id="trackResult" style="display: none; margin-top: 30px; border-top: 1px solid var(--border); padding-top: 24px;">
                <!-- Tracking result dynamically loaded here -->
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="section" id="services" style="background-color: white;">
        <div class="container">
            <div class="section-header">
                <h2>Layanan Kami</h2>
                <p>Kami menghadirkan berbagai jenis layanan laundry terbaik yang disesuaikan dengan kebutuhan perawatan pakaian dan perlengkapan Anda.</p>
            </div>
            <div class="grid-4">
                <!-- Service 1: Kiloan -->
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fa-solid fa-weight-hanging"></i>
                    </div>
                    <h3>Laundry Kiloan</h3>
                    <p>Cocok untuk kebutuhan harian. Proses cuci, pengeringan mesin, setrika rapi, dan lipat presisi sesuai berat timbangan pakaian Anda.</p>
                    <div class="service-price">
                        <span>Mulai dari <strong>Rp 8k/kg</strong></span>
                        <i class="fa-solid fa-chevron-right" style="color: var(--muted); font-size: 12px;"></i>
                    </div>
                </div>
                <!-- Service 2: Satuan -->
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fa-solid fa-shirt"></i>
                    </div>
                    <h3>Laundry Satuan</h3>
                    <p>Perlakuan premium khusus untuk pakaian formal seperti jas, gaun pesta, kemeja sutra, kebaya, dan pakaian berharga lainnya.</p>
                    <div class="service-price">
                        <span>Mulai dari <strong>Rp 15k/pcs</strong></span>
                        <i class="fa-solid fa-chevron-right" style="color: var(--muted); font-size: 12px;"></i>
                    </div>
                </div>
                <!-- Service 3: Karpet -->
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fa-solid fa-rug"></i>
                    </div>
                    <h3>Cuci Karpet</h3>
                    <p>Pembersihan mendalam menggunakan detergen khusus anti-bakteri untuk segala jenis karpet tebal hingga ke serat terdalam.</p>
                    <div class="service-price">
                        <span>Mulai dari <strong>Rp 20k/m²</strong></span>
                        <i class="fa-solid fa-chevron-right" style="color: var(--muted); font-size: 12px;"></i>
                    </div>
                </div>
                <!-- Service 4: Sepatu -->
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fa-solid fa-shoe-prints"></i>
                    </div>
                    <h3>Cuci Sepatu</h3>
                    <p>Treatment khusus cuci premium untuk sneakers, suede, kulit, canvas, hingga flat shoes agar bersih higienis dan tampak seperti baru kembali.</p>
                    <div class="service-price">
                        <span>Mulai dari <strong>Rp 35k/psg</strong></span>
                        <i class="fa-solid fa-chevron-right" style="color: var(--muted); font-size: 12px;"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="section testimonials-section" id="pricing">
        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 40px;">
                <div>
                    <h2 style="font-size: 34px; margin-bottom: 8px;">Apa Kata Mereka?</h2>
                    <p style="color: var(--muted);">Kepuasan pelanggan adalah prioritas utama kami.</p>
                </div>
                <div class="testimonial-nav">
                    <button class="testimonial-nav-btn"><i class="fa-solid fa-arrow-left"></i></button>
                    <button class="testimonial-nav-btn"><i class="fa-solid fa-arrow-right"></i></button>
                </div>
            </div>
            
            <div class="grid-3">
                <!-- Testimonial 1 -->
                <div class="testimonial-card">
                    <div class="rating">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                    </div>
                    <p>"Layanan laundry paling cepat dan rapi yang pernah saya coba. Wanginya tahan lama dan adminnya ramah banget."</p>
                    <div class="user-profile">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=100&h=100" alt="Muh Alwi">
                        <div class="user-info">
                            <h4>Muh Alwi</h4>
                            <span>Pelanggan Kiloan</span>
                        </div>
                    </div>
                </div>
                <!-- Testimonial 2 -->
                <div class="testimonial-card">
                    <div class="rating">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                    </div>
                    <p>"Cuci sepatu di sini hasilnya luar biasa, seperti baru lagi! Sangat recommended buat yang sayang sepatunya."</p>
                    <div class="user-profile">
                        <img src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&q=80&w=100&h=100" alt="Rahma Rohila">
                        <div class="user-info">
                            <h4>Rahma Rohila</h4>
                            <span>Pelanggan Cuci Sepatu</span>
                        </div>
                    </div>
                </div>
                <!-- Testimonial 3 -->
                <div class="testimonial-card">
                    <div class="rating">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                    </div>
                    <p>"Penyelamat di saat sibuk! Bisa antar jemput dan bayarnya gampang banget lewat Qris. Shafa Laundry emang keren."</p>
                    <div class="user-profile">
                        <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=100&h=100" alt="Zidane">
                        <div class="user-info">
                            <h4>Zidane</h4>
                            <span>Pelanggan Setia</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact">
        <div class="container footer-grid">
            <div class="footer-about">
                <div class="footer-logo">
                    <i class="fa-solid fa-soap"></i> Shafa Laundry
                </div>
                <p>Solusi laundry modern untuk Anda yang menghargai waktu dan kualitas kebersihan maksimal.</p>
                <div class="social-links">
                    <a href="#" class="social-btn"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#" class="social-btn"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" class="social-btn"><i class="fa-brands fa-whatsapp"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="#home">Tentang Kami</a></li>
                    <li><a href="#services">Layanan Kiloan</a></li>
                    <li><a href="#services">Layanan Satuan</a></li>
                    <li><a href="#contact">FAQ</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>Jam Operasional</h3>
                <div class="footer-contact-item">
                    <i class="fa-solid fa-clock"></i>
                    <div>
                        <strong>24 Jam Non-stop</strong>
                        <p style="margin-top: 4px; font-size: 13px; color: #a0aec0;">Melayani penjemputan dan pengantaran setiap hari termasuk hari libur nasional.</p>
                    </div>
                </div>
            </div>
            <div class="footer-col">
                <h3>Hubungi Kami</h3>
                <div class="footer-contact-item">
                    <i class="fa-solid fa-map-marker-alt"></i>
                    <span>Jln. PLTU Tanjung Jati B RT 04 RW 07 Dukuh, Sekuping, Tubanan, Kec. Kembang, Kabupaten Jepara, Jawa Tengah 59453</span>
                </div>
                <div class="footer-contact-item">
                    <i class="fa-solid fa-phone"></i>
                    <span>+62 877-8572-5194</span>
                </div>
                <div class="footer-contact-item">
                    <i class="fa-solid fa-envelope"></i>
                    <span>shafalaundrytubanan@gmail.com</span>
                </div>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>© 2026 Shafa Laundry Tubanan. Cleanliness delivered.</span>
            <div class="footer-bottom-links">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
            </div>
        </div>
    </footer>

    <!-- Interactive Track Order Modal / Container -->
    <div class="modal-overlay" id="orderModal">
        <div class="modal-card">
            <button class="modal-close" onclick="closeOrderModal()">&times;</button>
            <h3 style="font-size: 24px; margin-bottom: 8px; color: var(--accent);">Form Pemesanan Laundry</h3>
            <p style="color: var(--muted); font-size: 14px; margin-bottom: 24px;">Silakan isi formulir pesanan Anda. Kami akan menghubungi Anda via WhatsApp untuk konfirmasi penjemputan.</p>
            
            <form onsubmit="submitWhatsAppOrder(event)">
                <div class="form-group">
                    <label for="orderName">Nama Lengkap</label>
                    <input type="text" id="orderName" class="form-control" placeholder="Masukkan nama Anda" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="orderPhone">Nomor WhatsApp</label>
                        <input type="tel" id="orderPhone" class="form-control" placeholder="Contoh: 08123456789" required>
                    </div>
                    <div class="form-group">
                        <label for="orderService">Pilih Layanan</label>
                        <select id="orderService" class="form-control" required>
                            <option value="">-- Pilih Layanan --</option>
                            <?php foreach ($services as $s): ?>
                                <option value="<?= $s['id_layanan'] ?>"><?= htmlspecialchars($s['nama']) ?> - Rp <?= number_format($s['harga'], 0, ',', '.') ?>/<?= htmlspecialchars($s['satuan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="orderNotes">Catatan Tambahan (Alamat Jemput / Jenis Pakaian)</label>
                    <textarea id="orderNotes" class="form-control" style="height: 100px; resize: none;" placeholder="Contoh: Jemput di Kost Cantik Kamar 4, tolong wangi Sakura ya." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px;"><i class="fa-brands fa-whatsapp"></i> Kirim Pesanan via WhatsApp</button>
            </form>
        </div>
    </div>

    <!-- JavaScript logic -->
    <script>
        function scrollToSection(id) {
            const el = document.getElementById(id);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth' });
            }
        }

        function openOrderModal() {
            document.getElementById('orderModal').classList.add('active');
        }

        function closeOrderModal() {
            document.getElementById('orderModal').classList.remove('active');
        }

        // Handle tracking form via AJAX
        function trackOrder(e) {
            e.preventDefault();
            const trackVal = document.getElementById('trackInput').value.trim();
            const resultBox = document.getElementById('trackResult');
            
            if (!trackVal) return;

            // Fetch request
            fetch(`index.php?action=track&id=${encodeURIComponent(trackVal)}`)
                .then(response => response.json())
                .then(data => {
                    resultBox.style.display = 'block';
                    if (data.success) {
                        // Determine progress status step index
                        const statuses = ['Pending', 'Diproses', 'Dicuci', 'Disetrika', 'Selesai', 'Diambil'];
                        const statusIndex = statuses.indexOf(data.status);
                        
                        let progressWidth = '0%';
                        if (statusIndex >= 0) {
                            progressWidth = `${(statusIndex / (statuses.length - 1)) * 100}%`;
                        }

                        // Generate Step HTML
                        let timelineHTML = `<div class="timeline-progress" style="width: ${progressWidth}"></div>`;
                        statuses.forEach((st, idx) => {
                            let stepClass = '';
                            let iconHTML = idx + 1;
                            if (idx < statusIndex) {
                                stepClass = 'completed';
                                iconHTML = '<i class="fa-solid fa-check"></i>';
                            } else if (idx === statusIndex) {
                                stepClass = 'active';
                            }
                            
                            // Map Indonesian Friendly Label
                            let friendlyLabel = st;
                            if (st === 'Pending') friendlyLabel = 'Menunggu';
                            else if (st === 'Diproses') friendlyLabel = 'Diterima';
                            else if (st === 'Dicuci') friendlyLabel = 'Dicuci';
                            else if (st === 'Disetrika') friendlyLabel = 'Disetrika';
                            else if (st === 'Selesai') friendlyLabel = 'Selesai';
                            else if (st === 'Diambil') friendlyLabel = 'Diambil';

                            timelineHTML += `
                                <div class="timeline-step ${stepClass}">
                                    <div class="step-node">${iconHTML}</div>
                                    <div class="step-label">${friendlyLabel}</div>
                                </div>
                            `;
                        });

                        // Display formatted outputs
                        resultBox.innerHTML = `
                            <div style="background-color: var(--accent-light); padding: 16px 24px; border-radius: var(--radius); border-left: 4px solid var(--accent); margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                                <div>
                                    <span style="font-size: 12px; color: var(--muted); font-weight: 600;">ID TRANSAKSI</span>
                                    <h4 style="font-size: 18px; color: var(--accent);">${data.id_transaksi}</h4>
                                </div>
                                <div style="text-align: right;">
                                    <span style="font-size: 12px; color: var(--muted); font-weight: 600;">STATUS PESANAN</span>
                                    <div><span class="badge badge-${getStatusBadgeClass(data.status)}">${data.status}</span></div>
                                </div>
                            </div>
                            
                            <!-- Timeline Progress Tracker -->
                            <div class="timeline">
                                ${timelineHTML}
                            </div>

                            <!-- Details Table -->
                            <div style="margin-top: 32px; background: #f8fafc; padding: 20px; border-radius: var(--radius); border: 1px solid var(--border);">
                                <h4 style="font-size: 16px; margin-bottom: 12px; border-bottom: 1px solid var(--border); padding-bottom: 8px;"><i class="fa-solid fa-list-check"></i> Rincian Pesanan</h4>
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
                                    <div>
                                        <p style="font-size: 13px; color: var(--muted);">Nama Pelanggan</p>
                                        <p style="font-weight: 600; font-size: 14px;">${data.nama_pelanggan}</p>
                                    </div>
                                    <div>
                                        <p style="font-size: 13px; color: var(--muted);">Nomor Telepon</p>
                                        <p style="font-weight: 600; font-size: 14px;">${data.no_hp}</p>
                                    </div>
                                    <div>
                                        <p style="font-size: 13px; color: var(--muted);">Layanan</p>
                                        <p style="font-weight: 600; font-size: 14px;">${data.nama_layanan} (${data.berat_jumlah} ${data.satuan_layanan})</p>
                                    </div>
                                    <div>
                                        <p style="font-size: 13px; color: var(--muted);">Total Biaya</p>
                                        <p style="font-weight: 700; font-size: 15px; color: var(--accent);">${data.formatted_total}</p>
                                    </div>
                                    <div>
                                        <p style="font-size: 13px; color: var(--muted);">Tanggal Masuk</p>
                                        <p style="font-weight: 600; font-size: 14px;">${data.formatted_tanggal_masuk}</p>
                                    </div>
                                    <div>
                                        <p style="font-size: 13px; color: var(--muted);">Estimasi Selesai</p>
                                        <p style="font-weight: 600; font-size: 14px;">${data.formatted_tanggal_selesai}</p>
                                    </div>
                                </div>
                                ${data.catatan ? `
                                <div style="margin-top: 16px; border-top: 1px solid var(--border); padding-top: 12px;">
                                    <p style="font-size: 13px; color: var(--muted);">Catatan / Rincian Kain</p>
                                    <p style="font-size: 13px; font-style: italic; color: var(--dark);">${data.catatan}</p>
                                </div>` : ''}
                            </div>
                        `;
                        scrollToSection('trackResult');
                    } else {
                        resultBox.innerHTML = `
                            <div style="background-color: var(--danger-light); padding: 18px 24px; border-radius: var(--radius); border-left: 4px solid var(--danger); text-align: center; color: var(--danger);">
                                <i class="fa-solid fa-triangle-exclamation" style="font-size: 32px; margin-bottom: 12px;"></i>
                                <h4 style="font-size: 16px; font-weight: 700;">Pelacakan Gagal</h4>
                                <p style="font-size: 14px; margin-top: 4px;">${data.message}</p>
                            </div>
                        `;
                    }
                })
                .catch(err => {
                    resultBox.style.display = 'block';
                    resultBox.innerHTML = `
                        <div style="background-color: var(--danger-light); padding: 18px 24px; border-radius: var(--radius); border-left: 4px solid var(--danger); text-align: center; color: var(--danger);">
                            <h4 style="font-size: 16px;">Error Sistem</h4>
                            <p style="font-size: 14px;">Gagal memproses data pelacakan. Silakan coba beberapa saat lagi.</p>
                        </div>
                    `;
                });
        }

        // Helper classes for badge
        function getStatusBadgeClass(status) {
            if (status === 'Pending') return 'pending';
            if (status === 'Diproses') return 'process';
            if (status === 'Dicuci') return 'wash';
            if (status === 'Disetrika') return 'iron';
            if (status === 'Selesai') return 'finish';
            if (status === 'Diambil') return 'taken';
            return 'pending';
        }

        // Send order info directly via WhatsApp
        function submitWhatsAppOrder(e) {
            e.preventDefault();
            const name = document.getElementById('orderName').value.trim();
            const phone = document.getElementById('orderPhone').value.trim();
            const serviceSelect = document.getElementById('orderService');
            const serviceId = serviceSelect.value;
            const serviceName = serviceSelect.options[serviceSelect.selectedIndex].text.split(' - ')[0];
            const notes = document.getElementById('orderNotes').value.trim();

            const waNumber = "6287785725194"; // WhatsApp Shafa Laundry
            
            // Build callback link directed to local confirm page
            const baseUrl = window.location.origin + window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'));
            const callbackLink = `${baseUrl}/konfirmasi_wa.php?nama=${encodeURIComponent(name)}&no_hp=${encodeURIComponent(phone)}&id_layanan=${encodeURIComponent(serviceId)}&catatan=${encodeURIComponent(notes)}`;
            
            const message = `Halo Shafa Laundry, saya ingin memesan jasa laundry:\n\n*Nama:* ${name}\n*WhatsApp:* ${phone}\n*Layanan:* ${serviceName}\n*Catatan/Alamat:* ${notes}\n\n---\n*KONFIRMASI PEMILIK/KASIR:*\nKlik link berikut untuk konfirmasi & input database otomatis:\n${callbackLink}`;
            
            const waUrl = `https://api.whatsapp.com/send?phone=${waNumber}&text=${encodeURIComponent(message)}`;
            
            window.open(waUrl, '_blank');
            closeOrderModal();
        }
    </script>
</body>
</html>
