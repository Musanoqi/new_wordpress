<?php
// Selalu mulai session di awal
session_start();
require 'includes/db_connection.php';

//==================================================
// --- LOGIKA TAMBAH PRODUK KE KERANJANG ---
//==================================================
if (isset($_POST['add_to_cart'])) {

    $variant_id = isset($_POST['variant_id']) ? (int)$_POST['variant_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;

    if ($variant_id > 0 && $quantity > 0) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $stmt = $conn->prepare("SELECT stock FROM product_variants WHERE id = ?");
        $stmt->bind_param("i", $variant_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $variant = $result->fetch_assoc();
            $available_stock = $variant['stock'];
            $current_quantity_in_cart = isset($_SESSION['cart'][$variant_id]) ? $_SESSION['cart'][$variant_id] : 0;
            
            if (($current_quantity_in_cart + $quantity) > $available_stock) {
                $_SESSION['error_message'] = "Maaf, stok untuk produk ini tidak mencukupi.";
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit();
            }

            if (isset($_SESSION['cart'][$variant_id])) {
                $_SESSION['cart'][$variant_id] += $quantity;
            } else {
                $_SESSION['cart'][$variant_id] = $quantity;
            }
            $_SESSION['success_message'] = "Produk berhasil ditambahkan ke keranjang!";
        } else {
             $_SESSION['error_message'] = "Produk tidak valid.";
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "Data tidak valid.";
    }

    header("Location: cart.php");
    exit();
}

//==================================================
// --- LOGIKA UPDATE JUMLAH KERANJANG ---
//==================================================
elseif (isset($_POST['update_cart'])) {

    if (isset($_POST['quantities']) && is_array($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $variant_id => $quantity) {
            $variant_id = (int)$variant_id;
            $quantity = (int)$quantity;

            if (isset($_SESSION['cart'][$variant_id])) {
                if ($quantity > 0) {
                    // Di sini bisa ditambahkan pengecekan stok lagi jika mau
                    $_SESSION['cart'][$variant_id] = $quantity;
                } else {
                    // Jika jumlah 0 atau kurang, hapus item
                    unset($_SESSION['cart'][$variant_id]);
                }
            }
        }
        $_SESSION['success_message'] = "Keranjang berhasil diperbarui.";
    }

    header("Location: cart.php");
    exit();
}

//==================================================
// --- LOGIKA HAPUS ITEM DARI KERANJANG ---
//==================================================
elseif (isset($_GET['action']) && $_GET['action'] == 'remove') {
    
    $variant_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($variant_id > 0 && isset($_SESSION['cart'][$variant_id])) {
        unset($_SESSION['cart'][$variant_id]);
        $_SESSION['success_message'] = "Produk berhasil dihapus dari keranjang.";
    }

    header("Location: cart.php");
    exit();
}

//==================================================
// --- JIKA TIDAK ADA AKSI, REDIRECT ---
//==================================================
else {
    header("Location: index.php");
    exit();
}

$conn->close();
?>