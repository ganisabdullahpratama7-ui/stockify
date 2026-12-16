<?php

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Memastikan akun memiliki role admin
if ($_SESSION['role'] !== 'admin') {
    die("Akses ditolak!");
}

?>