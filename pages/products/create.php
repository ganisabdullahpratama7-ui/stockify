<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";
require_once "../../includes/activity_logger.php";

$errors = [];

$category_query = "SELECT id, category_name FROM categories ORDER BY category_name ASC";
$category_result = mysqli_query($koneksi, $category_query);

if (!$category_result) {
    die("Gagal mengambil kategori: " . mysqli_error($koneksi));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $product_code = trim($_POST['product_code'] ?? '');
    $product_name = trim($_POST['product_name'] ?? '');
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $unit = trim($_POST['unit'] ?? '');
    $minimum_stock = filter_var($_POST['minimum_stock'] ?? null, FILTER_VALIDATE_INT);

    // Validasi input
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

    // Pastikan kategori benar-benar tersedia
    $check_category = mysqli_prepare(
        $koneksi,
        "SELECT id FROM categories WHERE id = ?"
    );

    mysqli_stmt_bind_param($check_category, "i", $category_id);
    mysqli_stmt_execute($check_category);
    $category_check_result = mysqli_stmt_get_result($check_category);
    if (mysqli_num_rows($category_check_result) === 0) {
        $errors[] = "Kategori yang dipilih tidak ditemukan.";
    }

    mysqli_stmt_close($check_category);

    // Simpan data jika tidak ada error
    if (empty($errors)) {
        $insert_query = "INSERT INTO products
            (category_id, product_code, product_name, stock, unit, minimum_stock)
            VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $insert_query);
        mysqli_stmt_bind_param(
            $stmt,
            "issisi",
            $category_id,
            $product_code,
            $product_name,
            $stock,
            $unit,
            $minimum_stock
        );

        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            // Ambil ID admin yang sedang login
            $user_id = getCurrentUserId($koneksi);
            // Catat aktivitas CREATE barang
            if ($user_id) {
                $activity = "Menambahkan barang: " .
                            $product_name .
                            " (Kode: " . $product_code . ")";

                if (!logActivity($koneksi, $user_id, $activity)) {
                    error_log("Gagal mencatat aktivitas CREATE barang.");
                }
            }
            // Redirect setelah berhasil
            header("Location: index.php?status=created");
            exit;
        } else {
            $errors[] = "Gagal menyimpan barang. Pastikan kode barang belum digunakan.";
            mysqli_stmt_close($stmt);
        }


        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang - Stockify</title>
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
                    <h1>Tambah Barang</h1>
                    <p>Tambahkan data barang baru ke inventaris Stockify.</p>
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
                    <p>Lengkapi informasi barang di bawah ini.</p>
                </div>

                <form method="POST">
                    <div class="form-group">
                        <label for="category_id">Kategori Barang</label>
                        <select name="category_id" id="category_id" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php while ($category = mysqli_fetch_assoc($category_result)): ?>
                                <option
                                    value="<?= $category['id']; ?>"
                                    <?= (isset($category_id) && $category_id == $category['id']) ? 'selected' : ''; ?>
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
                            placeholder="Contoh: BRG001"
                            value="<?= htmlspecialchars($product_code ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="product_name">Nama Barang</label>
                        <input
                            type="text"
                            name="product_name"
                            id="product_name"
                            placeholder="Masukkan nama barang"
                            value="<?= htmlspecialchars($product_name ?? ''); ?>"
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
                            placeholder="Contoh: 20"
                            value="<?= htmlspecialchars((string) ($_POST['stock'] ?? '')); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="unit">Satuan</label>
                        <input
                            type="text"
                            name="unit"
                            id="unit"
                            placeholder="Contoh: Pcs, Unit, Box"
                            value="<?= htmlspecialchars($unit ?? ''); ?>"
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
                            placeholder="Contoh: 5"
                            value="<?= htmlspecialchars((string) ($_POST['minimum_stock'] ?? '')); ?>"
                            required
                        >
                    </div>

                    <div class="form-actions">
                        <a href="index.php" class="cancel-btn">Batal</a>
                        <button type="submit" class="submit-btn">
                            Simpan Barang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
</body>
</html>