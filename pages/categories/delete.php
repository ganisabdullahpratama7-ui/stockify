<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";
require_once "../../includes/activity_logger.php";

// DELETE hanya boleh menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Mengambil ID kategori dari form
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

// Validasi ID kategori
if (!$id || $id <= 0) {
    header("Location: index.php?status=invalid");
    exit;
}

// Mengambil data kategori sebelum dihapus
$check = mysqli_prepare(
    $koneksi,
    "SELECT id, category_name FROM categories WHERE id = ?"
);

mysqli_stmt_bind_param($check, "i", $id);
mysqli_stmt_execute($check);

$result = mysqli_stmt_get_result($check);
$kategori = mysqli_fetch_assoc($result);

mysqli_stmt_close($check);

// Jika kategori tidak ditemukan
if (!$kategori) {
    header("Location: index.php?status=notfound");
    exit;
}

// Mengecek apakah kategori masih digunakan oleh barang
$check_product = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS total FROM products WHERE category_id = ?"
);

mysqli_stmt_bind_param($check_product, "i", $id);
mysqli_stmt_execute($check_product);

$result_product = mysqli_stmt_get_result($check_product);
$data_product = mysqli_fetch_assoc($result_product);

mysqli_stmt_close($check_product);

// Jika masih digunakan, batalkan penghapusan
if ($data_product['total'] > 0) {
    header("Location: index.php?status=in_use");
    exit;
}

// Menyiapkan query DELETE kategori
$query = "DELETE FROM categories WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $query);

mysqli_stmt_bind_param($stmt, "i", $id);

try {

    // Menjalankan DELETE
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {

        // Mengambil ID admin yang sedang login
        $user_id = getCurrentUserId($koneksi);

        // Mencatat aktivitas penghapusan kategori
        if ($user_id) {
            $activity = "Menghapus kategori: " .
                        $kategori['category_name'];

            if (!logActivity($koneksi, $user_id, $activity)) {
                error_log("Gagal mencatat aktivitas DELETE kategori.");
            }
        }

        mysqli_stmt_close($stmt);

        header("Location: index.php?status=deleted");
        exit;

    } else {

        mysqli_stmt_close($stmt);

        header("Location: index.php?status=notfound");
        exit;
    }

} catch (mysqli_sql_exception $e) {

    // Error 1451 berarti kategori masih digunakan tabel lain
    if ($e->getCode() == 1451) {

        mysqli_stmt_close($stmt);

        header("Location: index.php?status=in_use");
        exit;

    } else {

        // Mencatat error lainnya ke error log
        error_log($e->getMessage());

        mysqli_stmt_close($stmt);

        header("Location: index.php?status=error");
        exit;
    }
}

?>