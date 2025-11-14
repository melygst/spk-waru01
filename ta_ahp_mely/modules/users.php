<?php
/**
 * File: users.php
 * Deskripsi: Modul untuk mengelola data pengguna (CRUD).
 * Author: Melly Gusti Mawarni
 */

// Keamanan: Pastikan hanya admin yang bisa mengakses modul ini
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo showAlert("Anda tidak memiliki izin untuk mengakses halaman ini.", "danger");
    return; // Hentikan eksekusi jika bukan admin
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';

// Proses Simpan (Tambah/Edit)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $username = escape($_POST['username']);
    $nama_lengkap = escape($_POST['nama_lengkap']);
    $role = escape($_POST['role']);

    if (!in_array($role, ['admin', 'guru', 'siswa', 'kepala_sekolah'])) {
        $message = showAlert('Role yang dipilih tidak valid.', 'danger');
        $action = 'list';
    } else {
    
    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Update
        $id = escape($_POST['id']);
        $query = "UPDATE users SET username = ?, nama_lengkap = ?, role = ? WHERE id_user = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssi", $username, $nama_lengkap, $role, $id);
        if ($stmt->execute()) {
            $message = showAlert('Data pengguna berhasil diupdate!', 'success');
        } else {
            $message = showAlert('Gagal mengupdate data. Username mungkin sudah ada.', 'danger');
        }
        $stmt->close();
    } else {
        // Insert
        $password_default = 'password123'; // Password default untuk user baru
        $password_hash = password_hash($password_default, PASSWORD_DEFAULT);
        $query = "INSERT INTO users (username, nama_lengkap, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssss", $username, $nama_lengkap, $password_hash, $role);
        if ($stmt->execute()) {
            $message = showAlert("Pengguna baru berhasil ditambahkan! Password default: <strong>$password_default</strong>", 'success');
        } else {
            $message = showAlert('Gagal menambah pengguna. Username mungkin sudah ada.', 'danger');
        }
        $stmt->close();
    }
    $action = 'list';
    }
}

// Proses Hapus
if ($action == 'delete' && isset($_GET['id'])) {
    $id = escape($_GET['id']);
    if ($id == $_SESSION['user_id']) {
        $message = showAlert('Anda tidak dapat menghapus akun Anda sendiri!', 'danger');
    } else {
        $query = "DELETE FROM users WHERE id_user = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = showAlert('Pengguna berhasil dihapus!', 'success');
        } else {
            $message = showAlert('Gagal menghapus pengguna.', 'danger');
        }
        $stmt->close();
    }
    $action = 'list';
}

// Proses Reset Password
if ($action == 'reset_password' && isset($_GET['id'])) {
    $id = escape($_GET['id']);
    $password_default = 'password123';
    $password_hash = password_hash($password_default, PASSWORD_DEFAULT);
    $query = "UPDATE users SET password = ? WHERE id_user = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $password_hash, $id);
    if ($stmt->execute()) {
        $message = showAlert("Password pengguna berhasil direset menjadi: <strong>$password_default</strong>", 'success');
    } else {
        $message = showAlert('Gagal mereset password.', 'danger');
    }
    $stmt->close();
    $action = 'list';
}

echo $message;

if ($action == 'add' || $action == 'edit') {
    $data = ['id_user' => '', 'username' => '', 'nama_lengkap' => '', 'role' => 'siswa'];
    
    if ($action == 'edit' && isset($_GET['id'])) {
        $id = escape($_GET['id']);
        $query = "SELECT * FROM users WHERE id_user = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
        }
        $stmt->close();
    }
    ?>
    
    <div class="table-card">
        <div class="table-card-header">
            <div class="table-card-title">
                <i class="fas fa-<?php echo $action == 'add' ? 'user-plus' : 'user-edit'; ?>"></i>
                <?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Pengguna
            </div>
            <a href="index.php?module=users" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php?module=users">
                <input type="hidden" name="id" value="<?php echo $data['id_user']; ?>">
                
                <div class="form-group">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($data['username']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lengkap" class="form-control" value="<?php echo htmlspecialchars($data['nama_lengkap']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role" class="form-control" required>
                        <option value="guru" <?php echo ($data['role'] == 'guru') ? 'selected' : ''; ?>>Guru</option>
                        <option value="siswa" <?php echo ($data['role'] == 'siswa') ? 'selected' : ''; ?>>Siswa/Orang Tua</option>
                        <option value="kepala_sekolah" <?php echo ($data['role'] == 'kepala_sekolah') ? 'selected' : ''; ?>>Kepala Sekolah</option>
                        <option value="admin" <?php echo ($data['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>

                <?php if ($action == 'add'): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Password default untuk pengguna baru adalah <strong>password123</strong>.
                </div>
                <?php endif; ?>
                
                <button type="submit" name="simpan" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>
    
    <?php
} else {
    // Filter
    $filter_role = isset($_GET['filter_role']) ? escape($_GET['filter_role']) : '';
    ?>
    
    <div class="table-card" style="margin-bottom: 20px;">
        <div class="card-body" style="background: #f8f9fc;">
            <form method="GET" action="index.php">
                <input type="hidden" name="module" value="users">
                <div style="display: grid; grid-template-columns: 1fr auto; gap: 15px; align-items: end;">
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Filter Berdasarkan Role</label>
                        <select name="filter_role" class="form-control" onchange="this.form.submit()">
                            <option value="">Semua Role</option>
                            <option value="admin" <?php echo ($filter_role == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="guru" <?php echo ($filter_role == 'guru') ? 'selected' : ''; ?>>Guru</option>
                            <option value="siswa" <?php echo ($filter_role == 'siswa') ? 'selected' : ''; ?>>Siswa/Orang Tua</option>
                            <option value="kepala_sekolah" <?php echo ($filter_role == 'kepala_sekolah') ? 'selected' : ''; ?>>Kepala Sekolah</option>
                        </select>
                    </div>
                    
                    <div>
                        <a href="index.php?module=users" class="btn btn-secondary btn-sm">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>



    
    
    <div class="table-card">
        <div class="table-card-header">
            <div class="table-card-title">
                <i class="fas fa-user-cog"></i> Data Pengguna
            </div>
            <a href="index.php?module=users&action=add" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah Pengguna
            </a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th width="10%">Role</th>
                        <th width="25%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT * FROM users";
                    if (!empty($filter_role)) {
                        $query .= " WHERE role = ?";
                    }
                    $query .= " ORDER BY role, nama_lengkap";
                    
                    $stmt = $conn->prepare($query);
                    if (!empty($filter_role)) {
                        $stmt->bind_param("s", $filter_role);
                    }
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $no = 1;
                        while ($row = $result->fetch_assoc()) {
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><strong><?php echo htmlspecialchars($row['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                                <td>
                                    <?php if ($row['role'] == 'admin'): ?>
                                        <span class="badge badge-success">Admin</span>
                                    <?php elseif ($row['role'] == 'guru'): ?>
                                        <span class="badge badge-info">Guru</span>
                                    <?php elseif ($row['role'] == 'kepala_sekolah'): ?>
                                        <span class="badge badge-primary">Kepala Sekolah</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Siswa</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="index.php?module=users&action=edit&id=<?php echo $row['id_user']; ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="index.php?module=users&action=reset_password&id=<?php echo $row['id_user']; ?>" 
                                       class="btn btn-info btn-sm confirm-action"
                                       data-confirm-message="Yakin ingin mereset password pengguna ini? Password akan menjadi 'password123'.">
                                        <i class="fas fa-key"></i> Reset Pass
                                    </a>
                                    <?php if ($row['id_user'] != $_SESSION['user_id']): // Tombol hapus tidak muncul untuk diri sendiri ?>
                                    <a href="index.php?module=users&action=delete&id=<?php echo $row['id_user']; ?>" 
                                       class="btn btn-danger btn-sm confirm-action"
                                       data-confirm-message="Yakin ingin menghapus pengguna '<?php echo htmlspecialchars($row['username']); ?>'?">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #999; padding: 40px;">
                                <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; display: block; opacity: 0.3;"></i>
                                <strong>Tidak ada data pengguna.</strong>
                                <p style="margin-top: 10px;"><?= !empty($filter_role) ? "Tidak ada pengguna dengan role yang dipilih." : "Silakan tambahkan pengguna baru."; ?></p>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php
}
?>
```
