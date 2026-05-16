




<?php
require_once '../config/config.php';
require_once '../../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

session_start();

if (!isset($_GET['id']) || !isset($_GET['type'])) {
    die("Invalid parameters");
}

$id = $_GET['id'];
$type = $_GET['type'];

// Get voucher details
$query = "
    SELECT 
        pv.*,
        a.name as account_name,
        ba.bank_name,
        ba.account_number
    FROM payment_vouchers pv
    LEFT JOIN accounts a ON pv.account_id = a.id
    LEFT JOIN bank_accounts ba ON pv.bank_account_id = ba.id
    WHERE pv.id = :id
";

$stmt = $pdo->prepare($query);
$stmt->execute(['id' => $id]);
$voucher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$voucher) {
    die("Voucher not found");
}

// Format payment mode
$payment_mode = "";
switch ($voucher['mode_of_payment']) {
    case '1':
        $payment_mode = "Cash";
        break;
    case '2':
        $payment_mode = "Cheque";
        break;
    case '3':
        $payment_mode = "Online Transfer";
        break;
    default:
        $payment_mode = $voucher['mode_of_payment'];
}

if ($type === 'xml') {
    // Generate XML
    header('Content-Type: application/xml');
    header('Content-Disposition: attachment; filename="payment_voucher_' . $voucher['id'] . '.xml"');
    
    $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><payment_voucher></payment_voucher>');
    
    $xml->addChild('voucher_no', $voucher['voucher_no']);
    $xml->addChild('date', $voucher['date']);
    $xml->addChild('account_name', $voucher['account_name']);
    $xml->addChild('bank_name', $voucher['bank_name']);
    $xml->addChild('account_number', $voucher['account_number']);
    $xml->addChild('payment_mode', $payment_mode);
    $xml->addChild('amount', $voucher['amount']);
    if ($voucher['slip_check_no']) {
        $xml->addChild('slip_check_no', $voucher['slip_check_no']);
    }
    if ($voucher['description']) {
        $xml->addChild('description', $voucher['description']);
    }
    
    echo $xml->asXML();
} elseif ($type === 'pdf') {
    // Initialize dompdf
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isPhpEnabled', true);
    
    $dompdf = new Dompdf($options);
    
    // Create HTML content
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body {
                font-family: Arial, sans-serif;
                padding: 20px;
            }
            .voucher-title {
                text-align: center;
                font-size: 24px;
                font-weight: bold;
                margin-bottom: 20px;
                border-bottom: 2px solid #3498db;
                padding-bottom: 10px;
            }
            .voucher-subtitle {
                text-align: center;
                font-size: 18px;
                margin-bottom: 30px;
            }
            table {
                width: 100%;
                margin-bottom: 30px;
            }
            td {
                padding: 8px;
                vertical-align: top;
            }
            .label {
                font-weight: bold;
                width: 30%;
            }
            .signatures {
                margin-top: 100px;
                text-align: center;
            }
            .signature-line {
                display: inline-block;
                width: 30%;
                text-align: center;
                border-top: 1px solid #000;
                padding-top: 5px;
                margin: 0 10px;
            }
        </style>
    </head>
    <body>
        <div class="voucher-title">PAYMENT VOUCHER</div>
        <div class="voucher-subtitle">Voucher No: ' . $voucher['voucher_no'] . '</div>
        
        <table>
            <tr>
                <td class="label">Date:</td>
                <td>' . date('d/m/Y', strtotime($voucher['date'])) . '</td>
            </tr>
            <tr>
                <td class="label">Account Name:</td>
                <td>' . htmlspecialchars($voucher['account_name']) . '</td>
            </tr>
            <tr>
                <td class="label">Bank Account:</td>
                <td>' . htmlspecialchars($voucher['bank_name']) . ' (' . htmlspecialchars($voucher['account_number']) . ')</td>
            </tr>
            <tr>
                <td class="label">Payment Mode:</td>
                <td>' . htmlspecialchars($payment_mode) . '</td>
            </tr>
            ' . ($voucher['slip_check_no'] ? '
            <tr>
                <td class="label">Slip/Check No:</td>
                <td>' . htmlspecialchars($voucher['slip_check_no']) . '</td>
            </tr>
            ' : '') . '
            <tr>
                <td class="label">Amount:</td>
                <td>Rs. ' . number_format($voucher['amount'], 2) . '</td>
            </tr>
            ' . ($voucher['description'] ? '
            <tr>
                <td class="label">Description:</td>
                <td>' . nl2br(htmlspecialchars($voucher['description'])) . '</td>
            </tr>
            ' : '') . '
        </table>
        
        <div class="signatures">
            <div class="signature-line">Prepared By</div>
            <div class="signature-line">Checked By</div>
            <div class="signature-line">Approved By</div>
        </div>
    </body>
    </html>
    ';
    
    // Load HTML content
    $dompdf->loadHtml($html);
    
    // Set paper size and orientation
    $dompdf->setPaper('A4', 'portrait');
    
    // Render PDF
    $dompdf->render();
    
    // Output PDF
    $dompdf->stream('payment_voucher_' . $voucher['id'] . '.pdf', array('Attachment' => false));
}
?>
