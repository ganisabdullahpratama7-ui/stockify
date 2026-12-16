<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";
require_once "../../includes/activity_logger.php";

// Pastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Mengambil ID barang
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

// Validasi ID
if (!$id || $id <= 0) {
    header("Location: index.php?status=invalid");
    exit;
}

// Mengambil data barang sebelum dihapus
$check_query = mysqli_prepare(
    $koneksi,
    "SELECT id, product_name, product_code
     FROM products
     WHERE id = ?"
);

mysqli_stmt_bind_param($check_query, "i", $id);
mysqli_stmt_execute($check_query);

$result = mysqli_stmt_get_result($check_query);
$barang = mysqli_fetch_assoc($result);

mysqli_stmt_close($check_query);

// Jika barang tidak ditemukan
if (!$barang) {
    header("Location: index.php?status=notfound");
    exit;
}

// Mengecek riwayat barang masuk dan keluar
$check_transaction = mysqli_prepare(
    $koneksi,
    "SELECT
        (SELECT COUNT(*) FROM stock_in WHERE product_id = ?) AS total_in,
        (SELECT COUNT(*) FROM stock_out WHERE product_id = ?) AS total_out"
);

mysqli_stmt_bind_param(
    $check_transaction,
    "ii",
    $id,
    $id
);

mysqli_stmt_execute($check_transaction);

$result_transaction = mysqli_stmt_get_result($check_transaction);
$transaction = mysqli_fetch_assoc($result_transaction);

mysqli_stmt_close($check_transaction);

// Jika barang masih memiliki riwayat transaksi
if ($transaction['total_in'] > 0 || $transaction['total_out'] > 0) {
    header("Location: index.php?status=in_use");
    exit;
}

// Menyiapkan query DELETE
$delete_query = mysqli_prepare(
    $koneksi,
    "DELETE FROM products WHERE id = ?"
);

mysqli_stmt_bind_param($delete_query, "i", $id);

try {

    // Menjalankan DELETE
    mysqli_stmt_execute($delete_query);

    if (mysqli_stmt_affected_rows($delete_query) > 0) {

        // Mengambil ID admin
        $user_id = getCurrentUserId($koneksi);

        // Mencatat aktivitas DELETE
        if ($user_id) {
            $activity = "Menghapus barang: " .
                        $barang['product_name'] .
                        " (Kode: " . $barang['product_code'] . ")";

            if (!logActivity($koneksi, $user_id, $activity)) {
                error_log("Gagal mencatat aktivitas DELETE barang.");
            }
        }

        mysqli_stmt_close($delete_query);

        header("Location: index.php?status=deleted");
        exit;

    } else {

        mysqli_stmt_close($delete_query);

        header("Location: index.php?status=notfound");
        exit;
    }

} catch (mysqli_sql_exception $e) {

    // Error 1451 = barang masih digunakan tabel lain
    if ($e->getCode() == 1451) {

        mysqli_stmt_close($delete_query);

        header("Location: index.php?status=in_use");
        exit;

    } else {

        // Mencatat error lainnya
        error_log($e->getMessage());

        mysqli_stmt_close($delete_query);

        header("Location: index.php?status=error");
        exit;
    }
}

?>