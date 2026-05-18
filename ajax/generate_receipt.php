<?php
require_once '../config.php';
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transaction = json_decode($_POST['transaction'], true);

    // Generate receipt HTML
    ob_start();
    include '../views/receipt_template.php';
    $html = ob_get_clean();

    // Generate PDF
    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Output PDF
    $dompdf->stream('receipt.pdf', ['Attachment' => false]);
    exit;
}
?>