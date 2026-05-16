<?php
require_once('../../../../server/config/config.php');

header('Content-Type: application/json');

/**
 * Get customer balance using the formula:
 * SUM(opening from balance_invoice_entries) + 
 * SUM(net_amount from sale_invoice) - 
 * SUM(debit_amount from receive_voucher) -
 * SUM(net_amount from salereturn_invoice)
 * 
 * @param PDO $pdo Database connection
 * @param int $customerId Customer ID
 * @return array Balance information
 */
function getCustomerBalance($pdo, $customerId) {
    try {
        // Debug logging to track customer ID values
        error_log("DEBUG: getCustomerBalance received customer_id: " . var_export($customerId, true));

        // Validate customer ID
        if (!isset($customerId)) {
            error_log("DEBUG: Customer ID is not set");
            return [
                'success' => false,
                'error' => 'No customer ID provided',
                'balance' => 0
            ];
        }

        // Debug query
        error_log("DEBUG: Checking if customer exists with ID: {$customerId}");
        
        // Check if customer exists - use a more permissive query
        $checkQuery = "SELECT * FROM customers_details WHERE customer_id = :customer_id";
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->bindParam(':customer_id', $customerId);
        $checkStmt->execute();
        $customer = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        error_log("DEBUG: Customer check result: " . ($customer ? "Found" : "Not found"));
        
        if (!$customer) {
            // Try casting to integer
            $numericCustomerId = intval($customerId);
            error_log("DEBUG: Retrying with numeric customer ID: {$numericCustomerId}");
            
            $checkQuery = "SELECT * FROM customers_details WHERE customer_id = :customer_id";
            $checkStmt = $pdo->prepare($checkQuery);
            $checkStmt->bindParam(':customer_id', $numericCustomerId);
            $checkStmt->execute();
            $customer = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            error_log("DEBUG: Second customer check result: " . ($customer ? "Found" : "Not found"));
            
            if (!$customer) {
                // Debug the actual values in the database
                error_log("DEBUG: Dumping customer_ids from database for comparison");
                $debugQuery = "SELECT customer_id FROM customers_details LIMIT 10";
                $debugStmt = $pdo->query($debugQuery);
                $debugCustomers = $debugStmt->fetchAll(PDO::FETCH_COLUMN);
                error_log("DEBUG: Sample customer_ids: " . implode(", ", $debugCustomers));
                
                return [
                    'success' => false,
                    'error' => "Customer not found with ID: {$customerId}",
                    'balance' => 0
                ];
            }
            
            // If we got here, we found the customer after conversion
            $customerId = $numericCustomerId;
        }
        
        // Debug: Show success
        error_log("DEBUG: Found customer, proceeding with balance calculation");
        
        // Customer exists, calculate balance components
        // Query for opening balance
        $openingQuery = "SELECT COALESCE(SUM(opening), 0) as opening_balance 
                        FROM balance_invoice_entries 
                        WHERE customer_id = :customer_id";
        $openingStmt = $pdo->prepare($openingQuery);
        $openingStmt->bindParam(':customer_id', $customerId);
        $openingStmt->execute();
        $openingBalance = $openingStmt->fetch(PDO::FETCH_ASSOC)['opening_balance'] ?? 0;
        
        // Query for sales total
        $salesQuery = "SELECT COALESCE(SUM(net_amount), 0) as sales_total 
                      FROM sale_invoice 
                      WHERE customer_id = :customer_id";
        $salesStmt = $pdo->prepare($salesQuery);
        $salesStmt->bindParam(':customer_id', $customerId);
        $salesStmt->execute();
        $salesTotal = $salesStmt->fetch(PDO::FETCH_ASSOC)['sales_total'] ?? 0;
        
        // Query for payments total
        $paymentsQuery = "SELECT COALESCE(SUM(debit_amount), 0) as payments_total 
                         FROM receive_voucher 
                         WHERE customer_id = :customer_id";
        $paymentsStmt = $pdo->prepare($paymentsQuery);
        $paymentsStmt->bindParam(':customer_id', $customerId);
        $paymentsStmt->execute();
        $paymentsTotal = $paymentsStmt->fetch(PDO::FETCH_ASSOC)['payments_total'] ?? 0;
        
        // Query for returns total
        $returnsQuery = "SELECT COALESCE(SUM(net_amount), 0) as returns_total 
                        FROM salereturn_invoice 
                        WHERE customer_id = :customer_id";
        $returnsStmt = $pdo->prepare($returnsQuery);
        $returnsStmt->bindParam(':customer_id', $customerId);
        $returnsStmt->execute();
        $returnsTotal = $returnsStmt->fetch(PDO::FETCH_ASSOC)['returns_total'] ?? 0;
        
        // Convert to float and calculate total balance
        $openingBalance = floatval($openingBalance);
        $salesTotal = floatval($salesTotal);
        $paymentsTotal = floatval($paymentsTotal);
        $returnsTotal = floatval($returnsTotal);
        
        $totalBalance = $openingBalance + $salesTotal - $paymentsTotal - $returnsTotal;
        
        // Log the calculated values
        error_log("DEBUG: Balance calculation completed - Opening: {$openingBalance}, Sales: {$salesTotal}, Payments: {$paymentsTotal}, Returns: {$returnsTotal}, Total: {$totalBalance}");
        
        // Format the response
        return [
            'success' => true,
            'balance' => $totalBalance,
            'components' => [
                'opening_balance' => $openingBalance,
                'sales_total' => $salesTotal,
                'payments_total' => $paymentsTotal,
                'returns_total' => $returnsTotal
            ]
        ];
    } catch (PDOException $e) {
        error_log("Error calculating customer balance: " . $e->getMessage());
        return [
            'success' => false,
            'error' => 'Database error: ' . $e->getMessage(),
            'balance' => 0
        ];
    }
}

// Process request if customer_id is provided
if (isset($_GET['customer_id'])) {
    $customerId = intval($_GET['customer_id']);
    $result = getCustomerBalance($pdo, $customerId);
    echo json_encode($result);
    exit;
}

// If no customer_id provided, return error
echo json_encode([
    'success' => false, 
    'error' => 'No customer ID provided',
    'balance' => 0
]);