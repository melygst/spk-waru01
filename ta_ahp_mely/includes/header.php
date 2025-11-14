<?php
/**
 * File: header.php
 * Deskripsi: Komponen header, topbar, dan bagian awal HTML.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - SPK Siswa Berprestasi</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/9/98/Logo_Tut_Wuri_Handayani.svg" type="image/svg+xml">
</head>
<body>
    <!-- Topbar -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="sidebar-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        <div class="topbar-center">
            <h1 class="page-title"><?php echo htmlspecialchars($page_title); ?></h1>
        </div>
        <div class="topbar-right">
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="user-dropdown">
                    <button class="user-btn">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                        </div>
                        <span class="user-name-short">
                            <?php echo htmlspecialchars(explode(' ', $_SESSION['nama_lengkap'])[0]); ?>
                        </span>
                        <i class="fas fa-chevron-down"></i>
                    </button>

                    <div class="dropdown-menu">
                        <div class="dropdown-header">
                            <strong><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></strong><br>
                            <small><?php echo ucfirst(htmlspecialchars($_SESSION['role'])); ?></small>
                        </div>
                        <a href="index.php?module=profile">
                            <i class="fas fa-user-alt"></i> Profil Saya
                        </a>
                        <a href="logout.php" class="logout-link confirm-action" data-confirm-message="Yakin ingin logout?">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                   </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            <?php endif; ?>
        </div>
    </header>
    
    <!-- Script untuk Dropdown Profil Pengguna -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const dropdown = document.querySelector('.user-dropdown');
            if (!dropdown) return;

            const button = dropdown.querySelector('.user-btn');

            button.addEventListener('click', function(event) {
                event.stopPropagation(); // Mencegah event sampai ke document
                dropdown.classList.toggle('open');
            });

            // Menutup dropdown jika klik di luar area dropdown
            document.addEventListener('click', function(event) {
                if (!dropdown.contains(event.target)) {
                    dropdown.classList.remove('open');
                }
            });
        });
    </script>
