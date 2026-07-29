# Panduan Hosting & Manajemen Pembaruan - Shafa Laundry Portal

Dokumen ini menjelaskan cara memindahkan aplikasi web **Shafa Laundry** dari server lokal (localhost XAMPP) ke layanan hosting online agar bisa diakses oleh pelanggan umum secara langsung, serta bagaimana cara Anda melakukan pembaruan/update kode secara terus-menerus (*Continuous Integration*).

---

## 🚀 Opsi Layanan Hosting (Gratis & Berbayar)

Berikut adalah beberapa pilihan hosting terbaik untuk aplikasi PHP & MySQL ini:

### Opsi A: Hosting Tradisional (cPanel / Shared Hosting) — *Sangat Direkomendasikan untuk Laundry*
Layanan seperti **Niagahoster, DomaiNesia, Hostinger, atau IDwebhost**.
*   **Kelebihan**: Sangat murah (mulai dari Rp 15.000/bulan), sudah termasuk domain `.com` atau `.id` pilihan Anda, memiliki panel visual (cPanel) yang mudah digunakan.
*   **Kemampuan**: Sangat stabil dan mendukung database MySQL PHP secara bawaan.

### Opsi B: Cloud Hosting Gratis (Railway / Render / 000webhost)
*   **000webhost**: Layanan hosting PHP + MySQL gratis dari Hostinger. Sangat cocok untuk sekadar pengujian online jangka pendek tanpa biaya.
*   **Railway.app / Render.com**: Platform modern yang terhubung langsung ke GitHub Anda. Setiap kali Anda melakukan update di komputer lokal dan menekan git push, server online akan otomatis meng-update aplikasinya!

---

## 🛠️ Langkah-Langkah Hosting di cPanel (Shared Hosting)

Berikut adalah panduan migrasi praktis dalam 4 langkah mudah:

### 1. Ekspor Database MySQL Anda
1.  Buka browser Anda ke `http://localhost/phpmyadmin`.
2.  Pilih database `shafa_laundry` di sebelah kiri.
3.  Klik tab **Export** di atas, lalu klik tombol **Export** (Format: SQL).
4.  Simpan file `shafa_laundry.sql` di komputer Anda.

### 2. Kompres & Unggah File Kode
1.  Buka folder proyek Anda di `C:\xampp\htdocs\shafa_laundry\`.
2.  Pilih semua file di dalamnya, klik kanan, lalu kompres menjadi file zip (misalnya `shafa_laundry.zip`).
3.  Masuk ke **cPanel** akun hosting Anda, lalu buka **File Manager** -> **public_html**.
4.  Klik **Upload** dan unggah file `shafa_laundry.zip` Anda.
5.  Setelah selesai, klik kanan file zip tersebut dan klik **Extract**.

### 3. Buat Database Baru di Hosting
1.  Di cPanel, cari dan buka menu **MySQL Database Wizard**.
2.  Buat database baru (catat namanya, cth: `username_shafalaundry`).
3.  Buat user database baru dan buat password yang aman (catat username & password-nya).
4.  Centang **ALL PRIVILEGES** saat menghubungkan user ke database.
5.  Kembali ke menu utama cPanel, buka **phpMyAdmin**.
6.  Pilih nama database baru Anda di kolom sebelah kiri.
7.  Klik tab **Import**, pilih file `shafa_laundry.sql` yang Anda ekspor di Langkah 1 tadi, lalu klik **Import**.

### 4. Hubungkan Kode dengan Database Hosting
1.  Di dalam File Manager cPanel, edit file bernama **`config.php`**.
2.  Pada baris pengaturan untuk lingkungan online (blok *else*):
    ```php
    } else {
        // Ganti dengan kredensial database hosting Anda
        define('DB_HOST', 'localhost');
        define('DB_USER', 'USER_DATABASE_CPANEL_ANDA');
        define('DB_PASS', 'PASSWORD_DATABASE_CPANEL_ANDA');
        define('DB_NAME', 'NAMA_DATABASE_CPANEL_ANDA');
    }
    ```
3.  Klik **Save Changes** (Simpan Perubahan).
4.  Buka browser Anda dan kunjungi domain Anda (cth: `https://shafalaundry.com`). Aplikasi Anda sekarang sudah online!

---

## 🔄 Cara Melakukan Update Kode Secara Otomatis (Metode Git & GitHub)

Jika Anda ingin melakukan update fitur atau tampilan dengan mudah di masa depan, gunakan metode Git:

### Langkah Awal: Hubungkan Proyek ke GitHub
1.  Buat akun gratis di [GitHub](https://github.com).
2.  Instal Git di komputer Anda dari [git-scm.com](https://git-scm.com).
3.  Buka terminal/PowerShell di folder proyek Anda (`C:\xampp\htdocs\shafa_laundry`) dan jalankan:
    ```bash
    git init
    git add .
    git commit -m "Initial release of Shafa Laundry Portal"
    ```
4.  Buat *Repository* baru di akun GitHub Anda (misal dinamai `shafa-laundry`).
5.  Salin perintah remote dari GitHub, lalu jalankan di terminal Anda:
    ```bash
    git remote add origin https://github.com/username-anda/shafa-laundry.git
    git branch -M main
    git push -u origin main
    ```

### Langkah Update (Setiap Kali Anda Mengubah Sesuatu)
Setiap kali Anda selesai mengubah kode di komputer Anda, Anda cukup menjalankan 3 perintah ini di terminal untuk memperbarui repositori online Anda secara instan:
```bash
git add .
git commit -m "Deskripsi pembaruan yang Anda lakukan (misal: Update logo baru)"
git push origin main
```

### Sinkronisasi ke Hosting Secara Otomatis
*   **Jika Menggunakan Railway / Render**:
    Hubungkan Railway ke repositori GitHub Anda. Setiap kali Anda melakukan `git push`, Railway akan mendeteksi perubahan tersebut dan **otomatis memperbarui aplikasi live Anda dalam hitungan detik** tanpa menyentuh file manager lagi!
*   **Jika Menggunakan cPanel**:
    Gunakan fitur **Git Version Control** bawaan cPanel. Hubungkan repository cPanel Anda ke repositori GitHub. Anda cukup mengeklik tombol **Update / Deploy** di cPanel untuk menarik semua perubahan terbaru dari GitHub secara instan!
