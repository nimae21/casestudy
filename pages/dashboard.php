<?php
require_once '../config.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - POS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #f8fafc;
        }
        .topbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }
        .topbar h1 {
            margin: 0;
            font-weight: 700;
        }
        .card-widget {
            background: white;
            border: none;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .card-widget:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
        }
        .card-widget i {
            font-size: 40px;
            margin-bottom: 15px;
            display: inline-block;
        }
        .card-widget h5 {
            font-weight: 700;
            margin-bottom: 10px;
        }
        .card-widget.blue i { color: #3b82f6; }
        .card-widget.green i { color: #10b981; }
        .card-widget.orange i { color: #f59e0b; }
        .card-widget.red i { color: #ef4444; }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid p-4">
        <div class="topbar d-flex justify-content-between align-items-center">
            <div>
                <h1>Welcome back, <?php echo sanitize_output($_SESSION['username']); ?>! 👋</h1>
                <p class="mb-0">Point of Sale Management System</p>
            </div>
            <div>
                <small><?php echo date('F d, Y'); ?></small>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 col-lg-3">
                <a href="products.php" class="text-decoration-none">
                    <div class="card-widget blue">
                        <i class="bi bi-box"></i>
                        <h5>Products</h5>
                        <p class="text-muted mb-0">Manage inventory</p>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="pos.php" class="text-decoration-none">
                    <div class="card-widget green">
                        <i class="bi bi-bag-check"></i>
                        <h5>Point of Sale</h5>
                        <p class="text-muted mb-0">Process sales</p>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="reports.php" class="text-decoration-none">
                    <div class="card-widget orange">
                        <i class="bi bi-graph-up"></i>
                        <h5>Reports</h5>
                        <p class="text-muted mb-0">View analytics</p>
                    </div>
                </a>
            </div>

            <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="col-md-6 col-lg-3">
                <a href="inventory.php" class="text-decoration-none">
                    <div class="card-widget red">
                        <i class="bi bi-clipboard-check"></i>
                        <h5>Inventory</h5>
                        <p class="text-muted mb-0">Stock management</p>
                    </div>
                </a>
            </div>
            <?php endif; ?>
        </div>

        <div class="mt-5 p-4 bg-white rounded-3" style="box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);">
            <h5 class="mb-3"><i class="bi bi-info-circle"></i> System Information</h5>
            <div class="row">
                <div class="col-md-4">
                    <strong>Role:</strong> <span class="badge bg-primary"><?php echo ucfirst($_SESSION['role']); ?></span>
                </div>
                <div class="col-md-4">
                    <strong>Username:</strong> <?php echo sanitize_output($_SESSION['username']); ?>
                </div>
                <div class="col-md-4">
                    <strong>Status:</strong> <span class="badge bg-success">Active</span>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>