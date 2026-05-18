<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Use absolute paths
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Check URL parameter
if (!isset($_GET['sale_id']) || !is_numeric($_GET['sale_id'])) {
    error_log('Invalid request: Missing or invalid sale_id.');
    die('Invalid request. Missing sale_id.');
}

$sale_id = (int) $_GET['sale_id'];

if ($sale_id <= 0) {
    error_log('Invalid sale ID: ' . $sale_id);
    die('Invalid sale ID.');
}

// Check database connection
if (!isset($pdo) || !($pdo instanceof PDO)) {
    error_log('Database connection not found.');
    die('Database connection not found.');
}

try {
    // Fetch sale
    $stmt = $pdo->prepare("
        SELECT s.*, u.username
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.id
        WHERE s.id = ?
        LIMIT 1
    ");
    $stmt->execute([$sale_id]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
        error_log('Sale not found for sale_id: ' . $sale_id);
        die('Sale not found.');
    }

    // Fetch items
    $stmt = $pdo->prepare("
        SELECT p.name, si.quantity, si.price,
               (si.quantity * si.price) AS subtotal
        FROM sale_items si
        INNER JOIN products p ON si.product_id = p.id
        WHERE si.sale_id = ?
    ");
    $stmt->execute([$sale_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($items)) {
        error_log('No items found for sale_id: ' . $sale_id);
        die('No items found for this sale.');
    }

    // Normalize values
    $sale['receipt_date'] = $sale['sale_date'] ?? date('Y-m-d H:i:s');
    $sale['username'] = $sale['username'] ?: 'Cashier';
    $sale['total_amount'] = $sale['total_amount'] ?? 0;
    
    // Calculate additional info
    $subtotal = array_sum(array_column($items, 'subtotal'));
    $tax = $subtotal * 0.12; // 12% VAT
    $grand_total = $subtotal + $tax;

    // Configure Dompdf options for better rendering
    $options = new Options();
    $options->set('defaultFont', 'Helvetica');
    $dompdf = new Dompdf($options);

    // Load template with proper styling
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Receipt #' . $sale_id . '</title>
        <style>
            @page {
                margin: 0.75cm;
                size: 80mm auto;
            }
            
            body {
                font-family: "Helvetica", "Arial", sans-serif;
                font-size: 10pt;
                line-height: 1.4;
                color: #000000;
                margin: 0;
                padding: 0;
            }
            
            .receipt {
                max-width: 100%;
                margin: 0 auto;
            }
            
            /* Header Section */
            .header {
                text-align: center;
                margin-bottom: 15px;
                padding-bottom: 10px;
                border-bottom: 1px dashed #CCCCCC;
            }
            
            .store-name {
                font-size: 18pt;
                font-weight: bold;
                color: #C41E3A;
                margin-bottom: 5px;
            }
            
            .store-tagline {
                font-size: 8pt;
                color: #666666;
                margin-bottom: 8px;
            }
            
            .receipt-title {
                font-size: 12pt;
                font-weight: bold;
                margin-top: 8px;
            }
            
            /* Info Section */
            .info-section {
                margin-bottom: 15px;
                padding-bottom: 10px;
                border-bottom: 1px dashed #CCCCCC;
            }
            
            .info-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 4px;
            }
            
            .info-label {
                font-weight: bold;
                color: #333333;
            }
            
            .info-value {
                color: #000000;
            }
            
            /* Items Table */
            .items-table {
                width: 100%;
                margin-bottom: 15px;
                border-collapse: collapse;
            }
            
            .items-table th {
                text-align: left;
                padding-bottom: 8px;
                border-bottom: 1px solid #CCCCCC;
                font-weight: bold;
                font-size: 9pt;
                color: #333333;
            }
            
            .items-table td {
                padding: 6px 0;
                border-bottom: 1px dotted #EEEEEE;
            }
            
            .item-name {
                font-size: 9pt;
            }
            
            .item-qty {
                text-align: center;
                width: 40px;
            }
            
            .item-price {
                text-align: right;
                width: 50px;
            }
            
            .item-subtotal {
                text-align: right;
                width: 55px;
                font-weight: bold;
            }
            
            /* Totals Section */
            .totals-section {
                margin-top: 10px;
                padding-top: 10px;
                border-top: 1px dashed #CCCCCC;
                margin-bottom: 15px;
            }
            
            .total-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 6px;
            }
            
            .total-label {
                font-weight: normal;
            }
            
            .grand-total {
                margin-top: 8px;
                padding-top: 8px;
                border-top: 1px solid #CCCCCC;
                font-weight: bold;
                font-size: 12pt;
            }
            
            .grand-total .total-label {
                font-weight: bold;
            }
            
            .grand-total .total-value {
                font-weight: bold;
                color: #C41E3A;
            }
            
            /* Footer Section */
            .footer {
                text-align: center;
                margin-top: 20px;
                padding-top: 10px;
                border-top: 1px dashed #CCCCCC;
                font-size: 8pt;
                color: #666666;
            }
            
            .thankyou {
                font-size: 10pt;
                font-weight: bold;
                margin-bottom: 8px;
                color: #C41E3A;
            }
            
            /* Utility */
            .text-right {
                text-align: right;
            }
            
            .text-center {
                text-align: center;
            }
            
            .divider {
                border-top: 1px dashed #CCCCCC;
                margin: 10px 0;
            }
        </style>
    </head>
    <body>
        <div class="receipt">
            <!-- Header -->
            <div class="header">
                <div class="store-name">ACHILLES</div>
                <div class="store-tagline">Premium Footwear</div>
                <div class="receipt-title">SALES RECEIPT</div>
            </div>
            
            <!-- Transaction Info -->
            <div class="info-section">
                <div class="info-row">
                    <span class="info-label">Receipt #:</span>
                    <span class="info-value">' . str_pad($sale_id, 8, '0', STR_PAD_LEFT) . '</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Date:</span>
                    <span class="info-value">' . date('Y-m-d', strtotime($sale['receipt_date'])) . '</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Time:</span>
                    <span class="info-value">' . date('h:i A', strtotime($sale['receipt_date'])) . '</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Cashier:</span>
                    <span class="info-value">' . htmlspecialchars($sale['username']) . '</span>
                </div>
            </div>
            
            <!-- Items -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Price</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>';
    
    foreach ($items as $item) {
        $html .= '
                    <tr>
                        <td class="item-name">' . htmlspecialchars($item['name']) . '</td>
                        <td class="item-qty text-center">' . $item['quantity'] . '</td>
                        <td class="item-price text-right">' . number_format($item['price'], 2) . '</td>
                        <td class="item-subtotal text-right">' . number_format($item['subtotal'], 2) . '</td>
                    </tr>';
    }
    
    $html .= '
                </tbody>
            </table>
            
            <!-- Totals -->
            <div class="totals-section">
                <div class="total-row">
                    <span class="total-label">Subtotal:</span>
                    <span>' . number_format($subtotal, 2) . '</span>
                </div>
                <div class="total-row">
                    <span class="total-label">VAT (12%):</span>
                    <span>' . number_format($tax, 2) . '</span>
                </div>
                <div class="total-row grand-total">
                    <span class="total-label">TOTAL:</span>
                    <span class="total-value">' . number_format($grand_total, 2) . '</span>
                </div>
            </div>
            
            <!-- Payment Info -->
            <div class="info-section">
                <div class="info-row">
                    <span class="info-label">Payment Method:</span>
                    <span class="info-value">Cash</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Amount Paid:</span>
                    <span class="info-value">' . number_format($grand_total, 2) . '</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Change:</span>
                    <span class="info-value">0.00</span>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="footer">
                <div class="thankyou">Maraming Salamat sa inyong pagbili!</div>
                <div>Visit us again at achilles.com</div>
                <div class="divider"></div>
                <div>Returns accepted within 7 days with original receipt</div>
                <div>This is a computer-generated receipt - no signature required</div>
            </div>
        </div>
    </body>
    </html>';
    
    // Generate PDF with receipt paper size
    $dompdf->loadHtml($html);
    $dompdf->setPaper([0, 0, 226.77, 600], 'portrait'); // 80mm width receipt paper
    $dompdf->render();

    // Force immediate download
    $dompdf->stream(
        'receipt_' . $sale_id . '.pdf',
        ['Attachment' => true]
    );
    exit;
    
} catch (Exception $e) {
    error_log('Error generating receipt: ' . $e->getMessage());
    die('An error occurred while generating the receipt. Please try again.');
}
?>