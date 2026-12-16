<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";

// =========================================
// 1. MENGHITUNG TOTAL BARANG
// =========================================

$query_products = "SELECT COUNT(*) AS total
                   FROM products";

$result_products = mysqli_query($koneksi, $query_products);
$data_products = mysqli_fetch_assoc($result_products);

$total_barang = (int)$data_products['total'];


// =========================================
// 2. MENGHITUNG TOTAL KATEGORI
// =========================================

$query_categories = "SELECT COUNT(*) AS total
                     FROM categories";

$result_categories = mysqli_query($koneksi, $query_categories);
$data_categories = mysqli_fetch_assoc($result_categories);

$total_kategori = (int)$data_categories['total'];


// =========================================
// 3. MENGHITUNG TOTAL STOK
// =========================================

$query_stock = "SELECT COALESCE(SUM(stock), 0) AS total
                FROM products";

$result_stock = mysqli_query($koneksi, $query_stock);
$data_stock = mysqli_fetch_assoc($result_stock);

$total_stok = (int)$data_stock['total'];


// =========================================
// 4. MENGHITUNG STOK MENIPIS
// =========================================

$query_low_stock = "SELECT COUNT(*) AS total
                    FROM products
                    WHERE stock <= minimum_stock";

$result_low_stock = mysqli_query($koneksi, $query_low_stock);
$data_low_stock = mysqli_fetch_assoc($result_low_stock);

$total_stok_menipis = (int)$data_low_stock['total'];


// =========================================
// 5. MENGAMBIL INPUT FILTER LAPORAN
// =========================================

// Mengambil kategori dari URL
$filter_category = $_GET['category_id'] ?? '';

// Mengambil status stok dari URL
$filter_status = $_GET['status_stok'] ?? '';


// Validasi kategori
if ($filter_category !== '') {

    if (
        filter_var($filter_category, FILTER_VALIDATE_INT) === false ||
        (int)$filter_category <= 0
    ) {
        header("Location: index.php?filter_error=1");
        exit;
    }

    // Memastikan kategori benar-benar tersedia
    $check_category = mysqli_prepare(
        $koneksi,
        "SELECT id FROM categories WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $check_category,
        "i",
        $filter_category
    );

    mysqli_stmt_execute($check_category);

    $category_check_result = mysqli_stmt_get_result($check_category);

    if (mysqli_num_rows($category_check_result) === 0) {
        header("Location: index.php?filter_error=1");
        exit;
    }
}


// Validasi status stok
$allowed_status = ['', 'menipis', 'tersedia'];

if (!in_array($filter_status, $allowed_status, true)) {
    header("Location: index.php?filter_error=1");
    exit;
}


// =========================================
// 6. QUERY DATA INVENTARIS DENGAN FILTER
// =========================================

$query_report = "SELECT
                    products.*,
                    categories.category_name
                 FROM products
                 INNER JOIN categories
                    ON products.category_id = categories.id
                 WHERE 1=1";

$params_report = [];
$types_report = "";


// Filter kategori
if ($filter_category !== '') {

    $query_report .= " AND products.category_id = ?";

    $params_report[] = (int)$filter_category;
    $types_report .= "i";
}


// Filter status stok
if ($filter_status === 'menipis') {

    $query_report .= " AND products.stock <= products.minimum_stock";

} elseif ($filter_status === 'tersedia') {

    $query_report .= " AND products.stock > products.minimum_stock";
}


// Urutkan berdasarkan nama barang
$query_report .= " ORDER BY products.product_name ASC";


// Menyiapkan statement
$stmt_report = mysqli_prepare($koneksi, $query_report);

if (!$stmt_report) {
    die("Query laporan gagal: " . mysqli_error($koneksi));
}


// Menghubungkan parameter
if (!empty($params_report)) {

    mysqli_stmt_bind_param(
        $stmt_report,
        $types_report,
        ...$params_report
    );
}


// Menjalankan query
mysqli_stmt_execute($stmt_report);

$result_report = mysqli_stmt_get_result($stmt_report);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Inventaris - Stockify</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<div class="app-container">
    <?php include "../../includes/sidebar.php"; ?>
    <main class="main-content">
        <?php include "../../includes/navbar.php"; ?>
        <section class="content">

            <!-- JUDUL HALAMAN -->
            <div class="page-heading">
                <h1>Laporan Inventaris</h1>
                <p>
                    Ringkasan dan kondisi seluruh inventaris Stockify.
                </p>
            </div>

            <?php if (isset($_GET['filter_error'])): ?>
                <div class="alert-error">
                    Filter tidak valid. Silakan pilih kategori atau status stok yang tersedia.
                </div>
            <?php endif; ?>


            <!-- =====================================
                 STATISTIK LAPORAN
            ====================================== -->

            <div class="stats-grid">

                <div class="stat-card">
                    <span>Total Barang</span>
                    <h2><?= $total_barang; ?></h2>
                </div>

                <div class="stat-card">
                    <span>Total Kategori</span>
                    <h2><?= $total_kategori; ?></h2>
                </div>

                <div class="stat-card">
                    <span>Total Stok</span>
                    <h2><?= $total_stok; ?></h2>
                </div>

                <div class="stat-card">
                    <span>Stok Menipis</span>
                    <h2><?= $total_stok_menipis; ?></h2>
                </div>

            </div>

            <!-- =====================================
                FORM FILTER LAPORAN
            ====================================== -->

            <div class="search-filter-container">

                <form method="GET" action="index.php" class="search-filter-form">

                    <!-- Filter kategori -->
                    <select name="category_id">

                        <option value="">Semua Kategori</option>

                        <?php
                        $query_category_filter = mysqli_query(
                            $koneksi,
                            "SELECT id, category_name
                            FROM categories
                            ORDER BY category_name ASC"
                        );

                        while ($category = mysqli_fetch_assoc($query_category_filter)):
                        ?>

                            <option
                                value="<?= $category['id']; ?>"
                                <?= ($filter_category == $category['id']) ? 'selected' : ''; ?>
                            >
                                <?= htmlspecialchars($category['category_name']); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>


                    <!-- Filter status stok -->
                    <select name="status_stok">

                        <option value="">Semua Status Stok</option>

                        <option
                            value="menipis"
                            <?= ($filter_status === 'menipis') ? 'selected' : ''; ?>
                        >
                            Stok Menipis
                        </option>

                        <option
                            value="tersedia"
                            <?= ($filter_status === 'tersedia') ? 'selected' : ''; ?>
                        >
                            Tersedia
                        </option>

                    </select>


                    <button type="submit" class="btn-primary">
                        Filter
                    </button>

                    <a href="index.php" class="btn-secondary">
                        Reset
                    </a>

                    <a href="export-excel.php" class="btn-primary">
                        Export Excel
                    </a>

                    <a href="export-pdf.php" class="btn-primary">
                        Export PDF
                    </a>

                </form>

            </div>

            <!-- =====================================
                 TABEL LAPORAN INVENTARIS
            ====================================== -->

            <div class="table-card">

                <div class="table-header">
                    <div>
                        <h3>Daftar Inventaris</h3>
                        <p>
                            Data keseluruhan barang yang terdaftar.
                        </p>
                    </div>
                </div>

                <div class="table-responsive">

                    <table class="data-table">

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>Satuan</th>
                                <th>Minimum Stok</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($result_report) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($barang = mysqli_fetch_assoc($result_report)): ?>

                                    <tr>

                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= htmlspecialchars($barang['product_code']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($barang['product_name']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($barang['category_name']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($barang['stock']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($barang['unit']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($barang['minimum_stock']); ?>
                                        </td>

                                        <td>

                                            <?php if ($barang['stock'] <= $barang['minimum_stock']): ?>

                                                <span class="stock-badge low">
                                                    Stok Menipis
                                                </span>

                                            <?php else: ?>

                                                <span class="stock-badge available">
                                                    Tersedia
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="8" class="empty-data">
                                        Belum ada data inventaris.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>