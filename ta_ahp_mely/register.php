<?php
/**
 * File: register.php
 * Deskripsi: Halaman untuk registrasi pengguna baru.
 * Author: Melly Gusti Mawarni
 */

session_start();
require_once 'config/database.php';
require_once 'functions/helper.php';

// Jika pengguna sudah login, arahkan ke halaman utama.
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = $_POST['nama_lengkap'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $konfirmasi_password = $_POST['konfirmasi_password'];

    // 1. Validasi Input
    if (empty($nama_lengkap) || empty($username) || empty($password) || empty($konfirmasi_password)) {
        $error_message = 'Semua field wajib diisi!';
    } elseif (strlen($password) < 6) {
        $error_message = 'Password minimal harus 6 karakter!';
    } elseif ($password !== $konfirmasi_password) {
        $error_message = 'Password dan konfirmasi password tidak cocok!';
    } else {
        // 2. Cek apakah username sudah ada
        $stmt_check = $conn->prepare("SELECT id_user FROM users WHERE username = ?");
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $error_message = 'Username sudah digunakan, silakan pilih username lain.';
        } else {
            // 3. Jika semua valid, simpan pengguna baru
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'siswa'; // Pengguna baru otomatis menjadi 'siswa' atau 'orang tua'

            $stmt_insert = $conn->prepare("INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)");
            $stmt_insert->bind_param("ssss", $nama_lengkap, $username, $password_hash, $role);

            if ($stmt_insert->execute()) {
                // Set pesan sukses di session dan redirect ke halaman login
                $_SESSION['success_message'] = 'Akun berhasil dibuat! Silakan login.';
                header('Location: login.php');
                exit;
            } else {
                $error_message = 'Terjadi kesalahan saat membuat akun. Silakan coba lagi.';
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Akun - SPK Siswa Berprestasi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">

<div class="login-container">
    <div class="login-header">
        <h2><i class="fas fa-user-plus"></i> Buat Akun Baru</h2>
        <p>Isi form di bawah untuk mendaftar</p>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <form class="login-form" method="POST" action="register.php">
        <div class="form-group">
            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" placeholder="Masukkan nama lengkap Anda" required autofocus>
        </div>
        <div class="form-group">
            <label for="username" class="form-label">Username</label>
            <input type="text" id="username" name="username" class="form-control" placeholder="Buat username unik" required>
        </div>
        <div class="form-group">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
        </div>
        <div class="form-group">
            <label for="konfirmasi_password" class="form-label">Konfirmasi Password</label>
            <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="form-control" placeholder="Ulangi password Anda" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">
            <i class="fas fa-check-circle"></i> Buat Akun
        </button>
    </form>

    <div class="login-footer" style="margin-top: 1.5rem; text-align: center;">
        <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
    </div>
</div>

</body>
</html>