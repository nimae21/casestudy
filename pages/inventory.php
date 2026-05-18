<?php
require_once '../config.php';
require_login();

// Ensure only admin users can access this page
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../403.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        // Sanitize and validate inputs
        $product_id = filter_var($_POST['product_id'], FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'], FILTER_VALIDATE_INT);

        if ($product_id === false || $quantity === false || $quantity <= 0) {
            $errors[] = 'Invalid product or quantity.';
        } else {
            try {
                // Update stock using stored procedure
                $stmt = $pdo->prepare("CALL stock_in(?, ?, ?)");
                $stmt->execute([$product_id, $quantity, $_SESSION['user_id']]);
                $success = 'Stock updated successfully!';

                // Real-time update using Pusher
                $pusher = get_pusher();
                $pusher->trigger('pos-channel', 'stock-updated', [
                    'product_id' => $product_id,
                    'quantity' => $quantity
                ]);
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch products for the dropdown
try {
    $stmt = $pdo->query("SELECT id, name FROM products ORDER BY name");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Failed to fetch products: ' . $e->getMessage();
    $products = [];
}

// Generate a new CSRF token
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>ACHILLES | Inventory Management - Premium Footwear POS</title>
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
            --border-radius-button: 14px;
            --transition-smooth: all 0.25s cubic-bezier(0.2, 0.9, 0.4, 1.1);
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

        /* ========== TOPBAR - BOLD RED GRADIENT ========== */
        .topbar {
            background: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-red-dark) 100%);
            color: white;
            padding: 24px 28px;
            border-radius: var(--border-radius-card);
            margin-bottom: 32px;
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

        /* ========== FORM CARD STYLES ========== */
        .form-card {
            background: var(--pure-white);
            border: 2px solid var(--gray-light);
            border-radius: var(--border-radius-card);
            overflow: hidden;
            transition: var(--transition-smooth);
            height: 100%;
        }

        .form-card:hover {
            border-color: var(--primary-red);
            box-shadow: var(--shadow-card-hover);
        }

        .form-card-header {
            background: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-red-dark) 100%);
            color: white;
            padding: 16px 24px;
        }

        .form-card-header h5 {
            margin: 0;
            font-weight: 700;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-card-body {
            padding: 24px;
        }

        /* ========== FORM CONTROLS ========== */
        .form-label {
            font-weight: 700;
            color: var(--pure-black);
            margin-bottom: 8px;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .form-control, .form-select {
            border: 2px solid var(--gray-light);
            border-radius: var(--border-radius-button);
            padding: 10px 14px;
            transition: var(--transition-smooth);
            font-size: 0.9rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-red);
            box-shadow: 0 0 0 3px rgba(196, 30, 58, 0.1);
            outline: none;
        }

        /* ========== RED BUTTON ========== */
        .btn-red {
            background: var(--primary-red);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 40px;
            font-weight: 700;
            font-size: 0.9rem;
            transition: var(--transition-smooth);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            box-shadow: 0 2px 4px rgba(196, 30, 58, 0.2);
        }

        .btn-red:hover {
            background: var(--primary-red-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(196, 30, 58, 0.3);
        }

        .btn-red:active {
            transform: translateY(1px);
        }

        /* ========== TIPS CARD ========== */
        .tips-card {
            background: linear-gradient(135deg, var(--off-white) 0%, #FFFFFF 100%);
            border: 2px solid var(--gray-light);
            border-radius: var(--border-radius-card);
            height: 100%;
            transition: var(--transition-smooth);
        }

        .tips-card:hover {
            border-color: var(--primary-red);
            box-shadow: var(--shadow-card-hover);
        }

        .tips-card-body {
            padding: 24px;
        }

        .tips-card h5 {
            font-weight: 800;
            color: var(--pure-black);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.1rem;
        }

        .tips-card h5 i {
            color: var(--primary-red);
            font-size: 1.3rem;
        }

        .tips-list {
            list-style: none;
            padding-left: 0;
            margin-bottom: 0;
        }

        .tips-list li {
            padding: 10px 0;
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
            color: var(--soft-black);
        }

        .tips-list li:last-child {
            border-bottom: none;
        }

        .tips-list li i {
            color: var(--primary-red);
            font-size: 0.9rem;
            width: 24px;
        }

        /* ========== ALERT STYLES ========== */
        .alert-custom {
            border-radius: 20px;
            border: none;
            padding: 14px 20px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-custom.alert-danger {
            background: #FEF2F2;
            color: #B91C1C;
            border-left: 4px solid var(--primary-red);
        }

        .alert-custom.alert-success {
            background: #ECFDF5;
            color: #065F46;
            border-left: 4px solid #10B981;
        }

        .alert-custom i {
            font-size: 1.2rem;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .topbar {
                padding: 18px 20px;
            }
            .topbar h1 {
                font-size: 1.3rem;
            }
            .form-card-header {
                padding: 12px 20px;
            }
            .form-card-body {
                padding: 20px;
            }
            .tips-card-body {
                padding: 20px;
            }
            .btn-red {
                padding: 10px 16px;
                font-size: 0.85rem;
            }
        }

        @media (max-width: 480px) {
            .container-fluid {
                padding-left: 12px;
                padding-right: 12px;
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

        .inventory-content {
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

    <div class="container-fluid p-3 p-md-4 inventory-content">
        <!-- RED TOPBAR -->
        <div class="topbar d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h1><i class="bi bi-clipboard-check me-2"></i> Inventory Management</h1>
                <p class="mb-0">Add stock and manage product inventory levels</p>
            </div>
            <div>
                <small style="opacity: 0.85; font-weight: 500;">Admin Access Only</small>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if (!empty($errors)): ?>
            <div class="alert-custom alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo sanitize_output($error); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert-custom alert-success">
                <i class="bi bi-check-circle-fill"></i>
                <div><?php echo sanitize_output($success); ?></div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Add Stock Form Card -->
            <div class="col-lg-7">
                <div class="form-card">
                    <div class="form-card-header">
                        <h5>
                            <i class="bi bi-plus-circle"></i>
                            Add Stock to Product
                        </h5>
                    </div>
                    <div class="form-card-body">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo sanitize_output($csrf_token); ?>">
                            
                            <div class="mb-4">
                                <label class="form-label">
                                    <i class="bi bi-box"></i> Select Product
                                </label>
                                <select name="product_id" class="form-select" required>
                                    <option value="">-- Choose Product --</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"><?php echo sanitize_output($product['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">
                                    <i class="bi bi-plus-square"></i> Quantity to Add
                                </label>
                                <input type="number" name="quantity" class="form-control" placeholder="Enter quantity" required min="1">
                                <small class="text-muted mt-2 d-block">Enter the number of units to add to current stock</small>
                            </div>
                            
                            <button type="submit" class="btn-red">
                                <i class="bi bi-plus-lg"></i> Add Stock
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tips Card -->
            <div class="col-lg-5">
                <div class="tips-card">
                    <div class="tips-card-body">
                        <h5>
                            <i class="bi bi-lightbulb"></i>
                            Stock Management Tips
                        </h5>
                        <ul class="tips-list">
                            <li>
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Always verify stock quantities before adding new items</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Keep high-demand products well-stocked</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Monitor low stock levels regularly</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Update inventory after each sale</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Review stock reports weekly</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>