<?php
require_once 'config.php';
require_once 'receive_receipt_template.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Verify user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get voucher ID from URL
$voucher_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$voucher_id) {
    die('Invalid voucher ID');
}

try {
    // Debug log
    error_log("Starting receipt generation for voucher ID: " . $voucher_id);
    
    // Fetch voucher data with all related information
    $sql = "
        SELECT 
            rv.*,
            a.name as account_name,
            sa.name as sub_account_name,
            ah.name as account_head_name,
            ba.bank_name,
            CASE 
                WHEN rv.mode_of_payment = 1 THEN 'Cash'
                WHEN rv.mode_of_payment = 2 THEN 'Bank'
                WHEN rv.mode_of_payment = 3 THEN 'Online'
                ELSE 'Unknown'
            END as payment_mode_name
        FROM receive_voucher rv
        LEFT JOIN accounts a ON rv.account_id = a.id
        LEFT JOIN sub_accounts sa ON a.sub_account_id = sa.id
        LEFT JOIN accounts_head ah ON sa.account_head_id = ah.id
        LEFT JOIN bank_accounts ba ON rv.bank_account_id = ba.id
        WHERE rv.id = :id
    ";
    
    error_log("SQL Query: " . $sql);
    
    $stmt = $pdo->prepare($sql);
    if (!$stmt) {
        error_log("Failed to prepare statement: " . print_r($pdo->errorInfo(), true));
        die('Database error: Failed to prepare statement');
    }
    
    $stmt->bindParam(':id', $voucher_id);
    if (!$stmt->execute()) {
        error_log("Failed to execute statement: " . print_r($stmt->errorInfo(), true));
        die('Database error: Failed to execute statement');
    }
    
    $voucherData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$voucherData) {
        error_log("No data found for voucher ID: " . $voucher_id);
        die('Voucher not found');
    }
    
    // Debug log the data
    error_log("Voucher Data: " . print_r($voucherData, true));
    
    // Check required fields
    $required_fields = ['id', 'date', 'description', 'debit_amount', 'voucher_no'];
    $missing_fields = [];
    foreach ($required_fields as $field) {
        if (!isset($voucherData[$field]) || $voucherData[$field] === '') {
            $missing_fields[] = $field;
        }
    }
    
    if (!empty($missing_fields)) {
        error_log("Missing required fields: " . implode(', ', $missing_fields));
        die('Missing required data: ' . implode(', ', $missing_fields));
    }
    
    // Generate and output the receipt
    error_log("Generating receipt with data");
    $receipt = generateReceiveReceipt($voucherData);
    if (!$receipt) {
        error_log("Failed to generate receipt - empty output");
        die('Failed to generate receipt');
    }
    
    echo $receipt;
    
} catch (PDOException $e) {
    error_log("Database error in view_receipt.php: " . $e->getMessage());
    error_log("SQL State: " . $e->errorInfo[0]);
    error_log("Error Code: " . $e->errorInfo[1]);
    error_log("Error Message: " . $e->errorInfo[2]);
    die('Database error: ' . $e->getMessage());
} catch (Exception $e) {
    error_log("General error in view_receipt.php: " . $e->getMessage());
    error_log("Error trace: " . $e->getTraceAsString());
    die('An error occurred: ' . $e->getMessage());
}
?>
