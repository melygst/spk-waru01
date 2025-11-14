<?php
/**
 * File: helper.php
 * Deskripsi: Kumpulan fungsi pembantu (helper functions) untuk aplikasi.
 * Author: Melly Gusti Mawarni
 */

if (!function_exists('formatDecimal')) {
    /**
     * Fungsi untuk format angka desimal dengan konsisten.
     * @param float $number - Angka yang akan diformat.
     * @param int $decimals - Jumlah angka di belakang koma.
     * @return string - Angka yang sudah diformat.
     */
    function formatDecimal($number, $decimals = 4) {
        return number_format((float)$number, $decimals, '.', '');
    }
}

if (!function_exists('getRandomIndex')) {
    /**
     * Fungsi untuk mendapatkan nilai Random Index (RI) berdasarkan jumlah kriteria (n).
     * Nilai RI ini adalah standar dalam metode AHP.
     * @param int $n - Jumlah kriteria.
     * @return float - Nilai RI.
     */
    function getRandomIndex($n) {
        $ri_values = [
            1 => 0,
            2 => 0,
            3 => 0.58,
            4 => 0.90,
            5 => 1.12,
            6 => 1.24,
            7 => 1.32,
            8 => 1.41,
            9 => 1.45,
            10 => 1.49,
            11 => 1.51,
            12 => 1.48,
            13 => 1.56,
            14 => 1.57,
            15 => 1.59
        ];
        
        // Jika n lebih besar dari 15, gunakan nilai RI untuk 15 sebagai default
        return isset($ri_values[$n]) ? $ri_values[$n] : 1.59;
    }
}

if (!function_exists('printMatrix')) {
    /**
     * Fungsi untuk mencetak matriks dalam format tabel HTML (untuk debugging).
     * @param array $matrix - Matriks yang akan dicetak.
     * @param string $title - Judul matriks.
     */
    function printMatrix($matrix, $title = "Matriks") {
        echo "<h4>$title</h4>";
        echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; margin-bottom: 20px;'>";
        foreach ($matrix as $row) {
            echo "<tr>";
            foreach ($row as $cell) {
                echo "<td>" . formatDecimal($cell, 4) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
}

if (!function_exists('dd')) {
    /**
     * Fungsi "Die and Dump" untuk debugging.
     * Menampilkan isi variabel dengan format yang mudah dibaca lalu menghentikan skrip.
     * @param mixed $data - Data atau variabel yang ingin ditampilkan.
     */
    function dd($data) {
        echo '<pre style="background-color: #1a1a1a; color: #f1f1f1; padding: 15px; border-radius: 5px; font-family: monospace;">';
        print_r($data);
        echo '</pre>';
        die();
    }
}

if (!function_exists('showAlert')) {
    /**
     * Menampilkan pesan alert dengan format Bootstrap.
     * @param string $message - Isi pesan.
     * @param string $type - Tipe alert (success, danger, warning, info).
     * @return string - HTML dari alert.
     */
    function showAlert($message, $type = 'info') {
        $icons = [
            'success' => 'fa-check-circle',
            'danger' => 'fa-times-circle',
            'warning' => 'fa-exclamation-triangle',
            'info' => 'fa-info-circle'
        ];
        $icon = isset($icons[$type]) ? $icons[$type] : $icons['info'];
        return "<div class='alert alert-{$type}'><i class='fas {$icon}'></i> {$message}</div>";
    }
}

if (!function_exists('escape')) {
    /**
     * Fungsi untuk membersihkan string dari karakter berbahaya.
     * @param string $string Input string yang akan dibersihkan.
     * @return string String yang sudah aman.
     */
    function escape($string) {
        global $conn;
        return $conn->real_escape_string(trim($string));
    }
}