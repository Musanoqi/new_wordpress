<?php
session_start();
require '../includes/db_connection.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($category_id > 0) {
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Kategori berhasil dihapus.";
    } else {
        $_SESSION['error_message'] = "Gagal menghapus kategori.";
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "ID kategori tidak valid.";
}

$conn->close();
header("Location: manage_categories.php");
exit();