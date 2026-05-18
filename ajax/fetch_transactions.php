<?php
require_once '../config.php';

$conn = new PDO('mysql:host=localhost;dbname=casestudy', 'root', '');

// Fetch filters
$date = $_GET['date'] ?? null;
$cashier = $_GET['cashier'] ?? null;
$transactionNumber = $_GET['transaction_number'] ?? null;

// Build query
$query = 'SELECT * FROM transactions WHERE 1=1';
$params = [];
if ($date) {
    $query .= ' AND DATE(date) = ?';
    $params[] = $date;
}
if ($cashier) {
    $query .= ' AND cashier = ?';
    $params[] = $cashier;
}
if ($transactionNumber) {
    $query .= ' AND id = ?';
    $params[] = $transactionNumber;
}

$stmt = $conn->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($transactions);
?>