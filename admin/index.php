<?php
require 'admin_header.php'; // Panggil header
require '../includes/db_connection.php'; // Panggil koneksi database

// Ambil semua data produk dari database
// Kita akan JOIN dengan tabel categories untuk mendapatkan nama kategori
$sql = "SELECT p.id, p.name, p.image_url, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.created_at DESC";
$result = $conn->query($sql);
?>

<h2>Manajemen Produk</h2>
<p>Ini adalah daftar semua produk di toko Anda.</p>
<a href="add_product.php" class="btn">Tambah Produk Baru</a>

<hr>

<table class="product-table">
    <thead>
        <tr>
            <th>Gambar</th>
            <th>Nama Produk</th>
            <th>Kategori</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($product = $result->fetch_assoc()): ?>
                <tr>
                    <td><img src="../assets/images/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" width="80"></td>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                    <td><?php echo htmlspecialchars($product['category_name'] ?? 'Tidak ada kategori'); ?></td>
                    <td>
                        <a href="edit_product.php?id=<?php echo $product['id']; ?>">Edit</a> |
                        <a href="delete_product.php?id=<?php echo $product['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?');">Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="4">Belum ada produk. Silakan tambahkan produk baru.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$conn->close();
require '../includes/footer.php'; // Nanti kita bisa buat admin_footer.php
?>