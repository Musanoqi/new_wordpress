<?php
$page_title = "Pesanan Berhasil - VELIANSA";
require 'includes/header.php';

// Pastikan halaman ini diakses setelah checkout, bukan diakses langsung
if (!isset($_SESSION['latest_order_id'])) {
    header('Location: index.php');
    exit();
}

$order_id = $_SESSION['latest_order_id'];

// Hapus session agar tidak bisa di-refresh
unset($_SESSION['latest_order_id']);
?>

<div class="container page-header">
    <h1>Terima Kasih!</h1>
</div>

<div class="container" style="text-align: center; padding: 50px 0;">
    <h2>Pesanan Anda telah kami terima.</h2>
    <p>Nomor pesanan Anda adalah: <strong>#<?php echo $order_id; ?></strong></p>
    <br>
    <p>Silakan lakukan pembayaran melalui transfer ke rekening berikut dan lakukan konfirmasi pembayaran.</p>
    <p><strong>Bank BCA: 123-456-7890 a/n VELIANSA PARFUM</strong></p>
    <br>
    <p>Kami akan segera memproses pesanan Anda setelah pembayaran diterima.</p>
    <a href="shop.php" class="btn" style="margin-top: 20px;">Kembali Berbelanja</a>
    <a href="profile.php" class="btn-secondary" style="margin-top: 20px;">Lihat Riwayat Pesanan</a>
</div>

<?php
require 'includes/footer.php';
?>