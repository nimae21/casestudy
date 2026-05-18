<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/receipt.css">
    <title>Receipt</title>
</head>
<body>
    <div class="receipt">
        <h1>Business Name</h1>
        <p>Transaction #: <?= $transaction['id'] ?></p>
        <p>Cashier: <?= $transaction['cashier'] ?></p>
        <p>Date: <?= $transaction['date'] ?></p>

        <div class="details">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transaction['items'] as $item): ?>
                        <tr>
                            <td><?= $item['name'] ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td><?= number_format($item['price'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="totals">
            <p>Subtotal: $<?= number_format($transaction['subtotal'], 2) ?></p>
            <p>Total: $<?= number_format($transaction['total'], 2) ?></p>
            <p>Cash Received: $<?= number_format($transaction['cash'], 2) ?></p>
            <p>Change: $<?= number_format($transaction['change'], 2) ?></p>
        </div>
    </div>
</body>
</html>