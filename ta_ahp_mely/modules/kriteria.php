<?php
/**
 * File: kriteria.php
 * Deskripsi: Modul untuk mengelola data kriteria (CRUD).
 * Author: Melly Gusti Mawarni
 */

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';

// Proses Simpan (Tambah/Edit)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $kode_kriteria = escape($_POST['kode_kriteria']);
    $nama_kriteria = escape($_POST['nama_kriteria']);
    
    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Proses Update
        $id = escape($_POST['id']);
        $query = "UPDATE kriteria SET kode_kriteria = ?, nama_kriteria = ? WHERE id_kriteria = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssi", $kode_kriteria, $nama_kriteria, $id);
        if ($stmt->execute()) {
            $message = showAlert('Data kriteria berhasil diupdate!', 'success');
        } else {
            $message = showAlert('Gagal mengupdate data. Kode kriteria mungkin sudah ada.', 'danger');
        }
        $stmt->close();
    } else {
        // Proses Insert
        $query = "INSERT INTO kriteria (kode_kriteria, nama_kriteria) VALUES (?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $kode_kriteria, $nama_kriteria);
        if ($stmt->execute()) {
            $message = showAlert('Data kriteria berhasil ditambahkan!', 'success');
        } else {
            $message = showAlert('Gagal menambah data. Kode kriteria mungkin sudah ada.', 'danger');
        }
        $stmt->close();
    }
    $action = 'list'; // Kembali ke halaman daftar setelah simpan
}

// Proses Hapus
if ($action == 'delete' && isset($_GET['id'])) {
    $id = escape($_GET['id']);
    $query = "DELETE FROM kriteria WHERE id_kriteria = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = showAlert('Data kriteria berhasil dihapus!', 'success');
    } else {
        $message = showAlert('Gagal menghapus data. Kriteria ini mungkin masih digunakan.', 'danger');
    }
    $stmt->close();
    $action = 'list';
}

echo $message;

if ($action == 'add' || $action == 'edit') {
    $data = ['id_kriteria' => '', 'kode_kriteria' => '', 'nama_kriteria' => '', 'bobot' => '0'];
    
    if ($action == 'edit' && isset($_GET['id'])) {
        $id = escape($_GET['id']);
        $query = "SELECT * FROM kriteria WHERE id_kriteria = ?";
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
                <i class="fas fa-<?php echo $action == 'add' ? 'plus' : 'edit'; ?>"></i>
                <?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Data Kriteria
            </div>
            <a href="index.php?module=kriteria" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php?module=kriteria">
                <input type="hidden" name="id" value="<?php echo $data['id_kriteria']; ?>">
                
                <div class="form-group">
                    <label class="form-label">Kode Kriteria <span class="text-danger">*</span></label>
                    <input type="text" name="kode_kriteria" class="form-control" 
                           value="<?php echo htmlspecialchars($data['kode_kriteria']); ?>" 
                           placeholder="Contoh: C1, C2, dst." required>
                    <small class="text-muted">Kode unik untuk setiap kriteria.</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nama Kriteria <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kriteria" class="form-control" 
                           value="<?php echo htmlspecialchars($data['nama_kriteria']); ?>" 
                           placeholder="Contoh: Nilai Akademik" required>
                    <small class="text-muted">Nama deskriptif dari kriteria.</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Bobot Prioritas</label>
                    <input type="text" name="bobot" class="form-control" 
                           value="<?php echo number_format($data['bobot'], 4); ?>" 
                           readonly>
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i> Bobot akan terisi otomatis setelah melakukan proses di menu <strong>Data Perhitungan</strong>.
                    </small>
                </div>
                
                <button type="submit" name="simpan" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>
    
    <?php
} else {
    // Tampilan Daftar Kriteria
    ?>
    
    <div class="table-card">
        <div class="table-card-header">
            <div class="table-card-title">
                <i class="fas fa-cubes"></i> Data Kriteria
            </div>
            <a href="index.php?module=kriteria&action=add" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah Data
            </a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th width="15%">Kode</th>
                        <th>Nama Kriteria</th>
                        <th width="15%">Bobot Prioritas</th>
                        <th width="20%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT * FROM kriteria ORDER BY kode_kriteria";
                    $result = $conn->query($query);
                    
                    if ($result->num_rows > 0) {
                        $no = 1;
                        while ($row = $result->fetch_assoc()) {
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><strong><?php echo htmlspecialchars($row['kode_kriteria']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['nama_kriteria']); ?></td>
                                <td>
                                    <?php if ($row['bobot'] > 0): ?>
                                        <span class="badge badge-success"><?php echo number_format($row['bobot'], 4); ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Belum dihitung</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="index.php?module=kriteria&action=edit&id=<?php echo $row['id_kriteria']; ?>" 
                                       class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="index.php?module=kriteria&action=delete&id=<?php echo $row['id_kriteria']; ?>" 
                                       class="btn btn-danger btn-sm confirm-action"
                                       data-confirm-message="Yakin ingin menghapus kriteria '<?php echo htmlspecialchars($row['nama_kriteria']); ?>'? Semua data sub-kriteria dan penilaian terkait akan terhapus.">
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
                                <strong>Belum ada data kriteria.</strong>
                                <p style="margin-top: 10px;">Silakan tambahkan data kriteria terlebih dahulu.</p>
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
