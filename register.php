<?php
// Memulai session untuk menyimpan pesan feedback
session_start();

// Memanggil file koneksi database
require 'includes/db_connection.php';

// Array untuk menyimpan pesan error
$errors = [];

// Cek jika form sudah di-submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Ambil dan bersihkan data dari form
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 2. Validasi Input
    if (empty($full_name)) {
        $errors[] = "Nama lengkap harus diisi.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password minimal harus 8 karakter.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Konfirmasi password tidak cocok.";
    }

    // Cek apakah email sudah terdaftar di database
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = "Email ini sudah terdaftar. Silakan gunakan email lain.";
        }
        $stmt->close();
    }
    
    // 3. Jika tidak ada error, proses data
    if (empty($errors)) {
        // HASH password demi keamanan! Jangan simpan password mentah.
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Siapkan statement SQL untuk memasukkan data (menggunakan prepared statements untuk keamanan)
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $full_name, $email, $hashed_password);

        // Eksekusi statement
        if ($stmt->execute()) {
            // Jika berhasil, kirim pesan sukses dan redirect ke halaman login
            $_SESSION['success_message'] = "Pendaftaran berhasil! Silakan login.";
            header("Location: login.php");
            exit();
        } else {
            $errors[] = "Terjadi kesalahan. Silakan coba lagi.";
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - VELIANSA</title>
    <link rel="stylesheet" href="assets/css/style.css"> 
</head>
<body>
    <div class="form-container">
        <h2>Buat Akun Baru</h2>
        <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>

        <?php
        // Tampilkan pesan error jika ada
        if (!empty($errors)) {
            echo '<div class="error-box">';
            foreach ($errors as $error) {
                echo '<p>' . htmlspecialchars($error) . '</p>';
            }
            echo '</div>';
        }
        ?>

        <form action="register.php" method="post">
            <div class="form-group">
                <label for="full_name">Nama Lengkap</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="8" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn">Daftar</button>
        </form>
    </div>
</body>
</html>