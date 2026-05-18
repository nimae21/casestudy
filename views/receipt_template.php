<!DOCTYPE html>
<html>
<head>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
        }
        h2, p {
            text-align: center;
            margin: 2px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border-bottom: 1px solid #ddd;
            padding: 5px;
            text-align: left;
        }
        .right {
            text-align: right;
        }
        .total {
            font-weight: bold;
            font-size: 14px;
        }
    </style>
</head>
<body>

<h2>Achilles</h2>
<p>Receipt</p>
<p>Sale #: <?= htmlspecialchars($sale['id']) ?></p>
<p>Date: <?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($sale['sale_date']))) ?></p>
<p>Cashier: <?= htmlspecialchars($sale['username']) ?></p>

<table>
    <thead>
        <tr>
            <th>Item</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $item): ?>
        <tr>
            <td><?= htmlspecialchars($item['name']) ?></td>
            <td><?= htmlspecialchars($item['quantity']) ?></td>
            <td class="right"><?= number_format($item['price'], 2) ?></td>
            <td class="right"><?= number_format($item['subtotal'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<p class="total">Total: <?= number_format($sale['total_amount'], 2) ?></p>

<p>Thank you for your purchase!</p>

</body>
</html>