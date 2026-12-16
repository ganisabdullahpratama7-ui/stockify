<?php

require_once "../config/koneksi.php";
require_once "../includes/auth_check.php";

// ========================================
// DATA GRAFIK BARANG MASUK DAN KELUAR
// Mengambil total transaksi 6 bulan terakhir
// ========================================

// Query total barang masuk per bulan
$query_chart_in = "
    SELECT
        DATE_FORMAT(transaction_date, '%Y-%m') AS bulan,
        SUM(quantity) AS total
    FROM stock_in
    WHERE transaction_date >= DATE_FORMAT(
        DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01'
    )
    GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
";

$result_chart_in = mysqli_query($koneksi, $query_chart_in);

if (!$result_chart_in) {
    die("Gagal mengambil grafik barang masuk: " . mysqli_error($koneksi));
}

// Query total barang keluar per bulan
$query_chart_out = "
    SELECT
        DATE_FORMAT(transaction_date, '%Y-%m') AS bulan,
        SUM(quantity) AS total
    FROM stock_out
    WHERE transaction_date >= DATE_FORMAT(
        DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01'
    )
    GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
";

$result_chart_out = mysqli_query($koneksi, $query_chart_out);

if (!$result_chart_out) {
    die("Gagal mengambil grafik barang keluar: " . mysqli_error($koneksi));
}

// Menyimpan hasil query ke array berdasarkan bulan
$data_chart_in = [];

while ($row = mysqli_fetch_assoc($result_chart_in)) {
    $data_chart_in[$row['bulan']] = (int) $row['total'];
}

$data_chart_out = [];

while ($row = mysqli_fetch_assoc($result_chart_out)) {
    $data_chart_out[$row['bulan']] = (int) $row['total'];
}

// Menyiapkan label dan data untuk 6 bulan terakhir
$chart_labels = [];
$chart_stock_in = [];
$chart_stock_out = [];

$start_month = new DateTime('first day of this month');
$start_month->modify('-5 months');

for ($i = 0; $i < 6; $i++) {

    $month_key = $start_month->format('Y-m');

    $chart_labels[] = $start_month->format('M Y');

    $chart_stock_in[] = $data_chart_in[$month_key] ?? 0;

    $chart_stock_out[] = $data_chart_out[$month_key] ?? 0;

    $start_month->modify('+1 month');
}

// ========================================
// DATA GRAFIK BARANG PER KATEGORI
// Menghitung jumlah produk di setiap kategori
// ========================================

$query_chart_category = "
    SELECT
        categories.category_name,
        COUNT(products.id) AS total
    FROM categories
    LEFT JOIN products
        ON categories.id = products.category_id
    GROUP BY categories.id, categories.category_name
    ORDER BY total DESC
";

$result_chart_category = mysqli_query(
    $koneksi,
    $query_chart_category
);

if (!$result_chart_category) {
    die(
        "Gagal mengambil grafik kategori: " .
        mysqli_error($koneksi)
    );
}

// Menyiapkan array untuk Chart.js
$category_labels = [];
$category_totals = [];

while ($row = mysqli_fetch_assoc($result_chart_category)) {

    $category_labels[] = $row['category_name'];

    $category_totals[] = (int) $row['total'];

}

// ========================================
// FUNGSI STATISTIK
// ========================================

function getTotal($koneksi, $sql) {

    $query = mysqli_query($koneksi, $sql);

    if (!$query) {
        error_log("Query dashboard gagal: " . mysqli_error($koneksi));
        return 0;
    }

    $data = mysqli_fetch_assoc($query);

    return $data['total'] ?? 0;
}

// ========================================
// STATISTIK DASHBOARD
// ========================================

// Total barang
$total_barang = getTotal(
    $koneksi,
    "SELECT COUNT(*) AS total FROM products"
);

// Total kategori
$total_kategori = getTotal(
    $koneksi,
    "SELECT COUNT(*) AS total FROM categories"
);

// Total barang masuk
$total_masuk = getTotal(
    $koneksi,
    "SELECT COALESCE(SUM(quantity), 0) AS total FROM stock_in"
);

// Total barang keluar
$total_keluar = getTotal(
    $koneksi,
    "SELECT COALESCE(SUM(quantity), 0) AS total FROM stock_out"
);

// Selisih transaksi
$selisih_stok = $total_masuk - $total_keluar;

// Total barang stok menipis
$total_menipis = getTotal(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM products
     WHERE stock <= minimum_stock"
);

// Menghitung persentase barang dengan stok menipis
$persentase_menipis = 0;

if ($total_barang > 0) {
    $persentase_menipis = round(
        ($total_menipis / $total_barang) * 100,
        1
    );
}

// Menghitung rata-rata stok seluruh barang
$rata_rata_stok = getTotal(
    $koneksi,
    "SELECT COALESCE(ROUND(AVG(stock), 1), 0) AS total
     FROM products"
);

// Menghitung jumlah transaksi barang masuk
$jumlah_transaksi_masuk = getTotal(
    $koneksi,
    "SELECT COUNT(*) AS total FROM stock_in"
);

// Menghitung jumlah transaksi barang keluar
$jumlah_transaksi_keluar = getTotal(
    $koneksi,
    "SELECT COUNT(*) AS total FROM stock_out"
);

// ========================================
// BARANG TERBARU
// ========================================
$query_terbaru = mysqli_query(
    $koneksi,
    "SELECT
        products.*,
        categories.category_name
     FROM products
     JOIN categories
        ON products.category_id = categories.id
     ORDER BY products.id DESC
     LIMIT 5"
);

if (!$query_terbaru) {
    error_log("Query barang terbaru gagal: " . mysqli_error($koneksi));
}

// ========================================
// BARANG DENGAN STOK MENIPIS
// ========================================
$query_stok_menipis = mysqli_query(
    $koneksi,
    "SELECT
        products.*,
        categories.category_name
     FROM products
     JOIN categories
        ON products.category_id = categories.id
     WHERE products.stock <= products.minimum_stock
     ORDER BY products.stock ASC
     LIMIT 10"
);

if (!$query_stok_menipis) {
    error_log("Query stok menipis gagal: " . mysqli_error($koneksi));
}

// ========================================
// RIWAYAT TRANSAKSI TERBARU
// ========================================
$query_transaksi = mysqli_query(
    $koneksi,
    "SELECT
        stock_in.id AS transaction_id,
        'Barang Masuk' AS transaction_type,
        stock_in.quantity,
        stock_in.transaction_date AS transaction_date,
        products.product_code,
        products.product_name,
        products.unit
     FROM stock_in
     JOIN products
        ON stock_in.product_id = products.id

     UNION ALL

     SELECT
        stock_out.id AS transaction_id,
        'Barang Keluar' AS transaction_type,
        stock_out.quantity,
        stock_out.transaction_date AS transaction_date,
        products.product_code,
        products.product_name,
        products.unit
     FROM stock_out
     JOIN products
        ON stock_out.product_id = products.id

     ORDER BY transaction_date DESC
     LIMIT 5"
);

if (!$query_transaksi) {
    error_log("Query transaksi dashboard gagal: " . mysqli_error($koneksi));
}

// ========================================
// AKTIVITAS ADMIN TERBARU
// ========================================
$query_aktivitas = mysqli_query(
    $koneksi,
    "SELECT
        activity_logs.id,
        activity_logs.activity,
        activity_logs.created_at,
        users.username
     FROM activity_logs
     LEFT JOIN users
        ON activity_logs.user_id = users.id
     ORDER BY activity_logs.created_at DESC
     LIMIT 5"
);

if (!$query_aktivitas) {
    error_log("Query aktivitas admin gagal: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Stockify</title>
    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>
<body>
<div class="app-container">

    <?php include "../includes/sidebar.php"; ?>

    <main class="main-content">
        <?php include "../includes/navbar.php"; ?>
        <section class="content">
            <!-- ================================= -->
            <!-- HEADER DASHBOARD -->
            <!-- ================================= -->

            <div class="page-heading">
                <div>
                    <h1>Overview</h1>
                    <p>
                        Berikut ringkasan inventaris kamu hari ini.
                    </p>
                </div>
            </div>

            <!-- ================================= -->
            <!-- STATISTIK UTAMA -->
            <!-- ================================= -->

            <div class="stats-grid">
                <!-- Total Barang -->
                <div class="stat-card">
                    <div class="stat-icon green">▣</div>
                    <div>
                        <p>Total Barang</p>

                        <h2>
                            <?= number_format($total_barang); ?>
                        </h2>
                    </div>
                </div>

                <!-- Total Kategori -->
                <div class="stat-card">
                    <div class="stat-icon blue">▤</div>
                    <div>
                        <p>Total Kategori</p>
                        <h2>
                            <?= number_format($total_kategori); ?>
                        </h2>
                    </div>
                </div>

                <!-- Barang Masuk -->
                <div class="stat-card">
                    <div class="stat-icon purple">↓</div>
                    <div>
                        <p>Barang Masuk</p>
                        <h2>
                            <?= number_format($total_masuk); ?>
                        </h2>
                    </div>
                </div>

                <!-- Barang Keluar -->
                <div class="stat-card">
                    <div class="stat-icon orange">↑</div>
                    <div>
                        <p>Barang Keluar</p>
                        <h2>
                            <?= number_format($total_keluar); ?>
                        </h2>
                    </div>
                </div>

                <!-- Stok Menipis -->
                <div class="stat-card">
                    <div class="stat-icon orange">!</div>
                    <div>
                        <p>Stok Menipis</p>
                        <h2>
                            <?= number_format($total_menipis); ?>
                        </h2>
                    </div>
                </div>
            </div>

            <!-- GRAFIK TRANSAKSI BARANG -->
            <div class="dashboard-card chart-card">
                <div class="dashboard-card-header">
                    <div>
                        <h3>Statistik Transaksi</h3>
                        <p>Barang masuk dan keluar selama 6 bulan terakhir</p>
                    </div>
                </div>

                <div class="chart-container">
                    <canvas id="transactionChart"></canvas>
                </div>
            </div>

            <!-- GRAFIK BARANG PER KATEGORI -->

            <div class="dashboard-card chart-card">
                <div class="dashboard-card-header">
                    <div>
                        <h3>Distribusi Barang per Kategori</h3>

                        <p>
                            Perbandingan jumlah barang berdasarkan kategori.
                        </p>
                    </div>
                </div>

                <div class="chart-container category-chart-container">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>

            <!-- ================================= -->
            <!-- RINGKASAN PERGERAKAN STOK -->
            <!-- ================================= -->

            <div class="table-card">
                <div class="table-header">
                    <div>
                        <h3>Ringkasan Pergerakan Stok</h3>
                        <p>
                            Perbandingan total barang masuk dan barang keluar.
                        </p>
                    </div>
                </div>

                <div class="stats-grid">
                    <!-- Total Masuk -->
                    <div class="stat-card">
                        <div class="stat-icon green">↓</div>
                        <div>
                            <p>Total Barang Masuk</p>
                            <h2>
                                <?= number_format($total_masuk); ?>
                            </h2>
                        </div>
                    </div>

                    <!-- Total Keluar -->
                    <div class="stat-card">
                        <div class="stat-icon orange">↑</div>
                        <div>
                            <p>Total Barang Keluar</p>
                            <h2>
                                <?= number_format($total_keluar); ?>
                            </h2>
                        </div>
                    </div>

                    <!-- Selisih -->
                    <div class="stat-card">
                        <div class="stat-icon blue">↔</div>
                        <div>
                            <p>Selisih Transaksi</p>
                            <h2>
                                <?= number_format($selisih_stok); ?>
                            </h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RINGKASAN KONDISI INVENTARIS -->

            <div class="table-card">

                <div class="table-header">
                    <div>
                        <h3>Kondisi Inventaris</h3>
                        <p>Informasi tambahan mengenai kondisi stok barang.</p>
                    </div>
                </div>

                <div class="stats-grid">

                    <!-- Persentase Stok Menipis -->
                    <div class="stat-card">
                        <div class="stat-icon orange">!</div>
                        <div>
                            <p>Persentase Stok Menipis</p>
                            <h2>
                                <?= number_format($persentase_menipis, 1); ?>%
                            </h2>
                        </div>
                    </div>

                    <!-- Rata-rata Stok -->
                    <div class="stat-card">
                        <div class="stat-icon blue">▦</div>
                        <div>
                            <p>Rata-rata Stok per Barang</p>
                            <h2>
                                <?= number_format($rata_rata_stok, 1); ?>
                            </h2>
                        </div>
                    </div>

                    <!-- Jumlah Transaksi Masuk -->
                    <div class="stat-card">
                        <div class="stat-icon green">↓</div>
                        <div>
                            <p>Jumlah Transaksi Masuk</p>
                            <h2>
                                <?= number_format($jumlah_transaksi_masuk); ?>
                            </h2>
                        </div>
                    </div>

                    <!-- Jumlah Transaksi Keluar -->
                    <div class="stat-card">
                        <div class="stat-icon purple">↑</div>
                        <div>
                            <p>Jumlah Transaksi Keluar</p>
                            <h2>
                                <?= number_format($jumlah_transaksi_keluar); ?>
                            </h2>
                        </div>
                    </div>

                </div>

            </div>

            <!-- ================================= -->
            <!-- BARANG TERBARU -->
            <!-- ================================= -->

            <div class="table-card">
                <div class="table-header">
                    <div>
                        <h3>Barang Terbaru</h3>
                        <p>
                            Daftar lima barang terakhir ditambahkan.
                        </p>
                    </div>
                </div>


                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($query_terbaru && mysqli_num_rows($query_terbaru) > 0): ?>
                                <?php while ($barang = mysqli_fetch_assoc($query_terbaru)): ?>
                                    <tr>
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
                                            <?= number_format($barang['stock']); ?>
                                            <?= htmlspecialchars($barang['unit']); ?>
                                        </td>

                                        <td>

                                            <?php if ($barang['stock'] <= $barang['minimum_stock']): ?>

                                                <span class="status low">
                                                    Stok Menipis
                                                </span>

                                            <?php else: ?>

                                                <span class="status available">
                                                    Tersedia
                                                </span>

                                            <?php endif; ?>

                                        </td>
                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5" class="empty-data">
                                        Belum ada data barang.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <!-- ================================= -->
            <!-- BARANG STOK MENIPIS -->
            <!-- ================================= -->

            <div class="table-card">

                <div class="table-header">

                    <div>
                        <h3>Barang dengan Stok Menipis</h3>

                        <p>
                            Daftar barang yang stoknya mencapai atau di bawah batas minimum.
                        </p>
                    </div>

                </div>


                <div class="table-responsive">

                    <table>

                        <thead>

                            <tr>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Stok Saat Ini</th>
                                <th>Stok Minimum</th>
                                <th>Status</th>
                            </tr>

                        </thead>


                        <tbody>

                            <?php if ($query_stok_menipis && mysqli_num_rows($query_stok_menipis) > 0): ?>

                                <?php while ($barang = mysqli_fetch_assoc($query_stok_menipis)): ?>

                                    <tr>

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
                                            <?= number_format($barang['stock']); ?>
                                            <?= htmlspecialchars($barang['unit']); ?>
                                        </td>

                                        <td>
                                            <?= number_format($barang['minimum_stock']); ?>
                                            <?= htmlspecialchars($barang['unit']); ?>
                                        </td>

                                        <td>
                                            <span class="status low">
                                                Stok Menipis
                                            </span>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="empty-data">
                                        Tidak ada barang dengan stok menipis.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <!-- ================================= -->
            <!-- RIWAYAT TRANSAKSI TERBARU -->
            <!-- ================================= -->

            <div class="table-card">
                <div class="table-header">
                    <div>
                        <h3>Transaksi Terbaru</h3>
                        <p>
                            Lima transaksi barang masuk dan keluar terakhir.
                        </p>
                    </div>
                </div>


                <div class="table-responsive">
                    <table>

                        <thead>
                            <tr>
                                <th>Tanggal Transaksi</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Jenis Transaksi</th>
                                <th>Jumlah</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($query_transaksi && mysqli_num_rows($query_transaksi) > 0): ?>
                                <?php while ($transaksi = mysqli_fetch_assoc($query_transaksi)): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($transaksi['transaction_date']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($transaksi['product_code']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($transaksi['product_name']); ?>
                                        </td>

                                        <td>

                                            <?php if ($transaksi['transaction_type'] === 'Barang Masuk'): ?>

                                                <span class="status available">
                                                    Barang Masuk
                                                </span>

                                            <?php else: ?>

                                                <span class="status low">
                                                    Barang Keluar
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <?= number_format($transaksi['quantity']); ?>
                                            <?= htmlspecialchars($transaksi['unit']); ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>

                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="empty-data">
                                        Belum ada transaksi.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ================================= -->
            <!-- AKTIVITAS ADMIN TERBARU -->
            <!-- ================================= -->
            <div class="table-card">
                <div class="table-header">
                    <div>
                        <h3>Aktivitas Admin Terbaru</h3>
                        <p>
                            Lima aktivitas terakhir yang dilakukan oleh admin.
                        </p>
                    </div>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Admin</th>
                                <th>Aktivitas</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($query_aktivitas && mysqli_num_rows($query_aktivitas) > 0): ?>
                                <?php while ($aktivitas = mysqli_fetch_assoc($query_aktivitas)): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($aktivitas['username'] ?? 'Admin tidak ditemukan'); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($aktivitas['activity']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($aktivitas['created_at']); ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="empty-data">
                                        Belum ada aktivitas admin.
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
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const chartLabels = <?= json_encode($chart_labels); ?>;
const stockInData = <?= json_encode($chart_stock_in); ?>;
const stockOutData = <?= json_encode($chart_stock_out); ?>;

const ctx = document.getElementById('transactionChart');

new Chart(ctx, {
    type: 'bar',

    data: {
        labels: chartLabels,

        datasets: [
            {
                label: 'Barang Masuk',
                data: stockInData,
                backgroundColor: '#16a34a',
                borderRadius: 6
            },
            {
                label: 'Barang Keluar',
                data: stockOutData,
                backgroundColor: '#f59e0b',
                borderRadius: 6
            }
        ]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                position: 'top'
            }
        },

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});
new Chart(ctx, {
    // ...
});

</script>
<script>
// ========================================
// GRAFIK DISTRIBUSI BARANG PER KATEGORI
// ========================================

// Mengambil data kategori dari PHP
const categoryLabels = <?= json_encode($category_labels); ?>;
const categoryTotals = <?= json_encode($category_totals); ?>;

// Mengambil elemen canvas
const categoryCtx = document.getElementById('categoryChart');

// Membuat grafik doughnut
new Chart(categoryCtx, {

    type: 'doughnut',

    data: {

        labels: categoryLabels,

        datasets: [
            {
                label: 'Jumlah Barang',

                data: categoryTotals,

                backgroundColor: [
                    '#16a34a',
                    '#3b82f6',
                    '#f59e0b',
                    '#8b5cf6',
                    '#ec4899',
                    '#06b6d4',
                    '#ef4444',
                    '#84cc16'
                ],

                borderWidth: 2,
                borderColor: '#ffffff'
            }
        ]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        plugins: {

            legend: {
                position: 'right'
            }

        }

    }

});
</script>


</body>
</html>
