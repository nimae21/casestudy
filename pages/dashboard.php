<?php
require_once '../config.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>ACHILLES | Dashboard - Premium Footwear POS</title>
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
            --gray-light: #F0F0F0;
            --gray-medium: #6B6B6B;
            --shadow-3d: 0 6px 0 #7A0F22;
            --shadow-3d-hover: 0 8px 0 #7A0F22;
            --shadow-3d-active: 0 2px 0 #7A0F22;
            --shadow-card: 0 12px 28px -8px rgba(0, 0, 0, 0.08);
            --shadow-card-hover: 0 20px 35px -12px rgba(196, 30, 58, 0.15);
            --border-radius-card: 28px;
            --border-radius-button: 16px;
            --transition-smooth: all 0.25s cubic-bezier(0.2, 0.9, 0.4, 1.1);
        }

        /* ========== TOPBAR - BOLD RED GRADIENT (NO BLUE/PURPLE) ========== */
        .topbar {
            background: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-red-dark) 100%);
            color: white;
            padding: 28px 32px;
            border-radius: var(--border-radius-card);
            margin-bottom: 32px;
            box-shadow: 0 12px 28px -8px rgba(196, 30, 58, 0.25);
            position: relative;
            overflow: hidden;
        }

        .topbar::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 280px;
            height: 280px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            pointer-events: none;
        }

        .topbar h1 {
            margin: 0;
            font-weight: 800;
            font-size: 1.85rem;
            letter-spacing: -0.3px;
        }

        .topbar p {
            margin-bottom: 0;
            opacity: 0.9;
            font-size: 1rem;
        }

        /* ========== 3D RED BUTTON EFFECT ON CARDS (WIDGETS) ========== */
        .card-widget {
            background: var(--pure-white);
            border: 2px solid var(--gray-light);
            border-radius: var(--border-radius-card);
            padding: 28px 20px;
            margin-bottom: 24px;
            box-shadow: var(--shadow-card);
            transition: var(--transition-smooth);
            cursor: pointer;
            position: relative;
            top: 0;
        }

        .card-widget:hover {
            transform: translateY(-6px);
            border-color: var(--primary-red);
            box-shadow: var(--shadow-card-hover);
        }

        .card-widget:active {
            transform: translateY(2px);
        }

        .card-widget i {
            font-size: 48px;
            margin-bottom: 18px;
            display: inline-block;
            transition: transform 0.2s;
        }

        .card-widget:hover i {
            transform: scale(1.05);
        }

        /* Icon colors - only red variations */
        .card-widget.blue i { color: var(--primary-red); }
        .card-widget.green i { color: var(--primary-red); }
        .card-widget.orange i { color: var(--primary-red); }
        .card-widget.red i { color: var(--primary-red); }

        .card-widget h5 {
            font-weight: 800;
            margin-bottom: 10px;
            color: var(--pure-black);
            font-size: 1.35rem;
        }

        .card-widget p {
            color: var(--gray-medium);
            margin-bottom: 0;
            font-weight: 500;
        }

        /* ========== SYSTEM INFO CARD ========== */
        .info-card {
            background: var(--pure-white);
            border-radius: var(--border-radius-card);
            border: 1px solid var(--gray-light);
            box-shadow: var(--shadow-card);
            padding: 28px 32px;
            transition: var(--transition-smooth);
        }

        .info-card:hover {
            border-color: var(--primary-red);
            box-shadow: var(--shadow-card-hover);
        }

        .info-card h5 {
            font-weight: 800;
            color: var(--pure-black);
            margin-bottom: 20px;
            font-size: 1.35rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-card h5 i {
            color: var(--primary-red);
            font-size: 1.6rem;
        }

        .info-row {
            padding: 14px 0;
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 700;
            color: var(--pure-black);
            min-width: 100px;
        }

        .badge-role {
            background: rgba(196, 30, 58, 0.12);
            color: var(--primary-red);
            padding: 8px 18px;
            border-radius: 60px;
            font-weight: 700;
            font-size: 0.85rem;
        }

        .badge-status {
            background: rgba(196, 30, 58, 0.1);
            color: var(--primary-red-dark);
            padding: 8px 18px;
            border-radius: 60px;
            font-weight: 700;
            font-size: 0.85rem;
        }

        /* ========== ACCESSIBILITY - LARGE TAP TARGETS, HIGH CONTRAST ========== */
        a, button, .card-widget {
            touch-action: manipulation;
        }

        .card-widget {
            cursor: pointer;
        }

        /* Remove any blue focus ring and replace with red */
        :focus-visible {
            outline: 3px solid var(--primary-red);
            outline-offset: 3px;
            border-radius: 12px;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .topbar {
                padding: 20px 24px;
            }
            .topbar h1 {
                font-size: 1.4rem;
            }
            .card-widget {
                padding: 20px 16px;
            }
            .card-widget i {
                font-size: 36px;
            }
            .card-widget h5 {
                font-size: 1.15rem;
            }
            .info-card {
                padding: 20px;
            }
            .info-label {
                min-width: 80px;
            }
        }

        /* ========== EXTRA POLISH FOR OLDER USERS ========== */
        .text-muted {
            color: #5a5a5a !important;
        }

        .container-fluid {
            padding-left: 24px;
            padding-right: 24px;
        }

        @media (max-width: 576px) {
            .container-fluid {
                padding-left: 16px;
                padding-right: 16px;
            }
        }

        /* Subtle animation for dashboard */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dashboard-content {
            animation: fadeInUp 0.4s ease-out;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid p-4 dashboard-content">
        <!-- RED TOPBAR - NO BLUE/PURPLE -->
        <div class="topbar d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h1>Welcome back, <?php echo sanitize_output($_SESSION['username']); ?>!</h1>
                <p class="mb-0">ACHILLES Point of Sale Management System</p>
            </div>
            <div class="text-end">
                <small style="opacity: 0.85; font-weight: 500;"><?php echo date('F d, Y'); ?></small>
            </div>
        </div>

        <!-- WIDGET CARDS - 3D RED HOVER EFFECTS -->
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <a href="products.php" class="text-decoration-none">
                    <div class="card-widget blue">
                        <i class="bi bi-box"></i>
                        <h5>Products</h5>
                        <p class="text-muted mb-0">Manage inventory & footwear</p>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="pos.php" class="text-decoration-none">
                    <div class="card-widget green">
                        <i class="bi bi-bag-check"></i>
                        <h5>Point of Sale</h5>
                        <p class="text-muted mb-0">Process sales transactions</p>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="reports.php" class="text-decoration-none">
                    <div class="card-widget orange">
                        <i class="bi bi-graph-up"></i>
                        <h5>Reports</h5>
                        <p class="text-muted mb-0">View analytics & insights</p>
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

        <!-- SYSTEM INFORMATION CARD - ENHANCED READABILITY -->
        <div class="mt-5 info-card">
            <h5>
                <i class="bi bi-info-circle-fill"></i> 
                System Information
            </h5>
            <div class="row">
                <div class="col-md-4">
                    <div class="info-row">
                        <span class="info-label">Role:</span>
                        <span class="badge-role"><?php echo ucfirst($_SESSION['role']); ?></span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-row">
                        <span class="info-label">Username:</span>
                        <span style="color: var(--pure-black); font-weight: 500;"><?php echo sanitize_output($_SESSION['username']); ?></span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="badge-status">Active</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>