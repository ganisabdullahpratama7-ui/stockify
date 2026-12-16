<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";

// =========================================
// 1. MENGAMBIL INPUT SEARCH DAN FILTER
// =========================================

// Mengambil kata pencarian dari URL
$search = trim($_GET['search'] ?? '');

// Mengambil kategori yang dipilih
$category_id = $_GET['category_id'] ?? '';


// =========================================
// 2. MENGAMBIL DATA KATEGORI
// =========================================

$query_categories = "SELECT id, category_name
                     FROM categories
                     ORDER BY category_name ASC";

$result_categories = mysqli_query($koneksi, $query_categories);

if (!$result_categories) {
    die("Query kategori gagal: " . mysqli_error($koneksi));
}


// =========================================
// 3. MEMBANGUN QUERY FILTER BARANG
// =========================================

$query = "SELECT
            products.*,
            categories.category_name
          FROM products
          INNER JOIN categories
            ON products.category_id = categories.id
          WHERE 1=1";

// Menyiapkan parameter pencarian
$params = [];
$types = "";

// Filter berdasarkan nama atau kode barang
if ($search !== '') {
    $query .= " AND (
                    products.product_name LIKE ?
                    OR products.product_code LIKE ?
                )";
    $keyword = "%" . $search . "%";
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= "ss";
}

// Filter berdasarkan kategori
if ($category_id !== '') {
    if (
        filter_var($category_id, FILTER_VALIDATE_INT) === false ||
        (int)$category_id <= 0
    ) {
        header("Location: index.php?status=invalid_filter");
        exit;
    }
    $query .= " AND products.category_id = ?";
    $params[] = (int)$category_id;
    $types .= "i";
}

// =========================================
// 4. MENGHITUNG TOTAL DATA BARANG
// =========================================

// Query COUNT digunakan agar jumlah seluruh hasil
// pencarian diketahui sebelum data dibagi halaman.
$count_query = "SELECT COUNT(*) AS total
                FROM products
                INNER JOIN categories
                    ON products.category_id = categories.id
                WHERE 1=1";

// Menambahkan kondisi filter yang sama
if ($search !== '') {
    $count_query .= " AND (
                        products.product_name LIKE ?
                        OR products.product_code LIKE ?
                    )";
}

if ($category_id !== '') {
    $count_query .= " AND products.category_id = ?";
}

// Menyiapkan query jumlah data
$count_stmt = mysqli_prepare($koneksi, $count_query);

if (!$count_stmt) {
    die("Query hitung data gagal: " . mysqli_error($koneksi));
}

// Menghubungkan parameter filter
if (!empty($params)) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}

// Menjalankan query jumlah data
mysqli_stmt_execute($count_stmt);

$count_result = mysqli_stmt_get_result($count_stmt);
$count_data = mysqli_fetch_assoc($count_result);

// Total barang sesuai pencarian dan filter
$total_barang = (int)$count_data['total'];


// =========================================
// 5. MENGATUR PAGINATION
// =========================================

// Jumlah barang yang ditampilkan setiap halaman
$per_page = 10;

// Mengambil nomor halaman dari URL
$current_page = $_GET['page'] ?? 1;

// Memastikan nomor halaman berupa bilangan bulat positif
if (
    filter_var($current_page, FILTER_VALIDATE_INT) === false ||
    (int)$current_page < 1
) {
    $current_page = 1;
} else {
    $current_page = (int)$current_page;
}

// Menghitung jumlah halaman
$total_pages = max(1, (int)ceil($total_barang / $per_page));

// Jika halaman melebihi jumlah halaman yang tersedia
if ($current_page > $total_pages) {
    $current_page = $total_pages;
}

// Menghitung posisi awal data
$offset = ($current_page - 1) * $per_page;


// =========================================
// 6. MENGAMBIL DATA BARANG PER HALAMAN
// =========================================

// Mengurutkan barang terbaru dan membatasi hasil
$query .= " ORDER BY products.id DESC
            LIMIT $per_page OFFSET $offset";

// Menyiapkan statement data barang
$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    die("Query barang gagal: " . mysqli_error($koneksi));
}

// Menghubungkan parameter pencarian dan filter
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

// Menjalankan query
mysqli_stmt_execute($stmt);

// Mengambil hasil query
$result = mysqli_stmt_get_result($stmt);

// =========================================
// 7. MENGHITUNG BARANG DENGAN STOK MENIPIS
// =========================================

// Mengambil jumlah barang yang stoknya
// kurang dari atau sama dengan stok minimum
$query_low_stock = "SELECT COUNT(*) AS total_low_stock
                    FROM products
                    WHERE stock <= minimum_stock";

$result_low_stock = mysqli_query($koneksi, $query_low_stock);

// Memeriksa apakah query berhasil
if (!$result_low_stock) {
    die("Query stok menipis gagal: " . mysqli_error($koneksi));
}

// Mengambil hasil perhitungan
$data_low_stock = mysqli_fetch_assoc($result_low_stock);

// Menyimpan jumlah barang stok menipis
$total_stok_menipis = (int)$data_low_stock['total_low_stock'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Data Barang - Stockify</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<div class="app-container">
    <?php include "../../includes/sidebar.php"; ?>
    <main class="main-content">
        <?php include "../../includes/navbar.php"; ?>
        <section class="content">
            <?php
            $status = $_GET['status'] ?? '';

            if ($status === 'deleted'):
            ?>
                <div class="alert-success">
                    Barang berhasil dihapus.
                </div>

            <?php elseif ($status === 'notfound'): ?>

                <div class="alert-error">
                    Barang tidak ditemukan.
                </div>

            <?php elseif ($status === 'in_use'): ?>

                <div class="alert-error">
                    Barang tidak dapat dihapus karena masih memiliki riwayat transaksi!
                </div>

            <?php elseif ($status === 'invalid'): ?>

                <div class="alert-error">
                    ID barang tidak valid.
                </div>

            <?php elseif ($status === 'error'): ?>

                <div class="alert-error">
                    Gagal menghapus barang.
                </div>

            <?php endif; ?>

            <!-- JUDUL HALAMAN -->
            <div class="page-heading">
                <h1>Data Barang</h1>
                <p>
                    Kelola seluruh data inventaris barang Stockify.
                </p>
            </div>

            <!-- =====================================
                NOTIFIKASI STOK MENIPIS
                Menampilkan peringatan jika ada barang
                yang stoknya mencapai batas minimum
            ===================================== -->

            <?php if ($total_stok_menipis > 0): ?>
                <div class="low-stock-notification">
                    <div class="low-stock-notification-icon">
                        !
                    </div>

                    <div class="low-stock-notification-content">
                        <strong>Perhatian! Stok Barang Menipis</strong>
                        <p>
                            Terdapat
                            <strong><?= $total_stok_menipis; ?> barang</strong>
                            yang stoknya sudah mencapai atau di bawah batas minimum.
                            Segera lakukan pengisian stok.
                        </p>
                    </div>
                </div>

            <?php else: ?>
                <div class="stock-safe-notification">
                    <strong>Semua Stok Aman</strong>
                    <p>
                        Tidak ada barang yang stoknya mencapai batas minimum.
                    </p>
                </div>
            <?php endif; ?>

            <!-- Form pencarian dan filter barang -->
            <div class="search-filter-container">

                <form method="GET" action="index.php" class="search-filter-form">

                    <!-- Input pencarian nama atau kode barang -->
                    <input
                        type="text"
                        name="search"
                        placeholder="Cari nama atau kode barang..."
                        value="<?= htmlspecialchars($search); ?>"
                    >

                    <!-- Filter berdasarkan kategori -->
                    <select name="category_id">
                        <option value="">Semua Kategori</option>

                        <?php while ($category = mysqli_fetch_assoc($result_categories)): ?>
                            <option
                                value="<?= $category['id']; ?>"
                                <?= ($category_id == $category['id']) ? 'selected' : ''; ?>
                            >
                                <?= htmlspecialchars($category['category_name']); ?>
                            </option>
                        <?php endwhile; ?>

                    </select>

                    <!-- Tombol pencarian -->
                    <button type="submit" class="btn-primary">
                        Cari
                    </button>

                    <!-- Tombol reset filter -->
                    <a href="index.php" class="btn-secondary">
                        Reset
                    </a>

                </form>

            </div>

            <!-- STATISTIK BARANG -->
            <div class="product-stat-card">
                <div>
                    <span>Total Barang</span>
                    <h2><?= $total_barang; ?></h2>
                    <p>Barang terdaftar dalam inventaris</p>
                </div>
                <div class="stat-icon">
                    <i class="icon-box"></i>
                </div>
            </div>

            <!-- TABEL BARANG -->
            <div class="table-card">
                <div class="table-header">
                    <div>
                        <h3>Daftar Inventaris</h3>
                        <p>
                            Seluruh barang yang tersedia.
                        </p>
                    </div>
                    <a href="create.php" class="add-btn">
                        + Tambah Barang
                    </a>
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
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total_barang > 0): ?>

                                <?php $no = $offset + 1; ?>

                                <?php while ($barang = mysqli_fetch_assoc($result)): ?>

                                    <tr>
                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= htmlspecialchars($barang['product_code']); ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= htmlspecialchars($barang['product_name']); ?>
                                            </strong>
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

                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit.php?id=<?= $barang['id']; ?>"
                                                   class="edit-btn">
                                                    Edit
                                                </a>
                                                <form
                                                    action="delete.php"
                                                    method="POST"
                                                    onsubmit="return confirm('Yakin ingin menghapus barang ini?');"
                                                >
                                                    <input
                                                        type="hidden"
                                                        name="id"
                                                        value="<?= $barang['id']; ?>"
                                                    >

                                                    <button type="submit" class="delete-btn">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="empty-data">
                                        Belum ada data barang.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- =====================================
                PAGINATION
                Navigasi untuk berpindah halaman barang
            ===================================== -->
            <?php if ($total_pages > 1): ?>

                <div class="pagination-container">

                    <!-- Tombol halaman sebelumnya -->
                    <?php if ($current_page > 1): ?>

                        <a
                            href="?page=<?= $current_page - 1; ?>&search=<?= urlencode($search); ?>&category_id=<?= urlencode($category_id); ?>"
                            class="pagination-btn"
                        >
                            &laquo; Sebelumnya
                        </a>

                    <?php endif; ?>


                    <!-- Nomor halaman -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>

                        <a
                            href="?page=<?= $i; ?>&search=<?= urlencode($search); ?>&category_id=<?= urlencode($category_id); ?>"
                            class="pagination-btn <?= ($current_page == $i) ? 'active' : ''; ?>"
                        >
                            <?= $i; ?>
                        </a>

                    <?php endfor; ?>


                    <!-- Tombol halaman selanjutnya -->
                    <?php if ($current_page < $total_pages): ?>

                        <a
                            href="?page=<?= $current_page + 1; ?>&search=<?= urlencode($search); ?>&category_id=<?= urlencode($category_id); ?>"
                            class="pagination-btn"
                        >
                            Selanjutnya &raquo;
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>