<?php
require_once('../../../../../server/config/config.php');

$customer_id = $_GET['customer_id'] ?? '';

if (empty($customer_id)) {
    echo json_encode(['error' => 'Customer ID required']);
    exit;
}

// Query that combines both balance_invoice_entries and sale_invoice tables
$sql = "
    (SELECT inv_no as bill_no, opening as balance, 'balance_entry' as source FROM balance_invoice_entries 
    WHERE customer_id = :customer_id)
    UNION ALL
    (SELECT bill_no, net_amount as balance, 'sale_invoice' as source FROM sale_invoice 
    WHERE customer_id = :customer_id AND bill_no NOT IN (
        SELECT inv_no FROM balance_invoice_entries WHERE customer_id = :customer_id
    ))
    ORDER BY bill_no DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':customer_id' => $customer_id,
]);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($invoices);
