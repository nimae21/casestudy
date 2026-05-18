<?php
require_once '../config.php';
require_login();

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../403.php');
    exit;
}

$report = '';
$activeReport = isset($_GET['report']) ? $_GET['report'] : '';
$reportData = [];

if (isset($_GET['report'])) {
    $type = $_GET['report'];
    if ($type === 'sales') {
        $stmt = $pdo->query("SELECT DATE(sale_date) as date, SUM(total_amount) as total FROM sales GROUP BY DATE(sale_date) ORDER BY date DESC");
        $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $activeReport = 'sales';
    } elseif ($type === 'inventory') {
        $stmt = $pdo->query("SELECT name, stock_quantity FROM products ORDER BY stock_quantity ASC");
        $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $activeReport = 'inventory';
    }
}

if (isset($_GET['export'])) {
    require_once '../vendor/autoload.php';

    $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    if ($_GET['export'] === 'sales') {
        $sheet->setTitle('Sales Report');
        $sheet->setCellValue('A1', 'Date');
        $sheet->setCellValue('B1', 'Total Sales');
        $stmt = $pdo->query("SELECT DATE(sale_date) as date, SUM(total_amount) as total FROM sales GROUP BY DATE(sale_date) ORDER BY date DESC");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $row = 2;
        foreach ($results as $data) {
            $sheet->setCellValue("A{$row}", $data['date']);
            $sheet->setCellValue("B{$row}", $data['total']);
            $row++;
        }
    } elseif ($_GET['export'] === 'inventory') {
        $sheet->setTitle('Inventory Report');
        $sheet->setCellValue('A1', 'Product');
        $sheet->setCellValue('B1', 'Stock');
        $stmt = $pdo->query("SELECT name, stock_quantity FROM products ORDER BY stock_quantity ASC");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $row = 2;
        foreach ($results as $data) {
            $sheet->setCellValue("A{$row}", $data['name']);
            $sheet->setCellValue("B{$row}", $data['stock_quantity']);
            $row++;
        }
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="report.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = new PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>ACHILLES | Reports - Premium Footwear POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* ========== GLOBAL RESET ========== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Roboto', sans-serif;
            background: #FFFFFF;
            color: #000000;
            overflow-x: hidden;
        }

        /* ========== PRIMARY COLOR PALETTE: RED + WHITE + BLACK ========== */
        :root {
            --primary-red: #C41E3A;
            --primary-red-dark: #A0172F;
            --primary-red-light: #E84A5F;
            --pure-white: #FFFFFF;
            --off-white: #FAFAFA;
            --pure-black: #000000;
            --soft-black: #1A1A1A;
            --gray-light: #E5E7EB;
            --gray-medium: #6B7280;
            --shadow-3d: 0 5px 0 #7A0F22;
            --shadow-3d-hover: 0 6px 0 #7A0F22;
            --shadow-card: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            --shadow-card-hover: 0 20px 35px -12px rgba(196, 30, 58, 0.15);
            --border-radius-card: 24px;
            --border-radius-button: 12px;
            --transition-smooth: all 0.2s ease;
        }

        /* ========== CONTAINER FIXES ========== */
        .container-fluid {
            max-width: 1400px;
            margin: 0 auto;
            padding-left: 24px;
            padding-right: 24px;
        }

        @media (max-width: 768px) {
            .container-fluid {
                padding-left: 16px;
                padding-right: 16px;
            }
        }

        /* ========== TOPBAR ========== */
        .topbar {
            background: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-red-dark) 100%);
            color: white;
            padding: 24px 28px;
            border-radius: var(--border-radius-card);
            margin-bottom: 28px;
            box-shadow: 0 8px 20px -6px rgba(196, 30, 58, 0.25);
            position: relative;
            overflow: hidden;
        }

        .topbar::before {
            content: '';
            position: absolute;
            top: -40%;
            right: -10%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 50%;
            pointer-events: none;
        }

        .topbar h1 {
            margin: 0;
            font-weight: 800;
            font-size: 1.6rem;
            letter-spacing: -0.3px;
        }

        .topbar p {
            margin-bottom: 0;
            opacity: 0.9;
            font-size: 0.9rem;
        }

        /* ========== REPORT SELECTOR CARDS ========== */
        .report-selector {
            background: var(--pure-white);
            border: 2px solid var(--gray-light);
            border-radius: 20px;
            padding: 20px 16px;
            text-align: center;
            text-decoration: none;
            transition: var(--transition-smooth);
            display: block;
            cursor: pointer;
        }

        .report-selector:hover {
            transform: translateY(-2px);
            border-color: var(--primary-red);
            box-shadow: var(--shadow-card-hover);
        }

        .report-selector.active {
            border-color: var(--primary-red);
            background: rgba(196, 30, 58, 0.02);
            box-shadow: 0 4px 12px rgba(196, 30, 58, 0.1);
        }

        .report-selector i {
            font-size: 2.2rem;
            margin-bottom: 10px;
            display: inline-block;
            color: var(--primary-red);
        }

        .report-selector h5 {
            font-weight: 700;
            color: var(--pure-black);
            margin-bottom: 4px;
            font-size: 1.1rem;
        }

        .report-selector p {
            color: var(--gray-medium);
            font-size: 0.75rem;
            margin-bottom: 0;
        }

        /* ========== EXPORT BUTTON - MATCHES RED THEME ========== */
        .btn-export {
            background: var(--pure-white);
            border: 2px solid var(--primary-red);
            color: var(--primary-red);
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 700;
            font-size: 0.85rem;
            transition: var(--transition-smooth);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            margin-top: 12px;
            width: auto;
        }

        .btn-export:hover {
            background: var(--primary-red);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(196, 30, 58, 0.3);
        }

        .btn-export:active {
            transform: translateY(1px);
        }

        /* ========== REPORT DISPLAY CARD ========== */
        .report-display-card {
            background: var(--pure-white);
            border: 1px solid var(--gray-light);
            border-radius: var(--border-radius-card);
            overflow: hidden;
            transition: var(--transition-smooth);
            margin-top: 28px;
        }

        .report-display-header {
            background: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-red-dark) 100%);
            color: white;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .report-display-header h5 {
            margin: 0;
            font-weight: 700;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .report-display-header .badge-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 4px 12px;
            border-radius: 40px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* ========== TABLE STYLES ========== */
        .table-responsive-custom {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table-custom {
            width: 100%;
            margin-bottom: 0;
            border-collapse: collapse;
        }

        .table-custom thead th {
            background: #F9FAFB;
            color: var(--pure-black);
            font-weight: 700;
            padding: 14px 20px;
            border-bottom: 1px solid var(--gray-light);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .table-custom tbody td {
            padding: 12px 20px;
            vertical-align: middle;
            border-bottom: 1px solid var(--gray-light);
            color: var(--soft-black);
            font-size: 0.9rem;
        }

        .table-custom tbody tr:hover {
            background: rgba(196, 30, 58, 0.02);
        }

        .table-custom tbody tr:last-child td {
            border-bottom: none;
        }

        /* Stock badges */
        .stock-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 40px;
            font-weight: 700;
            font-size: 0.75rem;
        }

        .stock-badge.high {
            background: rgba(196, 30, 58, 0.1);
            color: var(--primary-red-dark);
        }

        .stock-badge.medium {
            background: rgba(245, 158, 11, 0.12);
            color: #B45309;
        }

        .stock-badge.low {
            background: rgba(220, 38, 38, 0.1);
            color: #B91C1C;
        }

        .sales-amount {
            font-weight: 800;
            color: var(--primary-red);
            font-size: 0.95rem;
        }

        .date-cell {
            font-weight: 600;
        }

        .date-day {
            font-size: 0.7rem;
            color: var(--gray-medium);
            font-weight: normal;
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            background: var(--off-white);
        }

        .empty-state i {
            font-size: 48px;
            color: #D1D5DB;
            margin-bottom: 12px;
        }

        .empty-state h5 {
            font-size: 1rem;
            margin-bottom: 6px;
        }

        /* ========== ROW FIXES ========== */
        .row.g-4 {
            --bs-gutter-y: 1.5rem;
            --bs-gutter-x: 1.5rem;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .topbar {
                padding: 18px 20px;
            }
            .topbar h1 {
                font-size: 1.3rem;
            }
            .report-selector {
                padding: 14px 12px;
            }
            .report-selector i {
                font-size: 1.8rem;
            }
            .report-selector h5 {
                font-size: 0.95rem;
            }
            .report-display-header {
                padding: 12px 16px;
                flex-direction: column;
                text-align: center;
            }
            .table-custom thead th,
            .table-custom tbody td {
                padding: 10px 14px;
                font-size: 0.85rem;
            }
            .btn-export {
                padding: 6px 16px;
                font-size: 0.8rem;
            }
        }

        @media (max-width: 480px) {
            .container-fluid {
                padding-left: 12px;
                padding-right: 12px;
            }
            .table-custom thead th,
            .table-custom tbody td {
                padding: 8px 10px;
                font-size: 0.8rem;
            }
        }

        /* ========== ANIMATION ========== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .reports-content {
            animation: fadeInUp 0.35s ease-out;
        }

        /* Focus ring */
        :focus-visible {
            outline: 2px solid var(--primary-red);
            outline-offset: 2px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid p-3 p-md-4 reports-content">
        <!-- RED TOPBAR -->
        <div class="topbar d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h1><i class="bi bi-file-earmark-bar-graph me-2"></i> Reports & Analytics</h1>
                <p class="mb-0">View sales performance and inventory insights</p>
            </div>
            <div>
                <small style="opacity: 0.85; font-weight: 500;">Admin Access Only</small>
            </div>
        </div>

        <!-- Report Selection Cards -->
        <div class="row g-3 g-md-4">
            <div class="col-12 col-sm-6">
                <a href="?report=sales" class="report-selector <?php echo $activeReport === 'sales' ? 'active' : ''; ?>">
                    <i class="bi bi-graph-up"></i>
                    <h5>Sales Report</h5>
                    <p>View daily sales performance</p>
                </a>
                <div class="text-center">
                    <a href="?export=sales" class="btn-export">
                        <i class="bi bi-file-earmark-excel"></i> Export Sales Report
                    </a>
                </div>
            </div>
            <div class="col-12 col-sm-6">
                <a href="?report=inventory" class="report-selector <?php echo $activeReport === 'inventory' ? 'active' : ''; ?>">
                    <i class="bi bi-boxes"></i>
                    <h5>Inventory Report</h5>
                    <p>Monitor stock levels</p>
                </a>
                <div class="text-center">
                    <a href="?export=inventory" class="btn-export">
                        <i class="bi bi-file-earmark-excel"></i> Export Inventory Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Report Display -->
        <?php if ($activeReport === 'sales' && !empty($reportData)): ?>
            <div class="report-display-card">
                <div class="report-display-header">
                    <h5>
                        <i class="bi bi-graph-up"></i>
                        Sales Report
                    </h5>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <div class="badge-count">
                            <i class="bi bi-calendar3"></i> Daily Summary
                        </div>
                        <div class="badge-count">
                            <i class="bi bi-currency-dollar"></i> Total: $<?php echo number_format(array_sum(array_column($reportData, 'total')), 2); ?>
                        </div>
                    </div>
                </div>
                <div class="table-responsive-custom">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th><i class="bi bi-calendar"></i> Date</th>
                                <th><i class="bi bi-currency-dollar"></i> Total Sales</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData as $row): ?>
                                <tr>
                                    <td class="date-cell">
                                        <?php echo date('M d, Y', strtotime($row['date'])); ?>
                                        <div class="date-day"><?php echo date('l', strtotime($row['date'])); ?></div>
                                    </td>
                                    <td>
                                        <span class="sales-amount">$<?php echo number_format($row['total'], 2); ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($activeReport === 'inventory' && !empty($reportData)): ?>
            <div class="report-display-card">
                <div class="report-display-header">
                    <h5>
                        <i class="bi bi-boxes"></i>
                        Inventory Report
                    </h5>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <div class="badge-count">
                            <i class="bi bi-box"></i> Products: <?php echo count($reportData); ?>
                        </div>
                        <div class="badge-count">
                            <i class="bi bi-exclamation-triangle"></i> Low Stock: <?php echo count(array_filter($reportData, fn($p) => $p['stock_quantity'] <= 5)); ?>
                        </div>
                    </div>
                </div>
                <div class="table-responsive-custom">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th><i class="bi bi-tag"></i> Product Name</th>
                                <th><i class="bi bi-boxes"></i> Stock Quantity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData as $row): ?>
                                <?php 
                                    $stock = $row['stock_quantity'];
                                    $badgeClass = $stock > 20 ? 'high' : ($stock > 5 ? 'medium' : 'low');
                                    $icon = $stock > 20 ? 'check-circle' : ($stock > 5 ? 'exclamation-triangle' : 'x-circle');
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                                    </td>
                                    <td>
                                        <span class="stock-badge <?php echo $badgeClass; ?>">
                                            <i class="bi bi-<?php echo $icon; ?>"></i>
                                            <?php echo $stock; ?> units
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($activeReport): ?>
            <div class="report-display-card">
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h5>No data available</h5>
                    <p class="text-muted small mb-0">There are no records to display for this report</p>
                </div>
            </div>
        <?php else: ?>
            <div class="report-display-card">
                <div class="empty-state">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <h5>Select a Report</h5>
                    <p class="text-muted small mb-0">Choose Sales or Inventory report above</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>