<?php
require_once('../../../../server/config/config.php');

if (!isset($_GET['bill_no'])) {
    echo json_encode(['error' => 'Bill number is required']);
    exit;
}

$billNo = $_GET['bill_no'];

// Check if invoice exists
$stmt = $pdo->prepare("SELECT COUNT(*) FROM sale_invoice WHERE bill_no = ?");
$stmt->execute([$billNo]);
$exists = (bool)$stmt->fetchColumn();

echo json_encode(['exists' => $exists]);
