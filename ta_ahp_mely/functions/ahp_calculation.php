<?php
/**
 * File: ahp_calculation.php
 * Deskripsi: Fungsi-fungsi untuk perhitungan metode AHP
 * Author: Melly Gusti Mawarni
 */

/**
 * Fungsi untuk menghitung matriks perbandingan berpasangan
 * @param array $kriteria - Array kriteria yang akan dibandingkan
 * @param mysqli $conn - Objek koneksi database
 * @return array - Matriks perbandingan
 */
function hitungMatriksPerbandingan($kriteria, $conn) {
    $n = count($kriteria);
    $matrix = [];

    // Siapkan satu statement untuk efisiensi di dalam loop
    $stmt = $conn->prepare("SELECT nilai_perbandingan FROM matrix_perbandingan WHERE id_kriteria1 = ? AND id_kriteria2 = ?");

    foreach ($kriteria as $i => $k1) {
        foreach ($kriteria as $j => $k2) {
            if ($i == $j) {
                $matrix[$i][$j] = 1;
            } else {
                $id_kriteria1 = $k1['id_kriteria'];
                $id_kriteria2 = $k2['id_kriteria'];

                // Cek perbandingan Kriteria 1 -> Kriteria 2
                $stmt->bind_param("ii", $id_kriteria1, $id_kriteria2);
                $stmt->execute();
                $result1 = $stmt->get_result();

                if ($result1->num_rows > 0) {
                    $matrix[$i][$j] = $result1->fetch_assoc()['nilai_perbandingan'];
                } else {
                    // Jika tidak ada, cari kebalikannya: Kriteria 2 -> Kriteria 1
                    $stmt->bind_param("ii", $id_kriteria2, $id_kriteria1);
                    $stmt->execute();
                    $result2 = $stmt->get_result();

                    if ($result2->num_rows > 0) {
                        $nilai = $result2->fetch_assoc()['nilai_perbandingan'];
                        $matrix[$i][$j] = ($nilai != 0) ? 1 / $nilai : 0; // Hindari pembagian dengan nol
                    } else {
                        $matrix[$i][$j] = 1; // Default jika tidak ada data perbandingan
                    }
                }
            }
        }
    }

    $stmt->close();
    return $matrix;
}

/**
 * Fungsi untuk normalisasi matriks
 * @param array $matrix - Matriks yang akan dinormalisasi
 * @return array - Matriks hasil normalisasi
 */
function normalisasiMatriks($matrix) {
    $n = count($matrix);
    $normalized = [];
    
    // Hitung jumlah setiap kolom
    $jumlah_kolom = [];
    for ($j = 0; $j < $n; $j++) {
        $sum = 0;
        for ($i = 0; $i < $n; $i++) {
            $sum += $matrix[$i][$j];
        }
        $jumlah_kolom[$j] = $sum;
    }
    
    // Normalisasi
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
            $normalized[$i][$j] = $matrix[$i][$j] / $jumlah_kolom[$j];
        }
    }
    
    return $normalized;
}

/**
 * Fungsi untuk menghitung eigenvector (bobot prioritas)
 * @param array $matrix - Matriks yang sudah dinormalisasi
 * @return array - Array bobot prioritas
 */
function hitungEigenvector($normalized_matrix) {
    $n = count($normalized_matrix);
    $eigenvector = [];
    
    for ($i = 0; $i < $n; $i++) {
        $sum = 0;
        for ($j = 0; $j < $n; $j++) {
            $sum += $normalized_matrix[$i][$j];
        }
        $eigenvector[$i] = $sum / $n;
    }
    
    return $eigenvector;
}

/**
 * Fungsi untuk menghitung lambda max (λmax)
 * @param array $matrix - Matriks perbandingan asli
 * @param array $eigenvector - Eigenvector
 * @return float - Nilai lambda max
 */
function hitungLambdaMax($matrix, $eigenvector) {
    $n = count($matrix);
    $weighted_sum = [];
    
    // Kalikan matriks dengan eigenvector
    for ($i = 0; $i < $n; $i++) {
        $sum = 0;
        for ($j = 0; $j < $n; $j++) {
            $sum += $matrix[$i][$j] * $eigenvector[$j];
        }
        $weighted_sum[$i] = $sum;
    }
    
    // Hitung lambda untuk setiap baris
    $lambda_values = [];
    for ($i = 0; $i < $n; $i++) {
        $lambda_values[$i] = $weighted_sum[$i] / $eigenvector[$i];
    }
    
    // Lambda max adalah rata-rata
    $lambda_max = array_sum($lambda_values) / $n;
    
    return $lambda_max;
}

/**
 * Fungsi untuk menghitung Consistency Index (CI)
 * @param float $lambda_max - Lambda max
 * @param int $n - Jumlah kriteria
 * @return float - Nilai CI
 */
function hitungCI($lambda_max, $n) {
    if ($n <= 1) {
        return 0;
    }
    return ($lambda_max - $n) / ($n - 1);
}

/**
 * Fungsi untuk cek konsistensi matriks
 * @param float $cr - Consistency Ratio
 * @return bool - True jika konsisten (CR <= 0.1)
 */
function cekKonsistensi($cr) {
    return $cr <= 0.1;
}

/**
 * Fungsi lengkap untuk proses perhitungan AHP
 * @param array $kriteria - Array kriteria
 * @param mysqli $conn - Objek koneksi database
 * @return array - Hasil perhitungan lengkap
 */
function prosesAHP($kriteria, $conn) {
    $n = count($kriteria);

    // 1. Buat Matriks Perbandingan Berpasangan
    $matrix = hitungMatriksPerbandingan($kriteria, $conn);
    
    // 2. Lakukan Normalisasi Matriks
    $normalized = normalisasiMatriks($matrix);
    
    // 3. Hitung Eigenvector untuk mendapatkan bobot prioritas
    $bobot = hitungEigenvector($normalized);
    
    // 4. Hitung Lambda Max (λmax) untuk uji konsistensi
    $lambda_max = hitungLambdaMax($matrix, $bobot);
    
    // 5. Hitung Consistency Index (CI)
    $ci = hitungCI($lambda_max, $n);
    
    // 6. Hitung Consistency Ratio (CR)
    $ri = getRandomIndex($n); // Ambil nilai Random Index dari helper
    $cr = ($ri > 0) ? $ci / $ri : 0; // Hindari pembagian dengan nol jika n < 3
    
    // 7. Periksa apakah hasilnya konsisten (CR <= 0.1)
    $konsisten = cekKonsistensi($cr);
    
    return [
        'matrix' => $matrix,
        'normalized' => $normalized,
        'bobot' => $bobot,
        'lambda_max' => $lambda_max,
        'ci' => $ci,
        'cr' => $cr,
        'konsisten' => $konsisten
    ];
}

/**
 * Fungsi untuk update bobot kriteria ke database
 * @param array $kriteria - Array kriteria dengan ID
 * @param array $bobot - Array bobot hasil perhitungan
 * @param mysqli $conn - Objek koneksi database
 * @return bool - True jika berhasil
 */
function updateBobotKriteria($kriteria, $bobot, $conn) {
    $query = "UPDATE kriteria SET bobot = ? WHERE id_kriteria = ?";
    $stmt = $conn->prepare($query);

    foreach ($kriteria as $i => $k) {
        $id = $k['id_kriteria'];
        $nilai_bobot = $bobot[$i];

        $stmt->bind_param("di", $nilai_bobot, $id);
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }
    }
    $stmt->close();
    return true;
}
?>