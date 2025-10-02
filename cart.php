<?php
$page_title = "Keranjang Belanja - VELIANSA";
require 'includes/header.php';
require 'includes/db_connection.php';

// Inisialisasi variabel keranjang
$cart_items = [];
$subtotal = 0;
$grand_total = 0;

// Cek apakah keranjang ada dan tidak kosong
if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    // Ambil semua variant_id dari keranjang
    $variant_ids = array_keys($_SESSION['cart']);
    
    // Buat placeholder string untuk query IN (...)
    $placeholders = implode(',', array_fill(0, count($variant_ids), '?'));
    
    // Siapkan tipe data untuk bind_param (semua integer 'i')
    $types = str_repeat('i', count($variant_ids));

    // Query untuk mengambil detail semua produk di keranjang
    $sql = "SELECT 
                pv.id as variant_id, 
                pv.size, 
                pv.price, 
                p.id as product_id, 
                p.name, 
                p.image_url
            FROM product_variants pv
            JOIN products p ON pv.product_id = p.id
            WHERE pv.id IN ($placeholders)";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$variant_ids);
    $stmt->execute();
    $result = $stmt->get_result();

    // Simpan hasil query ke dalam array agar mudah diakses
    $products_in_cart = [];
    while ($row = $result->fetch_assoc()) {
        $products_in_cart[$row['variant_id']] = $row;
    }
    $stmt->close();
}
?>

<div class="container page-header">
    <h1>Keranjang Belanja Anda</h1>
</div>

<div class="container">
    
    <?php if (!empty($_SESSION['cart']) && !empty($products_in_cart)): ?>
        <form action="cart_handler.php" method="post">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th colspan="2">Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                        <th>&nbsp;</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_SESSION['cart'] as $variant_id => $quantity): ?>
                        <?php
                        // Pastikan produk ada di hasil query sebelum ditampilkan
                        if (isset($products_in_cart[$variant_id])) {
                            $item = $products_in_cart[$variant_id];
                            $item_subtotal = $item['price'] * $quantity;
                            $grand_total += $item_subtotal;
                        ?>
                            <tr>
                                <td class="cart-item-image">
                                    <a href="product.php?id=<?php echo $item['product_id']; ?>">
                                        <img src="assets/images/products/<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    </a>
                                </td>
                                <td class="cart-item-details">
                                    <a href="product.php?id=<?php echo $item['product_id']; ?>"><?php echo htmlspecialchars($item['name']); ?></a>
                                    <span>Ukuran: <?php echo htmlspecialchars($item['size']); ?></span>
                                </td>
                                <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                <td>
                                    <input type="number" name="quantities[<?php echo $variant_id; ?>]" value="<?php echo $quantity; ?>" min="1" class="quantity-input">
                                </td>
                                <td>Rp <?php echo number_format($item_subtotal, 0, ',', '.'); ?></td>
                                <td>
                                    <a href="cart_handler.php?action=remove&id=<?php echo $variant_id; ?>" class="remove-link">[Hapus]</a>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="cart-summary">
                <div class="cart-actions">
                    <button type="submit" name="update_cart" class="btn-secondary">Update Keranjang</button>
                    <a href="shop.php" class="btn-secondary">Lanjut Belanja</a>
                </div>
                <div class="cart-total">
                    <h3>Total: Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></h3>
                    <a href="checkout.php" class="btn">Lanjut ke Checkout</a>
                </div>
            </div>
        </form>
    <?php else: ?>
        <div class="cart-empty">
            <p>Keranjang belanja Anda kosong.</p>
            <a href="shop.php" class="btn">Mulai Belanja Sekarang</a>
        </div>
    <?php endif; ?>

</div>

<?php
$conn->close();
require 'includes/footer.php';
?>