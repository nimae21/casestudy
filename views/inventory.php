<?php include __DIR__ . '/layouts/header.php'; ?>

<div class="container mt-5">
    <h1>Inventory</h1>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Quantity</th>
                <th>Price</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= $item['id'] ?></td>
                    <td><?= $item['name'] ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td>$<?= number_format($item['price'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<form action="/ajax/import_products.php" method="POST" enctype="multipart/form-data" class="mt-4">
    <div class="mb-3">
        <label for="excel_file" class="form-label">Import Products (Excel)</label>
        <input type="file" class="form-control" id="excel_file" name="excel_file" required>
    </div>
    <button type="submit" class="btn btn-primary">Upload</button>
</form>

<?php include __DIR__ . '/layouts/footer.php'; ?>