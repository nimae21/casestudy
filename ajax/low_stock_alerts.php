<?php
require_once '../config.php';

// Fetch low stock items
$conn = new PDO('mysql:host=localhost;dbname=casestudy', 'root', '');
$query = $conn->query('SELECT name, quantity FROM inventory WHERE quantity <= low_stock_threshold');
$lowStockItems = $query->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($lowStockItems);
?>