<?php
require_once('../../../../../server/config/config.php');

$customer_id = $_GET['customer_id'] ?? '';

if (empty($customer_id)) {
    echo json_encode(['error' => 'Customer ID required']);
    exit;
}

// First, get all invoices from both sale_invoice and balance_invoice_entries tables
$sql = "SELECT 
    si.bill_no,
    si.date,
    si.net_amount,
    IFNULL((SELECT SUM(rv.debit_amount) FROM receive_voucher rv WHERE rv.invoice_no = si.bill_no), 0) as paid_amount,
    IFNULL((SELECT SUM(sri.net_amount) FROM salereturn_invoice sri WHERE sri.bill_no = si.bill_no), 0) as return_amount,
    IFNULL((SELECT opening FROM balance_invoice_entries bie WHERE bie.inv_no = si.bill_no), 0) as opening_balance,
    'sale_invoice' as source
FROM sale_invoice si
WHERE si.customer_id = :customer_id

UNION ALL

SELECT 
    bie.inv_no as bill_no,
    bie.invoice_date as date,
    0 as net_amount,
    IFNULL((SELECT SUM(rv.debit_amount) FROM receive_voucher rv WHERE rv.invoice_no = bie.inv_no), 0) as paid_amount,
    IFNULL((SELECT SUM(sri.net_amount) FROM salereturn_invoice sri WHERE sri.bill_no = bie.inv_no), 0) as return_amount,
    bie.opening as opening_balance,
    'balance_invoice_entries' as source
FROM balance_invoice_entries bie
WHERE bie.customer_id = :customer_id AND 
      NOT EXISTS (SELECT 1 FROM sale_invoice si WHERE si.bill_no = bie.inv_no AND si.customer_id = bie.customer_id)

ORDER BY date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':customer_id' => $customer_id]);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate balance for each invoice
foreach ($invoices as &$invoice) {
    // For sale_invoice records, use net_amount + opening_balance
    // For balance_invoice_entries records, use just opening_balance
    $totalAmount = $invoice['net_amount'] + $invoice['opening_balance'];
    $invoice['balance'] = $totalAmount - ($invoice['paid_amount'] + $invoice['return_amount']);
    
    // Remove source as it's only used internally
    unset($invoice['source']);
}

header('Content-Type: application/json');
echo json_encode($invoices);