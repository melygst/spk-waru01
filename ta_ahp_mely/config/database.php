<?php
/**
 * File: database.php
 * Deskripsi: Konfigurasi dan inisialisasi koneksi ke database.
 * Author: Melly Gusti Mawarni
 */

// 1. Konfigurasi Detail Database
// Definisikan konstanta untuk detail koneksi agar mudah dikelola.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ta_mely');

// 2. Pengaturan Error Handling MySQLi
// Mengubah mode pelaporan error default menjadi exception.
// Ini adalah praktik modern yang memungkinkan penanganan error yang lebih bersih menggunakan try-catch.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // 3. Membuat Koneksi Database
    // Membuat instance objek mysqli untuk koneksi ke database.
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // 4. Mengatur Character Set
    // Mengatur character set ke utf8mb4 untuk mendukung berbagai macam karakter, termasuk emoji.
    $conn->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {
    // 5. Menangani Kegagalan Koneksi
    // Jika koneksi gagal, hentikan eksekusi dan tampilkan pesan yang ramah pengguna.
    // Menyembunyikan detail error teknis (seperti $e->getMessage()) dari pengguna akhir adalah praktik keamanan yang baik.
    error_log("Database connection error: " . $e->getMessage()); // Catat error sebenarnya di log server (opsional)
    die("<h3>Koneksi Database Gagal</h3><p>Maaf, sistem tidak dapat terhubung ke database saat ini. Silakan coba lagi nanti atau hubungi administrator.</p>");
}

/**
 * Fungsi untuk membersihkan string dari karakter berbahaya untuk mencegah SQL Injection.
 * Fungsi ini digunakan pada query yang tidak menggunakan prepared statements.
 * @param string $string Input string yang akan dibersihkan.
 * @return string String yang sudah aman.
 */
function escape($string) {
    global $conn;
    return $conn->real_escape_string($string);
}

?>