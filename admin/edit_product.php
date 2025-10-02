<?php
require 'admin_header.php';
require '../includes/db_connection.php';

$errors = [];
$success_message = '';

// Ambil ID produk dari URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id === 0) {
    header("Location: index.php"); // Jika tidak ada ID, kembali ke dashboard
    exit();
}

// --- LOGIKA UNTUK MEMPROSES FORM SAAT DISIMPAN (METHOD POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil semua data dari form
    $variant_id = (int)$_POST['variant_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $category_id = (int)$_POST['category_id'];
    $size = trim($_POST['size']);
    $price = trim($_POST['price']);
    $stock = (int)$_POST['stock'];
    $current_image = $_POST['current_image'];

    // Handle upload gambar baru (jika ada)
    $image_url = $current_image;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/images/products/";
        $image_name = time() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_url = $image_name;
            // Hapus gambar lama jika gambar baru berhasil diupload
            if ($current_image && file_exists($target_dir . $current_image)) {
                unlink($target_dir . $current_image);
            }
        } else {
            $errors[] = "Gagal mengupload gambar baru.";
        }
    }

    // Update data ke database jika tidak ada error
    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            // Update tabel 'products'
            $stmt1 = $conn->prepare("UPDATE products SET name = ?, description = ?, category_id = ?, image_url = ? WHERE id = ?");
            $stmt1->bind_param("ssisi", $name, $description, $category_id, $image_url, $product_id);
            $stmt1->execute();
            $stmt1->close();

            // Update tabel 'product_variants'
            $stmt2 = $conn->prepare("UPDATE product_variants SET size = ?, price = ?, stock = ? WHERE id = ?");
            $stmt2->bind_param("sdii", $size, $price, $stock, $variant_id);
            $stmt2->execute();
            $stmt2->close();

            $conn->commit();
            $success_message = "Produk berhasil diperbarui!";
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// --- LOGIKA UNTUK MENGAMBIL DATA PRODUK DARI DB (METHOD GET) ---
// Query untuk mengambil data gabungan dari product dan variant-nya
$stmt = $conn->prepare("SELECT p.*, pv.id as variant_id, pv.size, pv.price, pv.stock 
                        FROM products p 
                        JOIN product_variants pv ON p.id = pv.product_id 
                        WHERE p.id = ? LIMIT 1");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    echo "<div class='container'><p>Produk tidak ditemukan.</p></div>";
    exit();
}

// Ambil semua kategori untuk dropdown
$categories_result = $conn->query("SELECT * FROM categories");

?>

<h2>Edit Produk: <?php echo htmlspecialchars($product['name']); ?></h2>

<?php
if (!empty($errors)) {
    echo '<div class="error-box">';
    foreach ($errors as $error) echo "<p>$error</p>";
    echo '</div>';
}
if ($success_message) {
    echo '<div class="success-box"><p>' . $success_message . ' <a href="index.php">Kembali ke Dashboard</a></p></div>';
}
?>

<form action="edit_product.php?id=<?php echo $product_id; ?>" method="post" enctype="multipart/form-data">
    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
    <input type="hidden" name="variant_id" value="<?php echo $product['variant_id']; ?>">
    <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($product['image_url']); ?>">

    <div class="form-group">
        <label for="name">Nama Produk</label>
        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
    </div>
    <div class="form-group">
        <label for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="5" required><?php echo htmlspecialchars($product['description']); ?></textarea>
    </div>
    <div class="form-group">
        <label for="category_id">Kategori</label>
        <select id="category_id" name="category_id" required>
            <?php while($category = $categories_result->fetch_assoc()): ?>
                <option value="<?php echo $category['id']; ?>" <?php echo ($product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($category['category_name']); ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="image">Ganti Gambar Produk (Opsional)</label>
        <p>Gambar saat ini: <img src="../assets/images/products/<?php echo htmlspecialchars($product['image_url']); ?>" width="100"></p>
        <input type="file" id="image" name="image">
    </div>
    <hr>
    <h4>Varian Produk</h4>
    <div class="form-group">
        <label for="size">Ukuran</label>
        <input type="text" id="size" name="size" value="<?php echo htmlspecialchars($product['size']); ?>" required>
    </div>
    <div class="form-group">
        <label for="price">Harga</label>
        <input type="number" id="price" name="price" step="500" value="<?php echo htmlspecialchars($product['price']); ?>" required>
    </div>
    <div class="form-group">
        <label for="stock">Stok</label>
        <input type="number" id="stock" name="stock" value="<?php echo htmlspecialchars($product['stock']); ?>" required>
    </div>

    <button type="submit" class="btn">Simpan Perubahan</button>
</form>

<?php
$conn->close();
require '../includes/footer.php';
?>