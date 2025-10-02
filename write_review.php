<?php
$page_title = "Tulis Ulasan - VELIANSA";
require 'includes/header.php';
require 'includes/db_connection.php';

// --- GATEKEEPER ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($product_id <= 0 || $order_id <= 0) {
    header("Location: profile.php");
    exit();
}

// Cek apakah user sudah pernah mereview produk ini dari order ini
$stmt_check = $conn->prepare("SELECT id FROM testimonials WHERE user_id = ? AND product_id = ? AND order_id = ?");
$stmt_check->bind_param("iii", $user_id, $product_id, $order_id);
$stmt_check->execute();
if ($stmt_check->get_result()->num_rows > 0) {
    die("<div class='container'><p>Anda sudah pernah memberikan ulasan untuk produk ini dari pesanan tersebut.</p></div>");
}
$stmt_check->close();

// Ambil nama produk untuk ditampilkan
$product_name = $conn->query("SELECT name FROM products WHERE id = $product_id")->fetch_assoc()['name'];

// --- LOGIKA SUBMIT FORM ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    if ($rating >= 1 && $rating <= 5) {
        $stmt_insert = $conn->prepare("INSERT INTO testimonials (user_id, product_id, order_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $stmt_insert->bind_param("iiiis", $user_id, $product_id, $order_id, $rating, $comment);
        
        if ($stmt_insert->execute()) {
            echo "<div class='container' style='text-align:center; padding: 40px 0;'><h2>Terima kasih!</h2><p>Ulasan Anda telah kami simpan.</p><a href='product.php?id=$product_id' class='btn'>Lihat Ulasan Anda</a></div>";
            require 'includes/footer.php';
            exit();
        }
    }
}
?>

<div class="container page-header">
    <h1>Tulis Ulasan</h1>
    <h2>Untuk Produk: <?php echo htmlspecialchars($product_name); ?></h2>
</div>

<div class="container">
    <form action="write_review.php?product_id=<?php echo $product_id; ?>&order_id=<?php echo $order_id; ?>" method="post" class="checkout-form">
        <div class="form-group">
            <label>Rating Anda</label>
            <div class="rating-stars">
                <input type="radio" id="star5" name="rating" value="5" /><label for="star5" title="Sempurna">5</label>
                <input type="radio" id="star4" name="rating" value="4" /><label for="star4" title="Bagus">4</label>
                <input type="radio" id="star3" name="rating" value="3" /><label for="star3" title="Cukup">3</label>
                <input type="radio" id="star2" name="rating" value="2" /><label for="star2" title="Kurang">2</label>
                <input type="radio" id="star1" name="rating" value="1" /><label for="star1" title="Buruk">1</label>
            </div>
        </div>
        <div class="form-group">
            <label for="comment">Ulasan Anda (Opsional)</label>
            <textarea name="comment" id="comment" rows="5" placeholder="Bagaimana pendapat Anda tentang produk ini?"></textarea>
        </div>
        <button type="submit" class="btn">Kirim Ulasan</button>
    </form>
</div>

<?php
// Kita perlu modifikasi tabel testimonials, jadi kita tutup koneksi di sini
$conn->close();
require 'includes/footer.php';
?>