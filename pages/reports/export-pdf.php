<?php

// Memanggil koneksi database dan pengecekan login
require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";

// Memanggil library Dompdf
require_once "../../vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

// Mengambil data laporan inventaris
$query = "SELECT
            products.product_code,
            products.product_name,
            categories.category_name,
            products.stock,
            products.unit,
            products.minimum_stock
          FROM products
          INNER JOIN categories
            ON products.category_id = categories.id
          ORDER BY products.id DESC";

$result = mysqli_query($koneksi, $query);

// Mengecek query
if (!$result) {
    die("Gagal mengambil data: " . mysqli_error($koneksi));
}

// Menyiapkan konfigurasi Dompdf
$options = new Options();
$options->set('isRemoteEnabled', false);

$dompdf = new Dompdf($options);

// Membuat HTML laporan
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">

    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
        }

        .header h1 {
            color: #103b2b;
            font-size: 20px;
            margin-bottom: 5px;
        }

        .header p {
            color: #64748b;
            font-size: 11px;
            margin: 0;
        }

        .info {
            margin-bottom: 12px;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: #103b2b;
            color: white;
            padding: 9px 6px;
            text-align: center;
        }

        td {
            border: 1px solid #dbe3df;
            padding: 8px 6px;
        }

        tr:nth-child(even) {
            background-color: #f1f5f9;
        }

        .center {
            text-align: center;
        }

        .footer {
            margin-top: 20px;
            text-align: right;
            color: #64748b;
            font-size: 9px;
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>STOCKIFY</h1>
        <p>INVENTORY MANAGEMENT SYSTEM</p>
        <h3>LAPORAN INVENTARIS BARANG</h3>
    </div>

    <div class="info">
        Tanggal Cetak: ' . date('d-m-Y H:i') . '
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Stok</th>
                <th>Satuan</th>
                <th>Min. Stok</th>
            </tr>
        </thead>

        <tbody>
';

// Memasukkan data barang ke tabel PDF
$no = 1;

while ($data = mysqli_fetch_assoc($result)) {

    $html .= '
        <tr>
            <td class="center">' . $no . '</td>
            <td>' . htmlspecialchars($data['product_code']) . '</td>
            <td>' . htmlspecialchars($data['product_name']) . '</td>
            <td>' . htmlspecialchars($data['category_name']) . '</td>
            <td class="center">' . (int)$data['stock'] . '</td>
            <td class="center">' . htmlspecialchars($data['unit']) . '</td>
            <td class="center">' . (int)$data['minimum_stock'] . '</td>
        </tr>
    ';

    $no++;
}

// Jika tidak ada data barang
if ($no === 1) {
    $html .= '
        <tr>
            <td colspan="7" class="center">
                Belum ada data inventaris.
            </td>
        </tr>
    ';
}

$html .= '
        </tbody>
    </table>

    <div class="footer">
        Dokumen dibuat secara otomatis oleh Stockify.
    </div>

</body>
</html>
';

// Memasukkan HTML ke Dompdf
$dompdf->loadHtml($html);

// Mengatur ukuran kertas dan orientasi
$dompdf->setPaper('A4', 'landscape');

// Membuat dokumen PDF
$dompdf->render();

// Mengunduh PDF
$filename = 'Laporan_Inventaris_' . date('Y-m-d') . '.pdf';

$dompdf->stream($filename, [
    'Attachment' => true
]);

exit;