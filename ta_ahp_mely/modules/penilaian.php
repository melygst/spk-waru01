<?php
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';

// Proses Simpan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $id_siswa = escape($_POST['id_siswa']);
    $periode = escape($_POST['periode']);
    $created_by = $_SESSION['user_id'];
    
    // Hapus penilaian lama untuk siswa dan periode yang sama
    $stmt_delete = $conn->prepare("DELETE FROM penilaian WHERE id_siswa = ? AND periode = ?");
    $stmt_delete->bind_param("is", $id_siswa, $periode);
    $stmt_delete->execute();
    $stmt_delete->close();
    
    // Simpan penilaian baru
    $query_kriteria = "SELECT id_kriteria FROM kriteria ORDER BY kode_kriteria";
    $result_kriteria = $conn->query($query_kriteria);
    
    $success = true;
    $query_insert = "INSERT INTO penilaian (id_siswa, id_kriteria, nilai, periode, created_by) VALUES (?, ?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($query_insert);

    while ($row_k = $result_kriteria->fetch_assoc()) {
        $idKriteria = $row_k['id_kriteria'];
        $nilai = escape($_POST['nilai_' . $idKriteria]);
        
        if (!$stmt_insert->bind_param("iidsi", $id_siswa, $idKriteria, $nilai, $periode, $created_by) || !$stmt_insert->execute()) {
            $success = false;
            break;
        }
    }
    $stmt_insert->close();
    
    if ($success) {
        $message = showAlert('Penilaian berhasil disimpan!', 'success');
        $action = 'list';
    } else {
        $message = showAlert('Gagal menyimpan penilaian!', 'danger');
    }
}

// Hapus semua penilaian untuk satu siswa pada periode tertentu
if ($action == 'delete_all' && isset($_GET['id_siswa']) && isset($_GET['periode'])) {
    $id_siswa = escape($_GET['id_siswa']);
    $periode = escape($_GET['periode']);
    $query = "DELETE FROM penilaian WHERE id_siswa = ? AND periode = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $id_siswa, $periode);
    if ($stmt->execute()) {
        $message = showAlert('Semua data penilaian untuk siswa pada periode ini berhasil dihapus!', 'success');
    }
    $stmt->close();
    $action = 'list';
}

echo $message;

if ($action == 'add' || $action == 'edit') {
    // Ambil data penilaian jika edit
    $filter_kelas_form = isset($_GET['filter_kelas']) ? escape($_GET['filter_kelas']) : '';
    $edit_data = [];
    if ($action == 'edit' && isset($_GET['id_siswa']) && isset($_GET['periode'])) {
        $idSiswaEdit = escape($_GET['id_siswa']);
        $periodeEdit = rawurldecode(escape($_GET['periode']));

        $query_edit = "SELECT id_kriteria, nilai FROM penilaian WHERE id_siswa = ? AND periode = ?";
        $stmt_edit = $conn->prepare($query_edit);
        $stmt_edit->bind_param("is", $idSiswaEdit, $periodeEdit);
        $stmt_edit->execute();
        $result_edit = $stmt_edit->get_result();
        while ($row_edit = $result_edit -> fetch_assoc()) {
            $edit_data[$row_edit['id_kriteria']] = $row_edit['nilai'];
        }
    }
    ?>
    
    <div class="table-card">
        <div class="table-card-header">
            <div class="table-card-title">
                <i class="fas fa-<?php echo $action == 'add' ? 'plus' : 'edit'; ?>"></i>
                <?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Penilaian Siswa
            </div>
            <a href="index.php?module=penilaian" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <!-- Form Filter Kelas -->
            <?php if ($action == 'add'): ?>
            <div style="background: #f8f9fc; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <form method="GET" action="index.php">
                    <input type="hidden" name="module" value="penilaian">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label"><i class="fas fa-filter"></i> Filter Siswa Berdasarkan Kelas</label>
                        <select name="filter_kelas" class="form-control" onchange="this.form.submit()">
                            <option value="">Tampilkan Semua Kelas</option>
                            <?php
                            for ($i = 1; $i <= 6; $i++) {
                                $selected = ($filter_kelas_form == $i) ? 'selected' : '';
                                echo "<option value='$i' $selected>Kelas $i</option>";
                            }
                            ?>
                        </select>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <form method="POST" action="index.php?module=penilaian">
                <div class="form-group">
                    <label class="form-label">Siswa <span style="color: red;">*</span></label>
                    <select name="id_siswa" class="form-control" required 
                            <?php echo $action == 'edit' ? 'disabled' : ''; ?>>
                        <option value="">-- Pilih Siswa --</option>
                        <?php
                        $query_siswa = "SELECT * FROM siswa";
                        $params_siswa = [];
                        if (!empty($filter_kelas_form)) {
                            $query_siswa .= " WHERE kelas = ?";
                            $params_siswa[] = $filter_kelas_form;
                        }
                        $query_siswa .= " ORDER BY kelas, nama_siswa";
                        
                        $stmt_siswa = $conn->prepare($query_siswa);
                        if (!empty($params_siswa)) {
                            $stmt_siswa->bind_param("s", ...$params_siswa);
                        }
                        $stmt_siswa->execute();
                        $result_siswa = $stmt_siswa->get_result();

                        while ($row_siswa = $result_siswa->fetch_assoc()) {
                            $selected = ($action == 'edit' && $row_siswa['id_siswa'] == $idSiswaEdit) ? 'selected' : '';
                            echo "<option value='{$row_siswa['id_siswa']}' $selected>
                                    {$row_siswa['nis']} - {$row_siswa['nama_siswa']} (Kelas {$row_siswa['kelas']})
                                  </option>";
                        }
                        ?>
                    </select>
                    <?php if ($action == 'edit'): ?>
                        <input type="hidden" name="id_siswa" value="<?php echo $idSiswaEdit; ?>">
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Periode <span style="color: red;">*</span></label>
                    <select name="periode" class="form-control" required 
                            <?php echo $action == 'edit' ? 'disabled' : ''; ?>>
                        <option value="">-- Pilih Periode --</option>
                        <?php
                        $tahun_sekarang = date('Y');
                        $tahun_depan = $tahun_sekarang + 1;
                        
                        for ($i = 0; $i < 3; $i++) {
                            $tahun1 = $tahun_sekarang - $i;
                            $tahun2 = $tahun1 + 1;
                            
                            foreach (['Ganjil', 'Genap'] as $semester) {
                                $periode_val = "$tahun1/$tahun2 - $semester";
                                $selected = ($action == 'edit' && $periode_val == $periodeEdit) ? 'selected' : '';
                                echo "<option value='$periode_val' $selected>$periode_val</option>";
                            }
                        }
                        ?>
                    </select>
                    <?php if ($action == 'edit'): ?>
                        <input type="hidden" name="periode" value="<?php echo $periode_edit; ?>">
                    <?php endif; ?> 
                </div>
                
                <div style="margin: 30px 0; border-top: 2px solid #e3e6f0; padding-top: 20px;">
                    <h3 style="color: #333; margin-bottom: 20px;">
                        <i class="fas fa-clipboard-list"></i> Nilai Kriteria
                    </h3>
                    
                    <?php
                    $query_kriteria = "SELECT * FROM kriteria ORDER BY kode_kriteria";
                    $result_kriteria = $conn->query($query_kriteria);
                    
                    while ($row_kriteria = $result_kriteria->fetch_assoc()) {
                        $nilaiDefault = isset($edit_data[$row_kriteria['id_kriteria']])
                                        ? htmlspecialchars($edit_data[$row_kriteria['id_kriteria']])
                                        : '';
                        ?>
                        <div class="form-group" style="background: #f8f9fc; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                            <label class="form-label">
                                <strong><?php echo $row_kriteria['kode_kriteria']; ?> - <?php echo $row_kriteria['nama_kriteria']; ?></strong>
                                    <span style="color: red;">*</span>
                            </label>
                            <input type="number" 
                                   name="nilai_<?php echo $row_kriteria['id_kriteria']; ?>" 
                                   class="form-control"
                                   value="<?php echo $nilaiDefault; ?>"
                                   min="0" 
                                   max="100" 
                                   step="0.01"
                                   placeholder="Masukkan nilai 0-100" 
                                   required>
                            <small style="color: #666;">
                                <i class="fas fa-info-circle"></i> 
                                <?php echo $row_kriteria['nama_kriteria']; ?> (Bobot: <?php echo number_format($row_kriteria['bobot'] * 100, 2); ?>%)
                            </small>
                        </div>
                        <?php
                    }
                    ?>
                </div>
                
                <button type="submit" name="simpan" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Penilaian
                </button>
                <a href="index.php?module=penilaian" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Batal
                </a>
            </form>
        </div>
    </div>
    
    <?php
} else {
    // Filter
    $filter_periode = isset($_GET['filter_periode']) ? escape($_GET['filter_periode']) : '';
    $filter_kelas = isset($_GET['filter_kelas']) ? escape($_GET['filter_kelas']) : '';
    ?>
    
    <div class="table-card" style="margin-bottom: 20px;">
        <div class="card-body" style="background: #f8f9fc;">
            <form method="GET" action="index.php">
                <input type="hidden" name="module" value="penilaian">
                <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 15px; align-items: end;">
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Filter Periode</label>
                        <select name="filter_periode" class="form-control" onchange="this.form.submit()">
                            <option value="">Semua Periode</option>
                            <?php
                            $query_periode = "SELECT DISTINCT periode FROM penilaian ORDER BY periode DESC";
                            $result_periode = $conn->query($query_periode);
                            while ($row_p = $result_periode->fetch_assoc()) {
                                $selected = ($filter_periode == $row_p['periode']) ? 'selected' : '';
                                echo "<option value='{$row_p['periode']}' $selected>{$row_p['periode']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Filter Kelas</label>
                        <select name="filter_kelas" class="form-control" onchange="this.form.submit()">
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
                        <button type="submit" class="btn btn-info btn-sm">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="index.php?module=penilaian" class="btn btn-secondary btn-sm">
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
                <i class="fas fa-edit"></i> Data Penilaian
            </div>
            <a href="index.php?module=penilaian&action=add" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah Penilaian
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
                        <th width="15%">Periode</th>
                        <th>Nilai Kriteria</th>
                        <th width="20%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Build query dengan filter
                    $params = [];
                    $types = '';
                    $where_clause = "1=1";

                    if (!empty($filter_periode)) {
                        $where_clause .= " AND p.periode = ?";
                        $params[] = $filter_periode;
                        $types .= 's';
                    }

                    if (!empty($filter_kelas)) {
                        $where_clause .= " AND s.kelas = ?";
                        $params[] = $filter_kelas;
                        $types .= 's';
                    }
                    
                    $query = "SELECT s.id_siswa, s.nis, s.nama_siswa, s.kelas, p.periode,
                              GROUP_CONCAT(CONCAT(k.kode_kriteria, ':', p.nilai) ORDER BY k.kode_kriteria SEPARATOR ' | ') as nilai_detail
                              FROM penilaian p
                              INNER JOIN siswa s ON p.id_siswa = s.id_siswa
                              INNER JOIN kriteria k ON p.id_kriteria = k.id_kriteria
                              WHERE {$where_clause}
                              GROUP BY s.id_siswa, s.nis, s.nama_siswa, s.kelas, p.periode
                              ORDER BY p.periode DESC, s.kelas, s.nama_siswa";
                    
                    $stmt = $conn->prepare($query);
                    if (!empty($params)) $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $no = 1;
                        while ($row = $result->fetch_assoc()) {
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><strong><?php echo $row['nis']; ?></strong></td>
                                <td><?php echo $row['nama_siswa']; ?></td>
                                <td><span class="badge badge-info"><?php echo $row['kelas']; ?></span></td>
                                <td><span class="badge badge-warning"><?php echo $row['periode']; ?></span></td>
                                <td style="font-size: 12px;">
                                    <?php
                                    $nilai_arr = explode(" | ", $row['nilai_detail']);
                                    foreach ($nilai_arr as $nilai_item) {
                                        list($kode, $nilai) = explode(':', $nilai_item);
                                        echo "<span class='badge badge-success' style='margin: 2px;'>$kode: $nilai</span> ";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <a href="index.php?module=penilaian&action=edit&id_siswa=<?php echo $row['id_siswa']; ?>&periode=<?php echo rawurlencode($row['periode']); ?>" 
                                       class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="index.php?module=penilaian&action=delete_all&id_siswa=<?php echo $row['id_siswa']; ?>&periode=<?php echo rawurlencode($row['periode']); ?>" 
                                       class="btn btn-danger btn-sm confirm-action"
                                       data-confirm-message="Yakin ingin menghapus semua penilaian siswa untuk periode ini?">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #999;">
                                <i class="fas fa-inbox"></i> Belum ada data penilaian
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