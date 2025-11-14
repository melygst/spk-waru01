<?php
/**
 * File: logout.php
 * Deskripsi: Skrip untuk menghancurkan session dan mengeluarkan pengguna dari sistem.
 * Author: Melly Gusti Mawarni
 */

// 1. Mulai atau lanjutkan session yang ada.
// Ini diperlukan agar kita bisa mengakses dan menghancurkan session.
session_start();

// 2. Hapus semua variabel session.
// Mengosongkan array $_SESSION akan menghapus semua data yang tersimpan di dalamnya.
$_SESSION = array();

// 3. Hancurkan session.
// Ini akan menghapus session itu sendiri dari server.
session_destroy();

// 4. Arahkan pengguna kembali ke halaman login.
header("Location: login.php");

// 5. Hentikan eksekusi skrip untuk memastikan tidak ada kode lain yang dijalankan setelah redirect.
exit;
?>
