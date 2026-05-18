<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barcode = $_POST['barcode'] ?? '';

    // Fetch product by barcode
    $conn = new PDO('mysql:host=localhost;dbname=casestudy', 'root', '');
    $stmt = $conn->prepare('SELECT * FROM inventory WHERE barcode = ?');
    $stmt->execute([$barcode]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        echo json_encode(['success' => true, 'product' => $product]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
    }
    exit;
}
?>