<?php include __DIR__ . '/layouts/header.php'; ?>

<div class="container mt-5">
    <h1>Point of Sale</h1>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cart as $item): ?>
                <tr>
                    <td><?= $item['id'] ?></td>
                    <td><?= $item['name'] ?></td>
                    <td>$<?= number_format($item['price'], 2) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <h3>Total: $<?= number_format($total, 2) ?></h3>
</div>

<div class="mb-3">
    <label for="barcode" class="form-label">Scan Barcode</label>
    <input type="text" class="form-control" id="barcode" placeholder="Scan or enter barcode">
</div>
<script>
    document.getElementById('barcode').addEventListener('change', function() {
        const barcode = this.value;
        fetch('/ajax/search_barcode.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ barcode })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Product:', data.product);
                // Add product to cart logic here
            } else {
                alert(data.message);
            }
        });
    });
</script>

<?php include __DIR__ . '/layouts/footer.php'; ?>