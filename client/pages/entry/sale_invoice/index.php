<?php
    require_once('../../../../server/config/config.php');

    // Helper function for notifications
    function showNotification($message, $type = 'success') {
        echo "<script>
            if (typeof Toastify === 'function') {
                Toastify({
                    text: '$message',
                    duration: 3000,
                    gravity: 'top',
                    position: 'right',
                    backgroundColor: '$type' === 'success' ? 'linear-gradient(to right, #00b09b, #96c93d)' : 'linear-gradient(to right, #ff5f6d, #ffc371)',
                }).showToast();
            } else {
                alert('$message');
            }
        </script>";
    }

    // Function to check stock availability
    function checkProductStock($pdo, $productId, $requestedQuantity) {
        try {
            // Get earliest date in database as from_date
            $fromDateQuery = "SELECT MIN(date) as min_date FROM purchase_invoice";
            $fromDateStmt = $pdo->query($fromDateQuery);
            $minDate = $fromDateStmt->fetch(PDO::FETCH_ASSOC)['min_date'] ?? '2000-01-01';
            $toDate = date('Y-m-d'); // Current date
            
            // Fetch product details to get opening quantity
            $productQuery = "SELECT name, openingqty FROM products WHERE id = ?";
            $productStmt = $pdo->prepare($productQuery);
            $productStmt->execute([$productId]);
            $productData = $productStmt->fetch(PDO::FETCH_ASSOC);
            $productName = $productData['name'] ?? "Product #$productId";
            $openingQty = (int) ($productData['openingqty'] ?? 0);
            
            // Fetch sales
            $sql = "SELECT SUM(ii.ctn * ii.packing + ii.doz * 12 + ii.pcs) as total 
                    FROM invoice_items ii
                    INNER JOIN sale_invoice si ON ii.invoice_id = si.id
                    WHERE ii.product_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$productId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $sale = (int) ($row['total'] ?? 0);

            // Fetch purchases
            $sql = "SELECT SUM(pii.ctn * pii.packing + pii.doz * 12 + pii.pcs) as total 
                    FROM purchase_item_invoice pii
                    INNER JOIN purchase_invoice pi ON pii.invoice_id = pi.id
                    WHERE pii.product_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$productId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $purchase = (int) ($row['total'] ?? 0);

            // Fetch sale returns
            $sql = "SELECT SUM(sri.ctn * sri.packing + sri.doz * 12 + sri.pcs) as total 
                    FROM salereturn_invoice_items sri
                    INNER JOIN salereturn_invoice sr ON sri.invoice_id = sr.id
                    WHERE sri.product_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$productId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $sale_return = (int) ($row['total'] ?? 0);

            // Fetch purchase returns
            $sql = "SELECT SUM(piri.ctn * piri.packing + piri.doz * 12 + piri.pcs) as total 
                    FROM purchase_invoice_return_items piri
                    INNER JOIN purchase_invoice_return pir ON piri.invoice_id = pir.id
                    WHERE piri.product_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$productId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $purchase_return = (int) ($row['total'] ?? 0);

            // Calculate available stock including opening quantity
            $availableStock = $openingQty + $purchase - $sale + $sale_return - $purchase_return;
            
            // Return stock information
            return [
                'available' => $availableStock,
                'requested' => $requestedQuantity,
                'isAvailable' => $availableStock >= $requestedQuantity,
                'productName' => $productName,
                'openingQty' => $openingQty
            ];
        } catch (Exception $e) {
            error_log("Stock checking error: " . $e->getMessage());
            return [
                'available' => 0,
                'requested' => $requestedQuantity,
                'isAvailable' => false,
                'productName' => "Product #$productId",
                'error' => $e->getMessage()
            ];
        }
    }

    // WhatsApp API function to send invoice notifications
    function sendWhatsAppInvoiceNotification($customer, $invoice, $items) {
        try {
            // Include the WhatsAppService class
            require_once('../../../../server/services/whatsapp.php');
            
            // Initialize WhatsApp service
            $whatsappService = new WhatsAppService();
            
            // Format phone number using the service
            $phone = $customer['primary_cell_no'];
            if (!$whatsappService->isValidPhoneNumber($phone)) {
                throw new Exception("Invalid phone number format");
            }
            
            // Create message
            $message = "Dear " . $customer['business_name'] . ",\n\n";
            $message .= "Your invoice has been generated.\n\n";
            $message .= "Invoice Details:\n";
            $message .= "Invoice #: " . $invoice['bill_no'] . "\n";
            $message .= "Date: " . date('d-m-Y', strtotime($invoice['date'])) . "\n\n";
            
            // Include item summary if available
            if (!empty($items)) {
                $message .= "Items Summary:\n";
                $message .= "-------------------------\n";
                $itemCount = 0;
                
                // Only include up to 5 items to avoid message length limits
                foreach ($items as $item) {
                    if ($itemCount >= 5) {
                        $message .= "... and " . (count($items) - 5) . " more item(s)\n";
                        break;
                    }
                    $message .= $item['product_name'] . "\n";
                    $message .= "Qty: " . getQuantityText($item) . "\n";
                    $message .= "Amount: Rs. " . number_format($item['net_value'], 2) . "\n";
                    $message .= "-------------------------\n";
                    $itemCount++;
                }
            }
            
            $message .= "\nTotal Amount: Rs. " . number_format($invoice['total_bill'], 2) . "\n";
            
            if (!empty($invoice['discount_amount']) && $invoice['discount_amount'] > 0) {
                $message .= "Discount: Rs. " . number_format($invoice['discount_amount'], 2) . "\n";
            }
            
            $message .= "Net Amount: Rs. " . number_format($invoice['net_amount'], 2) . "\n\n";
            
            $message .= "Thank you for your business!\n";
            $message .= "Regards,\n";
            if (isset($GLOBALS['companySettings']['company_name']) && !empty($GLOBALS['companySettings']['company_name'])) {
                $message .= $GLOBALS['companySettings']['company_name'];
            } else {
                $message .= "Super Badri";
            }
            
            // Send message using the service
            $result = $whatsappService->sendMessage($phone, $message);
            
            // Log success for debugging
            error_log("WhatsApp notification sent successfully");
            
            return true;
            
        } catch (Exception $e) {
            error_log("WhatsApp Notification Error: " . $e->getMessage());
            return false;
        }
    }
    
    // Helper function to format phone numbers for WhatsApp API - Enhanced version
    function formatPhoneForWhatsApp($phone) {
        try {
            if (empty($phone)) return false;
            
            // Remove any non-numeric characters
            $phone = preg_replace('/[^0-9]/', '', $phone);
            
            // Pakistani numbers typically start with '03' when stored in local format
            if (strlen($phone) >= 10 && substr($phone, 0, 2) === '03') {
                // Convert '03xxxxxxxx' to '923xxxxxxxx'
                // For Pakistani numbers, we replace the leading '0' with '92'
                $phone = '92' . substr($phone, 1);
            }
            // If number already has country code (starts with 92)
            else if (substr($phone, 0, 2) === '92') {
                // Number already in correct format
            } 
            // Handle other cases or international numbers
            else {
                // Remove leading zeros
                $phone = ltrim($phone, '0');
                
                // If number doesn't have country code, add Pakistani code
                if (strlen($phone) <= 10) {
                    $phone = '92' . $phone;
                }
            }
            
            // Validate length (Pakistan numbers with country code should be 12 digits)
            if (strlen($phone) < 11) {
                error_log("Invalid phone number length after formatting: " . $phone);
                return false;
            }
            
            return $phone;
        } catch (Exception $e) {
            error_log("Phone formatting error: " . $e->getMessage());
            return false;
        }
    }
    
    // Helper function to create quantity text
    function getQuantityText($item) {
        $parts = [];
        
        if (!empty($item['ctn']) && $item['ctn'] > 0) {
            $parts[] = $item['ctn'] . " Ctn";
        }
        
        if (!empty($item['doz']) && $item['doz'] > 0) {
            $parts[] = $item['doz'] . " Doz";
        }
        
        if (!empty($item['pcs']) && $item['pcs'] > 0) {
            $parts[] = $item['pcs'] . " Pcs";
        }
        
        return empty($parts) ? "1 Pcs" : implode(", ", $parts);
    }

    /**
     * Get customer balance using the formula:
     * SUM(opening from balance_invoice_entries) + 
     * SUM(net_amount from sale_invoice) - 
     * SUM(debit_amount from receive_voucher) -
     * SUM(net_amount from salereturn_invoice)
     * 
     * @param PDO $pdo Database connection
     * @param string $customerId Customer ID
     * @return array Balance information
     */
    function getCustomerBalance($pdo, $customerId) {
        try {
            // Debug logging
            error_log("DEBUG: getCustomerBalance received customer_id: " . var_export($customerId, true));
            
            // Validate customer ID - ensure it's treated as a string for VARCHAR comparison
            if (empty($customerId)) {
                return [
                    'success' => false,
                    'error' => 'No customer ID provided',
                    'balance' => 0
                ];
            }
            
            // Step 1: First verify the customer exists
            $checkCustomerQuery = "SELECT customer_id FROM customers_details WHERE customer_id = :customer_id";
            $checkStmt = $pdo->prepare($checkCustomerQuery);
            $checkStmt->bindParam(':customer_id', $customerId, PDO::PARAM_STR); // Use PARAM_STR for VARCHAR
            $checkStmt->execute();
            $customerExists = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$customerExists) {
                error_log("DEBUG: Customer with ID '{$customerId}' not found in database");
                return [
                    'success' => false,
                    'error' => 'Customer not found',
                    'balance' => 0
                ];
            }
            
            // Step 2: Get opening balance sum - use explicit PARAM_STR for VARCHAR comparison
            $openingQuery = "SELECT SUM(opening) as opening_balance FROM balance_invoice_entries WHERE customer_id = :customer_id";
            $openingStmt = $pdo->prepare($openingQuery);
            $openingStmt->bindParam(':customer_id', $customerId, PDO::PARAM_STR); // Critical: Use string parameter type
            $openingStmt->execute();
            $openingResult = $openingStmt->fetch(PDO::FETCH_ASSOC);
            
            // Debug the exact query result
            error_log("DEBUG: Opening balance query result: " . var_export($openingResult, true));
            
            // Get opening balance or default to 0
            $openingBalance = ($openingResult && $openingResult['opening_balance'] !== null) ? 
                              floatval($openingResult['opening_balance']) : 0;
            
            // Debug the final opening balance value
            error_log("DEBUG: Final opening balance value: {$openingBalance}");
            
            // Step 3: Get sales total
            $salesQuery = "SELECT SUM(net_amount) as sales_total FROM sale_invoice WHERE customer_id = :customer_id";
            $salesStmt = $pdo->prepare($salesQuery);
            $salesStmt->bindParam(':customer_id', $customerId, PDO::PARAM_STR); // String parameter type
            $salesStmt->execute();
            $salesResult = $salesStmt->fetch(PDO::FETCH_ASSOC);
            $salesTotal = ($salesResult && $salesResult['sales_total'] !== null) ? 
                         floatval($salesResult['sales_total']) : 0;
            
            // Step 4: Get payments total
            $paymentsQuery = "SELECT SUM(debit_amount) as payments_total FROM receive_voucher WHERE customer_id = :customer_id";
            $paymentsStmt = $pdo->prepare($paymentsQuery);
            $paymentsStmt->bindParam(':customer_id', $customerId, PDO::PARAM_STR); // String parameter type
            $paymentsStmt->execute();
            $paymentsResult = $paymentsStmt->fetch(PDO::FETCH_ASSOC);
            $paymentsTotal = ($paymentsResult && $paymentsResult['payments_total'] !== null) ? 
                            floatval($paymentsResult['payments_total']) : 0;
            
            // Step 5: Get returns total
            $returnsQuery = "SELECT SUM(net_amount) as returns_total FROM salereturn_invoice WHERE customer_id = :customer_id";
            $returnsStmt = $pdo->prepare($returnsQuery);
            $returnsStmt->bindParam(':customer_id', $customerId, PDO::PARAM_STR); // String parameter type
            $returnsStmt->execute();
            $returnsResult = $returnsStmt->fetch(PDO::FETCH_ASSOC);
            $returnsTotal = ($returnsResult && $returnsResult['returns_total'] !== null) ? 
                           floatval($returnsResult['returns_total']) : 0;
            
            // Step 6: Calculate total balance
            $totalBalance = $openingBalance + $salesTotal - $paymentsTotal - $returnsTotal;
            
            // Debug final balance calculation
            error_log("DEBUG: Balance calculation: {$openingBalance} + {$salesTotal} - {$paymentsTotal} - {$returnsTotal} = {$totalBalance}");
            
            // Return the result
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

    // Fetch the last bill_no from the database
    $lastBillNo = $pdo->query("SELECT MAX(bill_no) as last_bill_no FROM sale_invoice")->fetch(PDO::FETCH_ASSOC);
    $newBillNo = ($lastBillNo['last_bill_no'] ?? 0) + 1; // Auto-increment bill_no

    $customers = $pdo->query("SELECT * FROM customers_details")->fetchAll(PDO::FETCH_ASSOC);
    $transport = $pdo->query("SELECT * FROM transport")->fetchAll(PDO::FETCH_ASSOC);
    $warehouse = $pdo->query("SELECT * FROM warehouse")->fetchAll(PDO::FETCH_ASSOC);
    $sale_man = $pdo->query("SELECT * FROM employees WHERE position = 'Sales Officer'")->fetchAll(PDO::FETCH_ASSOC);
    $products = $pdo->query("SELECT * FROM products")->fetchAll(PDO::FETCH_ASSOC);
    $companySettings = $pdo->query("SELECT * FROM company_settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $logoPath = "../../../../server/company_files/logo/" . ($companySettings['company_logo'] ?? 'default_logo.png');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            // Extract main form data
            $data = [
                'bill_no' => $_POST['bill_no'] ?? null,
                'customer_id' => $_POST['customer_id'] ?? null,
                'business_name' => $_POST['business_name'] ?? null,
                'transport_id' => $_POST['transport_id'] ?? null,
                'dc_no' => $_POST['dc_no'] ?? null,
                'warehouse_id' => $_POST['warehouse_id'] ?? null,
                'sale_man_id' => $_POST['sale_man_id'] ?? null,
                'address' => $_POST['address'] ?? null,
                'cell_no' => $_POST['cell_no'] ?? null,
                'zone' => $_POST['zone'] ?? null,
                'date' => $_POST['date'] ?? null,
                'area' => $_POST['area'] ?? null,
                'remarks' => $_POST['remarks'] ?? null,
                'total_bill' => $_POST['total_bill'] ?? null,
                'discount_percentage' => $_POST['discount_percentage'] ?? null,
                'discount_amount' => $_POST['discount_amount'] ?? null,
                'cash_paid' => $_POST['cash_paid'] ?? null,
                'net_amount' => $_POST['net_amount'] ?? null,
            ];

            // Parse the rows data for invoice items
            $rows = [];
            if (!empty($_POST['rows'])) {
                $rows = json_decode($_POST['rows'], true);
            }

            // Check stock for all products before processing
            $outOfStockItems = [];
            foreach ($rows as $row) {
                // Skip rows without product id
                if (empty($row['product_id'])) {
                    continue;
                }
                
                // Calculate total pieces based on cartons, dozens, and pieces
                $ctn = floatval($row['ctn'] ?? 0);
                $doz = floatval($row['doz'] ?? 0);
                $pcs = floatval($row['pcs'] ?? 0);
                $packing = floatval($row['packing'] ?? 0);
                
                // Calculate total pieces
                $totalPcs = 0;
                if ($packing > 0) {
                    $totalPcs = ($ctn * $packing) + ($doz * 12) + $pcs;
                } else {
                    $totalPcs = ($ctn * 1) + ($doz * 12) + $pcs; // Default to 1 if packing not specified
                }
                
                // Check if we have enough stock
                $stockCheck = checkProductStock($pdo, $row['product_id'], $totalPcs);
                
                if (!$stockCheck['isAvailable']) {
                    $outOfStockItems[] = [
                        'name' => $stockCheck['productName'],
                        'requested' => $totalPcs,
                        'available' => $stockCheck['available']
                    ];
                }
            }
            
            // If any items are out of stock, show error and stop processing
            if (!empty($outOfStockItems)) {
                $errorMessage = "Cannot process invoice. The following items are out of stock:";
                $errorDetails = [];
                
                foreach ($outOfStockItems as $item) {
                    $errorDetails[] = "{$item['name']}: Requested: {$item['requested']}, Available: {$item['available']}";
                }
                
                // Set header to identify this as a JSON response
                header('Content-Type: application/json');
                
                // Return detailed error as JSON
                echo json_encode([
                    'success' => false,
                    'message' => $errorMessage,
                    'details' => $errorDetails
                ]);
                exit; // Important: Stop execution here
            }

            // Insert main invoice data
            $stmt = $pdo->prepare("INSERT INTO sale_invoice (bill_no, customer_id, business_name, transport_id, dc_no, warehouse_id, sale_man_id, address, cell_no, zone, date, area, remarks, total_bill, discount_percentage, discount_amount, cash_paid, net_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute(array_values($data));

            // Get the last inserted invoice ID
            $invoiceId = $pdo->lastInsertId();
            
            // Insert table row data (invoice items)
            $insertedItems = [];
            foreach ($rows as $row) {
                // Ensure product_id is not null
                if (empty($row['product_id'])) {
                    continue; // Skip this row
                }

                // Extract row data dynamically
                $rowData = [
                    'invoice_id' => $invoiceId,
                    'product_id' => $row['product_id'],
                    'product_name' => $row['product_name'] ?? null,
                    'unit' => $row['unit'] ?? null,
                    'packing' => $row['packing'] ?? null,
                    'ctn' => $row['ctn'] ?? null,
                    'doz' => $row['doz'] ?? null,
                    'pcs' => $row['pcs'] ?? null,
                    'fu' => $row['fu'] ?? null,
                    'tp' => $row['tp'] ?? null,
                    'amount' => $row['net_value'] ?? null,
                    'whole_sale_price' => $row['whole_sale_price'] ?? null,
                    'disc_percentage' => $row['disc_percentage'] ?? null,
                    'discount' => $row['discount'] ?? null,
                    'discount_rs' => $row['discount_rs'] ?? null,
                    'net_value' => $row['net_value'] ?? null
                ];
                
                $insertedItems[] = $row;

                // Insert row data into invoice_items table
                $stmt = $pdo->prepare("INSERT INTO invoice_items 
                    (invoice_id, product_id, product_name, unit, packing, 
                    ctn, doz, pcs, fu, tp, amount, whole_sale_price, 
                    disc_percentage, discount, discount_rs, net_value) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute(array_values($rowData));
            }

            // Get customer data for WhatsApp notification
            $stmt = $pdo->prepare("SELECT * FROM customers_details WHERE customer_id = ?");
            $stmt->execute([$data['customer_id']]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            // Send WhatsApp notification if customer has a phone number
            $notificationResult = false;
            if ($customer && !empty($customer['primary_cell_no'])) {
                $notificationResult = sendWhatsAppInvoiceNotification($customer, $data, $insertedItems);
                
                if ($notificationResult) {
                    showNotification('Invoice saved and WhatsApp notification sent successfully!', 'success');
                } else {
                    showNotification('Invoice saved successfully, but WhatsApp notification failed to send.', 'warning');
                }
            } else {
                showNotification('Invoice saved successfully! No phone number available for WhatsApp notification.', 'success');
            }

            // Redirect after a short delay
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'index.php?success=1';
                }, 2000);
            </script>";
            
        } catch (Exception $e) {
            // Error Handling
            showNotification('Failed to save invoice: ' . addslashes($e->getMessage()), 'error');
        }
    }

    // Fetch customer details
    if (isset($_GET['fetch_customer'])) {
        // Set the content type to JSON to ensure proper response format
        header('Content-Type: application/json');
        
        try {
            $customerId = $_GET['customer_id'] ?? null;
            $businessName = $_GET['business_name'] ?? null;
            
            // Build the query based on available parameters
            if ($customerId) {
                // When customer ID is provided, use it directly (most specific)
                $query = "SELECT * FROM customers_details WHERE customer_id = :customer_id";
                $params = ['customer_id' => $customerId];
            } elseif ($businessName) {
                // When business name is provided, fetch the first matching customer
                $query = "SELECT * FROM customers_details WHERE business_name = :business_name LIMIT 1";
                $params = ['business_name' => $businessName];
            } else {
                echo json_encode(['error' => 'No customer ID or business name provided']);
                exit;
            }
            
            // Execute query
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($customer) {
                // Use the getCustomerBalance function to fetch customer balance
                $customerIdForBalance = $customer['customer_id']; // Get exact ID as stored in DB
                
                // Direct function call with the original string customer ID
                $balanceInfo = getCustomerBalance($pdo, $customerIdForBalance);
                
                if ($balanceInfo && isset($balanceInfo['success']) && $balanceInfo['success']) {
                    $customer['balance'] = number_format($balanceInfo['balance'], 2);
                    $customer['balance_numeric'] = $balanceInfo['balance']; // Add numeric balance without formatting for comparison
                    $customer['opening_balance'] = number_format($balanceInfo['components']['opening_balance'], 2);
                    $customer['balance_components'] = [
                        'opening' => number_format($balanceInfo['components']['opening_balance'], 2),
                        'sales' => number_format($balanceInfo['components']['sales_total'], 2),
                        'payments' => number_format($balanceInfo['components']['payments_total'], 2),
                        'returns' => number_format($balanceInfo['components']['returns_total'], 2)
                    ];
                    
                    // Add credit limit check
                    $customer['credit_limit'] = floatval($customer['credit_limit'] ?? 0);
                    $customer['credit_available'] = $customer['credit_limit'] - $balanceInfo['balance'];
                    $customer['credit_limit_exceeded'] = ($balanceInfo['balance'] > $customer['credit_limit']);
                    
                    error_log("BALANCE DEBUG - Balance data calculated successfully for customer {$customerIdForBalance}: {$customer['balance']}");
                    error_log("CREDIT LIMIT DEBUG - Credit limit: {$customer['credit_limit']}, Available: {$customer['credit_available']}");
                } else {
                    // If balance calculation fails, use zero values but continue
                    error_log("BALANCE DEBUG - Balance calculation failed: " . ($balanceInfo['error'] ?? 'Unknown error') . 
                              " - Customer ID: {$customerIdForBalance}");
                    
                    // Still continue with the customer but with zero balance
                    $customer['balance'] = '0.00';
                    $customer['opening_balance'] = '0.00';
                    $customer['balance_components'] = [
                        'opening' => '0.00',
                        'sales' => '0.00',
                        'payments' => '0.00',
                        'returns' => '0.00'
                    ];
                }

                echo json_encode($customer);
            } else {
                echo json_encode(['error' => 'Customer not found']);
            }
        } catch (Exception $e) {
            error_log("Error fetching customer: " . $e->getMessage());
            echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    // Handle AJAX request for fetching product details
    if (isset($_GET['fetch_product'])) {
        $productId = $_GET['product_id'];
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :product_id");
        $stmt->execute(['product_id' => $productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode($product ?: ['error' => 'Product not found']);
        exit;
    }

    // Add this after other AJAX endpoints, before the HTML
    if (isset($_GET['fetch_by_barcode'])) {
        $barcode = $_GET['barcode'];
        $stmt = $pdo->prepare("SELECT * FROM products WHERE barcode = :barcode");
        $stmt->execute(['barcode' => $barcode]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode($product ?: ['error' => 'Product not found']);
        exit;
    }

    // Add this near the other AJAX endpoints
    if (isset($_GET['fetch_by_qrcode'])) {
        $qrcode = $_GET['qrcode'];
        $stmt = $pdo->prepare("SELECT * FROM products WHERE qrcode = :qrcode");
        $stmt->execute(['qrcode' => $qrcode]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode($product ?: ['error' => 'Product not found']);
        exit;
    }

    if (isset($_GET['check_stock'])) {
        // Set the content type to JSON to ensure proper response format
        header('Content-Type: application/json');
        
        try {
            $productId = $_GET['product_id'] ?? null;
            $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : null;
            
            if (!$productId) {
                echo json_encode(['error' => 'No product ID provided']);
                exit;
            }
            
            $stockInfo = checkProductStock($pdo, $productId, $quantity ?? 0);
            echo json_encode($stockInfo);
        } catch (Exception $e) {
            error_log("Error checking stock: " . $e->getMessage());
            echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    if (isset($_GET['fetch_credit_info'])) {
        // This endpoint is being removed as part of removing credit limit functionality
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Credit limit functionality has been removed']);
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <!-- Enhanced viewport meta tag for better responsiveness -->
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
        <!-- Additional responsive meta tags -->
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <title>Sale Invoice</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <link
            href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap"
            rel="stylesheet">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/instascan/1.0.0/instascan.min.js"></script>
        <!-- Add jQuery and select2 libraries -->
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        
        <!-- Add Toastify for slide-in notifications -->
        <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
        <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
        
        <link rel="stylesheet" href="styles.css">
    </head>

    <body>
        <!-- Back to Dashboard Button -->
        <div>
            <a href="../../dashboard/dashboard.php">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd"
                        d="M9.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 1.414L7.414 9H15a1 1 0 110 2H7.414l2.293 2.293a1 1 0 010 1.414z"
                        clip-rule="evenodd" />
                </svg>
                Back to Dashboard
            </a>
            <a href="list.php">
                <i class="fa-solid fa-list"></i>
                View Invoice List
            </a>
        </div>
        <form action="index.php" method="POST">
            <div class="main-content">
                <!-- Invoice Details Section -->
                <div class="invoice-details">
                    <section id="seller">
                        <div class="heading-balance-container">
                            <h2>Sale Invoice</h2>
                            <div id="customer-balance-display" class="balance-display">
                                Customer Balance: <span id="balance-amount">0.00</span>
                            </div>
                        </div>
                        <div>
                            <!-- Bill No -->
                            <div>
                                <label>Bill No</label>
                                <input type="number" name="bill_no" value="<?php echo $newBillNo; ?>" readonly>
                            </div>

                            <div>
                                <label>Date</label>
                                <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <!-- Customer -->
                            <div>
                                <label>Customer</label>
                                <select id="customer" name="customer_id" class="searchable-dropdown" required>
                                    <option value="">Select Customer</option>
                                    <?php foreach ($customers as $customer): ?>
                                        <option value="<?php echo $customer['customer_id']; ?>"
                                            data-address="<?php echo htmlspecialchars($customer['address'] ?? ''); ?>"
                                            data-cell="<?php echo htmlspecialchars($customer['primary_cell_no'] ?? ''); ?>">
                                            <?php echo $customer['customer_id']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <!-- Business Name -->
                            <div>
                                <label>Customer Name</label>
                                <select id="business_name" name="business_name" class="searchable-dropdown" required>
                                    <option value="">Select customer Name</option>
                                    <?php foreach ($customers as $customer): ?>
                                        <option value="<?php echo $customer['business_name']; ?>">
                                            <?php echo $customer['business_name'] . ' | ' . ($customer['address'] ?? ''); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Address -->
                            <div>
                                <label>Address</label>
                                <input type="text" id="address" name="address" readonly>
                            </div>

                            <!-- Cell No -->
                            <div>
                                <label>Cell No</label>
                                <input type="tel" id="cell-no" name="cell_no" readonly>
                            </div>

                            <!-- Zone -->
                            <div>
                                <label>Zone</label>
                                <input type="text" id="zone" name="zone" readonly>
                            </div>

                            <!-- Area -->
                            <div>
                                <label>Area</label>
                                <input type="text" id="area" name="area" readonly>
                            </div>

                            <!-- Transport -->
                            <div>
                                <label>Transport</label>
                                <select id="transport" name="transport_id">
                                    <option value="">Select Transport</option>
                                    <?php foreach ($transport as $trans): ?>
                                        <option value="<?php echo $trans['id']; ?>"><?php echo $trans['transport_name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- DC No -->
                            <div>
                                <label>DC NO</label>
                                <input type="text" name="dc_no">
                            </div>

                            <!-- Warehouse -->
                            <div>
                                <label>Warehouse</label>
                                <select id="warehouse" name="warehouse_id">
                                    <option value="">Select Warehouse</option>
                                    <?php foreach ($warehouse as $ware): ?>
                                        <option value="<?php echo $ware['id']; ?>"><?php echo $ware['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Sale Man -->
                            <div>
                                <label>Sale Man</label>
                                <select id="sale_man" name="sale_man_id">
                                    <option value="">Select Sale Man</option>
                                    <?php foreach ($sale_man as $sale): ?>
                                        <option value="<?php echo $sale['id']; ?>"><?php echo $sale['first_name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Remarks -->
                            <div>
                                <label>Remarks</label>
                                <textarea name="remarks"></textarea>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Payment Section - updated with labels above fields -->
                <div class="payment-section">
                    <h2>Payment Section</h2>
                    <div>
                        <!-- Total Bill -->
                        <div>
                            <label>Total Bill</label>
                            <input type="number" id="total-bill" name="total_bill" readonly>
                        </div>

                        <!-- Discount Percentage -->
                        <div>
                            <label>Discount %</label>
                            <input type="number" id="discount-percentage" name="discount_percentage" oninput="calculatePaymentDiscount()" min="0" max="100" step="0.01">
                        </div>

                        <!-- Discount Amount -->
                        <div>
                            <label>Discount Amount</label>
                            <input type="number" id="discount-amount" name="discount_amount">
                        </div>

                        <!-- Cash Paid -->
                        <div>
                            <label>Cash Paid</label>
                            <input type="number" id="cash-paid" name="cash_paid" step="0.01">
                        </div>

                        <!-- Net Amount -->
                        <div>
                            <label>Net Amount</label>
                            <input type="number" id="net-amount" name="net_amount" step="0.01" readonly>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barcode/QR Code Scanner Section -->
                    <div>
                        <label>Barcode Scanner</label>
                        <input type="text" id="barcode-scanner" placeholder="Scan barcode here...">
                    </div>
                    <div>
                        <label>QR Code Scanner</label>
                        <input type="text" id="qrcode-scanner" placeholder="Scan QR code here...">
                    </div>

            <!-- Table -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>S/NO</th>
                            <th>Code</th>
                            <th>Item Name</th>
                            <th>Status</th>
                            <th>Unit</th>
                            <th>Packing</th>
                            <th>Ctn</th>
                            <th>Doz</th>
                            <th>Pcs</th>
                            <th>Fu</th>
                            <th>T.P</th>
                            <th>Amount</th>
                            <th>Whole Sale Price</th>
                            <th>Disc %</th>
                            <th>Discount</th>
                            <th>Discount Rs</th>
                            <th>Net Value</th>
                            <th>Action</th> <!-- Add column for delete button -->
                        </tr>
                    </thead>
                    <tbody id="invoice-items">
                        <!-- Initial row -->
                        <tr>
                            <td>
                                <input type="number" id="serial-no-1" value="1" readonly>
                            </td>
                            <td>
                                <select id="product-code-1" onchange="fetchProductDetails(this.value, 1)">
                                    <option value="">Code</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"><?php echo $product['id']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select id="product-name-1" onchange="fetchProductDetails(this.value, 1)">
                                    <option value="">Item Name</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"><?php echo $product['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="stock-status-cell" id="stock-status-cell-1">
                                <!-- Stock status will be inserted here -->
                            </td>
                            <td>
                                <input type="text" id="unit-1" placeholder="Unit">
                            </td>
                            <td>
                                <input type="number" id="packing-1" placeholder="Packing">
                            </td>
                            <td>
                                <input type="number" id="ctn-1" placeholder="Ctn">
                            </td>
                            <td>
                                <input type="number" id="doz-1" placeholder="Doz">
                            </td>
                            <td>
                                <input type="number" id="pcs-1" placeholder="Pcs">
                            </td>
                            <td>
                                <input type="number" id="fu-1" placeholder="Fu">
                            </td>
                            <td>
                                <input type="number" id="tp-1" placeholder="T.P" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="amount-1" placeholder="Amount" readonly step="0.01">
                            </td>
                            <td>
                                <input type="number" id="whole-sale-price-1" placeholder="W/S Price" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="disc-percentage-1" placeholder="Disc%" oninput="calculateDiscount(1)" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="discount-1" placeholder="Discount" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="discount-rs-1" placeholder="Discount Rs" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="net-value-1" placeholder="Net Value" readonly>
                            </td>
                            <td>
                                <button type="button" class="delete-row-btn" onclick="deleteRow(1)">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <input type="text" id="scanner-input" style="position: absolute; left: -9999px;" autofocus>

            <!-- Save and Print Buttons -->
            <div class="action-buttons">
                <button type="submit" id="saveButton">Save Invoice</button>
                <button type="button" onclick="openPrintView()">Print Invoice</button>
            </div>
        </form>

        <script>
            function openPrintView() {
                // Collect form data
                const formData = {
                    bill_no: document.querySelector('input[name="bill_no"]').value,
                    date: document.querySelector('input[name="date"]').value,
                    business_name: document.querySelector('select[name="business_name"] option:checked').text,
                    address: document.getElementById('address').value,
                    cell_no: document.getElementById('cell-no').value,
                    transport_name: document.querySelector('#transport option:checked').text,
                    dc_no: document.querySelector('input[name="dc_no"]').value,
                    warehouse_name: document.querySelector('#warehouse option:checked').text,
                    sale_man_name: document.querySelector('#sale_man option:checked').text,
                    zone: document.querySelector('#zone').value,
                    total_bill: document.getElementById('total-bill').value,
                    discount_amount: document.getElementById('discount-amount').value,
                    net_amount: document.getElementById('net-amount').value
                };

                // Collect table items
                const items = [];
                document.querySelectorAll('#invoice-items tr').forEach((row, index) => {
                    const productId = row.querySelector(`#product-code-${index + 1}`);
                    if (!productId || !productId.value) return;

                    items.push({
                        product_code: row.querySelector(`#product-code-${index + 1} option:checked`).text,
                        product_name: row.querySelector(`#product-name-${index + 1} option:checked`).text,
                        unit: row.querySelector(`#unit-${index + 1}`).value,
                        packing: row.querySelector(`#packing-${index + 1}`).value,
                        ctn: row.querySelector(`#ctn-${index + 1}`).value,
                        doz: row.querySelector(`#doz-${index + 1}`).value,
                        pcs: row.querySelector(`#pcs-${index + 1}`).value,
                        tp: row.querySelector(`#tp-${index + 1}`).value,
                        amount: row.querySelector(`#amount-${index + 1}`).value,
                        disc_percentage: row.querySelector(`#disc-percentage-${index + 1}`).value,
                        net_value: row.querySelector(`#net-value-${index + 1}`).value
                    });
                });

                // Create a form to submit the data
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'print_view.php';
                form.target = '_blank';

                // Add the data as a hidden field
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'preview_data';
                input.value = encodeURIComponent(JSON.stringify({
                    invoice: formData,
                    items: items
                }));

                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
            }
        </script>

        <script>
        // Pass PHP variables to JavaScript
        const companySettings = <?php echo json_encode($companySettings); ?>;
        const logoPath = <?php echo json_encode($logoPath); ?>;
        
        // Track last notification to prevent duplicates
        let lastNotification = {
            message: '',
            timestamp: 0,
            type: ''
        };
        
        // Track notification timers for debouncing
        let notificationTimers = {};
        
        // Track pending API requests to prevent duplicate calls
        let pendingRequests = {};
        
        // Ensure isWholesaleCustomer is declared before it's used
        let isWholesaleCustomer = false;
        
        // Notification helper function with duplicate prevention
        function showNotification(message, type = 'success', duration = 3000) {
            const notificationKey = `${message}_${type}`;
            
            // Check if this is a duplicate notification (same message, type within 2 seconds)
            const now = Date.now();
            if (now - lastNotification.timestamp < 2000 && 
                message === lastNotification.message && 
                type === lastNotification.type) {
                return; // Skip duplicate notification
            }
            
            // Clear any pending notification with the same key
            if (notificationTimers[notificationKey]) {
                clearTimeout(notificationTimers[notificationKey]);
                delete notificationTimers[notificationKey];
            }
            
            // Update last notification tracking
            lastNotification = {
                message: message,
                timestamp: now,
                type: type
            };
            
            const bgColors = {
                success: 'linear-gradient(to right, #00b09b, #38a169)',
                error: 'linear-gradient(to right, #ff5f6d, #ef4444)',
                warning: 'linear-gradient(to right, #f6d365, #f59e0b)',
                info: 'linear-gradient(to right, #3b82f6, #2563eb)'
            };
            
            Toastify({
                text: message,
                duration: duration,
                gravity: "top",
                position: "right",
                backgroundColor: bgColors[type],
                stopOnFocus: true,
                className: "notification",
                onClick: function(){} // Callback after click (optional)
            }).showToast();
        }
        
        // Modify fetchCustomerDetails function to set business_name properly
        function fetchCustomerDetails(value, type) {
            if (!value) return;
            
            console.log(`Fetching customer details for ${type}: ${value}`);
            
            // Create unique key for this request
            const requestKey = `customer_${type}_${value}`;
            
            // Check if there's already an active request for this customer data
            if (pendingRequests[requestKey]) {
                return; // Skip duplicate request
            }
            
            // Mark this request as pending
            pendingRequests[requestKey] = true;
            
            // Create loading overlay
            const loadingOverlay = document.createElement('div');
            loadingOverlay.style.position = 'fixed';
            loadingOverlay.style.top = '0';
            loadingOverlay.style.left = '0';
            loadingOverlay.style.width = '100%';
            loadingOverlay.style.height = '100%';
            loadingOverlay.style.backgroundColor = 'rgba(255,255,255,0.7)';
            loadingOverlay.style.display = 'flex';
            loadingOverlay.style.justifyContent = 'center';
            loadingOverlay.style.alignItems = 'center';
            loadingOverlay.style.zIndex = '9999';
            loadingOverlay.innerHTML = '<div style="background:white;padding:20px;border-radius:5px;box-shadow:0 0 10px rgba(0,0,0,0.1);">Loading customer data...</div>';
            document.body.appendChild(loadingOverlay);

            let url = type === 'id'
                ? `index.php?fetch_customer=1&customer_id=${encodeURIComponent(value)}`
                : `index.php?fetch_customer=1&business_name=${encodeURIComponent(value)}`;

            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! Status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    // Remove loading overlay
                    if (loadingOverlay && loadingOverlay.parentNode) {
                        loadingOverlay.parentNode.removeChild(loadingOverlay);
                    }
                    
                    if (data.error) {
                        console.error('Customer data error:', data.error);
                        showNotification(data.error, 'error');
                        return;
                    }
                    
                    console.log('Customer data received:', data);
                    
                    try {
                        // When customer ID is selected, update the business_name dropdown
                        if (type === 'id') {
                            // First ensure the correct business name is selected in the dropdown
                            const businessNameDropdown = $('#business_name');
                            
                            // Find option with matching text or create it if it doesn't exist
                            if (businessNameDropdown.find(`option[value="${data.business_name}"]`).length) {
                                // Option exists, select it
                                businessNameDropdown.val(data.business_name).trigger('change.select2');
                            } else {
                                // Option doesn't exist, create it
                                const newOption = new Option(data.business_name, data.business_name, true, true);
                                businessNameDropdown.append(newOption).trigger('change');
                            }
                        } else if (type === 'name') {
                            // When business name is selected, update the customer ID dropdown
                            const customerIdDropdown = $('#customer');
                            
                            // Find option with matching value or create it if it doesn't exist
                            if (customerIdDropdown.find(`option[value="${data.customer_id}"]`).length) {
                                // Option exists, select it
                                customerIdDropdown.val(data.customer_id).trigger('change.select2');
                            } else {
                                // Option doesn't exist, create it
                                const newOption = new Option(data.customer_id, data.customer_id, true, true);
                                customerIdDropdown.append(newOption).trigger('change');
                            }
                        }
                        
                        // Fill in the other fields regardless of which field was used to select
                        document.getElementById('address').value = data.address || '';
                        document.getElementById('cell-no').value = data.primary_cell_no || '';
                        document.getElementById('zone').value = data.zone || '';
                        document.getElementById('area').value = data.area || '';
                        
                        // Update the customer balance display beside the heading
                        const balanceAmount = document.getElementById('balance-amount');
                        const balance = parseFloat(data.balance.replace(/,/g, '')) || 0;
                        balanceAmount.textContent = data.balance || '0.00';
                        
                        // Apply styling based on balance value
                        balanceAmount.className = '';
                        if (balance > 0) {
                            balanceAmount.classList.add('balance-positive');
                        } else if (balance < 0) {
                            balanceAmount.classList.add('balance-negative');
                        }
                        
                        // Check if credit limit is exceeded and show warning if needed
                        if (data.credit_limit_exceeded) {
                            const creditLimit = parseFloat(data.credit_limit) || 0;
                            const exceeded = Math.max(0, balance - creditLimit);
                            
                            // Store the credit limit for later use
                            window.currentCustomerCreditLimit = creditLimit;
                            
                            // Show warning notification about exceeded credit limit
                            showNotification(`Credit Limit Exceeded: This customer is over their credit limit by ${numberWithCommas(exceeded.toFixed(2))}`, 'warning', 5000);
                        }
                        
                        console.log('Customer fields populated');
                        showNotification('Customer details loaded successfully', 'success');
                    } catch (error) {
                        console.error('Error processing customer data:', error);
                        showNotification('Failed to process customer data: ' + error.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error fetching customer details:', error);
                    showNotification('Failed to fetch customer details: ' + error.message, 'error');
                    
                    // Remove loading overlay on error
                    if (loadingOverlay && loadingOverlay.parentNode) {
                        loadingOverlay.parentNode.removeChild(loadingOverlay);
                    }
                })
                .finally(() => {
                    // Clear the pending request flag after a delay to prevent immediate re-triggering
                    setTimeout(() => {
                        delete pendingRequests[requestKey];
                    }, 1000);
                });
        }

        // Update the Select2 event handlers
        $(document).ready(function() {
            $('.searchable-dropdown').select2({
                width: '100%',
                placeholder: "Search...",
                allowClear: true
            });
            
            // Initialize Select2 on product dropdown fields
            $('#product-code-1, #product-name-1').select2({
                width: '100%',
                placeholder: "Search...",
                allowClear: true
            });
            
            // Use a global variable to track and prevent infinite loops
            let preventRecursion = false;
            
            $('#customer').on('select2:select', function(e) {
                if (!preventRecursion) {
                    preventRecursion = true;
                    const value = $(this).val();
                    if (value) {
                        fetchCustomerDetails(value, 'id');
                    }
                    setTimeout(() => { preventRecursion = false; }, 1000);
                }
            });
            
            $('#business_name').on('select2:select', function(e) {
                if (!preventRecursion) {
                    preventRecursion = true;
                    const value = $(this).val();
                    if (value) {
                        fetchCustomerDetails(value, 'name');
                    }
                    setTimeout(() => { preventRecursion = false; }, 1000);
                }
            });

            // Event listeners for product selection to create new rows automatically
            $(document).on('change', 'select[id^="product-name-"], select[id^="product-code-"]', function() {
                const rowId = parseInt(this.id.split('-').pop());
                const value = $(this).val();
                
                if (value) {
                    // Check if this is the last row
                    const allRows = $('#invoice-items tr');
                    const isLastRow = rowId === allRows.length;
                    
                    // If last row and has a value selected, create a new row
                    if (isLastRow) {
                        addNewRow();
                    }
                }
            });
        });

        let rowCount = 1; // Track the number of rows

        // Function to add a new row to the invoice table
        function addNewRow() {
            rowCount++;
            const newRowId = rowCount;
            
            // Get product options for dropdowns
            const productOptionsCode = [];
            const productOptionsName = [];
            
            // Get products from PHP data
            const products = <?php echo json_encode($products); ?>;
            
            // Create options for code dropdown
            products.forEach(product => {
                productOptionsCode.push(`<option value="${product.id}">${product.id}</option>`);
            });
            
            // Create options for name dropdown
            products.forEach(product => {
                productOptionsName.push(`<option value="${product.id}">${product.name}</option>`);
            });
            
            const newRow = `
                <tr>
                    <td>
                        <input type="number" id="serial-no-${newRowId}" value="${newRowId}" readonly>
                    </td>
                    <td>
                        <select id="product-code-${newRowId}" onchange="fetchProductDetails(this.value, ${newRowId})">
                            <option value="">Code</option>
                            ${productOptionsCode.join('')}
                        </select>
                    </td>
                    <td>
                        <select id="product-name-${newRowId}" onchange="fetchProductDetails(this.value, ${newRowId})">
                            <option value="">Item Name</option>
                            ${productOptionsName.join('')}
                        </select>
                    </td>
                    <td class="stock-status-cell" id="stock-status-cell-${newRowId}">
                        <!-- Stock status will be inserted here -->
                    </td>
                    <td>
                        <input type="text" id="unit-${newRowId}" placeholder="Unit">
                    </td>
                    <td>
                        <input type="number" id="packing-${newRowId}" placeholder="Packing">
                    </td>
                    <td>
                        <input type="number" id="ctn-${newRowId}" placeholder="Ctn">
                    </td>
                    <td>
                        <input type="number" id="doz-${newRowId}" placeholder="Doz">
                    </td>
                    <td>
                        <input type="number" id="pcs-${newRowId}" placeholder="Pcs">
                    </td>
                    <td>
                        <input type="number" id="fu-${newRowId}" placeholder="Fu">
                    </td>
                    <td>
                        <input type="number" id="tp-${newRowId}" placeholder="T.P" step="0.01">
                    </td>
                    <td>
                        <input type="number" id="amount-${newRowId}" placeholder="Amount" readonly step="0.01">
                    </td>
                    <td>
                        <input type="number" id="whole-sale-price-${newRowId}" placeholder="W/S Price" step="0.01">
                    </td>
                    <td>
                        <input type="number" id="disc-percentage-${newRowId}" placeholder="Disc%" oninput="calculateDiscount(${newRowId})" step="0.01">
                    </td>
                    <td>
                        <input type="number" id="discount-${newRowId}" placeholder="Discount" step="0.01">
                    </td>
                    <td>
                        <input type="number" id="discount-rs-${newRowId}" placeholder="Discount Rs" step="0.01">
                    </td>
                    <td>
                        <input type="number" id="net-value-${newRowId}" placeholder="Net Value" readonly>
                    </td>
                    <td>
                        <button type="button" class="delete-row-btn" onclick="deleteRow(${newRowId})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            
            $('#invoice-items').append(newRow);
            
            // Initialize any Select2 dropdowns in the new row
            $(`#product-code-${newRowId}, #product-name-${newRowId}`).select2({
                width: '100%',
                placeholder: "Search...",
                allowClear: true
            });
            
            // Hook up event handlers for quantity fields
            $(`#ctn-${newRowId}, #doz-${newRowId}, #pcs-${newRowId}`).on('input', function() {
                calculateAmount(newRowId);
            });
            
            return newRowId;
        }

        // Function to delete a row
        function deleteRow(rowId) {
            // Don't delete if it's the only row
            if ($('#invoice-items tr').length === 1) {
                showNotification("Cannot delete the only row", "warning");
                return;
            }
            
            $(`#invoice-items tr:has(#serial-no-${rowId})`).remove();
            
            // Renumber the rows
            $('#invoice-items tr').each((index, row) => {
                $(row).find('input[id^="serial-no-"]').val(index + 1);
            });
            
            // Recalculate totals
            calculateTotalBill();
        }

        // Function to fetch product details and fill in the row
        function fetchProductDetails(productId, rowId) {
            if (!productId) return;
            
            // Create unique key for this request
            const requestKey = `product_${productId}_${rowId}`;
            
            // Check if there's already an active request for this product data
            if (pendingRequests[requestKey]) {
                return; // Skip duplicate request
            }
            
            // Mark this request as pending
            pendingRequests[requestKey] = true;
            
            fetch(`index.php?fetch_product=1&product_id=${encodeURIComponent(productId)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        showNotification(data.error, 'error');
                        return;
                    }
                    
                    try {
                        // Sync both dropdowns
                        $(`#product-code-${rowId}`).val(data.id).trigger('change.select2');
                        $(`#product-name-${rowId}`).val(data.id).trigger('change.select2');
                        
                        // Populate all product fields
                        document.getElementById(`unit-${rowId}`).value = data.unit || '';
                        document.getElementById(`packing-${rowId}`).value = data.packing || '';
                        document.getElementById(`tp-${rowId}`).value = data.tp || '0.00';
                        document.getElementById(`whole-sale-price-${rowId}`).value = data.wholesaleprice || '0.00';
                        
                        // Set default discount percentage from product data if available
                        if (data.discount_percentage && parseFloat(data.discount_percentage) > 0) {
                            document.getElementById(`disc-percentage-${rowId}`).value = data.discount_percentage;
                        }
                        
                        // Apply visual indication for wholesale items if applicable
                        if (isWholesaleCustomer && data.wholesaleprice > 0) {
                            highlightWholesaleRow(rowId);
                        }
                        
                        // Check stock status
                        checkStockStatusForProduct(data.id, rowId);
                        
                        // Calculate the amount after setting the values
                        calculateAmount(rowId);
                        
                        // If this is the last row, add a new row
                        const allRows = $('#invoice-items tr');
                        const isLastRow = rowId === allRows.length;
                        if (isLastRow) {
                            addNewRow();
                        }
                    } catch (error) {
                        console.error('Error processing product data:', error);
                        showNotification('Failed to process product data', 'error');
                    }
                })
                .catch(error => {
                    console.error('Fetch Error:', error);
                    showNotification('Failed to fetch product details. Please try again.', 'error');
                })
                .finally(() => {
                    // Clear the pending request flag after a short delay
                    setTimeout(() => {
                        delete pendingRequests[requestKey];
                    }, 500);
                });
        }

        // Function to check stock status for a product
        function checkStockStatusForProduct(productId, rowId) {
            if (!productId) return;
            
            // Calculate the total quantity requested
            const ctn = parseFloat(document.getElementById(`ctn-${rowId}`).value) || 0;
            const doz = parseFloat(document.getElementById(`doz-${rowId}`).value) || 0;
            const pcs = parseFloat(document.getElementById(`pcs-${rowId}`).value) || 0;
            const packing = parseFloat(document.getElementById(`packing-${rowId}`).value) || 0;
            
            // Calculate total pieces based on cartons, dozens, and pieces
            let totalPcs = 0;
            if (packing > 0) {
                totalPcs = (ctn * packing) + (doz * 12) + pcs;
            } else {
                totalPcs = (ctn * 1) + (doz * 12) + pcs; // Default to 1 if packing not specified
            }
            
            // Fetch stock status from server
            fetch(`index.php?check_stock=1&product_id=${encodeURIComponent(productId)}&quantity=${encodeURIComponent(totalPcs)}`)
                .then(response => response.json())
                .then(data => {
                    // Update the stock status cell
                    const statusCell = document.getElementById(`stock-status-cell-${rowId}`);
                    if (statusCell) {
                        if (data.isAvailable) {
                            statusCell.innerHTML = `<span class="stock-status available">Available (${data.available})</span>`;
                            statusCell.classList.remove('out-of-stock');
                            statusCell.classList.add('in-stock');
                        } else {
                            statusCell.innerHTML = `<span class="stock-status unavailable">Insufficient (${data.available}/${totalPcs})</span>`;
                            statusCell.classList.remove('in-stock');
                            statusCell.classList.add('out-of-stock');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error checking stock status:', error);
                    const statusCell = document.getElementById(`stock-status-cell-${rowId}`);
                    if (statusCell) {
                        statusCell.innerHTML = '<span class="stock-status error">Error checking stock</span>';
                    }
                });
        }
        
        // Function to highlight rows for wholesale items
        function highlightWholesaleRow(rowId) {
            const row = document.querySelector(`tr:has(#serial-no-${rowId})`);
            if (row) {
                row.classList.add('wholesale-item');
            }
        }

        // Calculate amount based on quantities and trade price
        function calculateAmount(rowId) {
            const ctn = parseFloat(document.getElementById(`ctn-${rowId}`).value) || 0;
            const doz = parseFloat(document.getElementById(`doz-${rowId}`).value) || 0;
            const pcs = parseFloat(document.getElementById(`pcs-${rowId}`).value) || 0;
            const packing = parseFloat(document.getElementById(`packing-${rowId}`).value) || 0;
            const tp = parseFloat(document.getElementById(`tp-${rowId}`).value) || 0;
            
            let totalPcs = 0;
            
            // Calculate total pieces based on cartons, dozens, and pieces
            if (packing > 0) {
                totalPcs = (ctn * packing) + (doz * 12) + pcs;
            } else {
                totalPcs = (ctn * 1) + (doz * 12) + pcs; // Default to 1 if packing not specified
            }
            
            // Calculate total amount based on total pieces and trade price
            const amount = totalPcs * tp;
            
            // Update amount field
            document.getElementById(`amount-${rowId}`).value = amount.toFixed(2);
            document.getElementById(`net-value-${rowId}`).value = amount.toFixed(2);
            
            // Calculate discount if applicable
            const discPercentage = parseFloat(document.getElementById(`disc-percentage-${rowId}`).value) || 0;
            if (discPercentage > 0) {
                calculateDiscount(rowId);
            }
            
            // Recalculate invoice total
            calculateTotalBill();
        }

        // Calculate discount based on discount percentage
        function calculateDiscount(rowId) {
            const amount = parseFloat(document.getElementById(`amount-${rowId}`).value) || 0;
            const discPercentage = parseFloat(document.getElementById(`disc-percentage-${rowId}`).value) || 0;
            
            // Calculate discount amount
            const discountAmount = (amount * discPercentage) / 100;
            
            // Update discount fields
            document.getElementById(`discount-${rowId}`).value = discountAmount.toFixed(2);
            document.getElementById(`discount-rs-${rowId}`).value = discountAmount.toFixed(2);
            
            // Calculate and update net value
            const netValue = amount - discountAmount;
            document.getElementById(`net-value-${rowId}`).value = netValue.toFixed(2);
            
            // Recalculate invoice total
            calculateTotalBill();
        }

        // Calculate total bill amount
        function calculateTotalBill() {
            let totalAmount = 0;
            let totalItems = 0;
            
            // Loop through all rows and sum up the net values
            $('#invoice-items tr').each(function() {
                const rowId = $(this).find('input[id^="serial-no-"]').val();
                if (!rowId) return; // Skip if no row ID
                
                const netValueField = document.getElementById(`net-value-${rowId}`);
                if (!netValueField) return; // Skip if field doesn't exist
                
                const netValue = parseFloat(netValueField.value) || 0;
                if (netValue > 0) totalItems++;
                totalAmount += netValue;
            });
            
            // Update total bill field
            document.getElementById('total-bill').value = totalAmount.toFixed(2);
            
            // Update net amount (equals total if no invoice-level discount)
            const discountPercentage = parseFloat(document.getElementById('discount-percentage').value) || 0;
            if (discountPercentage > 0) {
                calculatePaymentDiscount();
            } else {
                document.getElementById('net-amount').value = totalAmount.toFixed(2);
            }
        }

        // Calculate invoice-level discount
        function calculatePaymentDiscount() {
            const totalBill = parseFloat(document.getElementById('total-bill').value) || 0;
            const discountPercentage = parseFloat(document.getElementById('discount-percentage').value) || 0;
            
            // Calculate discount amount
            const discountAmount = (totalBill * discountPercentage) / 100;
            
            // Update discount amount field
            document.getElementById('discount-amount').value = discountAmount.toFixed(2);
            
            // Get cash paid value
            const cashPaid = parseFloat(document.getElementById('cash-paid').value) || 0;
            
            // Calculate and update net amount (total bill - discount - cash paid)
            const netAmount = totalBill - discountAmount - cashPaid;
            document.getElementById('net-amount').value = netAmount.toFixed(2);
        }

        // Add listeners to relevant fields that affect net amount calculation
        document.getElementById('discount-amount').addEventListener('input', function() {
            const totalBill = parseFloat(document.getElementById('total-bill').value) || 0;
            const discountAmount = parseFloat(this.value) || 0;
            
            // Update percentage based on amount
            if (totalBill > 0) {
                const percentage = (discountAmount / totalBill) * 100;
                document.getElementById('discount-percentage').value = percentage.toFixed(2);
            }
            
            // Update net amount
            const netAmount = totalBill - discountAmount;
            document.getElementById('net-amount').value = netAmount.toFixed(2);
        });
        
        // Add event listeners to all quantity fields
        function setupDynamicCalculations() {
            // Attach event listeners to quantity fields in all rows
            $(document).on('input', 'input[id^="ctn-"], input[id^="doz-"], input[id^="pcs-"], input[id^="tp-"]', function() {
                const rowId = parseInt(this.id.split('-').pop());
                if (rowId) calculateAmount(rowId);
            });
            
            // Attach event listeners to discount fields
            $(document).on('input', 'input[id^="disc-percentage-"]', function() {
                const rowId = parseInt(this.id.split('-').pop());
                if (rowId) calculateDiscount(rowId);
            });
            
            // Attach event listener to invoice-level discount field
            $('#discount-percentage').on('input', function() {
                calculatePaymentDiscount();
            });
            
            // Make discount amount field also trigger recalculation
            $('#discount-amount').on('input', function() {
                const totalBill = parseFloat(document.getElementById('total-bill').value) || 0;
                const discountAmount = parseFloat(this.value) || 0;
                
                // Update percentage based on amount
                if (totalBill > 0) {
                    const percentage = (discountAmount / totalBill) * 100;
                    $('#discount-percentage').val(percentage.toFixed(2));
                }
                
                // Update net amount
                const netAmount = totalBill - discountAmount;
                document.getElementById('net-amount').value = netAmount.toFixed(2);
            });
        }
        
        // Initialize dynamic calculations on document ready
        $(document).ready(function() {
            // ...existing code...
            
            // Setup dynamic calculations
            setupDynamicCalculations();
            
            // Add listener for cash paid field to update net amount
            $('#cash-paid').on('input', function() {
                calculatePaymentDiscount();
            });
            
            // Initialize calculations for first row
            calculateAmount(1);
        });

        // Prepare invoice data for submission
        document.querySelector('form').addEventListener('submit', async function(e) {
            e.preventDefault(); // Always prevent default to handle manually
            
            // Show loading overlay
            const loadingOverlay = document.createElement('div');
            loadingOverlay.style.position = 'fixed';
            loadingOverlay.style.top = '0';
            loadingOverlay.style.left = '0';
            loadingOverlay.style.width = '100%';
            loadingOverlay.style.height = '100%';
            loadingOverlay.style.backgroundColor = 'rgba(255,255,255,0.7)';
            loadingOverlay.style.display = 'flex';
            loadingOverlay.style.justifyContent = 'center';
            loadingOverlay.style.alignItems = 'center';
            loadingOverlay.style.zIndex = '9999';
            loadingOverlay.innerHTML = '<div style="background:white;padding:20px;border-radius:5px;box-shadow:0 0 10px rgba(0,0,0,0.1);">Processing invoice submission...</div>';
            document.body.appendChild(loadingOverlay);
            
            try {
                // Check if a customer is selected
                const customerId = document.querySelector('#customer').value;
                if (!customerId) {
                    showNotification('Please select a customer before saving the invoice', 'error');
                    document.body.removeChild(loadingOverlay);
                    return;
                }
                
                // Check if there are items in the invoice
                const hasItems = Array.from(document.querySelectorAll('select[id^="product-code-"]')).some(select => select.value);
                if (!hasItems) {
                    showNotification('Please add at least one item to the invoice', 'error');
                    document.body.removeChild(loadingOverlay);
                    return;
                }
                
                // Process the submission
                submitFormData(e.target);
            } catch (error) {
                console.error('Error during form submission:', error);
                document.body.removeChild(loadingOverlay);
                showNotification('An error occurred while processing your request', 'error');
            }
        });
        
        // Format number with commas (thousands separator)
        function numberWithCommas(x) {
            return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
        
        // Function to handle the actual form submission
        function submitFormData(form) {
            // Show loading overlay
            const loadingOverlay = document.createElement('div');
            loadingOverlay.style.position = 'fixed';
            loadingOverlay.style.top = '0';
            loadingOverlay.style.left = '0';
            loadingOverlay.style.width = '100%';
            loadingOverlay.style.height = '100%';
            loadingOverlay.style.backgroundColor = 'rgba(255,255,255,0.7)';
            loadingOverlay.style.display = 'flex';
            loadingOverlay.style.justifyContent = 'center';
            loadingOverlay.style.alignItems = 'center';
            loadingOverlay.style.zIndex = '9999';
            loadingOverlay.innerHTML = '<div style="background:white;padding:20px;border-radius:5px;box-shadow:0 0 10px rgba(0,0,0,0.1);">Saving invoice...</div>';
            document.body.appendChild(loadingOverlay);

            // Prepare row data as hidden fields
            const rows = [];
            $('#invoice-items tr').each(function() {
                const rowId = $(this).find('input[id^="serial-no-"]').val();
                const productId = $(`#product-code-${rowId}`).val();
                
                // Skip empty rows
                if (!productId) return;
                
                // Safely get element values with null checks
                const getElementValue = (elementId) => {
                    const element = document.getElementById(elementId);
                    return element ? element.value : '';
                };
                
                rows.push({
                    product_id: productId,
                    product_name: $(`#product-name-${rowId} option:selected`).text(),
                    unit: getElementValue(`unit-${rowId}`),
                    packing: getElementValue(`packing-${rowId}`),
                    ctn: getElementValue(`ctn-${rowId}`),
                    doz: getElementValue(`doz-${rowId}`),
                    pcs: getElementValue(`pcs-${rowId}`),
                    fu: getElementValue(`fu-${rowId}`),
                    tp: getElementValue(`tp-${rowId}`),
                    amount: getElementValue(`amount-${rowId}`),
                    whole_sale_price: getElementValue(`whole-sale-price-${rowId}`),
                    disc_percentage: getElementValue(`disc-percentage-${rowId}`),
                    discount: getElementValue(`discount-${rowId}`),
                    discount_rs: getElementValue(`discount-rs-${rowId}`),
                    net_value: getElementValue(`net-value-${rowId}`)
                });
            });
            
            // Remove any existing row input fields to avoid duplication
            document.querySelectorAll('input[name="rows[]"]').forEach(el => el.remove());
            
            // Add row data as a hidden field
            const rowsInput = document.createElement('input');
            rowsInput.type = 'hidden';
            rowsInput.name = 'rows';
            rowsInput.value = JSON.stringify(rows);
            form.appendChild(rowsInput);
            
            // Submit the form directly
            form.submit();
        }

        // Add a specific click handler for the Save Invoice button
        document.addEventListener('DOMContentLoaded', function() {
            const saveButton = document.getElementById('saveButton');
            if (saveButton) {
                saveButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    try {
                        // Check if a customer is selected
                        const customerId = document.querySelector('#customer').value;
                        if (!customerId) {
                            showNotification('Please select a customer before saving the invoice', 'error');
                            return;
                        }
                        
                        // Check if there are items in the invoice
                        const hasItems = Array.from(document.querySelectorAll('select[id^="product-code-"]')).some(select => select.value);
                        if (!hasItems) {
                            showNotification('Please add at least one item to the invoice', 'error');
                            return;
                        }

                        // Show loading indicator
                        showNotification('Processing invoice submission...', 'info');
                        
                        // Get the form element
                        const form = document.querySelector('form');
                        if (form) {
                            // Process the submission
                            submitFormData(form);
                        } else {
                            showNotification('Form not found', 'error');
                        }
                    } catch (error) {
                        console.error('Error during form submission:', error);
                        showNotification('An error occurred while processing your request', 'error');
                    }
                });
            } else {
                console.error('Save button not found. Check if the button exists in the DOM.');
            }
        });

        // Initialize scanning functionality for barcode and QR code
        document.addEventListener('DOMContentLoaded', function() {
            // Barcode scanner functionality
            const barcodeInput = document.getElementById('barcode-scanner');
            if (barcodeInput) {
                barcodeInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault(); // Prevent form submission
                        const barcode = this.value.trim();
                        if (barcode) {
                            lookupProductByBarcode(barcode);
                            this.value = ''; // Clear the input after scanning
                        }
                    }
                });
            }
            
            // QR code scanner functionality
            const qrcodeInput = document.getElementById('qrcode-scanner');
            if (qrcodeInput) {
                qrcodeInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault(); // Prevent form submission
                        const qrcode = this.value.trim();
                        if (qrcode) {
                            lookupProductByQRCode(qrcode);
                            this.value = ''; // Clear the input after scanning
                        }
                    }
                });
            }
        });
        
        // Function to look up product by barcode
        function lookupProductByBarcode(barcode) {
            if (!barcode) return;
            
            // Show loading notification
            showNotification('Searching for product with barcode: ' + barcode, 'info');
            
            fetch(`index.php?fetch_by_barcode=1&barcode=${encodeURIComponent(barcode)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        showNotification('Product not found: ' + data.error, 'error');
                        return;
                    }
                    
                    // Product found, add it to the invoice
                    addProductToInvoice(data);
                })
                .catch(error => {
                    console.error('Error looking up product by barcode:', error);
                    showNotification('Failed to look up product by barcode.', 'error');
                });
        }
        
        // Function to look up product by QR code
        function lookupProductByQRCode(qrcode) {
            if (!qrcode) return;
            
            // Show loading notification
            showNotification('Searching for product with QR code: ' + qrcode, 'info');
            
            fetch(`index.php?fetch_by_qrcode=1&qrcode=${encodeURIComponent(qrcode)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        showNotification('Product not found: ' + data.error, 'error');
                        return;
                    }
                    
                    // Product found, add it to the invoice
                    addProductToInvoice(data);
                })
                .catch(error => {
                    console.error('Error looking up product by QR code:', error);
                    showNotification('Failed to look up product by QR code.', 'error');
                });
        }
        
        // Function to add a product to the invoice
        function addProductToInvoice(productData) {
            // Find the first empty row or create a new one
            let rowId = findEmptyRow();
            if (!rowId) {
                rowId = addNewRow();
            }
            
            // Set the product in the dropdowns
            $(`#product-code-${rowId}`).val(productData.id).trigger('change.select2');
            $(`#product-name-${rowId}`).val(productData.id).trigger('change.select2');
            
            // Update other fields for the product
            document.getElementById(`unit-${rowId}`).value = productData.unit || '';
            document.getElementById(`packing-${rowId}`).value = productData.packing || '';
            document.getElementById(`tp-${rowId}`).value = productData.tp || '0.00';
            document.getElementById(`whole-sale-price-${rowId}`).value = productData.wholesaleprice || '0.00';
            
            // Set default values
            document.getElementById(`ctn-${rowId}`).value = '0';
            document.getElementById(`doz-${rowId}`).value = '0';
            document.getElementById(`pcs-${rowId}`).value = '1'; // Default to 1 piece
            
            // Set default discount percentage if available
            if (productData.discount_percentage && parseFloat(productData.discount_percentage) > 0) {
                document.getElementById(`disc-percentage-${rowId}`).value = productData.discount_percentage;
            }
            
            // Check stock status
            checkStockStatusForProduct(productData.id, rowId);
            
            // Calculate the amount after setting the values
            calculateAmount(rowId);
            
            // Show success notification
            showNotification(`Added product: ${productData.name}`, 'success');
            
            // Focus on the quantity field for quick editing
            document.getElementById(`pcs-${rowId}`).focus();
            document.getElementById(`pcs-${rowId}`).select();
        }
        
        // Helper function to find the first empty row in the invoice
        function findEmptyRow() {
            let emptyRowId = null;
            
            $('#invoice-items tr').each(function() {
                const rowId = $(this).find('input[id^="serial-no-"]').val();
                if (!rowId) return;
                
                const productCode = $(`#product-code-${rowId}`).val();
                if (!productCode) {
                    emptyRowId = rowId;
                    return false; // Break the loop when found
                }
            });
            
            return emptyRowId;
        }
    </script>
    <script>
            // Credit Limit Check Functionality
            document.addEventListener('DOMContentLoaded', function() {
                // Initialize modal elements
                const creditLimitModal = document.getElementById('creditLimitModal');
                const cancelCreditLimitBtn = document.getElementById('cancelCreditLimitBtn');
                const confirmCreditLimitBtn = document.getElementById('confirmCreditLimitBtn');
                
                // Handle form submission - intercept for credit limit check
                const form = document.querySelector('form');
                const saveButton = document.getElementById('saveButton');
                
                // Move the credit limit check to the Save Invoice button click event
                saveButton.addEventListener('click', function(event) {
                    // Prevent the default form submission
                    event.preventDefault();
                    
                    // Get customer ID
                    const customerId = document.querySelector('#customer').value;
                    if (!customerId) {
                        showNotification('Please select a customer before submitting', 'error');
                        return false;
                    }
                    
                    // Get current customer data from the page
                    const customerData = getCurrentCustomerData();
                    
                    // Check if credit limit is exceeded
                    if (customerData && customerData.credit_limit_exceeded) {
                        showCreditLimitWarning(customerData, function() {
                            // User confirmed to continue despite credit limit warning
                            // Submit the form
                            submitFormData(form);
                        });
                    } else {
                        // No credit limit issue, proceed with normal submission
                        submitFormData(form);
                    }
                    
                    return false;
                });
                
                // Remove the original onsubmit handler
                form.onsubmit = function(event) {
                    event.preventDefault(); // Just prevent default submission
                    return false;
                };
                
                // Cancel button in credit limit modal
                cancelCreditLimitBtn.addEventListener('click', function() {
                    hideCreditLimitWarning();
                });
                
                /**
                 * Get current customer data including credit limit info
                 */
                function getCurrentCustomerData() {
                    // Extract balance and credit limit from the current page state
                    const customerIdElement = document.querySelector('#customer');
                    if (!customerIdElement || !customerIdElement.value) return null;
                    
                    // Get the selected customer option
                    const customerId = customerIdElement.value;
                    const balanceText = document.getElementById('balance-amount').textContent;
                    const balance = parseFloat(balanceText.replace(/,/g, '')) || 0;
                    
                    // We need to fetch the credit limit when customer changes, so we can reference it here
                    // This is set when customer details are loaded
                    return {
                        customer_id: customerId,
                        balance: balance,
                        credit_limit: window.currentCustomerCreditLimit || 0,
                        credit_available: (window.currentCustomerCreditLimit || 0) - balance,
                        credit_limit_exceeded: balance > (window.currentCustomerCreditLimit || 0)
                    };
                }
                
                /**
                 * Show credit limit warning modal
                 */
                function showCreditLimitWarning(customerData, onConfirm) {
                    // Populate the modal with customer data
                    document.getElementById('creditLimitValue').textContent = numberWithCommas(customerData.credit_limit.toFixed(2));
                    document.getElementById('currentBalanceValue').textContent = numberWithCommas(customerData.balance.toFixed(2));
                    
                    const exceededAmount = Math.max(0, customerData.balance - customerData.credit_limit);
                    document.getElementById('exceededAmountValue').textContent = numberWithCommas(exceededAmount.toFixed(2));
                    
                    const availableCredit = Math.max(0, customerData.credit_limit - customerData.balance);
                    document.getElementById('availableCreditValue').textContent = numberWithCommas(availableCredit.toFixed(2));
                    
                    // Set up confirm button to run callback and close modal
                    confirmCreditLimitBtn.onclick = function() {
                        hideCreditLimitWarning();
                        if (typeof onConfirm === 'function') {
                            onConfirm();
                        }
                    };
                    
                    // Show modal
                    creditLimitModal.classList.add('active');
                    setTimeout(() => {
                        creditLimitModal.querySelector('.credit-limit-modal').classList.add('active');
                    }, 10);
                }
                
                /**
                 * Hide credit limit warning modal
                 */
                function hideCreditLimitWarning() {
                    const modal = document.getElementById('creditLimitModal');
                    modal.querySelector('.credit-limit-modal').classList.remove('active');
                    setTimeout(() => {
                        modal.classList.remove('active');
                    }, 300);
                }
                
                // Extend fetchCustomerDetails to store the customer's credit limit
                const originalFetchCustomerDetails = window.fetchCustomerDetails;
                if (originalFetchCustomerDetails) {
                    window.fetchCustomerDetails = function(value, type) {
                        // Call original function
                        originalFetchCustomerDetails(value, type);
                        
                        // After fetching customer details, get credit limit
                        // Create a simple request key without using the value directly in the key
                        const requestKey = type === 'id' ? 'credit_customer_id' : 'credit_customer_name';
                        
                        // If already fetching, don't duplicate
                        if (window.pendingRequests && window.pendingRequests[requestKey]) return;
                        
                        // Make sure pendingRequests exists and set this request
                        window.pendingRequests = window.pendingRequests || {};
                        window.pendingRequests[requestKey] = true;
                        
                        // Get customer data
                        let url = type === 'id'
                            ? `index.php?fetch_customer=1&customer_id=${encodeURIComponent(value)}`
                            : `index.php?fetch_customer=1&business_name=${encodeURIComponent(value)}`;
                        
                        fetch(url)
                            .then(response => response.json())
                            .then(data => {
                                // Store the credit limit for later use
                                window.currentCustomerCreditLimit = parseFloat(data.credit_limit) || 0;
                                
                                // Check if credit limit exceeded and show warning if needed
                                if (data.credit_limit_exceeded) {
                                    // Show inline warning about credit limit
                                    const balance = parseFloat(data.balance.replace(/,/g, '')) || 0;
                                    const creditLimit = parseFloat(data.credit_limit) || 0;
                                    const exceeded = Math.max(0, balance - creditLimit);
                                    
                                    showNotification(`Credit Limit Exceeded: This customer is over their credit limit by ${numberWithCommas(exceeded.toFixed(2))}`, 'warning', 5000);
                                }
                            })
                            .catch(error => {
                                console.error('Error fetching credit info:', error);
                            })
                            .finally(() => {
                                // Clear the pending request flag after a delay
                                if (window.pendingRequests) {
                                    setTimeout(() => {
                                        delete window.pendingRequests[requestKey];
                                    }, 1000);
                                }
                            });
                    };
                }
            });
        </script>
    </body> 
</html>