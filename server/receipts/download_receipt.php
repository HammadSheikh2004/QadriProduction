<?php
session_start();

// Include database connection
require_once '../config/config.php';
require_once 'generate_receipt_pdf.php';
require_once 'generate_receipt_xml.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Unauthorized access');
}

// Get voucher ID and format
if (!isset($_GET['id'])) {
    die('Missing parameters');
}

$voucher_id = $_GET['id'];
$format = $_GET['format'] ?? 'pdf'; // Default to PDF if not specified

// Fetch voucher data from database
$stmt = $pdo->prepare("
    SELECT 
        jv.*,
        a.name as account_name,
        ba.bank_name,
        mp.name as payment_mode_name
    FROM journal_voucher jv
    LEFT JOIN accounts a ON jv.account_id = a.id
    LEFT JOIN bank_accounts ba ON jv.bank_account_id = ba.id
    LEFT JOIN accounts mp ON jv.mode_of_payment = mp.id
    WHERE jv.id = ?
");

$stmt->bindValue(1, $voucher_id, PDO::PARAM_INT);
$stmt->execute();
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($result) === 0) {
    die('Voucher not found');
}

$voucherData = $result[0];

// Add receipt-specific data
$voucherData['voucher_type'] = 'Receive Voucher';
$voucherData['transaction_type'] = 'Credit';
$voucherData['amount'] = $voucherData['debit_amount']; // Map the amount field

// Generate and download the file based on format
if ($format === 'pdf') {
    try {
        $pdf = generateReceiptPDF($voucherData);
        
        // Stream PDF to browser
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="receive_receipt_' . $voucher_id . '.pdf"');
        echo $pdf->Output('S');
    } catch (Exception $e) {
        die('Error generating PDF: ' . $e->getMessage());
    }
} elseif ($format === 'xml') {
    try {
        $xml = generateReceiptXML($voucherData);
        
        // Stream XML to browser
        header('Content-Type: application/xml');
        header('Content-Disposition: attachment; filename="receive_receipt_' . $voucher_id . '.xml"');
        echo $xml->asXML();
    } catch (Exception $e) {
        die('Error generating XML: ' . $e->getMessage());
    }
} else {
    die('Invalid format');
}

// Close database connection
$stmt = null;
$pdo = null;
?>
