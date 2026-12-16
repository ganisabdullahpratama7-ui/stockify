
<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";
require_once "../../includes/activity_logger.php";

$errors = [];

// ambil ID barang dari URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    header("Location: index.php");
    exit;
}

// ambil data barang berdasarkan ID
$query = mysqli_prepare(
    $koneksi,
    "SELECT * FROM products WHERE id = ?"
);

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);
$result = mysqli_stmt_get_result($query);
$barang = mysqli_fetch_assoc($result);
mysqli_stmt_close($query);

if (!$barang) {
    header("Location: index.php?status=notfound");
    exit;
}

// ambil kategori
$category_query = mysqli_query(
    $koneksi,
    "SELECT id, category_name FROM categories ORDER BY category_name ASC"
);

if (!$category_query) {
    die("Gagal mengambil kategori.");
}

// sesi proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $product_code = trim($_POST['product_code'] ?? '');
    $product_name = trim($_POST['product_name'] ?? '');
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $unit = trim($_POST['unit'] ?? '');
    $minimum_stock = filter_var($_POST['minimum_stock'] ?? null, FILTER_VALIDATE_INT);

    if ($category_id <= 0) {
        $errors[] = "Kategori wajib dipilih.";
    }
    if ($product_code === '') {
        $errors[] = "Kode barang wajib diisi.";
    }
    if ($product_name === '') {
        $errors[] = "Nama barang wajib diisi.";
    }
    if ($stock === false || $stock < 0) {
        $errors[] = "Stok harus berupa angka 0 atau lebih.";
    }
    if ($unit === '') {
        $errors[] = "Satuan wajib diisi.";
    }
    if ($minimum_stock === false || $minimum_stock < 0) {
        $errors[] = "Stok minimum harus berupa angka 0 atau lebih.";
    }

    $check_category = mysqli_prepare(
        $koneksi,
        "SELECT id FROM categories WHERE id = ?"
    );

    mysqli_stmt_bind_param($check_category, "i", $category_id);
    mysqli_stmt_execute($check_category);

    $category_result = mysqli_stmt_get_result($check_category);

    if (mysqli_num_rows($category_result) === 0) {
        $errors[] = "Kategori tidak ditemukan.";
    }

    mysqli_stmt_close($check_category);

    // periksa apakah ada duplikasi kode barang
    $check_code = mysqli_prepare(
        $koneksi,
        "SELECT id FROM products WHERE product_code = ? AND id != ?"
    );

    mysqli_stmt_bind_param($check_code, "si", $product_code, $id);
    mysqli_stmt_execute($check_code);
    $code_result = mysqli_stmt_get_result($check_code);

    if (mysqli_num_rows($code_result) > 0) {
        $errors[] = "Kode barang sudah digunakan.";
    }

    mysqli_stmt_close($check_code);

    // sesi simpan perubahan
    if (empty($errors)) {
        $update_query = "UPDATE products SET
            category_id = ?,
            product_code = ?,
            product_name = ?,
            stock = ?,
            unit = ?,
            minimum_stock = ?
            WHERE id = ?";

        $stmt = mysqli_prepare($koneksi, $update_query);

        mysqli_stmt_bind_param(
            $stmt,
            "issisii",
            $category_id,
            $product_code,
            $product_name,
            $stock,
            $unit,
            $minimum_stock,
            $id
        );

        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            // Ambil ID admin
            $user_id = getCurrentUserId($koneksi);
            // Catat aktivitas UPDATE
            if ($user_id) {
                $activity = "Mengubah data barang: " .
                            $product_name .
                            " (Kode: " . $product_code . ")";

                if (!logActivity($koneksi, $user_id, $activity)) {
                    error_log("Gagal mencatat aktivitas UPDATE barang.");
                }
            }
            // Redirect setelah berhasil
            header("Location: index.php?status=updated");
            exit;
        } else {
            $errors[] = "Gagal memperbarui data barang.";
            mysqli_stmt_close($stmt);
        }

    }

    $barang['category_id'] = $category_id;
    $barang['product_code'] = $product_code;
    $barang['product_name'] = $product_name;
    $barang['stock'] = $_POST['stock'];
    $barang['unit'] = $unit;
    $barang['minimum_stock'] = $_POST['minimum_stock'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - Stockify</title>

    <link rel="stylesheet" href="../../assets/css/style.css?v=1">
</head>
<body>
<div class="app-container">
    <?php include "../../includes/sidebar.php"; ?>
    <main class="main-content">
        <?php include "../../includes/navbar.php"; ?>
        <div class="content">
            <div class="page-heading">
                <div>
                    <h1>Edit Barang</h1>
                    <p>Perbarui informasi barang inventaris.</p>
                </div>
            </div>
            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <div class="form-card">
                <div class="form-header">
                    <h3>Informasi Barang</h3>
                    <p>Ubah informasi barang sesuai kebutuhan.</p>
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label for="category_id">Kategori Barang</label>
                        <select name="category_id" id="category_id" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php while ($category = mysqli_fetch_assoc($category_query)): ?>
                                <option
                                    value="<?= $category['id']; ?>"
                                    <?= $barang['category_id'] == $category['id'] ? 'selected' : ''; ?>
                                >
                                    <?= htmlspecialchars($category['category_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="product_code">Kode Barang</label>
                        <input
                            type="text"
                            name="product_code"
                            id="product_code"
                            value="<?= htmlspecialchars($barang['product_code']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="product_name">Nama Barang</label>
                        <input
                            type="text"
                            name="product_name"
                            id="product_name"
                            value="<?= htmlspecialchars($barang['product_name']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="stock">Jumlah Stok</label>
                        <input
                            type="number"
                            name="stock"
                            id="stock"
                            min="0"
                            value="<?= htmlspecialchars((string) $barang['stock']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="unit">Satuan</label>
                        <input
                            type="text"
                            name="unit"
                            id="unit"
                            value="<?= htmlspecialchars($barang['unit']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="minimum_stock">Stok Minimum</label>
                        <input
                            type="number"
                            name="minimum_stock"
                            id="minimum_stock"
                            min="0"
                            value="<?= htmlspecialchars((string) $barang['minimum_stock']); ?>"
                            required
                        >
                    </div>

                    <div class="form-actions">
                        <a href="index.php" class="cancel-btn">
                            Batal
                        </a>
                        <button type="submit" class="submit-btn">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
</body>
</html>
