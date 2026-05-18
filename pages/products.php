<?php
require_once '../config.php';
require_login();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'];
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $name = isset($_POST['name']) ? sanitize_input($_POST['name']) : '';
        $description = isset($_POST['description']) ? sanitize_input($_POST['description']) : '';
        $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
        $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
        $category = isset($_POST['category']) ? sanitize_input($_POST['category']) : '';

        if (isset($_POST['add'])) {
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock_quantity, category) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $stock, $category]);
            $success = 'Product added successfully!';
            // Real-time update
            $pusher = get_pusher();
            $pusher->trigger('pos-channel', 'product-added', ['product' => $name]);
        } elseif (isset($_POST['edit'])) {
            $id = intval($_POST['id']);
            $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, stock_quantity=?, category=? WHERE id=?");
            $stmt->execute([$name, $description, $price, $stock, $category, $id]);
            $success = 'Product updated successfully!';
        } elseif (isset($_POST['delete'])) {
            $id = intval($_POST['id']);

            try {
                // Delete related rows in sale_items
                $stmt = $pdo->prepare("DELETE FROM sale_items WHERE product_id = ?");
                $stmt->execute([$id]);

                // Delete related rows in inventory_logs
                $stmt = $pdo->prepare("DELETE FROM inventory_logs WHERE product_id = ?");
                $stmt->execute([$id]);

                // Delete the product
                $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                $stmt->execute([$id]);

                $success = 'Product deleted successfully!';
            } catch (PDOException $e) {
                $errors[] = 'Error deleting product: ' . $e->getMessage();
            }
        }
    }
}

$stmt = $pdo->query("SELECT * FROM products ORDER BY name");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>ACHILLES | Product Management - Premium Footwear POS</title>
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

        /* ========== TOPBAR - BOLD RED GRADIENT ========== */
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

        /* ========== RED 3D BUTTON STYLES ========== */
        .btn-red {
            background: var(--primary-red);
            color: white;
            border: none;
            padding: 12px 28px;
            font-weight: 700;
            border-radius: var(--border-radius-button);
            transition: var(--transition-smooth);
            box-shadow: var(--shadow-3d);
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-red:hover {
            background: var(--primary-red-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-3d-hover);
            color: white;
        }

        .btn-red:active {
            transform: translateY(4px);
            box-shadow: var(--shadow-3d-active);
        }

        .btn-outline-red {
            background: transparent;
            border: 2px solid var(--primary-red);
            color: var(--primary-red);
            padding: 10px 24px;
            font-weight: 700;
            border-radius: var(--border-radius-button);
            transition: var(--transition-smooth);
        }

        .btn-outline-red:hover {
            background: var(--primary-red);
            color: white;
            transform: translateY(-2px);
        }

        /* ========== PRODUCT CARD GRID (INSTEAD OF TABLE) ========== */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
        }

        .product-card {
            background: var(--pure-white);
            border: 2px solid var(--gray-light);
            border-radius: var(--border-radius-card);
            padding: 20px;
            transition: var(--transition-smooth);
            position: relative;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-6px);
            border-color: var(--primary-red);
            box-shadow: var(--shadow-card-hover);
        }

        .product-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            background: var(--primary-red);
            color: white;
            padding: 4px 12px;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 700;
        }

        .product-name {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--pure-black);
            margin-bottom: 8px;
            padding-right: 80px;
        }

        .product-category {
            display: inline-block;
            background: var(--gray-light);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--gray-medium);
            margin-bottom: 12px;
        }

        .product-description {
            color: var(--gray-medium);
            font-size: 0.9rem;
            margin-bottom: 16px;
            line-height: 1.5;
        }

        .product-price {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--primary-red);
            margin-bottom: 8px;
        }

        .product-stock {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            padding: 10px 0;
            border-top: 1px solid var(--gray-light);
            border-bottom: 1px solid var(--gray-light);
        }

        .stock-badge {
            padding: 4px 12px;
            border-radius: 40px;
            font-weight: 700;
            font-size: 0.8rem;
        }

        .stock-badge.high {
            background: rgba(196, 30, 58, 0.1);
            color: var(--primary-red-dark);
        }

        .stock-badge.medium {
            background: rgba(245, 158, 11, 0.15);
            color: #B45309;
        }

        .stock-badge.low {
            background: rgba(220, 38, 38, 0.12);
            color: #B91C1C;
        }

        .product-actions {
            display: flex;
            gap: 12px;
            margin-top: 8px;
        }

        .btn-sm-red {
            background: var(--primary-red);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: var(--transition-smooth);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-sm-red:hover {
            background: var(--primary-red-dark);
            transform: translateY(-2px);
        }

        .btn-sm-outline {
            background: transparent;
            border: 1.5px solid var(--gray-light);
            color: var(--pure-black);
            padding: 8px 16px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: var(--transition-smooth);
        }

        .btn-sm-outline:hover {
            border-color: var(--primary-red);
            color: var(--primary-red);
        }

        /* ========== MODAL STYLES ========== */
        .modal-content {
            border-radius: 28px;
            border: none;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .modal-header {
            border-bottom: 2px solid var(--gray-light);
            padding: 20px 28px;
        }

        .modal-header .modal-title {
            font-weight: 800;
            color: var(--pure-black);
        }

        .modal-header .modal-title i {
            color: var(--primary-red);
            margin-right: 8px;
        }

        .modal-body {
            padding: 24px 28px;
        }

        .modal-footer {
            border-top: 2px solid var(--gray-light);
            padding: 20px 28px;
        }

        .form-label {
            font-weight: 700;
            color: var(--pure-black);
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 1.5px solid var(--gray-light);
            border-radius: 14px;
            padding: 10px 14px;
            transition: var(--transition-smooth);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-red);
            box-shadow: 0 0 0 3px rgba(196, 30, 58, 0.15);
            outline: none;
        }

        /* ========== ALERT STYLES ========== */
        .alert-custom {
            border-radius: 20px;
            border: none;
            padding: 16px 20px;
            margin-bottom: 24px;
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

        /* ========== EMPTY STATE ========== */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: var(--off-white);
            border-radius: 28px;
        }

        .empty-state i {
            font-size: 64px;
            color: var(--gray-light);
            margin-bottom: 16px;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .topbar {
                padding: 20px 24px;
            }
            .topbar h1 {
                font-size: 1.4rem;
            }
            .product-grid {
                grid-template-columns: 1fr;
            }
            .container-fluid {
                padding-left: 16px;
                padding-right: 16px;
            }
        }

        /* ========== ANIMATION ========== */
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

        .products-content {
            animation: fadeInUp 0.4s ease-out;
        }

        /* Focus ring for accessibility */
        :focus-visible {
            outline: 3px solid var(--primary-red);
            outline-offset: 3px;
            border-radius: 12px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid p-4 products-content">
        <!-- RED TOPBAR -->
        <div class="topbar d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h1><i class="bi bi-box2 me-2"></i> Product Management</h1>
                <p class="mb-0">Manage your premium footwear inventory</p>
            </div>
            <div>
                <button class="btn-red" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="bi bi-plus-circle"></i> Add Product
                </button>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if (!empty($errors)): ?>
            <div class="alert-custom alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize_output($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert-custom alert-success">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Product Grid -->
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h5 class="mb-2">No products yet</h5>
                <p class="text-muted">Click the "Add Product" button to get started</p>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-badge">
                            <?php echo sanitize_output($product['category'] ?: 'General'); ?>
                        </div>
                        <div class="product-name">
                            <?php echo sanitize_output($product['name']); ?>
                        </div>
                        <div class="product-price">
                            ₱<?php echo number_format($product['price'], 2); ?>
                        </div>
                        <div class="product-stock">
                            <i class="bi bi-box-seam"></i>
                            <span class="stock-badge 
                                <?php 
                                    if ($product['stock_quantity'] > 20) echo 'high';
                                    elseif ($product['stock_quantity'] > 5) echo 'medium';
                                    else echo 'low';
                                ?>
                            ">
                                Stock: <?php echo $product['stock_quantity']; ?> units
                            </span>
                        </div>
                        <div class="product-description">
                            <?php echo sanitize_output($product['description'] ?: 'No description provided.'); ?>
                        </div>
                        <div class="product-actions">
                            <button class="btn-sm-red" data-bs-toggle="modal" data-bs-target="#editProduct<?php echo $product['id']; ?>">
                                <i class="bi bi-pencil"></i> Edit
                            </button>
                            <button class="btn-sm-outline" data-bs-toggle="modal" data-bs-target="#deleteProduct<?php echo $product['id']; ?>">
                                <i class="bi bi-trash"></i> Delete
                            </button>
                        </div>
                    </div>

                    <!-- Edit Modal -->
                    <div class="modal fade" id="editProduct<?php echo $product['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Product</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="csrf_token" value="<?php echo sanitize_output($csrf_token); ?>">
                                        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Product Name</label>
                                            <input type="text" name="name" class="form-control" value="<?php echo sanitize_output($product['name']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea name="description" class="form-control" rows="3"><?php echo sanitize_output($product['description']); ?></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Price (₱)</label>
                                            <input type="number" step="0.01" name="price" class="form-control" value="<?php echo $product['price']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Stock Quantity</label>
                                            <input type="number" name="stock" class="form-control" value="<?php echo $product['stock_quantity']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Category</label>
                                            <input type="text" name="category" class="form-control" value="<?php echo sanitize_output($product['category']); ?>" placeholder="e.g., Running, Casual, Boots">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn-outline-red" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="edit" class="btn-red"><i class="bi bi-check"></i> Update</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Delete Modal -->
                    <div class="modal fade" id="deleteProduct<?php echo $product['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header border-danger">
                                    <h5 class="modal-title text-danger"><i class="bi bi-trash3"></i> Delete Product</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p>Are you sure you want to delete <strong><?php echo sanitize_output($product['name']); ?></strong>?</p>
                                    <p class="text-muted small">This action cannot be undone. All related sales records will also be removed.</p>
                                </div>
                                <div class="modal-footer">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo sanitize_output($csrf_token); ?>">
                                        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                        <button type="button" class="btn-outline-red" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="delete" class="btn-red"><i class="bi bi-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Product Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo sanitize_output($csrf_token); ?>">
                        <div class="mb-3">
                            <label class="form-label">Product Name</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g., Achilles Apex Runner" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Product description, features, materials..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Price (₱)</label>
                            <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Initial Stock</label>
                            <input type="number" name="stock" class="form-control" placeholder="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" placeholder="e.g., Running, Casual, Boots">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-outline-red" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add" class="btn-red"><i class="bi bi-plus"></i> Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>