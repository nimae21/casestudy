<?php
require_once '../config.php';
require_login();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $csrf_token = $_POST['csrf_token'];
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $cart = json_decode($_POST['cart'], true);
        if ($cart) {
            $pdo->beginTransaction();
            try {
                // Insert sale
                $stmt = $pdo->prepare("INSERT INTO sales (user_id, total_amount) VALUES (?, 0)");
                $stmt->execute([$_SESSION['user_id']]);
                $sale_id = $pdo->lastInsertId();
                $total = 0;

                foreach ($cart as $item) {
                    $product_id = intval($item['id']);
                    $quantity = intval($item['quantity']);
                    $price = floatval($item['price']);
                    $stmt = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$sale_id, $product_id, $quantity, $price]);
                    $total += $quantity * $price;

                    // Update stock
                    $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                    $stmt->execute([$quantity, $product_id]);
                }

                // Update total
                $stmt = $pdo->prepare("UPDATE sales SET total_amount = ? WHERE id = ?");
                $stmt->execute([$total, $sale_id]);

                $pdo->commit();
                $success = 'Sale completed successfully. Total: $' . number_format($total, 2);

                // Real-time update
                $pusher = get_pusher();
                $pusher->trigger('pos-channel', 'sale-completed', ['total' => $total, 'user' => $_SESSION['username']]);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'Error processing sale: ' . $e->getMessage();
            }
        }
    }
}

$stmt = $pdo->query("SELECT id, name, price, stock_quantity FROM products WHERE stock_quantity > 0 ORDER BY name");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS - POS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <style>
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
        }
        .product-card {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .product-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
            transform: translateY(-3px);
        }
        .product-card h5 {
            font-size: 13px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .product-card .price {
            color: #10b981;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .product-card .stock {
            font-size: 11px;
            color: #6b7280;
        }
        .product-card button {
            width: 100%;
            padding: 6px;
            font-size: 12px;
            margin-top: 8px;
        }
        .cart-container {
            background: linear-gradient(135deg, #f0f9ff, #f0fdf4);
            border: 2px solid #667eea;
            border-radius: 10px;
            padding: 20px;
            position: sticky;
            top: 100px;
        }
        .cart-item {
            background: white;
            padding: 10px;
            margin-bottom: 8px;
            border-radius: 6px;
            font-size: 13px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 3px solid #667eea;
        }
        .cart-item button {
            padding: 2px 6px;
            font-size: 11px;
        }
        .cart-total {
            background: white;
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
            text-align: center;
            border: 2px solid #667eea;
        }
        .cart-total h4 {
            margin: 0;
            color: #10b981;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid p-4">
        <h2 class="mb-4"><i class="bi bi-bag-check"></i> Point of Sale</h2>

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

        <div class="row g-4">
            <!-- Products Section -->
            <div class="col-lg-9">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-box"></i> Available Products</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($products)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-inbox" style="font-size: 40px;"></i>
                                <p>No products available with stock</p>
                            </div>
                        <?php else: ?>
                            <div class="product-grid" id="products">
                                <?php foreach ($products as $product): ?>
                                    <div class="product-card" data-id="<?php echo $product['id']; ?>" data-name="<?php echo sanitize_output($product['name']); ?>" data-price="<?php echo $product['price']; ?>" data-stock="<?php echo $product['stock_quantity']; ?>">
                                        <h5><?php echo sanitize_output($product['name']); ?></h5>
                                        <div class="price">$<?php echo number_format($product['price'], 2); ?></div>
                                        <div class="stock"><i class="bi bi-boxes"></i> <?php echo $product['stock_quantity']; ?> left</div>
                                        <button class="btn btn-sm btn-primary" onclick="addToCart(<?php echo $product['id']; ?>)">
                                            <i class="bi bi-plus-lg"></i> Add
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Cart Section -->
            <div class="col-lg-3">
                <div class="cart-container">
                    <h5><i class="bi bi-bag-heart"></i> Shopping Cart</h5>
                    <div id="cart-items" style="max-height: 400px; overflow-y: auto; margin-top: 15px;">
                        <p class="text-muted small text-center">Cart is empty</p>
                    </div>
                    <div class="cart-total">
                        <p class="mb-2">Total Amount</p>
                        <h4>$<span id="total">0.00</span></h4>
                    </div>
                    <form method="post" id="checkout-form" class="mt-3">
                        <input type="hidden" name="csrf_token" value="<?php echo sanitize_output($csrf_token); ?>">
                        <input type="hidden" name="cart" id="cart-data">
                        <button type="submit" name="checkout" class="btn btn-success w-100" id="checkout-btn" disabled>
                            <i class="bi bi-credit-card"></i> Checkout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let cart = [];
        let total = 0;

        function addToCart(productId) {
            const product = document.querySelector(`[data-id="${productId}"]`);
            const name = product.dataset.name;
            const price = parseFloat(product.dataset.price);
            const stock = parseInt(product.dataset.stock);

            let existing = cart.find(item => item.id == productId);
            if (existing) {
                if (existing.quantity < stock) {
                    existing.quantity++;
                } else {
                    alert('⚠️ Not enough stock available');
                    return;
                }
            } else {
                cart.push({id: productId, name: name, price: price, quantity: 1});
            }
            updateCart();
        }

        function removeFromCart(productId) {
            cart = cart.filter(item => item.id != productId);
            updateCart();
        }

        function updateQuantity(productId, quantity) {
            const item = cart.find(i => i.id == productId);
            if (item) {
                item.quantity = Math.max(1, parseInt(quantity));
                updateCart();
            }
        }

        function updateCart() {
            const cartList = document.getElementById('cart-items');
            cartList.innerHTML = '';
            total = 0;

            if (cart.length === 0) {
                cartList.innerHTML = '<p class="text-muted small text-center">Cart is empty</p>';
                document.getElementById('checkout-btn').disabled = true;
            } else {
                cart.forEach(item => {
                    const itemTotal = (item.price * item.quantity).toFixed(2);
                    const div = document.createElement('div');
                    div.className = 'cart-item';
                    div.innerHTML = `
                        <div style="flex: 1;">
                            <strong>${item.name}</strong><br>
                            <small>$${item.price.toFixed(2)} × ${item.quantity}</small>
                        </div>
                        <div style="text-align: right;">
                            <div class="mb-2">$${itemTotal}</div>
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeFromCart(${item.id})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    `;
                    cartList.appendChild(div);
                    total += item.price * item.quantity;
                });
                document.getElementById('checkout-btn').disabled = false;
            }

            document.getElementById('total').textContent = total.toFixed(2);
            document.getElementById('cart-data').value = JSON.stringify(cart);
        }

        // Pusher for real-time updates
        const pusher = new Pusher('<?php echo PUSHER_APP_KEY; ?>', {
            cluster: '<?php echo PUSHER_CLUSTER; ?>',
            forceTLS: true
        });
        const channel = pusher.subscribe('pos-channel');
        channel.bind('product-added', function(data) {
            console.log('New product: ' + data.product);
        });
    </script>
</body>
</html>