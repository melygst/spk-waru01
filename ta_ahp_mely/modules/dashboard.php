<?php
/*
 * File: dashboard.php
 * Deskripsi: Halaman utama setelah login, menampilkan ringkasan dan navigasi.
 */

// Ambil data statistik dari database
$total_siswa = $conn->query("SELECT COUNT(*) FROM siswa")->fetch_row()[0];
$total_kriteria = $conn->query("SELECT COUNT(*) FROM kriteria")->fetch_row()[0];
$total_penilaian = $conn->query("SELECT COUNT(DISTINCT id_siswa, periode) FROM penilaian")->fetch_row()[0];
$total_pengguna = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
?>

<!-- Kartu Selamat Datang -->
<div class="welcome-card">
    <div class="welcome-text">
        <h3>Selamat Datang, <?php echo htmlspecialchars(explode(' ', $_SESSION['nama_lengkap'])[0]); ?>!</h3>
        <p>
            Anda login sebagai <strong><?php echo ucfirst(htmlspecialchars($_SESSION['role'])); ?></strong>.
            Selamat datang di Sistem Pendukung Keputusan Penilaian Siswa Berprestasi
            <strong>SD Negeri Waru 01</strong>.
        </p>
    </div>
</div>

<!-- Slideshow -->
<div class="slideshow-container">
    <div class="mySlides fade">
        <img src="assets/images/sekolah.jpeg" style="width:100%; border-radius: 15px;">
        <div class="text">SD Negeri Waru 01</div>
    </div>
    <div class="mySlides fade">
        <img src="assets/images/sekolah01.jpeg" style="width:100%; border-radius: 15px;">
        <div class="text">SD Negeri Waru 01</div>
    </div>
    <div class="mySlides fade">
        <img src="assets/images/sekolah02.jpeg" style="width:100%; border-radius: 15px;">
        <div class="text">SD Negeri Waru 01</div>
    </div>
</div>
<br>
<div style="text-align:center">
    <span class="dot"></span>
    <span class="dot"></span>
    <span class="dot"></span>
</div>

<?php if ($_SESSION['role'] != 'siswa'): // Hanya tampilkan statistik untuk admin dan guru ?>

<!-- Kartu Statistik -->
<div class="row">
    <!-- Total Siswa -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card card-blue">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-title">Total Siswa</div>
                    <div class="stat-value"><?php echo $total_siswa; ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Kriteria -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card card-green">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-cubes"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-title">Total Kriteria</div>
                    <div class="stat-value"><?php echo $total_kriteria; ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Penilaian -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card card-orange">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-edit"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-title">Penilaian Dilakukan</div>
                    <div class="stat-value"><?php echo $total_penilaian; ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Pengguna -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card card-purple">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-title">Total Pengguna</div>
                    <div class="stat-value"><?php echo $total_pengguna; ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
    /* Slideshow */
    .slideshow-container {
        max-width: 100%;
        position: relative;
        margin: auto;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        border-radius: 15px;
        overflow: hidden; /* Agar gambar tidak keluar dari border-radius */
    }

    .mySlides {
        display: none;
    }

    .mySlides img {
        vertical-align: middle;
        height: 350px; /* Menetapkan tinggi yang seragam */
        object-fit: cover; /* Membuat gambar menutupi area tanpa distorsi */
    }

    .fade {
        animation-name: fade;
        animation-duration: 1.5s;
    }

    @keyframes fade {
        from {opacity: .4}
        to {opacity: 1}
    }

    .text {
        color: #fff;
        font-size: 18px;
        padding: 12px 20px;
        position: absolute;
        bottom: 15px;
        width: 100%;
        text-align: center;
        background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
        font-weight: 500;
    }

    .dot {
        height: 15px;
        width: 15px;
        margin: 0 5px;
        background-color: #bbb;
        border-radius: 50%;
        display: inline-block;
        transition: background-color 0.6s ease;
    }

    .active {
        background-color: #717171;
    }

    /* Kartu Statistik */
    .stat-card {
        background: #fff;
        border-radius: 15px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 20px;
        box-shadow: 0 5px 10px rgba(0,0,0,0.08);
        border-left: 6px solid #4e73df;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.12);
    }

    .stat-icon i {
        font-size: 40px;
        opacity: 0.7;
    }

    .card-blue { border-color: #4e73df; }
    .card-blue .stat-icon i { color: #4e73df; }

    .card-green { border-color: #1cc88a; }
    .card-green .stat-icon i { color: #1cc88a; }

    .card-orange { border-color: #f6c23e; }
    .card-orange .stat-icon i { color: #f6c23e; }

    .card-purple { border-color: #6f42c1; }
    .card-purple .stat-icon i { color: #6f42c1; }

    .stat-info {
        flex-grow: 1;
    }

    .stat-title {
        font-size: 16px;
        font-weight: 600;
        color: #6c757d;
    }

    .stat-value {
        font-size: 28px;
        font-weight: bold;
        color: #343a40;
        margin-top: 4px;
    }
</style>

<script>
    let slideIndex = 0;
    showSlides();

    function showSlides() {
        let i;
        let slides = document.getElementsByClassName("mySlides");
        let dots = document.getElementsByClassName("dot");
        for (i = 0; i < slides.length; i++) {
            slides[i].style.display = "none";
        }
        slideIndex++;
        if (slideIndex > slides.length) {slideIndex = 1}
        for (i = 0; i < dots.length; i++) {
            dots[i].className = dots[i].className.replace(" active", "");
        }
        slides[slideIndex-1].style.display = "block";
        dots[slideIndex-1].className += " active";
        setTimeout(showSlides, 4000); // Ganti gambar setiap 4 detik
    }
</script>
