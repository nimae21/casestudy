<?php
require_once '../config.php';
require_login();

require_once '../vendor/autoload.php'; // Include Dompdf

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $csrf_token = $_POST['csrf_token'];

    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $cart = json_decode($_POST['cart'], true);

        if ($cart && count($cart) > 0) {
            $pdo->beginTransaction();

            try {
                // 1. Compute total first
                $total = 0;
                foreach ($cart as $item) {
                    $quantity = intval($item['quantity']);
                    $price = floatval($item['price']);
                    $total += $quantity * $price;
                }

                // 2. Insert sale
                $stmt = $pdo->prepare("
                    INSERT INTO sales (user_id, sale_date, total_amount)
                    VALUES (?, NOW(), ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $total
                ]);

                // 3. Get the new sale ID
                $sale_id = $pdo->lastInsertId();

                if (!$sale_id) {
                    throw new Exception('Failed to retrieve sale ID.');
                }

                // 4. Insert sale items and update stock
                foreach ($cart as $item) {
                    $product_id = intval($item['id']);
                    $quantity = intval($item['quantity']);
                    $price = floatval($item['price']);

                    // Insert sale item
                    $stmt = $pdo->prepare("
                        INSERT INTO sale_items
                        (sale_id, product_id, quantity, price)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $sale_id,
                        $product_id,
                        $quantity,
                        $price
                    ]);

                    // Update stock
                    $stmt = $pdo->prepare("
                        UPDATE products
                        SET stock_quantity = stock_quantity - ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $quantity,
                        $product_id
                    ]);
                }

                // 5. Commit transaction
                $pdo->commit();

                // 6. Clear cart
                unset($_SESSION['cart']);

                // 7. Redirect to immediate PDF download
                echo "<script>
    window.location.href = '../ajax/generate_receipt.php?sale_id=" . (int)$sale_id . "';
</script>";
exit;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('Error processing sale: ' . $e->getMessage());
                $errors[] = 'Error processing sale. Please try again.';
            }
        } else {
            $errors[] = 'Cart is empty.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_receipt'])) {
    $receipt_data = json_decode($_POST['receipt_data'], true);

    // Generate receipt PDF
    $dompdf = new Dompdf\Dompdf();
    ob_start();
    include '../views/receipt_template.php'; // Use receipt template
    $html = ob_get_clean();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream('receipt.pdf', ['Attachment' => true]);
    exit;
}

$stmt = $pdo->query("SELECT id, name, price, stock_quantity FROM products WHERE stock_quantity > 0 ORDER BY name");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>ACHILLES | Point of Sale - Premium Footwear POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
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

        /* ========== PRODUCT GRID ========== */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 20px;
        }

        .product-card {
            background: var(--pure-white);
            border: 2px solid var(--gray-light);
            border-radius: 20px;
            padding: 20px 16px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition-smooth);
            position: relative;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-6px);
            border-color: var(--primary-red);
            box-shadow: var(--shadow-card-hover);
        }

        .product-card:active {
            transform: translateY(2px);
        }

        .product-card h5 {
            font-size: 1rem;
            margin-bottom: 8px;
            font-weight: 700;
            color: var(--pure-black);
        }

        .product-card .price {
            color: var(--primary-red);
            font-size: 1.25rem;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .product-card .stock {
            font-size: 0.75rem;
            color: var(--gray-medium);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }

        .btn-add-red {
            background: var(--primary-red);
            color: white;
            border: none;
            width: 100%;
            padding: 8px 12px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: var(--transition-smooth);
            box-shadow: 0 2px 4px rgba(196, 30, 58, 0.2);
        }

        .btn-add-red:hover {
            background: var(--primary-red-dark);
            transform: translateY(-2px);
        }

        /* ========== CART SECTION - STICKY RED THEME ========== */
        .cart-container {
            background: var(--pure-white);
            border: 2px solid var(--gray-light);
            border-radius: 28px;
            padding: 24px;
            position: sticky;
            top: 100px;
            box-shadow: var(--shadow-card);
            transition: var(--transition-smooth);
        }

        .cart-container:hover {
            border-color: var(--primary-red);
            box-shadow: var(--shadow-card-hover);
        }

        .cart-container h5 {
            font-weight: 800;
            color: var(--pure-black);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .cart-container h5 i {
            color: var(--primary-red);
            font-size: 1.4rem;
        }

        .cart-items-list {
            max-height: 450px;
            overflow-y: auto;
            margin-top: 16px;
        }

        .cart-item {
            background: var(--off-white);
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition-smooth);
            border-left: 3px solid var(--primary-red);
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-name {
            font-weight: 700;
            color: var(--pure-black);
            font-size: 0.9rem;
            margin-bottom: 4px;
        }

        .cart-item-details {
            font-size: 0.75rem;
            color: var(--gray-medium);
        }

        .cart-item-price {
            font-weight: 700;
            color: var(--primary-red);
            font-size: 0.9rem;
        }

        .cart-item-actions {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .cart-item-actions button {
            background: transparent;
            border: none;
            padding: 4px 8px;
            border-radius: 8px;
            transition: var(--transition-smooth);
        }

        .btn-remove-cart {
            color: var(--primary-red);
        }

        .btn-remove-cart:hover {
            background: rgba(196, 30, 58, 0.1);
            transform: scale(1.05);
        }

        .cart-total {
            background: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-red-dark) 100%);
            padding: 20px;
            border-radius: 20px;
            margin-top: 20px;
            text-align: center;
            color: white;
        }

        .cart-total p {
            margin-bottom: 4px;
            opacity: 0.9;
            font-weight: 600;
        }

        .cart-total h4 {
            margin: 0;
            font-weight: 800;
            font-size: 1.8rem;
        }

        .btn-checkout {
            background: var(--pure-black);
            color: white;
            border: none;
            width: 100%;
            padding: 14px;
            border-radius: 40px;
            font-weight: 700;
            font-size: 1rem;
            margin-top: 16px;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-checkout:hover:not(:disabled) {
            background: var(--primary-red);
            transform: translateY(-2px);
            box-shadow: var(--shadow-3d-hover);
        }

        .btn-checkout:disabled {
            opacity: 0.5;
            cursor: not-allowed;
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
        .empty-cart {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray-medium);
        }

        .empty-cart i {
            font-size: 48px;
            margin-bottom: 12px;
            opacity: 0.5;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 992px) {
            .cart-container {
                position: relative;
                top: 0;
                margin-top: 24px;
            }
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 16px;
            }
        }

        @media (max-width: 768px) {
            .topbar {
                padding: 20px 24px;
            }
            .topbar h1 {
                font-size: 1.4rem;
            }
            .container-fluid {
                padding-left: 16px;
                padding-right: 16px;
            }
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
                gap: 12px;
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

        .pos-content {
            animation: fadeInUp 0.4s ease-out;
        }

        /* Focus ring */
        :focus-visible {
            outline: 3px solid var(--primary-red);
            outline-offset: 3px;
            border-radius: 12px;
        }

        /* Scrollbar styling */
        .cart-items-list::-webkit-scrollbar {
            width: 6px;
        }

        .cart-items-list::-webkit-scrollbar-track {
            background: var(--gray-light);
            border-radius: 10px;
        }

        .cart-items-list::-webkit-scrollbar-thumb {
            background: var(--primary-red);
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid p-4 pos-content">
        <!-- RED TOPBAR -->
        <div class="topbar d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h1><i class="bi bi-bag-check me-2"></i> Point of Sale</h1>
                <p class="mb-0">Process transactions quickly and efficiently</p>
            </div>
            <div>
                <small style="opacity: 0.85; font-weight: 500;"><?php echo date('F d, Y - h:i A'); ?></small>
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

        <div class="row g-4">
            <!-- Products Section -->
            <div class="col-lg-9">
                <div class="card border-0" style="border-radius: 28px; background: transparent;">
                    <div class="card-body p-0">
                        <?php if (empty($products)): ?>
                            <div class="empty-state text-center py-5 bg-light" style="border-radius: 28px;">
                                <i class="bi bi-inbox" style="font-size: 48px; color: var(--gray-light);"></i>
                                <p class="text-muted mt-3">No products available with stock</p>
                            </div>
                        <?php else: ?>
                            <div class="product-grid" id="products">
                                <?php foreach ($products as $product): ?>
                                    <div class="product-card" data-id="<?php echo $product['id']; ?>" data-name="<?php echo sanitize_output($product['name']); ?>" data-price="<?php echo $product['price']; ?>" data-stock="<?php echo $product['stock_quantity']; ?>">
                                        <h5><?php echo sanitize_output($product['name']); ?></h5>
                                        <div class="price">₱<?php echo number_format($product['price'], 2); ?></div>
                                        <div class="stock"><i class="bi bi-boxes"></i> <?php echo $product['stock_quantity']; ?> left</div>
                                        <button class="btn-add-red" onclick="addToCart(<?php echo $product['id']; ?>)">
                                            <i class="bi bi-plus-lg"></i> Add to Cart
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
                    <h5>
                        <i class="bi bi-cart-fill"></i> 
                        Shopping Cart
                    </h5>
                    <div id="cart-items" class="cart-items-list">
                        <div class="empty-cart">
                            <i class="bi bi-cart-x"></i>
                            <p class="mb-0 small">Cart is empty</p>
                        </div>
                    </div>
                    <div class="cart-total">
                        <p>Total Amount</p>
                        <h4>₱<span id="total">0.00</span></h4>
                    </div>
                    <form method="post" id="checkout-form">
                        <input type="hidden" name="csrf_token" value="<?php echo sanitize_output($csrf_token); ?>">
                        <input type="hidden" name="cart" id="cart-data">
                        <button type="submit" name="checkout" class="btn-checkout" id="checkout-btn" disabled>
                            <i class="bi bi-credit-card-2-front"></i> Checkout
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
            const productCard = document.querySelector(`.product-card[data-id="${productId}"]`);
            if (!productCard) return;
            
            const name = productCard.dataset.name;
            const price = parseFloat(productCard.dataset.price);
            const stock = parseInt(productCard.dataset.stock);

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
            
            // Visual feedback
            const btn = productCard.querySelector('.btn-add-red');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check-lg"></i> Added!';
            setTimeout(() => {
                btn.innerHTML = originalText;
            }, 800);
        }

        function removeFromCart(productId) {
            cart = cart.filter(item => item.id != productId);
            updateCart();
        }

        function updateQuantity(productId, quantity) {
            const item = cart.find(i => i.id == productId);
            if (item) {
                const newQty = parseInt(quantity);
                if (newQty > 0) {
                    const productCard = document.querySelector(`.product-card[data-id="${productId}"]`);
                    const stock = productCard ? parseInt(productCard.dataset.stock) : 999;
                    if (newQty <= stock) {
                        item.quantity = newQty;
                    } else {
                        alert('⚠️ Not enough stock available');
                        item.quantity = stock;
                    }
                } else {
                    removeFromCart(productId);
                    return;
                }
                updateCart();
            }
        }

        function updateCart() {
            const cartList = document.getElementById('cart-items');
            cartList.innerHTML = '';
            total = 0;

            if (cart.length === 0) {
                cartList.innerHTML = `
                    <div class="empty-cart">
                        <i class="bi bi-cart-x"></i>
                        <p class="mb-0 small">Cart is empty</p>
                    </div>
                `;
                document.getElementById('checkout-btn').disabled = true;
            } else {
                cart.forEach(item => {
                    const itemTotal = (item.price * item.quantity).toFixed(2);
                    const div = document.createElement('div');
                    div.className = 'cart-item';
                    div.innerHTML = `
                        <div class="cart-item-info">
                            <div class="cart-item-name">${escapeHtml(item.name)}</div>
                            <div class="cart-item-details">
                                ₱${item.price.toFixed(2)} × ${item.quantity}
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div class="cart-item-price mb-2">₱${itemTotal}</div>
                            <div class="cart-item-actions">
                                <button class="btn-remove-cart" onclick="removeFromCart(${item.id})" title="Remove">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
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

        // Helper function to escape HTML
        function escapeHtml(str) {
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }

        // Pusher for real-time updates
        const pusher = new Pusher('<?php echo PUSHER_APP_KEY; ?>', {
            cluster: '<?php echo PUSHER_CLUSTER; ?>',
            forceTLS: true
        });
        const channel = pusher.subscribe('pos-channel');
        channel.bind('product-added', function(data) {
            console.log('New product: ' + data.product);
            // Optional: reload products or show notification
        });
    </script>
</body>
</html>