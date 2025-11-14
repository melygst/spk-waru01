<?php
/**
 * File: sidebar.php
 * Deskripsi: Komponen sidebar navigasi untuk aplikasi.
 * Author: Melly Gusti Mawarni
 */

// Pastikan variabel $module sudah ada (dari index.php)
$current_module = isset($module) ? $module : 'dashboard';
$user_role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

$siswa_modules = ['dashboard', 'hasil']; // Modul yang boleh diakses siswa
$kepala_sekolah_modules = ['dashboard', 'hasil', 'profile']; // Modul untuk Kepala Sekolah

// Daftar menu navigasi
$menu_items = [
    'main' => [
        [
            'module' => 'dashboard',
            'icon' => 'fas fa-tachometer-alt',
            'label' => 'Dashboard'
        ]
    ],
    'master' => [
        'title' => 'Data Master',
        'items' => [
            [
                'module' => 'kriteria',
                'icon' => 'fas fa-cubes',
                'label' => 'Data Kriteria'
            ],
            [
                'module' => 'sub_kriteria',
                'icon' => 'fas fa-sitemap',
                'label' => 'Data Sub Kriteria'
            ],
            [
                'module' => 'siswa',
                'icon' => 'fas fa-users',
                'label' => 'Data Siswa'
            ]
        ]
    ],
    'process' => [
        'title' => 'Proses AHP',
        'items' => [
            [
                'module' => 'penilaian',
                'icon' => 'fas fa-edit',
                'label' => 'Data Penilaian'
            ],
            [
                'module' => 'perhitungan',
                'icon' => 'fas fa-calculator',
                'label' => 'Data Perhitungan'
            ],
            [
                'module' => 'hasil',
                'icon' => 'fas fa-chart-bar',
                'label' => 'Hasil Akhir'
            ]
        ]
    ],
    'admin' => [
        'title' => 'Administrasi',
        'items' => [
            [
                'module' => 'users',
                'icon' => 'fas fa-user-cog',
                'label' => 'Data Pengguna',
                'role' => 'admin' // Hanya untuk admin
            ]
        ]
    ]
];

?>

<div class="sidebar">
    <div class="sidebar-header">
        <a href="index.php?module=dashboard" class="sidebar-brand">
            <img src="assets/images/logo.png" alt="Logo" class="sidebar-logo">
            <span>SPK AHP<br><small style="font-size: 12px; font-weight: 400;">SD Negeri Waru 01</small></span>
        </a>
    </div>
    <ul class="sidebar-menu">
        <?php foreach ($menu_items as $menu_group): ?>
            <?php if (isset($menu_group['title'])): ?>
                <?php
                // Cek apakah ada item yang bisa ditampilkan di grup ini untuk role saat ini
                $has_visible_items = false;
                foreach ($menu_group['items'] as $item) {
                    if ($user_role == 'siswa' && !in_array($item['module'], $siswa_modules)) {
                        continue;
                    }
                    if (isset($item['role']) && $user_role != $item['role']) {
                        continue;
                    }
                    $has_visible_items = true;
                    break;
                }
                if (!$has_visible_items) continue; // Lewati seluruh grup jika tidak ada item yang bisa ditampilkan
                ?>
                <li class="menu-header"><?php echo $menu_group['title']; ?></li>
            <?php endif; ?>

            <?php $items = isset($menu_group['items']) ? $menu_group['items'] : $menu_group; ?>
            <?php foreach ($items as $item): ?>
                <?php
                // Logika untuk menampilkan menu berdasarkan role
                // 1. Jika role adalah 'admin', tampilkan semua.
                // 2. Jika role adalah 'siswa', hanya tampilkan modul yang ada di $siswa_modules.
                if ($user_role == 'siswa' && !in_array($item['module'], $siswa_modules)) {
                    continue; // Lewati item ini untuk siswa
                }
                // Tambahan: Jika role adalah 'kepala_sekolah', hanya tampilkan modul yang diizinkan
                if ($user_role == 'kepala_sekolah' && !in_array($item['module'], $kepala_sekolah_modules)) {
                    continue; // Lewati item ini untuk kepala sekolah
                }
                // 3. Jika item menu memiliki role spesifik (misal: admin), cek kecocokan.
                if (isset($item['role']) && $user_role != $item['role']) {
                    continue; // Lewati item ini jika role tidak cocok
                }
                $is_active = ($current_module == $item['module']) ? 'active' : '';
                ?>
                <li class="menu-item <?php echo $is_active; ?>">
                    <a href="index.php?module=<?php echo $item['module']; ?>" class="menu-link">
                        <i class="<?php echo $item['icon']; ?>"></i>
                        <span><?php echo $item['label']; ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </ul>
</div>
