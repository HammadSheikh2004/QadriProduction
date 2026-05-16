<?php
session_start();
require_once '../../config/config.php';
require_once 'accounting_rules.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

// Validate input
if (!isset($_POST['debit_head']) || !isset($_POST['credit_head'])) {
    die(json_encode(['success' => false, 'message' => 'Missing required data']));
}

$debitHead = $_POST['debit_head'];
$creditHead = $_POST['credit_head'];

try {
    $rules = new AccountingRules($conn);
    
    // Try to find a matching rule
    $suggestion = $rules->suggestTransactionType($debitHead, $creditHead);
    
    if ($suggestion) {
        echo json_encode([
            'valid' => true,
            'transaction_type' => $suggestion['transaction_type'],
            'description' => $suggestion['description']
        ]);
    } else {
        echo json_encode([
            'valid' => false,
            'message' => 'No matching accounting rule found'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'valid' => false,
        'message' => $e->getMessage()
    ]);
}
?>
