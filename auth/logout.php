<?php

// ========================================
// PROSES LOGOUT ADMIN
// Mengakhiri session dan menghapus data login
// ========================================

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Menghapus seluruh data session
$_SESSION = [];

// Menghapus session dari server
session_destroy();

// Mengarahkan admin ke halaman login
header("Location: /stockify/auth/login.php");
exit;

?>