<?php
// Ensure no HTML errors are output - must be at the very top
ob_start();

// Enable error reporting but only for logging, not display
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Function to log errors without affecting output
function logError($message) {
    file_put_contents('errors.log', 
        date('Y-m-d H:i:s') . " - " . $message . "\n", 
        FILE_APPEND);
}

try {
    include_once '../../../../server/config/config.php';
    
    // Set JSON content type
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $jsonInput = file_get_contents("php://input");
        $data = json_decode($jsonInput, true);

        if (!$data) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON input']);
            // Discard any output that might have been generated
            ob_end_clean();
            exit;
        }

        $startDate = $data['dateFrom'] . ' 00:00:00';
        $endDate = $data['dateTo'] . ' 23:59:59';
        
        // Log input params for debugging
        logError("Input parameters: " . json_encode($data));
        
        // Fetch all invoice items in the date range to see raw data
        $rawInvoiceQuery = "
            SELECT * FROM invoice_items
            WHERE created_at BETWEEN :start AND :end
        ";
        $rawInvoiceStmt = $pdo->prepare($rawInvoiceQuery);
        $rawInvoiceStmt->execute([
            ':start' => $startDate,
            ':end' => $endDate
        ]);
        $rawInvoiceData = $rawInvoiceStmt->fetchAll(PDO::FETCH_ASSOC);
        logError("Raw invoice items: " . json_encode($rawInvoiceData));
        
        // Get the Samsung 12 product details separately
        $samsungQuery = "
            SELECT * FROM products WHERE name LIKE '%Samsung 12%'
        ";
        $samsungStmt = $pdo->query($samsungQuery);
        $samsungData = $samsungStmt->fetchAll(PDO::FETCH_ASSOC);
        logError("Samsung product data: " . json_encode($samsungData));
        
        // Get sales data with detailed join
        $salesQuery = "
            SELECT 
                i.product_name,
                i.unit,
                i.pcs,
                i.ctn,
                i.doz, 
                i.net_value,
                p.pprice,
                p.packing,
                p.openingqty
            FROM invoice_items i
            JOIN products p ON i.product_name = p.name
            WHERE i.created_at BETWEEN :start AND :end
        ";
        
        $salesStmt = $pdo->prepare($salesQuery);
        $salesStmt->execute([
            ':start' => $startDate,
            ':end' => $endDate
        ]);
        $salesDetails = $salesStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Log sales details
        logError("Sales details found: " . count($salesDetails));
        
        // Calculate totals
        $totalSales = 0;
        $totalCostOfSales = 0;
        $totalSoldQty = 0;
        $costCalculation = [];
        
        foreach ($salesDetails as $item) {
            // Sales amount
            $saleAmount = floatval($item['net_value']);
            $totalSales += $saleAmount;
            
            // Get all quantity fields to understand what's being used
            $pcsQty = intval($item['pcs']);
            $ctnQty = intval($item['ctn']);
            $dozQty = intval($item['doz']);
            $packing = intval($item['packing']);
            
            // *** FIXED: Calculate total quantity based on ALL quantity fields, not just pcs ***
            // This properly handles cases where doz or ctn are used instead of pcs
            $convertedQty = $pcsQty + ($ctnQty * $packing) + ($dozQty * 12);
            
            logError("Product: {$item['product_name']} - Total Qty: {$convertedQty} (pcs:{$pcsQty}, ctn:{$ctnQty}, doz:{$dozQty})");
            
            $totalSoldQty += $convertedQty;
            
            // Get pprice and ensure it's a float
            $openingPrice = floatval($item['pprice']);
            
            // Calculate item cost
            $itemCost = $convertedQty * $openingPrice;
            $totalCostOfSales += $itemCost;
            
            // Store calculation details for debugging
            $costCalculation[] = [
                'product' => $item['product_name'],
                'pcs' => $pcsQty,
                'ctn' => $ctnQty,
                'doz' => $dozQty,
                'packing' => $packing,
                'total_qty' => $convertedQty,
                'price' => $openingPrice,
                'cost' => $itemCost
            ];
        }
        
        // Log cost calculations
        logError("Cost calculations: " . json_encode($costCalculation));
        logError("Total cost: " . $totalCostOfSales);
        
        // Get expenses
        $expenseQuery = "
            SELECT SUM(amount) AS totalExpenses 
            FROM expense_vouchers 
            WHERE date BETWEEN :start_date AND :end_date
        ";
        
        $expenseStmt = $pdo->prepare($expenseQuery);
        $expenseStmt->execute([
            ':start_date' => $data['dateFrom'],
            ':end_date' => $data['dateTo']
        ]);
        $expense = $expenseStmt->fetch(PDO::FETCH_ASSOC);
        $expenses = floatval($expense['totalExpenses'] ?? 0);
        
        // Calculate gross profit and net profit
        $grossProfit = $totalSales - $totalCostOfSales;
        $netProfit = $grossProfit - $expenses;

        // Clear any accumulated output
        ob_end_clean();
        
        // Return results as clean JSON
        echo json_encode([
            'dateFrom' => $data['dateFrom'],
            'dateTo' => $data['dateTo'],
            'sales' => number_format($totalSales, 2),
            'cost' => number_format($totalCostOfSales, 2),
            'grossProfit' => number_format($grossProfit, 2),
            'expenses' => number_format($expenses, 2),
            'netProfit' => number_format($netProfit, 2),
            'soldQty' => $totalSoldQty,
            'debug' => $costCalculation,
            'rawInvoiceData' => $rawInvoiceData,
            'samsungData' => $samsungData,
            'rawCost' => $totalCostOfSales,
            'rawSales' => $totalSales,
            'rawExpenses' => $expenses
        ]);
    } else {
        // Handle non-POST requests
        http_response_code(405);
        ob_end_clean();
        echo json_encode(['error' => 'Method not allowed. Use POST.']);
    }
} catch (Exception $e) {
    // Log the error
    logError("Error in generate_profit_loss.php: " . $e->getMessage());
    
    // Clear any output before error
    ob_end_clean();
    
    // Return proper JSON error
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
