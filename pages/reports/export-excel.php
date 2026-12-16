
<?php

// Memanggil koneksi database dan library PhpSpreadsheet
require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";
require_once "../../vendor/autoload.php";

// Menggunakan class PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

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

// Membuat spreadsheet baru
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Nama worksheet
$sheet->setTitle('Laporan Inventaris');

// Judul laporan
$sheet->mergeCells('A1:G1');
$sheet->setCellValue('A1', 'LAPORAN INVENTARIS STOCKIFY');

// Header tabel
$headers = [
    'No',
    'Kode Barang',
    'Nama Barang',
    'Kategori',
    'Stok',
    'Satuan',
    'Minimum Stok'
];

$column = 'A';

foreach ($headers as $header) {
    $sheet->setCellValue($column . '3', $header);
    $column++;
}

// Mengatur tampilan judul
$sheet->getStyle('A1')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 16
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ]
]);

// Mengatur tampilan header
$sheet->getStyle('A3:G3')->applyFromArray([
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '103B2B']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ]
]);

// Mengisi data barang
$row = 4;
$no = 1;

while ($data = mysqli_fetch_assoc($result)) {

    $sheet->setCellValue('A' . $row, $no);
    $sheet->setCellValue('B' . $row, $data['product_code']);
    $sheet->setCellValue('C' . $row, $data['product_name']);
    $sheet->setCellValue('D' . $row, $data['category_name']);
    $sheet->setCellValue('E' . $row, $data['stock']);
    $sheet->setCellValue('F' . $row, $data['unit']);
    $sheet->setCellValue('G' . $row, $data['minimum_stock']);

    $row++;
    $no++;
}

// Mengatur lebar kolom otomatis
foreach (range('A', 'G') as $column) {
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

// Mengatur posisi teks header
$sheet->getStyle('A3:G3')->getAlignment()
      ->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Mengatur nama file Excel
$filename = 'Laporan_Inventaris_' . date('Y-m-d') . '.xlsx';

// Membersihkan output buffer agar file tidak rusak
if (ob_get_length()) {
    ob_end_clean();
}

// Mengirim file Excel ke browser
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Membuat dan mengunduh file Excel
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

exit;

