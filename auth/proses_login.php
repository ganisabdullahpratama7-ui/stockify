
<?php

require_once "../config/koneksi.php";

// Memastikan request berasal dari form POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

// Mengambil input
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi input
if ($username === '' || $password === '') {
    header("Location: login.php?error=1");
    exit;
}

$query = "SELECT * FROM users WHERE username = ?";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);


// Memeriksa password
if (
    $user &&
    password_verify($password, $user['password'])
) {

    // Membuat ID session baru
    session_regenerate_id(true);

    // Menyimpan identitas admin
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];

    header("Location: ../pages/dashboard.php");
    exit;

} else {

    header("Location: login.php?error=1");
    exit;

}

mysqli_stmt_close($stmt);

?>
