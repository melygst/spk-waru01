<?php
/**
 * File: profile.php
 * Deskripsi: Modul untuk menampilkan dan mengedit profil pengguna.
 * Author: Melly Gusti Mawarni
 */

$message = '';

// Proses Ganti Password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ganti_password'])) {
    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password'];

    // Validasi
    if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
        $message = showAlert('Semua field harus diisi!', 'danger');
    } elseif ($password_baru != $konfirmasi_password) {
        $message = showAlert('Password baru dan konfirmasi password tidak cocok!', 'danger');
    } else {
        // Ambil data user dari database
        $user_id = $_SESSION['user_id'];
        $query = "SELECT password FROM users WHERE id_user = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verifikasi password lama
            if (password_verify($password_lama, $user['password'])) {
                // Hash password baru
                $password_baru_hash = password_hash($password_baru, PASSWORD_DEFAULT);

                // Update password di database
                $query_update = "UPDATE users SET password = ? WHERE id_user = ?";
                $stmt_update = $conn->prepare($query_update);
                $stmt_update->bind_param("si", $password_baru_hash, $user_id);

                if ($stmt_update->execute()) {
                    $message = showAlert('Password berhasil diganti!', 'success');
                } else {
                    $message = showAlert('Gagal mengganti password!', 'danger');
                }
                $stmt_update->close();
            } else {
                $message = showAlert('Password lama salah!', 'danger');
            }
        } else {
            $message = showAlert('User tidak ditemukan!', 'danger');
        }
        $stmt->close();
    }
}

echo $message;

?>

<div class="table-card">
    <div class="table-card-header">
        <div class="table-card-title">
            <i class="fas fa-user"></i> Profil Saya
        </div>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <h4>Informasi Pengguna</h4>
                <table style="width: 100%;">
                    <tr>
                        <td width="40%"><strong>Username</strong></td>
                        <td>: <?php echo htmlspecialchars($_SESSION['username']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Nama Lengkap</strong></td>
                        <td>: <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Role</strong></td>
                        <td>: <?php echo htmlspecialchars($_SESSION['role']); ?></td>
                    </tr>
                </table>
            </div>

            <div>
                <h4>Ganti Password</h4>
                <form method="POST" action="index.php?module=profile">
                    <div class="form-group">
                        <label class="form-label">Password Lama</label>
                        <input type="password" name="password_lama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password_baru" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="konfirmasi_password" class="form-control" required>
                    </div>
                    <button type="submit" name="ganti_password" class="btn btn-primary">
                        <i class="fas fa-key"></i> Ganti Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="table-card" style="margin-top: 20px;">
    <div class="table-card-header">
        <div class="table-card-title">
            <i class="fas fa-info-circle"></i> Informasi Keamanan
        </div>
    </div>
    <div class="card-body">
        <p>
            Demi keamanan akun Anda, disarankan untuk mengganti password secara berkala.
            Pastikan password baru Anda memenuhi kriteria berikut:
        </p>
        <ul>
            <li>Minimal 8 karakter</li>
            <li>Mengandung kombinasi huruf besar, huruf kecil, angka, dan simbol</li>
            <li>Tidak mudah ditebak dan berbeda dengan password yang Anda gunakan di situs lain</li>
        </ul>
        <p>
            Jika Anda mencurigai adanya aktivitas yang tidak sah pada akun Anda, segera hubungi administrator sistem.
        </p>
    </div>
</div>
