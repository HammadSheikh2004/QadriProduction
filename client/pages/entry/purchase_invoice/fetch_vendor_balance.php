<?php
// Include the database connection file
require_once('../../../../server/config/config.php');

// Check if vendor_id is provided
if (!isset($_GET['vendor_id'])) {
    echo json_encode(['error' => 'Vendor ID is required']);
    exit;
}

$vendorId = $_GET['vendor_id'];

// Function to calculate vendor balance
function calculateVendorBalance($vendorId, $pdo) {
    try {
        // Get debit from vendors table
        $vendorQuery = $pdo->prepare("SELECT Debit FROM vendors WHERE id = :vendor_id");
        $vendorQuery->execute(['vendor_id' => $vendorId]);
        $vendor = $vendorQuery->fetch(PDO::FETCH_ASSOC);
        $debit = $vendor['Debit'] ?? 0;
        
        // Get sum of net_amount from purchase_invoice table
        $purchaseQuery = $pdo->prepare("SELECT SUM(net_amount) as total_purchase FROM purchase_invoice WHERE vendor_id = :vendor_id");
        $purchaseQuery->execute(['vendor_id' => $vendorId]);
        $purchase = $purchaseQuery->fetch(PDO::FETCH_ASSOC);
        $totalPurchase = $purchase['total_purchase'] ?? 0;
        
        // Get sum of net_amount from purchase_invoice_return table
        $returnQuery = $pdo->prepare("SELECT SUM(net_amount) as total_return FROM purchase_invoice_return WHERE vendor_id = :vendor_id");
        $returnQuery->execute(['vendor_id' => $vendorId]);
        $return = $returnQuery->fetch(PDO::FETCH_ASSOC);
        $totalReturn = $return['total_return'] ?? 0;
        
        // Get ALL payments from payment_voucher table for this vendor
        $paymentQuery = $pdo->prepare("
            SELECT SUM(amount) as total_payment 
            FROM payment_voucher 
            WHERE account_id = :vendor_id
        ");
        $paymentQuery->execute(['vendor_id' => $vendorId]);
        $payment = $paymentQuery->fetch(PDO::FETCH_ASSOC);
        $totalPayment = $payment['total_payment'] ?? 0;
        
        // Calculate the balance: Debit + Purchase - Return - Payment
        $balance = $debit + $totalPurchase - $totalReturn - $totalPayment;
        
        return $balance;
    } catch (Exception $e) {
        error_log("Error calculating vendor balance: " . $e->getMessage());
        return 0;
    }
}

// Calculate the balance and return as JSON
$balance = calculateVendorBalance($vendorId, $pdo);
echo json_encode(['balance' => $balance]);
exit;
?>