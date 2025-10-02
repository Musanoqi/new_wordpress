<?php
$page_title = "Detail Pesanan - VELIANSA";
require 'includes/header.php';
require 'includes/db_connection.php';

// --- GATEKEEPER ---
// 1. Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// 2. Ambil ID pesanan dari URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id <= 0) {
    // Redirect jika ID tidak valid
    header("Location: profile.php");
    exit();
}

// 3. Ambil data pesanan utama dari DB
// Query ini SANGAT PENTING: Memastikan pesanan ada DAN milik user yang sedang login
$stmt_order = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt_order->bind_param("ii", $order_id, $user_id);
$stmt_order->execute();
$result_order = $stmt_order->get_result();

if ($result_order->num_rows === 1) {
    $order = $result_order->fetch_assoc();

    // 4. Jika pesanan ditemukan, ambil item-item di dalamnya
    $stmt_items = $conn->prepare("
        SELECT oi.quantity, oi.price, p.name, pv.size, p.image_url
        FROM order_items oi
        JOIN product_variants pv ON oi.variant_id = pv.id
        JOIN products p ON pv.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt_items->bind_param("i", $order_id);
    $stmt_items->execute();
    $order_items = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_items->close();

} else {
    // Jika pesanan tidak ditemukan atau bukan milik user, set $order menjadi null
    $order = null;
}
$stmt_order->close();
?>

<div class="container page-header">
    <h1>Detail Pesanan</h1>
</div>

<div class="container">
    <?php if ($order): // Cek jika pesanan ditemukan ?>
        <a href="profile.php">&larr; Kembali ke Riwayat Pesanan</a>
        
        <div class="order-detail-summary">
            <div><strong>Nomor Pesanan:</strong> #<?php echo $order['id']; ?></div>
            <div><strong>Tanggal Pesanan:</strong> <?php echo date('d F Y', strtotime($order['order_date'])); ?></div>
            <div><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></div>
            <div><strong>Total:</strong> Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></div>
            <div><strong>Alamat Pengiriman:</strong><br><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></div>
        </div>

        <h3>Barang yang Dipesan</h3>
        <table class="cart-table">
            <thead>
                <tr>
                    <th colspan="2">Produk</th>
                    <th>Harga Satuan</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                    <tr>
                        <td class="cart-item-image">
                            <img src="assets/images/products/<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        </td>
                        <td class="cart-item-details">
                            <?php echo htmlspecialchars($item['name']); ?>
                            <span>Ukuran: <?php echo htmlspecialchars($item['size']); ?></span>
                            
                            <?php // --- KODE BARU DIMULAI DI SINI --- ?>
                            <?php if ($order['status'] == 'Completed'): ?>
                                <a href="write_review.php?product_id=<?php echo $item['product_id']; ?>&order_id=<?php echo $order['id']; ?>" class="review-link">
                                    Tulis Ulasan
                                </a>
                            <?php endif; ?>
                            <?php // --- KODE BARU BERAKHIR DI SINI --- ?>
                        </td>
                        <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: // Jika pesanan TIDAK ditemukan ?>
        <div class="cart-empty">
            <p>Pesanan tidak ditemukan atau bukan milik Anda.</p>
            <a href="profile.php" class="btn">Kembali ke Profil</a>
        </div>
    <?php endif; ?>
</div>

<?php
$conn->close();
require 'includes/footer.php';
?>