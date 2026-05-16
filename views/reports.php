<?php include __DIR__ . '/layouts/header.php'; ?>

<div class="container mt-5">
    <h1>Reports</h1>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Date</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reports as $report): ?>
                <tr>
                    <td><?= $report['id'] ?></td>
                    <td><?= $report['name'] ?></td>
                    <td><?= $report['date'] ?></td>
                    <td>$<?= number_format($report['total'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/layouts/footer.php'; ?>