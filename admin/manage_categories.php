<?php
require 'admin_header.php';
require '../includes/db_connection.php';

// Ambil semua kategori dari database
$sql = "SELECT * FROM categories ORDER BY category_name ASC";
$result = $conn->query($sql);
?>

<h2>Manajemen Kategori</h2>
<p>Kelola kategori untuk produk Anda.</p>
<a href="add_category.php" class="btn">Tambah Kategori Baru</a>

<hr>

<table class="cart-table">
    <thead>
        <tr>
            <th>ID Kategori</th>
            <th>Nama Kategori</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($category = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $category['id']; ?></td>
                    <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                    <td>
                        <a href="edit_category.php?id=<?php echo $category['id']; ?>">Edit</a> |
                        <a href="delete_category.php?id=<?php echo $category['id']; ?>" onclick="return confirm('Menghapus kategori juga akan menghapus hubungannya dengan produk yang ada. Lanjutkan?');">Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="3">Belum ada kategori.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$conn->close();
require '../includes/footer.php';
?>