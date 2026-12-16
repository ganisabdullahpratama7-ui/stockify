<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";

$errors = [];

// Ambil daftar barang
$product_query = mysqli_query(
    $koneksi,
    "SELECT id, product_code, product_name, stock, unit
     FROM products
     ORDER BY product_name ASC"
);

if (!$product_query) {
    die("Gagal mengambil data barang: " . mysqli_error($koneksi));
}

// Proses form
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

    // Validasi input
    if (!$product_id || $product_id <= 0) {
        $errors[] = "Barang wajib dipilih.";
    }

    if ($quantity === false || $quantity === null || $quantity <= 0) {
        $errors[] = "Jumlah barang keluar harus lebih dari 0.";
    }

    // Ambil ID admin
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
    }

    // Proses transaksi
    if (empty($errors)) {

        $user_id = (int) $user['id'];

        mysqli_begin_transaction($koneksi);

        try {

            // Kunci dan periksa stok barang
            $check = mysqli_prepare(
                $koneksi,
                "SELECT stock FROM products
                 WHERE id = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($check, "i", $product_id);
            mysqli_stmt_execute($check);

            $stock_result = mysqli_stmt_get_result($check);
            $product = mysqli_fetch_assoc($stock_result);

            mysqli_stmt_close($check);

            if (!$product) {
                throw new Exception("Barang tidak ditemukan.");
            }

            // Periksa kecukupan stok
            if ($quantity > (int) $product['stock']) {
                throw new Exception(
                    "Stok tidak mencukupi. Stok tersedia: " .
                    $product['stock']
                );
            }

            // Simpan transaksi barang keluar
            $insert = mysqli_prepare(
                $koneksi,
                "INSERT INTO stock_out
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

            // Kurangi stok
            $update = mysqli_prepare(
                $koneksi,
                "UPDATE products
                 SET stock = stock - ?
                 WHERE id = ? AND stock >= ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "iii",
                $quantity,
                $product_id,
                $quantity
            );

            if (!mysqli_stmt_execute($update) ||
                mysqli_stmt_affected_rows($update) !== 1) {
                throw new Exception("Gagal memperbarui stok barang.");
            }

            mysqli_stmt_close($update);

            // Simpan seluruh perubahan
            mysqli_commit($koneksi);

            header("Location: index.php?status=success");
            exit;

        } catch (Exception $e) {

            mysqli_rollback($koneksi);

            $errors[] = $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Keluar - Stockify</title>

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
                    <h1>Barang Keluar</h1>
                    <p>Catat pengeluaran barang dari inventaris.</p>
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
                    <h3>Form Barang Keluar</h3>
                    <p>Lengkapi informasi transaksi barang keluar.</p>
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
                        <label for="quantity">Jumlah Barang Keluar</label>

                        <input
                            type="number"
                            name="quantity"
                            id="quantity"
                            min="1"
                            placeholder="Contoh: 5"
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
                            placeholder="Contoh: Barang digunakan oleh bagian administrasi"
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
