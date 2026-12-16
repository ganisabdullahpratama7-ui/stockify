<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";

// Mengambil riwayat barang masuk
$query = "SELECT
            stock_in.id,
            stock_in.quantity,
            stock_in.description,
            stock_in.transaction_date,
            products.product_code,
            products.product_name,
            products.unit,
            users.username
          FROM stock_in
          INNER JOIN products
            ON stock_in.product_id = products.id
          INNER JOIN users
            ON stock_in.user_id = users.id
          ORDER BY stock_in.id DESC";

$result = mysqli_query($koneksi, $query);

if (!$result) {
    die("Query gagal: " . mysqli_error($koneksi));
}

$total_transaksi = mysqli_num_rows($result);

$status = $_GET['status'] ?? '';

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

            <!-- NOTIFIKASI -->
            <?php if ($status === 'success'): ?>
                <div class="alert-success">
                    Transaksi barang masuk berhasil disimpan.
                </div>
            <?php endif; ?>

            <!-- JUDUL -->
            <div class="page-heading">
                <div>
                    <h1>Barang Masuk</h1>
                    <p>Riwayat transaksi penambahan stok barang.</p>
                </div>
            </div>

            <!-- STATISTIK -->
            <div class="product-stat-card">
                <div>
                    <span>Total Transaksi</span>
                    <h2><?= $total_transaksi; ?></h2>
                    <p>Transaksi barang masuk</p>
                </div>
            </div>

            <!-- TABEL -->
            <div class="table-card">

                <div class="table-header">
                    <div>
                        <h3>Riwayat Barang Masuk</h3>
                        <p>Seluruh transaksi barang masuk.</p>
                    </div>

                    <a href="create.php" class="add-btn">
                        + Tambah Barang Masuk
                    </a>
                </div>

                <div class="table-responsive">

                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Jumlah Masuk</th>
                                <th>Keterangan</th>
                                <th>Admin</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($total_transaksi > 0): ?>
                                <?php $no = 1; ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>

                                    <tr>
                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= htmlspecialchars($row['product_code']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['product_name']); ?>
                                        </td>

                                        <td>
                                            <span class="stock-badge available">
                                                +<?= $row['quantity']; ?>
                                                <?= htmlspecialchars($row['unit']); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['description'] ?? '-'); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['username']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['transaction_date']); ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="empty-data">
                                        Belum ada transaksi barang masuk.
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
