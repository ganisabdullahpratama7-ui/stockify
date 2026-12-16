<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";
require_once "../../includes/activity_logger.php";

$errors = [];

// Ambil daftar barang untuk dropdown
$product_query = mysqli_query(
    $koneksi,
    "SELECT id, product_code, product_name, stock, unit
     FROM products
     ORDER BY product_name ASC"
);

if (!$product_query) {
    die("Gagal mengambil data barang: " . mysqli_error($koneksi));
}

// Proses form barang masuk
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_id = filter_input(
        INPUT_POST,
        'product_id',
        FILTER_VALIDATE_INT
    );

    $quantity = filter_input(
        INPUT_POST,
        'quantity',
        FILTER_VALIDATE_INT
    );

    $description = trim($_POST['description'] ?? '');

    // Validasi
    if (!$product_id || $product_id <= 0) {
        $errors[] = "Barang wajib dipilih.";
    }

    if ($quantity === false || $quantity === null || $quantity <= 0) {
        $errors[] = "Jumlah barang masuk harus lebih dari 0.";
    }

    // Pastikan barang tersedia
    if (empty($errors)) {

        $check = mysqli_prepare(
            $koneksi,
            "SELECT id FROM products WHERE id = ?"
        );

        mysqli_stmt_bind_param($check, "i", $product_id);
        mysqli_stmt_execute($check);

        $check_result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($check_result) === 0) {
            $errors[] = "Barang tidak ditemukan.";
        }

        mysqli_stmt_close($check);
    }

    // Proses penyimpanan
    if (empty($errors)) {

        // Ambil ID admin berdasarkan session username
        $username = $_SESSION['username'];

        $user_stmt = mysqli_prepare(
            $koneksi,
            "SELECT id FROM users WHERE username = ?"
        );

        mysqli_stmt_bind_param($user_stmt, "s", $username);
        mysqli_stmt_execute($user_stmt);

        $user_result = mysqli_stmt_get_result($user_stmt);
        $user = mysqli_fetch_assoc($user_result);

        mysqli_stmt_close($user_stmt);

        if (!$user) {
            $errors[] = "Akun admin tidak ditemukan.";
        } else {

            $user_id = (int) $user['id'];

            mysqli_begin_transaction($koneksi);

            try {

                // 1. Simpan transaksi barang masuk
                $insert = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO stock_in
                    (product_id, user_id, quantity, description, transaction_date)
                    VALUES (?, ?, ?, ?, NOW())"
                );

                mysqli_stmt_bind_param(
                    $insert,
                    "iiis",
                    $product_id,
                    $user_id,
                    $quantity,
                    $description
                );

                if (!mysqli_stmt_execute($insert)) {
                    throw new Exception("Gagal menyimpan transaksi.");
                }

                mysqli_stmt_close($insert);

                // 2. Tambahkan stok barang
                $update = mysqli_prepare(
                    $koneksi,
                    "UPDATE products
                     SET stock = stock + ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "ii",
                    $quantity,
                    $product_id
                );

                if (!mysqli_stmt_execute($update)) {
                    throw new Exception("Gagal memperbarui stok.");
                }

                mysqli_stmt_close($update);

               
                // 3. Catat aktivitas admin
                $activity = "Barang masuk: menambahkan " .
                            $quantity . " unit ke produk ID " . $product_id;

                if (!logActivity($koneksi, $user_id, $activity)) {
                    throw new Exception("Gagal mencatat log aktivitas.");
                }

                // 4. Simpan seluruh transaksi
                mysqli_commit($koneksi);
                header("Location: index.php?status=success");
                exit;


            } catch (Exception $e) {

                mysqli_rollback($koneksi);

                $errors[] = $e->getMessage();
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Masuk - Stockify</title>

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
                    <h1>Barang Masuk</h1>
                    <p>Catat penambahan stok barang inventaris.</p>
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
                    <h3>Form Barang Masuk</h3>
                    <p>Lengkapi informasi transaksi barang masuk.</p>
                </div>

                <form method="POST">
                    <div class="form-group">
                        <label for="product_id">Pilih Barang</label>
                        <select name="product_id" id="product_id" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php while ($product = mysqli_fetch_assoc($product_query)): ?>
                                <option
                                    value="<?= $product['id']; ?>"
                                    <?= (isset($product_id) && $product_id == $product['id']) ? 'selected' : ''; ?>
                                >
                                    <?= htmlspecialchars(
                                        $product['product_code'] . " - " .
                                        $product['product_name'] .
                                        " (Stok: " . $product['stock'] . " " .
                                        $product['unit'] . ")"
                                    ); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="quantity">Jumlah Barang Masuk</label>
                        <input
                            type="number"
                            name="quantity"
                            id="quantity"
                            min="1"
                            placeholder="Contoh: 15"
                            value="<?= htmlspecialchars((string) ($_POST['quantity'] ?? '')); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="description">Keterangan</label>
                        <textarea
                            name="description"
                            id="description"
                            rows="4"
                            placeholder="Contoh: Pembelian stok dari supplier"
                        ><?= htmlspecialchars($description ?? ''); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <a href="index.php" class="cancel-btn">
                            Batal
                        </a>
                        <button type="submit" class="submit-btn">
                            Simpan Transaksi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
</body>
</html>
