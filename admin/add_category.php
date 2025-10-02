<?php
require 'admin_header.php';
require '../includes/db_connection.php';

$error = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = trim($_POST['category_name']);

    if (empty($category_name)) {
        $error = "Nama kategori tidak boleh kosong.";
    } else {
        // Cek apakah kategori sudah ada
        $stmt_check = $conn->prepare("SELECT id FROM categories WHERE category_name = ?");
        $stmt_check->bind_param("s", $category_name);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $error = "Kategori dengan nama tersebut sudah ada.";
        } else {
            $stmt_insert = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
            $stmt_insert->bind_param("s", $category_name);
            if ($stmt_insert->execute()) {
                $success_message = "Kategori baru berhasil ditambahkan!";
            } else {
                $error = "Gagal menambahkan kategori.";
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}
?>

<h2>Tambah Kategori Baru</h2>

<?php
if ($error) echo '<div class="error-box"><p>' . $error . '</p></div>';
if ($success_message) echo '<div class="success-box"><p>' . $success_message . ' <a href="manage_categories.php">Kembali ke Daftar Kategori</a></p></div>';
?>

<form action="add_category.php" method="post">
    <div class="form-group">
        <label for="category_name">Nama Kategori</label>
        <input type="text" id="category_name" name="category_name" required>
    </div>
    <button type="submit" class="btn">Simpan Kategori</button>
</form>

<?php
$conn->close();
require '../includes/footer.php';
?>