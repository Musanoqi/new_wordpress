<?php
// Wajib ada di setiap halaman yang membutuhkan session
session_start();

// Jika pengguna sudah login, redirect ke halaman profil
if (isset($_SESSION['user_id'])) {
    header("Location: profile.php");
    exit();
}

require 'includes/db_connection.php';

$error = '';
$success_message = '';

// Cek apakah ada pesan sukses dari halaman registrasi
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    // Hapus pesan setelah ditampilkan agar tidak muncul lagi
    unset($_SESSION['success_message']);
}


// Cek jika form sudah di-submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Email dan password harus diisi.";
    } else {
        // Cari user berdasarkan email
        $stmt = $conn->prepare("SELECT id, full_name, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verifikasi password yang diinput dengan hash di database
            if (password_verify($password, $user['password'])) {
                // Jika password cocok, login berhasil!
                
                // Regenerasi session ID untuk keamanan (mencegah session fixation)
                session_regenerate_id(true);

                // Simpan data pengguna ke dalam session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];

                // Redirect ke halaman profil
                header("Location: profile.php");
                exit();
            } else {
                // Jika password tidak cocok
                $error = "Email atau password yang Anda masukkan salah.";
            }
        } else {
            // Jika email tidak ditemukan
            $error = "Email atau password yang Anda masukkan salah.";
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
    <title>Login - VELIANSA</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="form-container">
        <h2>Login ke Akun Anda</h2>
        <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>

        <?php
        // Tampilkan pesan error jika ada
        if (!empty($error)) {
            echo '<div class="error-box"><p>' . htmlspecialchars($error) . '</p></div>';
        }
        // Tampilkan pesan sukses dari registrasi jika ada
        if (!empty($success_message)) {
            echo '<div class="success-box"><p>' . htmlspecialchars($success_message) . '</p></div>';
        }
        ?>

        <form action="login.php" method="post">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Login</button>
        </form>
    </div>
</body>
</html>