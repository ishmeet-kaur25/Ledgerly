<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$bill_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$uid = $_SESSION['user_id'];

// Get bill details
$bill = $conn->query("
    SELECT * FROM bills 
    WHERE id = $bill_id AND user_id = $uid
")->fetch_assoc();

if (!$bill) {
    die("Bill not found!");
}

// Get bill items
$items = $conn->query("
    SELECT * FROM bill_items 
    WHERE bill_id = $bill_id
");

// Include TCPDF
require_once('tcpdf/tcpdf.php');

// Create PDF document
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

$pdf->SetCreator('Ledgerly');
$pdf->SetAuthor($_SESSION['shop_name']);
$pdf->SetTitle('Bill #' . $bill_id);
$pdf->SetSubject('Customer Bill');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 11);

// HTML content for PDF
$html = '
<style>
    .header { text-align: center; margin-bottom: 20px; }
    .shop-name { font-size: 28px; font-weight: bold; color: #2A6049; }
    .customer-info { margin: 20px 0; padding: 10px; background: #f5f5f5; }
    table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background: #2A6049; color: white; }
    .total { text-align: right; margin-top: 15px; font-size: 16px; font-weight: bold; }
    .footer { text-align: center; margin-top: 30px; font-size: 10px; color: #666; }
</style>

<div class="header">
    <div class="shop-name">Ledgerly</div>
</div>

<div class="customer-info">
    <strong>Bill No:</strong> #' . $bill_id . '<br>
    <strong>Customer Name:</strong> ' . htmlspecialchars($bill['customer_name']) . '<br>
    <strong>Date:</strong> ' . date('d-m-Y h:i A', strtotime($bill['created_at'])) . '
</div>

<h3 style="margin:15px 0 5px 0;">Order Summary</h3>

<table>
    <thead>
        <tr><th>#</th><th>Item</th><th>Quantity</th><th>Price</th><th>Subtotal</th></tr>
    </thead>
    <tbody>
';

$i = 1;
$total = 0;
while ($item = $items->fetch_assoc()) {
    $subtotal = $item['quantity'] * $item['price'];
    $total += $subtotal;
    $html .= '
        <tr>
            <td>' . $i++ . '</td>
            <td>' . htmlspecialchars($item['item_name']) . '</td>
            <td>' . $item['quantity'] . '</td>
            <td>Rs. ' . number_format($item['price'], 2) . '</td>
            <td>Rs. ' . number_format($subtotal, 2) . '</td>
        </tr>
    ';
}

$html .= '
    </tbody>
</table>

<div class="total">
    TOTAL: Rs. ' . number_format($bill['total_amount'], 2) . '
</div>

<div class="footer">
    Thank you for shopping with us!
</div>
';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('Bill_' . $bill_id . '.pdf', 'D');
?>