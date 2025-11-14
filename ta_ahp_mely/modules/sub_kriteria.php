<?php
/**
 * File: sub_kriteria.php
 * Deskripsi: Modul untuk mengelola data sub-kriteria (CRUD).
 * Author: Melly Gusti Mawarni
 */

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';

// Proses Simpan (Tambah/Edit)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $id_kriteria = escape($_POST['id_kriteria']);
    $nama_sub_kriteria = escape($_POST['nama_sub_kriteria']);
    $nilai = escape($_POST['nilai']);
    
    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Proses Update
        $id = escape($_POST['id']);
        $query = "UPDATE sub_kriteria SET id_kriteria = ?, nama_sub_kriteria = ?, nilai = ? WHERE id_sub_kriteria = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("isdi", $id_kriteria, $nama_sub_kriteria, $nilai, $id);
        if ($stmt->execute()) {
            $message = showAlert('Data sub-kriteria berhasil diupdate!', 'success');
        } else {
            $message = showAlert('Gagal mengupdate data.', 'danger');
        }
        $stmt->close();
    } else {
        // Proses Insert
        $query = "INSERT INTO sub_kriteria (id_kriteria, nama_sub_kriteria, nilai) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("isd", $id_kriteria, $nama_sub_kriteria, $nilai);
        if ($stmt->execute()) {
            $message = showAlert('Data sub-kriteria berhasil ditambahkan!', 'success');
        } else {
            $message = showAlert('Gagal menambah data.', 'danger');
        }
        $stmt->close();
    }
    $action = 'list'; // Kembali ke halaman daftar setelah simpan
}

// Proses Hapus
if ($action == 'delete' && isset($_GET['id'])) {
    $id = escape($_GET['id']);
    $query = "DELETE FROM sub_kriteria WHERE id_sub_kriteria = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = showAlert('Data sub-kriteria berhasil dihapus!', 'success');
    } else {
        $message = showAlert('Gagal menghapus data.', 'danger');
    }
    $stmt->close();
    $action = 'list';
}

echo $message;

if ($action == 'add' || $action == 'edit') {
    $data = ['id_sub_kriteria' => '', 'id_kriteria' => '', 'nama_sub_kriteria' => '', 'nilai' => ''];
    
    if ($action == 'edit' && isset($_GET['id'])) {
        $id = escape($_GET['id']);
        $query = "SELECT * FROM sub_kriteria WHERE id_sub_kriteria = ?";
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
                <?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Data Sub-Kriteria
            </div>
            <a href="index.php?module=sub_kriteria" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php?module=sub_kriteria">
                <input type="hidden" name="id" value="<?php echo $data['id_sub_kriteria']; ?>">
                
                <div class="form-group">
                    <label class="form-label">Kriteria Induk <span class="text-danger">*</span></label>
                    <select name="id_kriteria" class="form-control" required>
                        <option value="">-- Pilih Kriteria --</option>
                        <?php
                        $query_kriteria = "SELECT * FROM kriteria ORDER BY kode_kriteria";
                        $result_kriteria = $conn->query($query_kriteria);
                        while ($row_k = $result_kriteria->fetch_assoc()) {
                            $selected = ($data['id_kriteria'] == $row_k['id_kriteria']) ? 'selected' : '';
                            echo "<option value='{$row_k['id_kriteria']}' $selected>{$row_k['kode_kriteria']} - {$row_k['nama_kriteria']}</option>";
                        }
                        ?>
                    </select>
                    <small class="text-muted">Pilih kriteria utama yang menaungi sub-kriteria ini.</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nama Sub-Kriteria <span class="text-danger">*</span></label>
                    <input type="text" name="nama_sub_kriteria" class="form-control" 
                           value="<?php echo htmlspecialchars($data['nama_sub_kriteria']); ?>" 
                           placeholder="Contoh: Sangat Baik, Cukup, Kurang" required>
                    <small class="text-muted">Nama atau deskripsi dari tingkatan sub-kriteria.</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nilai <span class="text-danger">*</span></label>
                    <input type="number" step="any" name="nilai" class="form-control" 
                           value="<?php echo htmlspecialchars($data['nilai']); ?>" 
                           placeholder="Contoh: 100, 75, 50" required>
                    <small class="text-muted">Nilai numerik yang merepresentasikan sub-kriteria (biasanya 0-100).</small>
                </div>
                
                <button type="submit" name="simpan" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>
    
    <?php
} else {
    // Tampilan Daftar Sub-Kriteria
    ?>
    
    <div class="table-card">
        <div class="table-card-header">
            <div class="table-card-title">
                <i class="fas fa-sitemap"></i> Data Sub-Kriteria
            </div>
            <a href="index.php?module=sub_kriteria&action=add" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah Data
            </a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th width="20%">Kriteria Induk</th>
                        <th>Nama Sub-Kriteria</th>
                        <th width="15%">Nilai</th>
                        <th width="20%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT sk.*, k.kode_kriteria, k.nama_kriteria 
                              FROM sub_kriteria sk
                              JOIN kriteria k ON sk.id_kriteria = k.id_kriteria
                              ORDER BY k.kode_kriteria, sk.nilai DESC";
                    $result = $conn->query($query);
                    
                    if ($result->num_rows > 0) {
                        $no = 1;
                        $current_kriteria = '';
                        while ($row = $result->fetch_assoc()) {
                            // Menambahkan baris header grup untuk setiap kriteria yang berbeda
                            if ($current_kriteria != $row['kode_kriteria']) {
                                $current_kriteria = $row['kode_kriteria'];
                                echo '<tr><td colspan="5" style="background-color: #f8f9fc; font-weight: bold; color: #4e73df;">' . htmlspecialchars($row['kode_kriteria'] . ' - ' . $row['nama_kriteria']) . '</td></tr>';
                                $no = 1; // Reset nomor urut untuk setiap grup
                            }
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><span class="badge badge-info"><?php echo htmlspecialchars($row['kode_kriteria']); ?></span></td>
                                <td><?php echo htmlspecialchars($row['nama_sub_kriteria']); ?></td>
                                <td><span class="badge badge-success"><?php echo htmlspecialchars($row['nilai']); ?></span></td>
                                <td>
                                    <a href="index.php?module=sub_kriteria&action=edit&id=<?php echo $row['id_sub_kriteria']; ?>" 
                                       class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="index.php?module=sub_kriteria&action=delete&id=<?php echo $row['id_sub_kriteria']; ?>" 
                                       class="btn btn-danger btn-sm confirm-action"
                                       data-confirm-message="Yakin ingin menghapus sub-kriteria '<?php echo htmlspecialchars($row['nama_sub_kriteria']); ?>'?">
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
                                <strong>Belum ada data sub-kriteria.</strong>
                                <p style="margin-top: 10px;">Silakan tambahkan data sub-kriteria terlebih dahulu.</p>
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
