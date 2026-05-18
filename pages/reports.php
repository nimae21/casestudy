<?php
require_once '../config.php';
require_login();

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../403.php');
    exit;
}

$report = '';
if (isset($_GET['report'])) {
    $type = $_GET['report'];
    if ($type === 'sales') {
        $stmt = $pdo->query("SELECT DATE(sale_date) as date, SUM(total_amount) as total FROM sales GROUP BY DATE(sale_date) ORDER BY date DESC");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $report = '<h5 class="card-title"><i class="bi bi-graph-up"></i> Sales Report</h5><div class="table-responsive"><table class="table table-hover"><thead class="table-dark"><tr><th>Date</th><th>Total Sales</th></tr></thead><tbody>';
        foreach ($results as $row) {
            $report .= "<tr><td>{$row['date']}</td><td><span class='badge bg-success'>\${$row['total']}</span></td></tr>";
        }
        $report .= '</tbody></table></div>';
    } elseif ($type === 'inventory') {
        $stmt = $pdo->query("SELECT name, stock_quantity FROM products ORDER BY stock_quantity ASC");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $report = '<h5 class="card-title"><i class="bi bi-boxes"></i> Inventory Report</h5><div class="table-responsive"><table class="table table-hover"><thead class="table-dark"><tr><th>Product</th><th>Stock</th></tr></thead><tbody>';
        foreach ($results as $row) {
            $stock = $row['stock_quantity'];
            $badge = $stock > 20 ? 'bg-success' : ($stock > 5 ? 'bg-warning' : 'bg-danger');
            $report .= "<tr><td>{$row['name']}</td><td><span class='badge {$badge}'>{$stock}</span></td></tr>";
        }
        $report .= '</tbody></table></div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - POS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid p-4">
        <h2 class="mb-4"><i class="bi bi-file-earmark-bar-graph"></i> Adhoc Reports</h2>

        <div class="row mb-4">
            <div class="col-md-6">
                <a href="?report=sales" class="btn btn-primary btn-lg w-100">
                    <i class="bi bi-graph-up"></i> Sales Report
                </a>
            </div>
            <div class="col-md-6">
                <a href="?report=inventory" class="btn btn-success btn-lg w-100">
                    <i class="bi bi-boxes"></i> Inventory Report
                </a>
            </div>
        </div>

        <?php if ($report): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <?php echo $report; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card shadow-sm border-0">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-file-earmark-bar-graph" style="font-size: 50px;"></i>
                    <p class="mt-3">Select a report type above to view data</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>