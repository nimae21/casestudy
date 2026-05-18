<?php
require_once '../config.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Fetch inventory data from the database
$conn = new PDO('mysql:host=localhost;dbname=casestudy', 'root', '');
$query = $conn->query('SELECT id, name, quantity, price FROM inventory');
$inventory = $query->fetchAll(PDO::FETCH_ASSOC);

// Create a new Spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set headers
$sheet->setCellValue('A1', 'ID');
$sheet->setCellValue('B1', 'Name');
$sheet->setCellValue('C1', 'Quantity');
$sheet->setCellValue('D1', 'Price');

// Populate data
$row = 2;
foreach ($inventory as $item) {
    $sheet->setCellValue("A$row", $item['id']);
    $sheet->setCellValue("B$row", $item['name']);
    $sheet->setCellValue("C$row", $item['quantity']);
    $sheet->setCellValue("D$row", $item['price']);
    $row++;
}

// Set filename and output
$filename = 'inventory_' . date('Y-m-d') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=$filename");

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>