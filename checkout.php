<?php
$page_title = "Checkout - VELIANSA";
require 'includes/header.php';
require 'includes/db_connection.php';

// --- GATEKEEPER ---
// 1. Cek apakah user sudah login, jika belum tendang ke login.php
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Anda harus login untuk melanjutkan ke checkout.";
    header("Location: login.php");
    exit();
}

// 2. Cek apakah keranjang belanja kosong, jika ya tendang ke cart.php
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

// --- Ambil data user untuk pre-fill form ---
$user_id = $_SESSION['user_id'];
$stmt_user = $conn->prepare("SELECT full_name, email, phone_number, address FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

// --- Ambil data keranjang & hitung total (sama seperti di cart.php) ---
$variant_ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($variant_ids), '?'));
$types = str_repeat('i', count($variant_ids));

$sql = "SELECT pv.id as variant_id, pv.size, pv.price, p.name FROM product_variants pv JOIN products p ON pv.product_id = p.id WHERE pv.id IN ($placeholders)";
$stmt_cart = $conn->prepare($sql);
$stmt_cart->bind_param($types, ...$variant_ids);
$stmt_cart->execute();
$cart_product_details = $stmt_cart->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_cart->close();

$grand_total = 0;
?>

<div class="container page-header">
    <h1>Checkout</h1>
</div>

<div class="container">
    <form action="order_handler.php" method="post" class="checkout-form">
        <div class="checkout-layout">
            
            <div class="billing-details">
                <h3>Detail Pengiriman</h3>
                <div class="form-group">
                    <label for="full_name">Nama Lengkap</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone_number">Nomor Telepon</label>
                    <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="shipping_address">Alamat Pengiriman Lengkap</label>
                    <textarea id="shipping_address" name="shipping_address" rows="5" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                </div>
            </div>

            <div class="order-summary">
                <h3>Pesanan Anda</h3>
                <table class="summary-table">
                    <tbody>
                        <?php foreach ($cart_product_details as $item): ?>
                            <?php
                                $quantity = $_SESSION['cart'][$item['variant_id']];
                                $subtotal = $item['price'] * $quantity;
                                $grand_total += $subtotal;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?> (<?php echo htmlspecialchars($item['size']); ?>) x <?php echo $quantity; ?></td>
                                <td>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Total Belanja</th>
                            <td><strong>Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
                <p>Untuk saat ini, kami hanya menerima pembayaran melalui transfer bank. Detail akan diberikan setelah pesanan dibuat.</p>
                <button type="submit" name="place_order" class="btn btn-full">Buat Pesanan</button>
            </div>

        </div>
    </form>
</div>

<?php
$conn->close();
require 'includes/footer.php';
?>