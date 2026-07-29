<?php
// Include environment settings
require_once 'config.php';

// Establish connection to MySQL
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("<h3>Koneksi Database Gagal!</h3>" .
        "<p>Silakan periksa pengaturan database Anda di berkas <code>config.php</code> atau pastikan server MySQL Anda aktif.</p>" .
        "<p>Pesan Error: " . mysqli_connect_error() . "</p>");
}
?>
