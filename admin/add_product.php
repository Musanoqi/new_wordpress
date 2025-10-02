<?php
require 'admin_header.php';
require '../includes/db_connection.php';

$errors = [];
$success_message = '';

// Ambil data kategori untuk dropdown
$categories_result = $conn->query("SELECT * FROM categories");

// Logika untuk memproses form saat disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil data dari form
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $category_id = $_POST['category_id'];
    $size = trim($_POST['size']);
    $price = trim($_POST['price']);
    $stock = trim($_POST['stock']);
    
    // Validasi dasar
    if (empty($name) || empty($description) || empty($size) || empty($price) || empty($stock)) {
        $errors[] = "Semua field teks harus diisi.";
    }

    // --- LOGIKA UPLOAD GAMBAR ---
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/images/products/";
        $image_name = time() . '_' . basename($_FILES["image"]["name"]); // Buat nama file unik
        $target_file = $target_dir . $image_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Cek apakah file adalah gambar asli
        if (getimagesize($_FILES["image"]["tmp_name"])) {
            // Cek tipe file
            if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg") {
                $errors[] = "Maaf, hanya file JPG, JPEG, & PNG yang diizinkan.";
            } else {
                // Pindahkan file ke folder tujuan
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                    $image_url = $image_name;
                } else {
                    $errors[] = "Maaf, terjadi error saat mengupload file.";
                }
            }
        } else {
            $errors[] = "File bukan gambar.";
        }
    } else {
        $errors[] = "Gambar produk wajib diupload.";
    }

    // Jika tidak ada error, masukkan ke database
    if (empty($errors)) {
        // Mulai transaksi database
        $conn->begin_transaction();
        
        try {
            // 1. Insert ke tabel 'products'
            $stmt1 = $conn->prepare("INSERT INTO products (name, description, category_id, image_url) VALUES (?, ?, ?, ?)");
            $stmt1->bind_param("ssis", $name, $description, $category_id, $image_url);
            $stmt1->execute();
            $product_id = $stmt1->insert_id; // Ambil ID produk yang baru saja dibuat
            $stmt1->close();

            // 2. Insert ke tabel 'product_variants'
            $stmt2 = $conn->prepare("INSERT INTO product_variants (product_id, size, price, stock) VALUES (?, ?, ?, ?)");
            $stmt2->bind_param("isdi", $product_id, $size, $price, $stock);
            $stmt2->execute();
            $stmt2->close();
            
            // Jika semua berhasil, commit transaksi
            $conn->commit();
            $success_message = "Produk berhasil ditambahkan!";

        } catch (Exception $e) {
            // Jika ada error, batalkan semua perubahan
            $conn->rollback();
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<h2>Tambah Produk Baru</h2>

<?php
if (!empty($errors)) {
    echo '<div class="error-box">';
    foreach ($errors as $error) echo "<p>$error</p>";
    echo '</div>';
}
if ($success_message) {
    echo '<div class="success-box"><p>' . $success_message . '</p></div>';
}
?>

<form action="add_product.php" method="post" enctype="multipart/form-data">
    <div class="form-group">
        <label for="name">Nama Produk</label>
        <input type="text" id="name" name="name" required>
    </div>
    <div class="form-group">
        <label for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="5" required></textarea>
    </div>
    <div class="form-group">
        <label for="category_id">Kategori</label>
        <select id="category_id" name="category_id" required>
            <option value="">-- Pilih Kategori --</option>
            <?php while($category = $categories_result->fetch_assoc()): ?>
                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></option>
            <?php endwhile; ?>
        </select>
        </div>
    <div class="form-group">
        <label for="image">Gambar Produk</label>
        <input type="file" id="image" name="image" required>
    </div>
    <hr>
    <h4>Varian Produk (Ukuran & Harga)</h4>
    <p>Untuk saat ini, kita tambahkan satu varian dulu per produk.</p>
    <div class="form-group">
        <label for="size">Ukuran (cth: 50ml)</label>
        <input type="text" id="size" name="size" required>
    </div>
    <div class="form-group">
        <label for="price">Harga (cth: 150000)</label>
        <input type="number" id="price" name="price" step="500" required>
    </div>
    <div class="form-group">
        <label for="stock">Stok</label>
        <input type="number" id="stock" name="stock" required>
    </div>

    <button type="submit" class="btn">Simpan Produk</button>
</form>

<?php
$conn->close();
require '../includes/footer.php';
?>