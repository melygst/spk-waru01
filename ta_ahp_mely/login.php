<?php
/**
 * File: login.php
 * Deskripsi: Halaman untuk otentikasi pengguna.
 * Author: Melly Gusti Mawarni
 */

session_start();
require_once 'config/database.php';
require_once 'functions/helper.php';

// Jika pengguna sudah login, langsung arahkan ke halaman utama.
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error_message = '';
$success_message = '';

// Cek apakah ada pesan sukses dari halaman registrasi
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']); // Hapus pesan setelah ditampilkan
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error_message = 'Username dan password tidak boleh kosong!';
    } else {
        // Ambil data pengguna berdasarkan username
        $query = "SELECT id_user, username, password, nama_lengkap, role, status FROM users WHERE username = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        // 1. Cek apakah pengguna ditemukan DAN password yang dimasukkan cocok dengan hash di database
        if ($user && password_verify($password, $user['password'])) {

            // 2. Setelah password cocok, cek apakah status akun pengguna 'aktif'
            if (isset($user['status']) && $user['status'] === 'aktif') {
                // Jika semua valid, simpan data pengguna ke dalam session
                $_SESSION['user_id']      = $user['id_user'];
                $_SESSION['username']     = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role']         = $user['role'];

                // Arahkan pengguna ke halaman utama (dashboard)
                header('Location: index.php');
                exit; // Hentikan eksekusi skrip setelah redirect
            } else {
                // Jika akun ditemukan tetapi statusnya bukan 'aktif'
                $error_message = 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.';
            }
        } else {
            // Jika username tidak ditemukan atau password salah
            $error_message = 'Username atau password salah!';
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SPK Siswa Berprestasi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">

<div class="login-container">
    <div class="login-header">
        <h2><i class="fas fa-graduation-cap"></i> SD NEGERI WARU 01</h2>
        <p>Silakan login untuk melanjutkan</p>
    </div>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <form class="login-form" method="POST" action="login.php">
        <div class="form-group">
            <label for="username" class="form-label">Username</label>
            <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            <i class="fas fa-sign-in-alt"></i> Login
        </button>
    </form>

    <div style="text-align: center; margin-top: 1.5rem;">
        <p>Belum punya akun? <a href="register.php">Buat akun di sini</a></p>
    </div>

    <div class="login-footer">
        &copy; <?php echo date('Y'); ?> - Melly Gusti Mawarni
    </div>
</div>

</body>
</html>
