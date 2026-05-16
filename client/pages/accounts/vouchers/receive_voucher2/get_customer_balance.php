<?php
require_once('../../../../../server/config/config.php');

$customer_id = $_GET['customer_id'] ?? '';

if (empty($customer_id)) {
    echo json_encode(['error' => 'Customer ID required']);
    exit;
}

// Get data from both sale_invoice and balance_invoice_entries
$sql = "SELECT 
    IFNULL((SELECT SUM(si.net_amount) FROM sale_invoice si WHERE si.customer_id = :customer_id), 0) AS invoice_debit,
    IFNULL((SELECT SUM(bie.opening) FROM balance_invoice_entries bie WHERE bie.customer_id = :customer_id), 0) AS opening_balance,
    IFNULL((
        SELECT SUM(rv.debit_amount) 
        FROM receive_voucher rv 
        WHERE rv.customer_id = :customer_id
    ), 0) as receive_amount,
    IFNULL((
        SELECT SUM(sri.net_amount) 
        FROM salereturn_invoice sri 
        WHERE sri.customer_id = :customer_id
    ), 0) as return_amount
FROM customers_details c
WHERE c.customer_id = :customer_id
LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([':customer_id' => $customer_id]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

// Calculate final balance including opening balance
// For sale_invoice balances plus opening balances from balance_invoice_entries
$total_debit = $result['invoice_debit'] + $result['opening_balance'];
$balance = $total_debit - ($result['receive_amount'] + $result['return_amount']);

$result['total_debit'] = $total_debit;
$result['balance'] = $balance;

header('Content-Type: application/json');
echo json_encode($result);
