<?php
require 'includes/db_connection.php';

// 1. Ambil ID produk dari URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id <= 0) { die("Produk tidak valid."); }

// 2. Ambil data produk utama
$stmt_product = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt_product->bind_param("i", $product_id);
$stmt_product->execute();
$result_product = $stmt_product->get_result();
if ($result_product->num_rows === 0) { die("Produk tidak ditemukan."); }
$product = $result_product->fetch_assoc();
$stmt_product->close();

// 3. Ambil semua varian
$stmt_variants = $conn->prepare("SELECT * FROM product_variants WHERE product_id = ? AND stock > 0 ORDER BY price ASC");
$stmt_variants->bind_param("i", $product_id);
$stmt_variants->execute();
$variants = $stmt_variants->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_variants->close();

// --- KODE BARU DIMULAI DI SINI ---
// 4. Ambil semua ulasan untuk produk ini
$stmt_reviews = $conn->prepare("
    SELECT t.rating, t.comment, t.created_at, u.full_name
    FROM testimonials t
    JOIN users u ON t.user_id = u.id
    WHERE t.product_id = ?
    ORDER BY t.created_at DESC
");
$stmt_reviews->bind_param("i", $product_id);
$stmt_reviews->execute();
$reviews = $stmt_reviews->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_reviews->close();

// Hitung rata-rata rating dan jumlah ulasan
$total_reviews = count($reviews);
$average_rating = 0;
if ($total_reviews > 0) {
    $total_rating_sum = array_sum(array_column($reviews, 'rating'));
    $average_rating = round($total_rating_sum / $total_reviews, 1);
}
// --- KODE BARU BERAKHIR DI SINI ---


$page_title = htmlspecialchars($product['name']) . " - VELIANSA";
require 'includes/header.php';
?>

<div class="container">
    <div class="product-detail-layout">
        <div class="product-detail-image">
            <img src="assets/images/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
        </div>

        <div class="product-detail-info">
            <h1><?php echo htmlspecialchars($product['name']); ?></h1>
            
            <div class="review-summary-stars">
                <?php if ($total_reviews > 0): ?>
                    <span class="stars" style="--rating: <?php echo $average_rating; ?>;"></span>
                    <span><?php echo $average_rating; ?> dari 5 (<?php echo $total_reviews; ?> ulasan)</span>
                <?php endif; ?>
            </div>

            <p class="product-description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            <hr>
            <form action="cart_handler.php" method="post">
                <div class="form-group">
                    <label>Pilih Ukuran:</label>
                    <div class="variant-options">
                        <?php if (!empty($variants)): ?>
                            <?php foreach ($variants as $index => $variant): ?>
                                <div class="variant-option">
                                    <input type="radio" id="variant_<?php echo $variant['id']; ?>" name="variant_id" value="<?php echo $variant['id']; ?>" <?php echo $index === 0 ? 'checked' : ''; ?> required>
                                    <label for="variant_<?php echo $variant['id']; ?>">
                                        <span class="size"><?php echo htmlspecialchars($variant['size']); ?></span>
                                        <span class="price">Rp <?php echo number_format($variant['price'], 0, ',', '.'); ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>Stok produk saat ini habis.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($variants)): ?>
                    <div class="form-group">
                        <label for="quantity">Jumlah:</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="10" class="quantity-input">
                    </div>
                    <button type="submit" name="add_to_cart" class="btn">Tambah ke Keranjang</button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <hr style="margin: 40px 0;">
    <div class="reviews-section">
        <h2>Ulasan Pelanggan</h2>
        <?php if (empty($reviews)): ?>
            <p>Jadilah yang pertama memberikan ulasan untuk produk ini.</p>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <span class="review-author"><?php echo htmlspecialchars($review['full_name']); ?></span>
                        <span class="review-date"><?php echo date('d F Y', strtotime($review['created_at'])); ?></span>
                    </div>
                    <div class="review-rating">
                        <span class="stars" style="--rating: <?php echo $review['rating']; ?>;"></span>
                    </div>
                    <div class="review-comment">
                        <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php
$conn->close();
require 'includes/footer.php';
?>