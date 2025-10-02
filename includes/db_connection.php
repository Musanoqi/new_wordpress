<?php
// --- Konfigurasi Database ---
$db_host = 'localhost'; // Biasanya 'localhost'
$db_user = 'root';      // User default XAMPP
$db_pass = '';          // Password default XAMPP kosong
$db_name = 'veliansa_db'; // Nama database yang Anda buat

// --- Membuat Koneksi ---
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// --- Cek Koneksi ---
// Jika koneksi gagal, hentikan script dan tampilkan pesan error.
if ($conn->connect_error) {
    die("Koneksi ke database gagal: " . $conn->connect_error);
}

// Set karakter set ke utf8 untuk mendukung berbagai karakter
$conn->set_charset("utf8");

?>