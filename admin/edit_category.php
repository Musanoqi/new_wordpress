<?php
require 'admin_header.php';
require '../includes/db_connection.php';

$error = '';
$success_message = '';
$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($category_id === 0) {
    header("Location: manage_categories.php");
    exit();
}

// Logika untuk memproses form saat disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_category_name = trim($_POST['category_name']);
    $id_to_update = (int)$_POST['id'];

    if (empty($new_category_name)) {
        $error = "Nama kategori tidak boleh kosong.";
    } else {
        $stmt = $conn->prepare("UPDATE categories SET category_name = ? WHERE id = ?");
        $stmt->bind_param("si", $new_category_name, $id_to_update);
        if ($stmt->execute()) {
            $success_message = "Kategori berhasil diperbarui!";
        } else {
            $error = "Gagal memperbarui kategori.";
        }
        $stmt->close();
    }
}

// Ambil data kategori saat ini untuk ditampilkan di form
$stmt_select = $conn->prepare("SELECT * FROM categories WHERE id = ?");
$stmt_select->bind_param("i", $category_id);
$stmt_select->execute();
$result = $stmt_select->get_result();
$category = $result->fetch_assoc();
if (!$category) {
    echo "<div class='container'><p>Kategori tidak ditemukan.</p></div>";
    exit();
}
$stmt_select->close();

?>

<h2>Edit Kategori</h2>

<?php
if ($error) echo '<div class="error-box"><p>' . $error . '</p></div>';
if ($success_message) echo '<div class="success-box"><p>' . $success_message . ' <a href="manage_categories.php">Kembali ke Daftar Kategori</a></p></div>';
?>

<form action="edit_category.php?id=<?php echo $category_id; ?>" method="post">
    <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
    <div class="form-group">
        <label for="category_name">Nama Kategori</label>
        <input type="text" id="category_name" name="category_name" value="<?php echo htmlspecialchars($category['category_name']); ?>" required>
    </div>
    <button type="submit" class="btn">Update Kategori</button>
</form>

<?php
$conn->close();
require '../includes/footer.php';
?>