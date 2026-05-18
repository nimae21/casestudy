<?php include __DIR__ . '/layouts/header.php'; ?>

<div class="container mt-5">
    <h1>Transaction History</h1>
    <form id="filter-form" class="mb-4">
        <div class="row">
            <div class="col-md-4">
                <label for="date" class="form-label">Date</label>
                <input type="date" class="form-control" id="date" name="date">
            </div>
            <div class="col-md-4">
                <label for="cashier" class="form-label">Cashier</label>
                <input type="text" class="form-control" id="cashier" name="cashier" placeholder="Enter cashier name">
            </div>
            <div class="col-md-4">
                <label for="transaction_number" class="form-label">Transaction Number</label>
                <input type="text" class="form-control" id="transaction_number" name="transaction_number" placeholder="Enter transaction number">
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">Filter</button>
    </form>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Transaction #</th>
                <th>Cashier</th>
                <th>Date</th>
                <th>Items</th>
                <th>Payment Method</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody id="transaction-list">
            <!-- Transactions will be dynamically loaded here -->
        </tbody>
    </table>
</div>

<script>
    document.getElementById('filter-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const params = new URLSearchParams(formData).toString();

        fetch(`/ajax/fetch_transactions.php?${params}`)
            .then(response => response.json())
            .then(data => {
                const list = document.getElementById('transaction-list');
                list.innerHTML = '';
                data.forEach(transaction => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${transaction.id}</td>
                        <td>${transaction.cashier}</td>
                        <td>${transaction.date}</td>
                        <td>${transaction.items}</td>
                        <td>${transaction.payment_method}</td>
                        <td>$${transaction.total}</td>
                    `;
                    list.appendChild(row);
                });
            });
    });
</script>

<?php include __DIR__ . '/layouts/footer.php'; ?>