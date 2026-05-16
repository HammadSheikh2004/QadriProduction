<?php
// Prevent PHP errors from being displayed in output
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set JSON content type header immediately
header('Content-Type: application/json');

// Start output buffering to prevent any unwanted output before JSON
ob_start();

require_once '../../../../../server/config/config.php';

try {
    if (!isset($_POST['vendor_id'])) {
        throw new Exception('Vendor ID is required');
    }

    $vendor_id = intval($_POST['vendor_id']);
    
    // Simplified query to get all bills for the vendor
    $query = "
        SELECT 
            purchase_invoice_no,
            inv_date,
            net_amount,
            total_bill
        FROM purchase_invoice 
        WHERE vendor_id = ?
        ORDER BY inv_date DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$vendor_id]);
    $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Clear any previous output and send JSON response
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'bills' => $bills
    ]);

} catch (Exception $e) {
    // Log error to server error log
    error_log("Error in fetch_purchase_bills.php: " . $e->getMessage());
    
    // Clear any previous output and send error response
    ob_end_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
