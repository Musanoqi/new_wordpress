<?php
// Selalu mulai session di awal
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'VELIANSA'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container">
            <a href="index.php" class="logo">VELIANSA</a>
            <nav class="main-nav">
                <a href="index.php">Home</a>
                <a href="shop.php">Etalase</a>
                <a href="about.php">Tentang Kami</a>
                <a href="contact.php">Kontak</a>
            </nav>
            <nav class="user-nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="profile.php">Profil Saya</a>
                    <a href="cart.php">Keranjang</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="main-content"></main>