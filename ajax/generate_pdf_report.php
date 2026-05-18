<?php
require_once '../config.php';
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportType = $_POST['report_type'] ?? 'daily_sales';

    // Fetch data based on report type
    $conn = new PDO('mysql:host=localhost;dbname=casestudy', 'root', '');
    $data = [];
    if ($reportType === 'daily_sales') {
        $query = $conn->query('SELECT * FROM sales WHERE DATE(date) = CURDATE()');
        $data = $query->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($reportType === 'monthly_sales') {
        $query = $conn->query('SELECT * FROM sales WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())');
        $data = $query->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($reportType === 'inventory') {
        $query = $conn->query('SELECT * FROM inventory');
        $data = $query->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($reportType === 'transactions') {
        $query = $conn->query('SELECT * FROM transactions');
        $data = $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate HTML for the report
    ob_start();
    include '../views/pdf_report_template.php';
    $html = ob_get_clean();

    // Generate PDF
    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Output PDF
    $dompdf->stream('report.pdf', ['Attachment' => false]);
    exit;
}
?>