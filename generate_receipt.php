<?php
require_once 'config.php';
require_once 'vendor/autoload.php'; // Dompdf

use Dompdf\Dompdf;

if (isset($_GET['transaction_id'])) {
    $transaction_id = $_GET['transaction_id'];

    // Fetch transaction details
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE transaction_id = ?");
    $stmt->execute([$transaction_id]);
    $transaction = $stmt->fetch();

    if ($transaction) {
        // Fetch purchased items
        $stmt = $pdo->prepare("SELECT * FROM transaction_items WHERE transaction_id = ?");
        $stmt->execute([$transaction_id]);
        $items = $stmt->fetchAll();

        // Generate receipt HTML
        ob_start();
        include 'views/receipt_template.php';
        $html = ob_get_clean();

        // Generate PDF
        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Output PDF
        $dompdf->stream("receipt_$transaction_id.pdf", ["Attachment" => false]);
    } else {
        echo "Transaction not found.";
    }
} else {
    echo "Invalid request.";
}
?>