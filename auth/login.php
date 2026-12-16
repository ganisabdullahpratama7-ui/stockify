
<?php
require_once "../config/koneksi.php";

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../pages/dashboard.php");
    exit;
}

$error = isset($_GET['error']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Stockify</title>
</head>
<body>
    <h2>Stockify</h2>
    <h3>Login Administrator</h3>

    <?php if ($error): ?>
        <p style="color: red;">
            Username atau password salah!
        </p>
    <?php endif; ?>

    <form action="proses_login.php" method="POST">

        <div>
            <label>Username</label>
            <input type="text" name="username" required>
        </div>
        <br>
        <div>
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <br>
        <button type="submit">Login</button>
    </form>
</body>
</html>
