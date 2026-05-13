<?php
require_once '../config.php';
require_login();
if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'];
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $product_id = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']);
        $stmt = $pdo->prepare("CALL stock_in(?, ?, ?)");
        $stmt->execute([$product_id, $quantity, $_SESSION['user_id']]);
        $success = 'Stock updated successfully!';
        // Real-time update
        $pusher = get_pusher();
        $pusher->trigger('pos-channel', 'stock-updated', ['product_id' => $product_id, 'quantity' => $quantity]);
    }
}

$stmt = $pdo->query("SELECT id, name FROM products ORDER BY name");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - POS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid p-4">
        <h2 class="mb-4"><i class="bi bi-clipboard-check"></i> Inventory Management</h2>

        <?php if ($errors): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php foreach ($errors as $error): ?>
                    <div><i class="bi bi-exclamation-circle"></i> <?php echo sanitize_output($error); ?></div>
                <?php endforeach; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Add Stock</h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo sanitize_output($csrf_token); ?>">
                            <div class="mb-3">
                                <label class="form-label">Select Product</label>
                                <select name="product_id" class="form-select" required>
                                    <option value="">-- Choose Product --</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"><?php echo sanitize_output($product['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Quantity to Add</label>
                                <input type="number" name="quantity" class="form-control" placeholder="Enter quantity" required min="1">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-plus"></i> Add Stock
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card shadow-sm border-0 bg-light">
                    <div class="card-body">
                        <h5><i class="bi bi-info-circle"></i> Stock Management Tips</h5>
                        <ul class="mb-0">
                            <li>Always verify stock quantities before adding new items</li>
                            <li>Keep high-demand products well-stocked</li>
                            <li>Monitor low stock levels regularly</li>
                            <li>Update inventory after each sale</li>
                            <li>Review stock reports weekly</li>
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