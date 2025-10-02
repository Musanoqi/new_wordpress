<?php
require 'admin_header.php';
require '../includes/db_connection.php';

// Ambil semua data pesanan, join dengan tabel users untuk mendapatkan nama pelanggan
$sql = "SELECT o.id, o.order_date, o.total_amount, o.status, u.full_name 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        ORDER BY o.order_date DESC";
$result = $conn->query($sql);
?>

<h2>Manajemen Pesanan</h2>
<p>Berikut adalah daftar semua pesanan yang masuk.</p>

<table class="cart-table">
    <thead>
        <tr>
            <th>ID Pesanan</th>
            <th>Nama Pelanggan</th>
            <th>Tanggal</th>
            <th>Total</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($order = $result->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo $order['id']; ?></td>
                    <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                    <td><?php echo date('d F Y', strtotime($order['order_date'])); ?></td>
                    <td>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                    <td><?php echo htmlspecialchars($order['status']); ?></td>
                    <td>
                        <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn-secondary">Lihat Detail</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6">Belum ada pesanan yang masuk.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$conn->close();
require '../includes/footer.php';
?>