<?php
$page_title = "Edit Profil - VELIANSA";
require 'includes/header.php';
require 'includes/db_connection.php';

// Gatekeeper: pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// Inisialisasi variabel pesan
$profile_message = '';
$password_message = '';
$profile_error = '';
$password_error = '';

// --- LOGIKA 1: UPDATE PROFIL ---
if (isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone_number = trim($_POST['phone_number']);
    $address = trim($_POST['address']);

    if (empty($full_name) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $profile_error = "Nama lengkap dan email valid harus diisi.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone_number = ?, address = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $full_name, $email, $phone_number, $address, $user_id);
        if ($stmt->execute()) {
            // Update nama di session agar langsung berubah di header
            $_SESSION['full_name'] = $full_name;
            $profile_message = "Profil berhasil diperbarui!";
        } else {
            $profile_error = "Gagal memperbarui profil.";
        }
        $stmt->close();
    }
}

// --- LOGIKA 2: UBAH PASSWORD ---
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Ambil hash password saat ini dari DB
    $stmt_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt_pass->bind_param("i", $user_id);
    $stmt_pass->execute();
    $result = $stmt_pass->get_result();
    $user = $result->fetch_assoc();
    $hashed_password_from_db = $user['password'];
    $stmt_pass->close();

    // Verifikasi password saat ini
    if (!password_verify($current_password, $hashed_password_from_db)) {
        $password_error = "Password saat ini salah.";
    } elseif (strlen($new_password) < 8) {
        $password_error = "Password baru minimal harus 8 karakter.";
    } elseif ($new_password !== $confirm_password) {
        $password_error = "Konfirmasi password baru tidak cocok.";
    } else {
        // Hash password baru dan update ke DB
        $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt_update_pass = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt_update_pass->bind_param("si", $new_hashed_password, $user_id);
        if ($stmt_update_pass->execute()) {
            $password_message = "Password berhasil diubah!";
        } else {
            $password_error = "Gagal mengubah password.";
        }
        $stmt_update_pass->close();
    }
}

// Ambil data user terkini untuk ditampilkan di form
$stmt_user = $conn->prepare("SELECT full_name, email, phone_number, address FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();
?>

<div class="container page-header">
    <h1>Edit Profil & Password</h1>
</div>

<div class="container checkout-layout">
    <div class="billing-details">
        <h3>Ubah Detail Profil</h3>
        <?php if ($profile_message) echo '<div class="success-box"><p>' . $profile_message . '</p></div>'; ?>
        <?php if ($profile_error) echo '<div class="error-box"><p>' . $profile_error . '</p></div>'; ?>
        
        <form action="edit_profile.php" method="post">
            <div class="form-group">
                <label for="full_name">Nama Lengkap</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
            </div>
            <div class="form-group">
                <label for="phone_number">Nomor Telepon</label>
                <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user_data['phone_number']); ?>">
            </div>
            <div class="form-group">
                <label for="address">Alamat</label>
                <textarea id="address" name="address" rows="4"><?php echo htmlspecialchars($user_data['address']); ?></textarea>
            </div>
            <button type="submit" name="update_profile" class="btn">Simpan Perubahan Profil</button>
        </form>
    </div>

    <div class="billing-details">
        <h3>Ubah Password</h3>
        <?php if ($password_message) echo '<div class="success-box"><p>' . $password_message . '</p></div>'; ?>
        <?php if ($password_error) echo '<div class="error-box"><p>' . $password_error . '</p></div>'; ?>

        <form action="edit_profile.php" method="post">
            <div class="form-group">
                <label for="current_password">Password Saat Ini</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <div class="form-group">
                <label for="new_password">Password Baru</label>
                <input type="password" id="new_password" name="new_password" minlength="8" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password Baru</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" name="change_password" class="btn">Ubah Password</button>
        </form>
    </div>
</div>


<?php
$conn->close();
require 'includes/footer.php';
?>