<?php include __DIR__ . '/layouts/header.php'; ?>

<div class="container mt-5">
    <h1>Welcome to the Dashboard</h1>
    <div class="row">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Total Sales</h5>
                    <p class="card-text">$<?= number_format($totalSales, 2) ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Total Products</h5>
                    <p class="card-text"><?= $totalProducts ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Low Stock Count</h5>
                    <p class="card-text"><?= $lowStockCount ?></p>
                </div>
            </div>
    </div>
</div>

<div class="low-stock-alerts">
    <h3>Low Stock Alerts</h3>
    <ul id="low-stock-list"></ul>
</div>
<script>
    fetch('/ajax/low_stock_alerts.php')
        .then(response => response.json())
        .then(data => {
            const list = document.getElementById('low-stock-list');
            data.forEach(item => {
                const li = document.createElement('li');
                li.textContent = `${item.name} - ${item.quantity} left`;
                li.style.color = 'red';
                list.appendChild(li);
            });
        });
</script>

<div class="analytics">
    <h3>Dashboard Analytics</h3>
    <div class="row">
        <div class="col-md-4">
            <p>Total Sales: <span id="total-sales"></span></p>
            <p>Today's Sales: <span id="todays-sales"></span></p>
            <p>Monthly Revenue: <span id="monthly-revenue"></span></p>
        </div>
        <div class="col-md-4">
            <p>Low Stock Count: <span id="low-stock-count"></span></p>
            <p>Total Products: <span id="total-products"></span></p>
        </div>
        <div class="col-md-4">
            <h4>Best-Selling Products</h4>
            <ul id="best-selling-products"></ul>
        </div>
    </div>
    <h4>Recent Transactions</h4>
    <ul id="recent-transactions"></ul>
    <canvas id="sales-chart" width="400" height="200"></canvas>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    fetch('/ajax/dashboard_analytics.php')
        .then(response => response.json())
        .then(data => {
            document.getElementById('total-sales').textContent = `$${data.totalSales}`;
            document.getElementById('todays-sales').textContent = `$${data.todaysSales}`;
            document.getElementById('monthly-revenue').textContent = `$${data.monthlyRevenue}`;
            document.getElementById('low-stock-count').textContent = data.lowStockCount;
            document.getElementById('total-products').textContent = data.totalProducts;

            const bestSellingList = document.getElementById('best-selling-products');
            data.bestSellingProducts.forEach(product => {
                const li = document.createElement('li');
                li.textContent = `${product.name} - ${product.total_sold} sold`;
                bestSellingList.appendChild(li);
            });

            const recentTransactionsList = document.getElementById('recent-transactions');
            data.recentTransactions.forEach(transaction => {
                const li = document.createElement('li');
                li.textContent = `#${transaction.id} - $${transaction.total} on ${transaction.date}`;
                recentTransactionsList.appendChild(li);
            });

            const ctx = document.getElementById('sales-chart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Total Sales', "Today's Sales", 'Monthly Revenue'],
                    datasets: [{
                        label: 'Sales Data',
                        data: [data.totalSales, data.todaysSales, data.monthlyRevenue],
                        backgroundColor: ['#4caf50', '#2196f3', '#ff9800'],
                    }]
                }
            });

            // Revenue Trends Chart
            const revenueCtx = document.getElementById('revenue-trends-chart').getContext('2d');
            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: data.revenueTrends.map(trend => trend.date),
                    datasets: [{
                        label: 'Revenue',
                        data: data.revenueTrends.map(trend => trend.revenue),
                        borderColor: '#4caf50',
                        fill: false,
                    }]
                }
            });

            // Product Categories Chart
            const categoryCtx = document.getElementById('product-categories-chart').getContext('2d');
            new Chart(categoryCtx, {
                type: 'pie',
                data: {
                    labels: data.productCategories.map(category => category.category),
                    datasets: [{
                        data: data.productCategories.map(category => category.count),
                        backgroundColor: ['#ff6384', '#36a2eb', '#cc65fe', '#ffce56'],
                    }]
                }
            });
        });
</script>

<?php include __DIR__ . '/layouts/footer.php'; ?>