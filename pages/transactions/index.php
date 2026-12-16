<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";

$query = "
    SELECT
        stock_in.id AS transaction_id,
        'Barang Masuk' AS transaction_type,
        products.product_code,
        products.product_name,
        stock_in.quantity,
        products.unit,
        stock_in.description,
        users.username,
        stock_in.transaction_date
    FROM stock_in
    INNER JOIN products
        ON stock_in.product_id = products.id
    INNER JOIN users
        ON stock_in.user_id = users.id

    UNION ALL

    SELECT
        stock_out.id AS transaction_id,
        'Barang Keluar' AS transaction_type,
        products.product_code,
        products.product_name,
        stock_out.quantity,
        products.unit,
        stock_out.description,
        users.username,
        stock_out.transaction_date
    FROM stock_out
    INNER JOIN products
        ON stock_out.product_id = products.id
    INNER JOIN users
        ON stock_out.user_id = users.id

    ORDER BY transaction_date DESC
";

$result = mysqli_query($koneksi, $query);

if (!$result) {
    die("Query gagal: " . mysqli_error($koneksi));
}

$total_transaksi = mysqli_num_rows($result);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - Stockify</title>

    <link rel="stylesheet" href="../../assets/css/style.css?v=1">
</head>
<body>

<div class="app-container">

    <?php include "../../includes/sidebar.php"; ?>

    <main class="main-content">

        <?php include "../../includes/navbar.php"; ?>

        <div class="content">

            <!-- JUDUL -->
            <div class="page-heading">
                <div>
                    <h1>Riwayat Transaksi</h1>
                    <p>
                        Pantau seluruh aktivitas barang masuk dan barang keluar.
                    </p>
                </div>
            </div>

            <!-- STATISTIK -->
            <div class="product-stat-card">
                <div>
                    <span>Total Transaksi</span>
                    <h2><?= $total_transaksi; ?></h2>
                    <p>Seluruh aktivitas perubahan stok</p>
                </div>
            </div>

            <!-- TABEL -->
            <div class="table-card">

                <div class="table-header">
                    <div>
                        <h3>Daftar Transaksi</h3>
                        <p>Barang masuk dan barang keluar.</p>
                    </div>
                </div>

                <div class="table-responsive">

                    <table class="data-table">

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Jenis Transaksi</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Jumlah</th>
                                <th>Keterangan</th>
                                <th>Admin</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($total_transaksi > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($row = mysqli_fetch_assoc($result)): ?>

                                    <tr>

                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= htmlspecialchars($row['transaction_date']); ?>
                                        </td>

                                        <td>

                                            <?php if ($row['transaction_type'] === 'Barang Masuk'): ?>

                                                <span class="stock-badge available">
                                                    Barang Masuk
                                                </span>

                                            <?php else: ?>

                                                <span class="stock-badge low">
                                                    Barang Keluar
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['product_code']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['product_name']); ?>
                                        </td>

                                        <td>
                                            <?php if ($row['transaction_type'] === 'Barang Masuk'): ?>
                                                <span style="color: #15803d; font-weight: 600;">
                                                    +<?= $row['quantity']; ?>
                                                    <?= htmlspecialchars($row['unit']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #c2410c; font-weight: 600;">
                                                    -<?= $row['quantity']; ?>
                                                    <?= htmlspecialchars($row['unit']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($row['description'] ?? '-'); ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($row['username']); ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="empty-data">
                                        Belum ada riwayat transaksi.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>