<?php
require_once('../../../../../server/config/config.php');

$bill_no = $_GET['bill_no'] ?? '';

if (empty($bill_no)) {
    echo json_encode(['error' => 'Bill number required']);
    exit;
}

// First check if the invoice exists in balance_invoice_entries
$sql = "SELECT opening as net_amount, 'balance_entry' as source FROM balance_invoice_entries WHERE inv_no = :bill_no LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([':bill_no' => $bill_no]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

// If not found in balance_invoice_entries, check sale_invoice table
if (!$result) {
    $sql = "SELECT net_amount, 'sale_invoice' as source FROM sale_invoice WHERE bill_no = :bill_no LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':bill_no' => $bill_no]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
}

header('Content-Type: application/json');
echo json_encode($result ?? ['net_amount' => 0, 'source' => null]);
