<?php
require_once '../config.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file']['tmp_name'];

    // Load the Excel file
    $spreadsheet = IOFactory::load($file);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray();

    // Database connection
    $conn = new PDO('mysql:host=localhost;dbname=casestudy', 'root', '');

    // Process rows
    $successCount = 0;
    $errorCount = 0;
    foreach ($rows as $index => $row) {
        if ($index === 0) continue; // Skip header row

        $name = $row[0] ?? '';
        $quantity = $row[1] ?? 0;
        $price = $row[2] ?? 0.0;

        // Check for duplicates
        $stmt = $conn->prepare('SELECT COUNT(*) FROM inventory WHERE name = ?');
        $stmt->execute([$name]);
        $exists = $stmt->fetchColumn();

        if (!$exists) {
            // Insert product
            $stmt = $conn->prepare('INSERT INTO inventory (name, quantity, price) VALUES (?, ?, ?)');
            if ($stmt->execute([$name, $quantity, $price])) {
                $successCount++;
            } else {
                $errorCount++;
            }
        } else {
            $errorCount++;
        }
    }

    // Return response
    echo json_encode([
        'success' => $successCount,
        'errors' => $errorCount,
    ]);
    exit;
}
?>