<?php
/**
 * File: index.php
 * Deskripsi: File utama (pintu gerbang) dan tata letak aplikasi SPK AHP.
 * Author: Melly Gusti Mawarni
 */

session_start();

// Memuat file konfigurasi database dan fungsi helper
require_once 'config/database.php';
require_once 'functions/helper.php';

// Keamanan: Jika pengguna belum login, arahkan ke halaman login.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// 3. Routing: Menentukan Modul yang Akan Ditampilkan
// Ambil nama modul dari URL. Jika tidak ada, defaultnya adalah 'dashboard'.
$module = isset($_GET['module']) ? $_GET['module'] : 'dashboard';

// Daftar modul yang diizinkan untuk diakses.
$allowed_modules = [
    'dashboard', 
    'kriteria', 
    'sub_kriteria', 
    'siswa', 
    'penilaian', 
    'perhitungan', 
    'hasil', 
    'profile', 
    'users'
];

// Jika modul yang diminta tidak ada dalam daftar, kembalikan ke 'dashboard'.
if (!in_array($module, $allowed_modules)) {
    $module = 'dashboard';
}

// Keamanan Tambahan: Blokir akses modul berdasarkan peran
$user_role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

if ($user_role == 'siswa') {
    $siswa_allowed = ['dashboard', 'hasil', 'profile'];
    if (!in_array($module, $siswa_allowed)) {
        header('Location: index.php?module=dashboard');
        exit;
    }
} elseif ($user_role == 'kepala_sekolah') {
    // Kepala sekolah hanya bisa melihat dashboard, hasil, dan profilnya sendiri.
    $kepala_sekolah_allowed = ['dashboard', 'hasil', 'profile'];
    if (!in_array($module, $kepala_sekolah_allowed)) {
        header('Location: index.php?module=dashboard');
        exit;
    }
}

// Menentukan judul halaman berdasarkan modul yang aktif.
$page_title = ucfirst(str_replace('_', ' ', $module));

// Memuat komponen utama tampilan
require_once 'includes/header.php'; // Memuat <head>, <body>, dan topbar
require_once 'includes/sidebar.php'; // Memuat sidebar navigasi

?>

<!-- Wrapper Konten Utama -->
<div class="main-content">
    <!-- Container untuk konten modul dinamis -->
    <div class="container">
        <?php
        $module_file = "modules/{$module}.php";
        if (file_exists($module_file)) {
            include $module_file;
        } else {
            echo showAlert("Module '{$module}' tidak ditemukan!", 'danger');
        }
        ?>
    </div>
</div>

<?php
require_once 'includes/footer.php'; // Memuat footer dan penutup </body>, </html>
?>