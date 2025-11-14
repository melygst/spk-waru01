<?php
// Filter periode
$filter_periode = isset($_GET['periode']) ? escape($_GET['periode']) : '';
$filter_kelas = isset($_GET['kelas']) ? escape($_GET['kelas']) : '';

// Ambil list periode yang tersedia
$query_periode_list = "SELECT DISTINCT periode FROM hasil_ahp ORDER BY periode DESC";
$result_periode_list = $conn->query($query_periode_list);
?>

<div class="table-card no-print" style="margin-bottom: 20px;">
    <div class="card-body" style="background: #f8f9fc;">
        <form method="GET" action="index.php">
            <input type="hidden" name="module" value="hasil">
            <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 15px; align-items: end;">
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Pilih Periode</label>
                    <select name="periode" class="form-control" onchange="this.form.submit()">
                        <option value="">-- Semua Periode --</option>
                        <?php
                        while ($row_p = $result_periode_list->fetch_assoc()) {
                            $selected = ($filter_periode == $row_p['periode']) ? 'selected' : '';
                            echo "<option value='{$row_p['periode']}' $selected>{$row_p['periode']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Pilih Kelas</label>
                    <select name="kelas" class="form-control" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas --</option>
                        <?php
                        for ($i = 1; $i <= 6; $i++) {
                            $selected = ($filter_kelas == $i) ? 'selected' : '';
                            echo "<option value='$i' $selected>Kelas $i</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div>
                    <a href="index.php?module=hasil" class="btn btn-secondary btn-sm">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                    <?php if (!empty($filter_periode)): ?>
                    <button type="button" onclick="printReport('printArea')" class="btn btn-info btn-sm">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <button type="button" onclick="exportExcel('tableHasil', 'Hasil_Ranking_<?php echo str_replace('/', '-', $filter_periode); ?>.xls')" class="btn btn-success btn-sm">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<?php
// Query hasil dengan atau tanpa filter
$params = [];
$types = '';
$where_clause = "1=1";

if (!empty($filter_periode)) {
    $where_clause .= " AND h.periode = ?";
    $params[] = $filter_periode;
    $types .= 's';
}

if (!empty($filter_kelas)) {
    $where_clause .= " AND s.kelas = ?";
    $params[] = $filter_kelas;
    $types .= 's';
}

$query = "SELECT 
            h.id_hasil,
            h.periode,
            h.ranking,
            h.total_skor,
            s.nis,
            s.nama_siswa,
            s.kelas
          FROM hasil_ahp h
          INNER JOIN siswa s ON h.id_siswa = s.id_siswa
          WHERE {$where_clause}
          ORDER BY h.periode DESC, h.ranking ASC";
$stmt = $conn->prepare($query);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="table-card" id="printArea">
    <div class="table-card-header">
        <div class="table-card-title">
            <i class="fas fa-chart-bar"></i> Hasil Ranking Siswa Berprestasi
            <?php if (!empty($filter_periode)): ?>
                <span class="badge badge-info" style="margin-left: 10px;"><?php echo $filter_periode; ?></span>
            <?php endif; ?>
            <?php if (!empty($filter_kelas)): ?>
                <span class="badge badge-primary" style="margin-left: 5px;">Kelas <?php echo $filter_kelas; ?></span>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if ($result->num_rows > 0): ?>
        
        <!-- Top 3 Siswa -->
        <?php
        $top3 = [];
        $result->data_seek(0); // Reset pointer
        $count = 0;
        while (($row = $result->fetch_assoc()) && $count < 3) {
            if (empty($filter_periode) || $row['periode'] == $filter_periode) {
                $top3[] = $row;
                $count++;
            }
        }
        
        if (count($top3) > 0):
        ?>
        <div class="no-print" style="padding: 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <h3 style="color: white; text-align: center; margin-bottom: 30px;">
                <i class="fas fa-trophy"></i> TOP 3 SISWA BERPRESTASI
            </h3>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <?php
                $medals = ['gold', 'silver', 'bronze'];
                $colors = ['#FFD700', '#C0C0C0', '#CD7F32'];
                
                foreach ($top3 as $index => $siswa):
                ?>
                <div style="background: white; border-radius: 15px; padding: 25px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                    <div style="width: 80px; height: 80px; margin: 0 auto 15px; background: <?php echo $colors[$index]; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 36px; color: white; font-weight: bold;">
                        <?php echo $siswa['ranking']; ?>
                    </div>
                    <h4 style="color: #333; margin-bottom: 5px;"><?php echo $siswa['nama_siswa']; ?></h4>
                    <p style="color: #666; margin: 5px 0;">
                        <span class="badge badge-info"><?php echo $siswa['kelas']; ?></span>
                        <span class="badge badge-primary"><?php echo $siswa['nis']; ?></span>
                    </p>
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e3e6f0;">
                        <strong style="font-size: 24px; color: #4e73df;">
                            <?php echo number_format($siswa['total_skor'], 4); ?>
                        </strong>
                        <p style="color: #999; font-size: 12px; margin: 5px 0 0 0;">Total Skor</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Tabel Lengkap -->
        <div class="table-responsive">
            <table id="tableHasil">
                <thead>
                    <tr>
                        <th width="8%">Ranking</th>
                        <th width="12%">NIS</th>
                        <th>Nama Siswa</th>
                        <th width="8%">Kelas</th>
                        <th width="15%">Total Skor</th>
                        <th width="15%">Periode</th>
                        <th width="12%" class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result->data_seek(0); // Reset pointer
                    $no = 1;
                    while ($row = $result->fetch_assoc()) {
                        // Badge color berdasarkan ranking
                        $badge_class = 'badge-info';
                        if ($row['ranking'] == 1) $badge_class = 'badge-warning';
                        elseif ($row['ranking'] == 2) $badge_class = 'badge-secondary';
                        elseif ($row['ranking'] == 3) $badge_class = 'badge-danger';
                        ?>
                        <tr>
                            <td>
                                <span class="badge <?php echo $badge_class; ?>" style="font-size: 16px; padding: 8px 12px;">
                                    #<?php echo $row['ranking']; ?>
                                </span>
                            </td>
                            <td><strong><?php echo $row['nis']; ?></strong></td>
                            <td><?php echo $row['nama_siswa']; ?></td>
                            <td><span class="badge badge-info"><?php echo $row['kelas']; ?></span></td>
                            <td>
                                <strong style="font-size: 18px; color: #4e73df;">
                                    <?php echo number_format($row['total_skor'], 4); ?>
                                </strong>
                            </td>
                            <td><span class="badge badge-success"><?php echo $row['periode']; ?></span></td>
                            <td class="no-print">
                                <a href="index.php?module=hasil&action=detail&id=<?php echo $row['id_hasil']; ?>" 
                                   class="btn btn-info btn-sm">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                        <?php
                        $no++;
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
        <!-- Statistik -->
        <div class="no-print" style="padding: 20px; background: #f8f9fc; border-top: 2px solid #e3e6f0;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div>
                    <strong style="color: #666;">Total Siswa Dinilai:</strong>
                    <p style="font-size: 24px; color: #4e73df; margin: 5px 0 0 0;">
                        <?php echo $result->num_rows; ?> siswa
                    </p>
                </div>
                <div>
                    <strong style="color: #666;">Skor Tertinggi:</strong>
                    <p style="font-size: 24px; color: #1cc88a; margin: 5px 0 0 0;">
                        <?php
                        $result->data_seek(0);
                        echo number_format($result->fetch_assoc()['total_skor'], 4);
                        ?>
                    </p>
                </div>
                <div>
                    <strong style="color: #666;">Skor Terendah:</strong>
                    <p style="font-size: 24px; color: #e74a3b; margin: 5px 0 0 0;">
                        <?php
                        $query_min = "SELECT MIN(h.total_skor) as min_skor FROM hasil_ahp h INNER JOIN siswa s ON h.id_siswa = s.id_siswa WHERE {$where_clause}";
                        $stmt_min = $conn->prepare($query_min);
                        if (!empty($params)) {
                            $stmt_min->bind_param($types, ...$params);
                        }
                        $stmt_min->execute();
                        $result_min = $stmt_min->get_result();
                        $min_skor = $result_min->fetch_assoc()['min_skor'];
                        echo number_format($min_skor ?? 0, 4);
                        $stmt_min->close();
                        ?>
                    </p>
                </div>
                <div>
                    <strong style="color: #666;">Rata-rata Skor:</strong>
                    <p style="font-size: 24px; color: #36b9cc; margin: 5px 0 0 0;">
                        <?php
                        $query_avg = "SELECT AVG(h.total_skor) as avg_skor FROM hasil_ahp h INNER JOIN siswa s ON h.id_siswa = s.id_siswa WHERE {$where_clause}";
                        $stmt_avg = $conn->prepare($query_avg);
                        if (!empty($params)) {
                            $stmt_avg->bind_param($types, ...$params);
                        }
                        $stmt_avg->execute();
                        $result_avg = $stmt_avg->get_result();
                        $avg_skor = $result_avg->fetch_assoc()['avg_skor'];
                        echo number_format($avg_skor ?? 0, 4);
                        $stmt_avg->close();
                        ?>
                    </p>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        <div style="padding: 60px; text-align: center; color: #999;">
            <i class="fas fa-inbox" style="font-size: 64px; margin-bottom: 20px; opacity: 0.3;"></i>
            <h3>Belum Ada Hasil Perhitungan</h3>
            <p>Silakan lakukan perhitungan AHP terlebih dahulu di menu <strong>Data Perhitungan</strong></p>
            <a href="index.php?module=perhitungan" class="btn btn-primary" style="margin-top: 20px;">
                <i class="fas fa-calculator"></i> Ke Menu Perhitungan
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Detail Modal (jika action=detail) -->
<?php
if (isset($_GET['action']) && $_GET['action'] == 'detail' && isset($_GET['id'])) {
    $id_hasil = escape($_GET['id']);
    
    $query_detail = "SELECT 
                        h.*,
                        s.nis, s.nama_siswa, s.kelas
                     FROM hasil_ahp h
                     INNER JOIN siswa s ON h.id_siswa = s.id_siswa
                     WHERE h.id_hasil = ?";
    $stmt_detail = $conn->prepare($query_detail);
    $stmt_detail->bind_param("i", $id_hasil);
    $stmt_detail->execute();
    $result_detail = $stmt_detail->get_result();
    
    if ($result_detail->num_rows > 0) {
        $detail = $result_detail->fetch_assoc();
        ?>
        <div class="table-card" style="margin-top: 20px;">
            <div class="table-card-header">
                <div class="table-card-title">
                    <i class="fas fa-user-graduate"></i> Detail Penilaian Siswa
                </div>
                <a href="index.php?module=hasil&periode=<?php echo rawurlencode($detail['periode']); ?>" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                    <div>
                        <h4 style="color: #333; margin-bottom: 15px;">Informasi Siswa</h4>
                        <table style="width: 100%;">
                            <tr>
                                <td width="40%"><strong>NIS</strong></td>
                                <td>: <?php echo $detail['nis']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Nama</strong></td>
                                <td>: <?php echo $detail['nama_siswa']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Kelas</strong></td>
                                <td>: <?php echo $detail['kelas']; ?></td>
                            </tr>
                        </table>
                    </div>
                    
                    <div>
                        <h4 style="color: #333; margin-bottom: 15px;">Hasil Penilaian</h4>
                        <table style="width: 100%;">
                            <tr>
                                <td width="40%"><strong>Periode</strong></td>
                                <td>: <span class="badge badge-success"><?php echo $detail['periode']; ?></span></td>
                            </tr>
                            <tr>
                                <td><strong>Total Skor</strong></td>
                                <td>: <strong style="font-size: 24px; color: #4e73df;"><?php echo number_format($detail['total_skor'], 4); ?></strong></td>
                            </tr>
                            <tr>
                                <td><strong>Ranking</strong></td>
                                <td>: <span class="badge badge-warning" style="font-size: 18px; padding: 8px 15px;">#<?php echo $detail['ranking']; ?></span></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <h4 style="color: #333; margin-bottom: 15px;">Detail Nilai per Kriteria</h4>
                <table>
                    <thead>
                        <tr>
                            <th>Kriteria</th>
                            <th>Nilai</th>
                            <th>Bobot</th>
                            <th>Nilai × Bobot</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query_nilai_detail = "SELECT 
                                                k.kode_kriteria, k.nama_kriteria, k.bobot,
                                                p.nilai
                                              FROM penilaian p
                                              INNER JOIN kriteria k ON p.id_kriteria = k.id_kriteria
                                              WHERE p.id_siswa = ? 
                                              AND p.periode = ?
                                              ORDER BY k.kode_kriteria";
                        $stmt_nilai_detail = $conn->prepare($query_nilai_detail);
                        $stmt_nilai_detail->bind_param("is", $detail['id_siswa'], $detail['periode']);
                        $stmt_nilai_detail->execute();
                        $result_nilai_detail = $stmt_nilai_detail->get_result();
                        
                        while ($row_nd = $result_nilai_detail->fetch_assoc()) {
                            $nilai_normalisasi = $row_nd['nilai'] / 100;
                            $hasil = $nilai_normalisasi * $row_nd['bobot'];
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo $row_nd['kode_kriteria']; ?></strong> - 
                                    <?php echo $row_nd['nama_kriteria']; ?>
                                </td>
                                <td><?php echo number_format($row_nd['nilai'], 2); ?></td>
                                <td><?php echo number_format($row_nd['bobot'], 4); ?></td>
                                <td><strong><?php echo number_format($hasil, 4); ?></strong></td>
                            </tr>
                            <?php
                        }
                        ?>
                        <tr style="background: #f8f9fc; font-weight: bold;">
                            <td colspan="3" style="text-align: right;">TOTAL SKOR:</td>
                            <td><strong style="font-size: 18px; color: #4e73df;"><?php echo number_format($detail['total_skor'], 4); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }
}
?>

<style>
@media print {
    .no-print, .sidebar, .topbar, .btn {
        display: none !important;
    }
    
    .main-content {
        margin-left: 0 !important;
    }
    
    .table-card {
        box-shadow: none !important;
        page-break-inside: avoid;
    }
}
</style>
