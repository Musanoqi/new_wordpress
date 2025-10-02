<?php
require 'admin_header.php';
require '../includes/db_connection.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id <= 0) {
    header("Location: manage_orders.php");
    exit();
}

// --- LOGIKA UPDATE STATUS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $stmt_update = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt_update->bind_param("si", $new_status, $order_id);
    if ($stmt_update->execute()) {
        $_SESSION['success_message'] = "Status pesanan berhasil diperbarui.";
    } else {
        $_SESSION['error_message'] = "Gagal memperbarui status pesanan.";
    }
    $stmt_update->close();
    // Redirect untuk menghindari resubmit form
    header("Location: view_order.php?id=" . $order_id);
    exit();
}

// Ambil data pesanan utama, join dengan users
$stmt_order = $conn->prepare("SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt_order->bind_param("i", $order_id);
$stmt_order->execute();
$result_order = $stmt_order->get_result();
$order = $result_order->fetch_assoc();
$stmt_order->close();

if (!$order) {
    echo "<div class='container'><p>Pesanan tidak ditemukan.</p></div>";
    exit();
}

// Ambil item-item di dalam pesanan
$stmt_items = $conn->prepare("
    SELECT oi.quantity, oi.price, p.name, pv.size
    FROM order_items oi
    JOIN product_variants pv ON oi.variant_id = pv.id
    JOIN products p ON pv.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$order_items = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_items->close();

?>

<a href="manage_orders.php">&larr; Kembali ke Daftar Pesanan</a>
<h2>Detail Pesanan #<?php echo $order['id']; ?></h2>

<?php
if (isset($_SESSION['success_message'])) {
    echo '<div class="success-box"><p>' . $_SESSION['success_message'] . '</p></div>';
    unset($_SESSION['success_message']);
}
?>

<div class="checkout-layout">
    <div class="billing-details">
        <h3>Informasi Pelanggan</h3>
        <p><strong>Nama:</strong> <?php echo htmlspecialchars($order['full_name']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
        <p><strong>Alamat Pengiriman:</strong><br><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
    </div>

    <div class="order-summary">
        <h3>Update Status</h3>
        <form action="view_order.php?id=<?php echo $order_id; ?>" method="post">
            <div class="form-group">
                <label for="status">Status Pesanan Saat Ini: <strong><?php echo htmlspecialchars($order['status']); ?></strong></label>
                <select name="status" id="status" required>
                    <option value="Pending" <?php echo $order['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Processing" <?php echo $order['status'] == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="Shipped" <?php echo $order['status'] == 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                    <option value="Completed" <?php echo $order['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="Cancelled" <?php echo $order['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <button type="submit" name="update_status" class="btn">Update Status</button>
        </form>
    </div>
</div>

<h3>Barang yang Dipesan</h3>
<table class="cart-table">
    <thead>
        <tr>
            <th>Produk</th>
            <th>Harga Satuan</th>
            <th>Jumlah</th>
            <th>Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($order_items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['name']); ?> (<?php echo htmlspecialchars($item['size']); ?>)</td>
                <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                <td><?php echo $item['quantity']; ?></td>
                <td>Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php
$conn->close();
require '../includes/footer.php';
?>