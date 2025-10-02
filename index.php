<?php
$page_title = "Selamat Datang di VELIANSA"; // Judul halaman spesifik
require 'includes/header.php';
require 'includes/db_connection.php';

// Query untuk mengambil produk unggulan (is_featured = 1)
$sql_featured = "SELECT 
                    p.id, p.name, p.image_url,
                    (SELECT MIN(price) FROM product_variants WHERE product_id = p.id) as starting_price
                 FROM products p
                 WHERE p.is_featured = 1
                 LIMIT 4";
$featured_products_result = $conn->query($sql_featured);

// Query untuk mengambil produk terbaru (berdasarkan tanggal dibuat)
$sql_newest = "SELECT 
                   p.id, p.name, p.image_url,
                   (SELECT MIN(price) FROM product_variants WHERE product_id = p.id) as starting_price
               FROM products p
               ORDER BY p.created_at DESC
               LIMIT 4";
$newest_products_result = $conn->query($sql_newest);
?>

<div class="hero-section">
    <div class="container">
        <h1>Aroma Kemenangan Anda</h1>
        <p>Temukan parfum eksklusif yang mendefinisikan karakter dan gaya Anda.</p>
        <a href="shop.php" class="btn">Lihat Semua Koleksi</a>
    </div>
</div>

<div class="container section">
    <h2 class="section-title">Produk Unggulan Kami</h2>
    <div class="product-grid">
        <?php if ($featured_products_result->num_rows > 0): ?>
            <?php while($product = $featured_products_result->fetch_assoc()): ?>
                <div class="product-card">
                    <a href="product.php?id=<?php echo $product['id']; ?>">
                        <img src="assets/images/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                        <div class="product-info">
                            <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-price">
                                <?php echo "Mulai dari Rp " . number_format($product['starting_price'], 0, ',', '.'); ?>
                            </p>
                        </div>
                    </a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>Belum ada produk unggulan yang ditambahkan.</p>
        <?php endif; ?>
    </div>
</div>

<div class="container section">
    <h2 class="section-title">Koleksi Terbaru</h2>
    <div class="product-grid">
        <?php while($product = $newest_products_result->fetch_assoc()): ?>
            <div class="product-card">
                <a href="product.php?id=<?php echo $product['id']; ?>">
                    <img src="assets/images/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                    <div class="product-info">
                        <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="product-price">
                             <?php echo "Mulai dari Rp " . number_format($product['starting_price'], 0, ',', '.'); ?>
                        </p>
                    </div>
                </a>
            </div>
        <?php endwhile; ?>
    </div>
</div>


<?php
$conn->close();
require 'includes/footer.php';
?>