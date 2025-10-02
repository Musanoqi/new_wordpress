<?php
session_start();
require 'includes/db_connection.php';

// --- GATEKEEPER ---
// Pastikan form di-submit, user login, dan keranjang tidak kosong
if (
    !isset($_POST['place_order']) ||
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['cart']) ||
    empty($_SESSION['cart'])
) {
    header('Location: index.php');
    exit();
}

// 1. Ambil semua data yang diperlukan
$user_id = $_SESSION['user_id'];
$full_name = trim($_POST['full_name']);
$email = trim($_POST['email']);
$phone_number = trim($_POST['phone_number']);
$shipping_address = trim($_POST['shipping_address']);

// 2. Verifikasi ulang total belanja di sisi server (PENTING!)
$variant_ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($variant_ids), '?'));
$types = str_repeat('i', count($variant_ids));

$sql = "SELECT pv.id as variant_id, pv.price, pv.stock FROM product_variants pv WHERE pv.id IN ($placeholders)";
$stmt_cart = $conn->prepare($sql);
$stmt_cart->bind_param($types, ...$variant_ids);
$stmt_cart->execute();
$cart_product_details = $stmt_cart->get_result();

$grand_total = 0;
$items_to_process = [];
$stock_sufficient = true;

while ($item = $cart_product_details->fetch_assoc()) {
    $quantity_in_cart = $_SESSION['cart'][$item['variant_id']];
    if ($quantity_in_cart > $item['stock']) {
        $stock_sufficient = false;
        break; // Hentikan jika ada satu produk yang stoknya kurang
    }
    $grand_total += $item['price'] * $quantity_in_cart;
    $items_to_process[] = [
        'variant_id' => $item['variant_id'],
        'price' => $item['price'],
        'quantity' => $quantity_in_cart
    ];
}

if (!$stock_sufficient) {
    $_SESSION['error_message'] = "Maaf, stok salah satu produk di keranjang Anda tidak mencukupi. Silakan periksa kembali keranjang Anda.";
    header('Location: cart.php');
    exit();
}
$stmt_cart->close();

// 3. Mulai Transaksi Database (All or Nothing)
$conn->begin_transaction();

try {
    // Langkah A: Simpan data ke tabel 'orders'
    $stmt_order = $conn->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, status) VALUES (?, ?, ?, 'Pending')");
    $stmt_order->bind_param("ids", $user_id, $grand_total, $shipping_address);
    $stmt_order->execute();
    $order_id = $stmt_order->insert_id; // Ambil ID dari order yang baru dibuat
    $stmt_order->close();

    // Langkah B: Simpan setiap item ke tabel 'order_items' & Update stok
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, variant_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt_stock = $conn->prepare("UPDATE product_variants SET stock = stock - ? WHERE id = ?");

    foreach ($items_to_process as $item) {
        // Simpan item
        $stmt_item->bind_param("iiid", $order_id, $item['variant_id'], $item['quantity'], $item['price']);
        $stmt_item->execute();
        
        // Kurangi stok
        $stmt_stock->bind_param("ii", $item['quantity'], $item['variant_id']);
        $stmt_stock->execute();
    }
    $stmt_item->close();
    $stmt_stock->close();

    // Langkah C: Jika semua berhasil, commit transaksi
    $conn->commit();

    // 4. Kosongkan keranjang belanja & siapkan untuk halaman sukses
    unset($_SESSION['cart']);
    $_SESSION['latest_order_id'] = $order_id;

    // Redirect ke halaman sukses
    header('Location: order_success.php');
    exit();

} catch (Exception $e) {
    // Langkah D: Jika ada error, batalkan semua perubahan (rollback)
    $conn->rollback();
    
    // Kirim pesan error dan kembalikan ke checkout
    $_SESSION['error_message'] = "Terjadi kesalahan saat memproses pesanan Anda. Silakan coba lagi. Error: " . $e->getMessage();
    header('Location: checkout.php');
    exit();
}

$conn->close();
?>