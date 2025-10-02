<?php
$page_title = "Etalase - VELIANSA";
require 'includes/header.php';
require 'includes/db_connection.php';

// --- PENGATURAN PAGINATION ---
$items_per_page = 8; // Tampilkan 8 produk per halaman
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}

// --- LOGIKA PENCARIAN & FILTER (Sama seperti sebelumnya) ---
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$categories_result = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");

// Bangun klausa WHERE dan parameter untuk kedua query (COUNT dan SELECT)
$where_clause = " WHERE 1=1";
$params = [];
$types = '';

if (!empty($search_term)) {
    $where_clause .= " AND p.name LIKE ?";
    $types .= 's';
    $params[] = "%" . $search_term . "%";
}
if ($category_filter > 0) {
    $where_clause .= " AND p.category_id = ?";
    $types .= 'i';
    $params[] = $category_filter;
}

// --- LANGKAH BARU 1: HITUNG TOTAL PRODUK ---
// Query ini untuk menghitung total produk yang cocok dengan filter untuk pagination
$sql_count = "SELECT COUNT(p.id) as total FROM products p" . $where_clause;
$stmt_count = $conn->prepare($sql_count);
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$total_products = $stmt_count->get_result()->fetch_assoc()['total'];
$stmt_count->close();

// --- LANGKAH BARU 2: HITUNG TOTAL HALAMAN & OFFSET ---
$total_pages = ceil($total_products / $items_per_page);
$offset = ($current_page - 1) * $items_per_page;

// --- MODIFIKASI QUERY UTAMA: TAMBAHKAN LIMIT & OFFSET ---
$sql_products = "SELECT 
                    p.id, p.name, p.image_url,
                    (SELECT MIN(price) FROM product_variants WHERE product_id = p.id) as starting_price
                 FROM products p" . $where_clause . " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";

// Tambahkan parameter LIMIT dan OFFSET ke array params
$types .= 'ii';
$params[] = $items_per_page;
$params[] = $offset;

$stmt_products = $conn->prepare($sql_products);
$stmt_products->bind_param($types, ...$params);
$stmt_products->execute();
$result = $stmt_products->get_result();
?>

<div class="shop-header">
    <div class="container">
        <h1>Etalase Parfum</h1>
        <p>Temukan aroma yang sempurna untuk Anda.</p>
    </div>
</div>

<div class="container">
    <div class="filter-bar">
        <form action="shop.php" method="get">
            <input type="text" name="search" placeholder="Cari nama parfum..." value="<?php echo htmlspecialchars($search_term); ?>">
            <select name="category">
                <option value="0">Semua Kategori</option>
                <?php mysqli_data_seek($categories_result, 0); // Reset pointer result set ?>
                <?php while($category = $categories_result->fetch_assoc()): ?>
                    <option value="<?php echo $category['id']; ?>" <?php echo ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['category_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="btn">Cari</button>
            <a href="shop.php" class="btn-secondary">Reset</a>
        </form>
    </div>

    <div class="product-grid">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while($product = $result->fetch_assoc()): ?>
                <div class="product-card">
                    <a href="product.php?id=<?php echo $product['id']; ?>">
                        <img src="assets/images/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                        <div class="product-info">
                            <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-price">
                                <?php echo "Mulai dari Rp " . number_format($product['starting_price'] ?? 0, 0, ',', '.'); ?>
                            </p>
                        </div>
                    </a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="grid-column: 1 / -1; text-align: center;">Produk yang Anda cari tidak ditemukan.</p>
        <?php endif; ?>
    </div>

    <div class="pagination">
        <?php
        // Bangun query string untuk link pagination agar filter tetap aktif
        $query_string = http_build_query(['search' => $search_term, 'category' => $category_filter]);

        if ($total_pages > 1):
            // Tombol Previous
            if ($current_page > 1): ?>
                <a href="shop.php?page=<?php echo $current_page - 1; ?>&<?php echo $query_string; ?>">&laquo;</a>
            <?php endif;

            // Link halaman
            for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="shop.php?page=<?php echo $i; ?>&<?php echo $query_string; ?>" class="<?php echo ($i == $current_page) ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor;

            // Tombol Next
            if ($current_page < $total_pages): ?>
                <a href="shop.php?page=<?php echo $current_page + 1; ?>&<?php echo $query_string; ?>">&raquo;</a>
            <?php endif;
        endif;
        ?>
    </div>
</div>

<?php
$stmt_products->close();
$conn->close();
require 'includes/footer.php';
?>