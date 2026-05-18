<?php
require_once '../config.php';

$conn = new PDO('mysql:host=localhost;dbname=casestudy', 'root', '');

// Fetch analytics data
$totalSales = $conn->query('SELECT SUM(total) FROM sales')->fetchColumn();
$todaysSales = $conn->query('SELECT SUM(total) FROM sales WHERE DATE(date) = CURDATE()')->fetchColumn();
$monthlyRevenue = $conn->query('SELECT SUM(total) FROM sales WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())')->fetchColumn();
$lowStockCount = $conn->query('SELECT COUNT(*) FROM inventory WHERE quantity <= low_stock_threshold')->fetchColumn();
$totalProducts = $conn->query('SELECT COUNT(*) FROM inventory')->fetchColumn();

// Fetch revenue trends for the past 7 days
$revenueTrends = $conn->query('SELECT DATE(date) as date, SUM(total) as revenue FROM sales WHERE DATE(date) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(date) ORDER BY DATE(date) ASC')->fetchAll(PDO::FETCH_ASSOC);

// Fetch product category distribution
$productCategories = $conn->query('SELECT category, COUNT(*) as count FROM inventory GROUP BY category')->fetchAll(PDO::FETCH_ASSOC);

// Best-selling products
$bestSellingProducts = $conn->query('SELECT name, SUM(quantity) as total_sold FROM sales_items GROUP BY name ORDER BY total_sold DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);

// Recent transactions
$recentTransactions = $conn->query('SELECT id, date, total FROM sales ORDER BY date DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);

// Include additional analytics in the response
$response = [
    'totalSales' => $totalSales,
    'todaysSales' => $todaysSales,
    'monthlyRevenue' => $monthlyRevenue,
    'lowStockCount' => $lowStockCount,
    'totalProducts' => $totalProducts,
    'bestSellingProducts' => $bestSellingProducts,
    'recentTransactions' => $recentTransactions,
    'revenueTrends' => $revenueTrends,
    'productCategories' => $productCategories,
];

header('Content-Type: application/json');
echo json_encode($response);
?>