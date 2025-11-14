<?php
/**
 * File: perhitungan.php
 * Deskripsi: Modul untuk melakukan perbandingan kriteria, perhitungan AHP, dan menyimpan hasilnya.
 * Author: Melly Gusti Mawarni
 */

require_once 'functions/ahp_calculation.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$message = '';

// Ambil semua kriteria dari database
$query_kriteria = "SELECT * FROM kriteria ORDER BY kode_kriteria";
$result_kriteria = $conn->query($query_kriteria);
$kriteria = [];
while ($row = $result_kriteria->fetch_assoc()) {
    $kriteria[] = $row;
}
$jumlah_kriteria = count($kriteria);

// Proses simpan perbandingan berpasangan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_perbandingan'])) {
    $kriteria1 = escape($_POST['kriteria1']);
    $kriteria2 = escape($_POST['kriteria2']);
    $nilai = escape($_POST['nilai_perbandingan']);

    if ($kriteria1 == $kriteria2) {
        $message = showAlert('Kriteria tidak boleh sama!', 'danger');
    } else {
        // Hapus perbandingan lama (baik A vs B maupun B vs A)
        $query_delete = "DELETE FROM matrix_perbandingan WHERE (id_kriteria1 = ? AND id_kriteria2 = ?) OR (id_kriteria1 = ? AND id_kriteria2 = ?)";
        $stmt_delete = $conn->prepare($query_delete);
        $stmt_delete->bind_param("iiii", $kriteria1, $kriteria2, $kriteria2, $kriteria1);
        $stmt_delete->execute();
        $stmt_delete->close();

        // Masukkan perbandingan baru
        $query_insert = "INSERT INTO matrix_perbandingan (id_kriteria1, id_kriteria2, nilai_perbandingan) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($query_insert);
        $stmt_insert->bind_param("iid", $kriteria1, $kriteria2, $nilai);
        if ($stmt_insert->execute()) {
            $message = showAlert('Nilai perbandingan berhasil disimpan.', 'success');
        } else {
            $message = showAlert('Gagal menyimpan nilai perbandingan.', 'danger');
        }
        $stmt_insert->close();
    }
}

// Proses perhitungan AHP
if ($action == 'hitung') {
    if ($jumlah_kriteria < 2) {
        $message = showAlert('Minimal harus ada 2 kriteria untuk melakukan perhitungan.', 'warning');
    } else {
        // Jalankan proses AHP dari file ahp_calculation.php
        $hasil_ahp = prosesAHP($kriteria, $conn);

        if ($hasil_ahp['konsisten']) {
            // 1. Jika konsisten, update bobot di tabel kriteria
            updateBobotKriteria($kriteria, $hasil_ahp['bobot'], $conn);

            // 2. Hitung ulang skor total untuk setiap siswa berdasarkan bobot baru
            $query_penilaian = "SELECT DISTINCT id_siswa, periode FROM penilaian";
            $result_penilaian = $conn->query($query_penilaian);

            $skor_alternatif = [];
            $bobot_kriteria_map = array_combine(array_column($kriteria, 'id_kriteria'), $hasil_ahp['bobot']);

            while ($row_penilaian = $result_penilaian->fetch_assoc()) {
                $id_siswa = $row_penilaian['id_siswa'];
                $periode = $row_penilaian['periode'];
                
                // Hitung skor total
                $total_skor = 0;
                $query_nilai = "SELECT id_kriteria, nilai FROM penilaian WHERE id_siswa = ? AND periode = ?";
                $stmt_nilai = $conn->prepare($query_nilai);
                $stmt_nilai->bind_param("is", $id_siswa, $periode);
                $stmt_nilai->execute();
                $result_nilai = $stmt_nilai->get_result();

                while ($row_nilai = $result_nilai->fetch_assoc()) {
                    $id_kriteria_nilai = $row_nilai['id_kriteria'];
                    if (isset($bobot_kriteria_map[$id_kriteria_nilai])) {
                        $bobot = $bobot_kriteria_map[$id_kriteria_nilai];
                        $nilai_normal = $row_nilai['nilai'] / 100;
                        $total_skor += $nilai_normal * $bobot;
                    }
                }
                $skor_alternatif[] = ['id_siswa' => $id_siswa, 'periode' => $periode, 'total_skor' => $total_skor];
                $stmt_nilai->close();
            }

            // 3. Lakukan ranking per periode dan simpan ke tabel hasil
            if (!empty($skor_alternatif)) {
                $conn->query("TRUNCATE TABLE hasil_ahp"); // Kosongkan tabel hasil sebelum diisi ulang
                $query_insert_hasil = "INSERT INTO hasil_ahp (id_siswa, periode, total_skor, ranking) VALUES (?, ?, ?, ?)";
                $stmt_insert_hasil = $conn->prepare($query_insert_hasil);

                // Kelompokkan siswa berdasarkan periode
                $grouped_by_periode = [];
                foreach ($skor_alternatif as $skor) {
                    $grouped_by_periode[$skor['periode']][] = $skor;
                }

                // Lakukan ranking untuk setiap periode
                foreach ($grouped_by_periode as $periode => $alternatifs) {
                    // Urutkan siswa dalam periode berdasarkan skor tertinggi
                    usort($alternatifs, fn($a, $b) => $b['total_skor'] <=> $a['total_skor']);

                    // Simpan hasil ranking ke database
                    foreach ($alternatifs as $rank => $row) {
                        $ranking = $rank + 1; // Simpan hasil ekspresi ke dalam variabel
                        $stmt_insert_hasil->bind_param(
                            "isdi",
                            $row['id_siswa'], $periode, $row['total_skor'], $ranking
                        );
                        $stmt_insert_hasil->execute();
                    }
                }
                $stmt_insert_hasil->close();
                $message = showAlert('Perhitungan AHP berhasil dan konsisten. Bobot kriteria dan ranking siswa telah diperbarui.', 'success');
            } else {
                $message = showAlert('Perhitungan bobot kriteria berhasil, namun tidak ada data penilaian siswa yang bisa diolah untuk perankingan.', 'warning');
            }
        } else {
            $message = showAlert('Perhitungan AHP tidak konsisten (CR > 0.1). Silakan perbaiki nilai perbandingan kriteria.', 'danger');
        }
    }
}

echo $message;
?>

<!-- Form Perbandingan Berpasangan -->
<div class="table-card">
    <div class="table-card-header">
        <div class="table-card-title">
            <i class="fas fa-balance-scale"></i> Perbandingan Berpasangan Antar Kriteria
        </div>
    </div>
    <div class="card-body">
        <p>Pilih dua kriteria yang akan dibandingkan dan tentukan tingkat kepentingannya.</p>
        <form method="POST" action="index.php?module=perhitungan">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
                <div class="form-group">
                    <label class="form-label">Kriteria 1</label>
                    <select name="kriteria1" class="form-control" required>
                        <?php foreach ($kriteria as $k) echo "<option value='{$k['id_kriteria']}'>{$k['kode_kriteria']} - {$k['nama_kriteria']}</option>"; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tingkat Kepentingan</label>
                    <select name="nilai_perbandingan" class="form-control" required>
                        <option value="1">1 - Sama penting</option>
                        <option value="2">2 - Mendekati sedikit lebih penting</option>
                        <option value="3">3 - Sedikit lebih penting</option>
                        <option value="4">4 - Mendekati lebih penting</option>
                        <option value="5">5 - Lebih penting</option>
                        <option value="6">6 - Mendekati sangat penting</option>
                        <option value="7">7 - Sangat penting</option>
                        <option value="8">8 - Mendekati mutlak penting</option>
                        <option value="9">9 - Mutlak penting</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Kriteria 2</label>
                    <select name="kriteria2" class="form-control" required>
                        <?php foreach ($kriteria as $k) echo "<option value='{$k['id_kriteria']}'>{$k['kode_kriteria']} - {$k['nama_kriteria']}</option>"; ?>
                    </select>
                </div>
                <button type="submit" name="simpan_perbandingan" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Matriks Perbandingan Saat Ini -->
<div class="table-card" style="margin-top: 20px;">
    <div class="table-card-header">
        <div class="table-card-title">
            <i class="fas fa-table"></i> Matriks Perbandingan Berpasangan
        </div>
        <a href="index.php?module=perhitungan&action=hitung" class="btn btn-success confirm-action" data-confirm-message="Proses ini akan menghitung ulang semua bobot dan ranking siswa. Lanjutkan?">
            <i class="fas fa-calculator"></i> Hitung & Simpan Hasil AHP
        </a>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Kriteria</th>
                    <?php foreach ($kriteria as $k) echo "<th>{$k['kode_kriteria']}</th>"; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                $matrix = hitungMatriksPerbandingan($kriteria, $conn);
                foreach ($kriteria as $i => $k1) {
                    echo "<tr>";
                    echo "<td><strong>{$k1['kode_kriteria']}</strong></td>";
                    foreach ($kriteria as $j => $k2) {
                        $nilai = $matrix[$i][$j];
                        $class = ($i == $j) ? 'bg-light' : (($nilai > 1) ? 'bg-success-light' : 'bg-warning-light');
                        echo "<td class='$class'>" . number_format($nilai, 2) . "</td>";
                    }
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Hasil Perhitungan AHP -->
<?php if ($action == 'hitung' && isset($hasil_ahp)): ?>
<div class="row" style="margin-top: 20px;">
    <!-- Matriks Normalisasi -->
    <div class="col-lg-6">
        <div class="table-card">
            <div class="table-card-header">
                <div class="table-card-title"><i class="fas fa-sync-alt"></i> Matriks Normalisasi</div>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kriteria</th>
                            <?php foreach ($kriteria as $k) echo "<th>{$k['kode_kriteria']}</th>"; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kriteria as $i => $k1): ?>
                        <tr>
                            <td><strong><?= $k1['kode_kriteria'] ?></strong></td>
                            <?php foreach ($kriteria as $j => $k2): ?>
                                <td><?= number_format($hasil_ahp['normalized'][$i][$j], 4) ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bobot Prioritas & Konsistensi -->
    <div class="col-lg-6">
        <div class="table-card">
            <div class="table-card-header">
                <div class="table-card-title"><i class="fas fa-percentage"></i> Bobot & Uji Konsistensi</div>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kriteria</th>
                            <th>Bobot Prioritas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kriteria as $i => $k): ?>
                        <tr>
                            <td><strong><?= $k['kode_kriteria'] ?></strong> - <?= $k['nama_kriteria'] ?></td>
                            <td><strong style="font-size: 1.1em; color: #4e73df;"><?= number_format($hasil_ahp['bobot'][$i], 4) ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-body" style="border-top: 1px solid #e3e6f0;">
                <h5 style="margin-bottom: 15px;">Hasil Uji Konsistensi</h5>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; text-align: center;">
                    <div>
                        <p style="margin: 0; color: #666;">Consistency Index (CI)</p>
                        <strong style="font-size: 1.2em;"><?= number_format($hasil_ahp['ci'], 4) ?></strong>
                    </div>
                    <div>
                        <p style="margin: 0; color: #666;">Random Index (RI)</p>
                        <strong style="font-size: 1.2em;"><?= getRandomIndex($jumlah_kriteria) ?></strong>
                    </div>
                </div>
                <div style="margin-top: 20px; padding: 15px; border-radius: 8px; text-align: center; background: <?= $hasil_ahp['konsisten'] ? '#e8f5e9' : '#ffebee'; ?>;">
                    <p style="margin: 0; font-size: 1.1em; color: #666;">Consistency Ratio (CR)</p>
                    <strong style="font-size: 2em; color: <?= $hasil_ahp['konsisten'] ? '#2e7d32' : '#c62828'; ?>;">
                        <?= number_format($hasil_ahp['cr'], 4) ?>
                    </strong>
                    <p style="margin-top: 10px; font-weight: bold; color: <?= $hasil_ahp['konsisten'] ? '#2e7d32' : '#c62828'; ?>;">
                        (<?= $hasil_ahp['konsisten'] ? 'KONSISTEN' : 'TIDAK KONSISTEN' ?>)
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
