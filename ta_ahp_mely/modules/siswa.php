<?php
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';

// Proses Simpan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $nis = escape($_POST['nis']);
    $nama = escape($_POST['nama_siswa']);
    $kelas = escape($_POST['kelas']);
    
    if (isset($_POST['id']) && !empty($_POST['id'])) { // Proses Update
        $id = escape($_POST['id']);
        $query = "UPDATE siswa SET nis = ?, nama_siswa = ?, kelas = ? WHERE id_siswa = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssi", $nis, $nama, $kelas, $id);
        if ($stmt->execute()) {
            $message = showAlert('Data siswa berhasil diupdate!', 'success');
        } else {
            // Menampilkan error generik untuk keamanan
            $message = showAlert('Gagal mengupdate data. NIS mungkin sudah ada.', 'danger');
        }
        $stmt->close();
    } else { // Proses Insert
        $query = "INSERT INTO siswa (nis, nama_siswa, kelas) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sss", $nis, $nama, $kelas);
        if ($stmt->execute()) {
            $message = showAlert('Data siswa berhasil ditambahkan!', 'success');
        } else {
            $message = showAlert('Gagal menambah data. NIS mungkin sudah ada.', 'danger');
        }
        $stmt->close();
    }
    $action = 'list'; // Kembali ke halaman daftar setelah simpan
}

// Proses Hapus
if ($action == 'delete' && isset($_GET['id'])) {
    $id = escape($_GET['id']);
    $query = "DELETE FROM siswa WHERE id_siswa = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = showAlert('Data siswa berhasil dihapus!', 'success');
    } else {
        $message = showAlert('Gagal menghapus data.', 'danger');
    }
    $stmt->close();
    $action = 'list';
}

echo $message;

if ($action == 'add' || $action == 'edit') {
    $data = ['id_siswa' => '', 'nis' => '', 'nama_siswa' => '', 'kelas' => ''];
    
    if ($action == 'edit' && isset($_GET['id'])) {
        $id = escape($_GET['id']);
        $query = "SELECT * FROM siswa WHERE id_siswa = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
        }
    }
    ?>
    
    <div class="table-card">
        <div class="table-card-header">
            <div class="table-card-title">
                <i class="fas fa-<?php echo $action == 'add' ? 'user-plus' : 'user-edit'; ?>"></i>
                <?php echo $action == 'add' ? 'Tambah' : 'Ubah'; ?> Data Alternatif (Siswa)
            </div>
            <a href="index.php?module=siswa" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php?module=siswa">
                <input type="hidden" name="id" value="<?php echo $data['id_siswa']; ?>">
                
                <div class="form-group">
                    <label class="form-label">NIS</label>
                    <input type="text" name="nis" class="form-control"
                           value="<?php echo htmlspecialchars($data['nis']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nama Siswa</label>
                    <input type="text" name="nama_siswa" class="form-control"
                           value="<?php echo htmlspecialchars($data['nama_siswa']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Kelas</label>
                    <select name="kelas" class="form-control" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php
                        for ($i = 1; $i <= 6; $i++) {
                            $selected = ($data['kelas'] == $i) ? 'selected' : '';
                            echo "<option value='$i' $selected>$i</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <button type="submit" name="simpan" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>
    
    <?php
} else {
    // Filter
    $filter_kelas = isset($_GET['filter_kelas']) ? escape($_GET['filter_kelas']) : '';
    ?>
    
    <div class="table-card" style="margin-bottom: 20px;">
        <div class="card-body" style="background: #f8f9fc;">
            <form method="GET" action="index.php">
                <input type="hidden" name="module" value="siswa">
                <div style="display: grid; grid-template-columns: 1fr auto; gap: 15px; align-items: end;">
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Filter Berdasarkan Kelas</label>
                        <select name="filter_kelas" class="form-control">
                            <option value="">Semua Kelas</option>
                            <?php
                            for ($i = 1; $i <= 6; $i++) {
                                $selected = ($filter_kelas == $i) ? 'selected' : '';
                                echo "<option value='$i' $selected>Kelas $i</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="index.php?module=siswa" class="btn btn-secondary btn-sm">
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
                <i class="fas fa-users"></i> Data Alternatif (Siswa)
            </div>
            <a href="index.php?module=siswa&action=add" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah Data
            </a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th width="12%">NIS</th>
                        <th>Nama Siswa</th>
                        <th width="8%">Kelas</th>
                        <th width="20%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Build query dengan filter
                    $where_clause = '';
                    $stmt = null;
                    if (!empty($filter_kelas)) {
                        // Menggunakan prepared statement untuk filter
                        $query = "SELECT * FROM siswa WHERE kelas = ? ORDER BY kelas, nama_siswa";
                        $stmt = $conn->prepare($query);
                        $stmt->bind_param("s", $filter_kelas);
                        $stmt->execute();
                        $result = $stmt->get_result();
                    } else {
                        $query = "SELECT * FROM siswa ORDER BY kelas, nama_siswa";
                        $result = $conn->query($query);
                    }
                    
                    if ($result->num_rows > 0) {
                        $no = 1;
                        while ($row = $result->fetch_assoc()) {
                            ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><strong><?= htmlspecialchars($row['nis']); ?></strong></td>
                                <td><?= htmlspecialchars($row['nama_siswa']); ?></td>
                                <td><span class="badge badge-info"><?= htmlspecialchars($row['kelas']); ?></span></td>
                                <td>
                                    <a href="index.php?module=siswa&action=edit&id=<?= $row['id_siswa']; ?>"
                                       class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Ubah
                                    </a>
                                    <a href="index.php?module=siswa&action=delete&id=<?= $row['id_siswa']; ?>"
                                       class="btn btn-danger btn-sm confirm-action"
                                       data-confirm-message="Yakin ingin menghapus data siswa '<?= htmlspecialchars($row['nama_siswa']); ?>'?">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #999; padding: 40px;">
                                <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; display: block; opacity: 0.3;"></i>
                                <strong>
                                    <?= !empty($filter_kelas) ? "Tidak ada data siswa untuk kelas yang difilter." : "Belum ada data siswa."; ?>
                                </strong>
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