<?php
// Header ini akan kita gunakan di semua halaman admin
session_start();

// Proteksi halaman admin: Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    // Jika belum, tendang ke halaman login utama
    header("Location: ../login.php");
    exit();
}

// Di sini nanti kita bisa tambahkan cek "role" admin jika diperlukan
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - VELIANSA</title>
    <link rel="stylesheet" href="../assets/css/style.css"> 
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <h1>VELIANSA Admin Panel</h1>
            <nav>
                <a href="index.php">Dashboard (Lihat Produk)</a>
                <a href="add_product.php">Tambah Produk Baru</a>
                <a href="../logout.php" style="color: red;">Logout</a>
                <a href="manage_orders.php">Kelola Pesanan</a> 
                <a href="manage_categories.php">Kelola Kategori</a> 
            </nav>
        </div>
    </header>
    <main class="container"></main>