<?php
// Wajib ada di awal setiap halaman yang terproteksi
session_start();

// Cek apakah pengguna sudah login.
if (!isset($_SESSION['user_id'])) {
    // Redirect ke halaman login
    header("Location: login.php");
    exit();
}

require 'includes/db_connection.php';

// Ambil data pengguna dari session
$user_id = $_SESSION['user_id'];
$full_name = htmlspecialchars($_SESSION['full_name']);

// Ambil riwayat pesanan pengguna
$stmt = $conn->prepare("SELECT id, order_date, total_amount, status FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

$page_title = "Profil Saya - VELIANSA";
require 'includes/header.php';
?>

<div class="container page-header">
    <h1>Profil Saya</h1>
</div>

<div class="container">
    <div class="profile-header">
        <h2>Selamat Datang, <?php echo $full_name; ?>!</h2>
        <div>
            <a href="edit_profile.php" class="btn">Edit Profil & Password</a>
            <a href="logout.php" class="btn-secondary" style="background-color: #cc0000;">Logout</a>
        </div>
    </div>
    
    <p>Ini adalah halaman profil Anda. Di sini Anda bisa melihat riwayat pesanan dan mengatur akun Anda.</p>
    
    <hr style="margin: 30px 0;">

    <h3>Riwayat Pesanan Anda</h3>

    <?php if ($orders_result->num_rows > 0): ?>
        <table class="cart-table">
            <thead>
                <tr>
                    <th>Nomor Pesanan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = $orders_result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $order['id']; ?></td>
                        <td><?php echo date('d F Y', strtotime($order['order_date'])); ?></td>
                        <td>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                        <td><?php echo htmlspecialchars($order['status']); ?></td>
                        <td>
                            <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn-secondary">Lihat Detail</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Anda belum memiliki riwayat pesanan. <a href="shop.php">Mulai belanja sekarang!</a></p>
    <?php endif; ?>
</div>


<?php
$stmt->close();
$conn->close();
require 'includes/footer.php';
?>