<?php
session_start();
require '../includes/db_connection.php';

// Proteksi halaman: Pastikan hanya user yang sudah login yang bisa mengakses
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Ambil ID produk dari URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id > 0) {
    
    // LANGKAH 1: Ambil nama file gambar sebelum menghapus data dari database
    $stmt_select = $conn->prepare("SELECT image_url FROM products WHERE id = ?");
    $stmt_select->bind_param("i", $product_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();
    $product = $result->fetch_assoc();
    $image_to_delete = $product['image_url'] ?? null;
    $stmt_select->close();

    // LANGKAH 2: Hapus produk dari database
    // Karena kita set 'ON DELETE CASCADE' pada tabel product_variants,
    // maka varian yang terhubung akan otomatis terhapus juga.
    $stmt_delete = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt_delete->bind_param("i", $product_id);

    if ($stmt_delete->execute()) {
        // LANGKAH 3: Jika produk berhasil dihapus dari DB, hapus file gambarnya dari server
        if ($image_to_delete && file_exists('../assets/images/products/' . $image_to_delete)) {
            unlink('../assets/images/products/' . $image_to_delete);
        }
        $_SESSION['success_message'] = "Produk berhasil dihapus.";
    } else {
        $_SESSION['error_message'] = "Gagal menghapus produk.";
    }
    $stmt_delete->close();
} else {
    $_SESSION['error_message'] = "ID produk tidak valid.";
}

$conn->close();
// LANGKAH 4: Kembalikan user ke halaman dashboard admin
header("Location: index.php");
exit();