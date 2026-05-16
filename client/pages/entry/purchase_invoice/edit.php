<?php
// Include the database connection file
require_once('../../../../server/config/config.php');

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

// Add the sendWhatsAppMessage function at the top of the file after the require_once line
function sendWhatsAppMessage($phone, $message) {
    $curl = curl_init();
    
    // Clean and format phone number
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    if (substr($phone, 0, 2) === '03') {
        $phone = '92' . substr($phone, 1);
    } else if (substr($phone, 0, 3) === '+92') {
        $phone = substr($phone, 1);
    } else if (substr($phone, 0, 4) === '0092') {
        $phone = substr($phone, 2);
    }
    
    // API configuration
    $instanceId = '56550';
    $token = 'l896WfmBhHqa4isMDdwWMf6wpRhrJpGVjWDthEye6959be37';
    $endpoint = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/send-message";
    
    $postData = [
        'chatId' => $phone . '@c.us',
        'message' => $message
    ];
    
    curl_setopt_array($curl, [
        CURLOPT_URL => $endpoint,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($postData),
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token
        ],
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    $decoded_response = json_decode($response, true);
    
    curl_close($curl);

    return [
        'success' => ($httpCode >= 200 && $httpCode < 300 && !$error && isset($decoded_response['success']) && $decoded_response['success']),
        'response' => $decoded_response,
        'error' => $error ?: ($decoded_response['message'] ?? ($decoded_response['error'] ?? 'Unknown error')),
        'httpCode' => $httpCode,
        'raw_response' => $response
    ];
}

// Check if invoice ID is provided for editing
$editMode = false;
$invoice = null;
$invoiceItems = [];

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $editMode = true;
    $invoiceId = $_GET['id'];
    
    // Fetch the invoice details
    $invoiceQuery = $pdo->prepare("SELECT * FROM purchase_invoice WHERE id = :id");
    $invoiceQuery->execute(['id' => $invoiceId]);
    $invoice = $invoiceQuery->fetch(PDO::FETCH_ASSOC);
    
    if (!$invoice) {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Invoice not found!',
                showConfirmButton: true
            }).then(() => {
                window.location.href = 'list.php';
            });
        </script>";
        exit;
    }
    
    // Fetch the invoice items with details from products table
    $itemsQuery = $pdo->prepare("
        SELECT pi.*, p.name, p.id, p.unit as product_unit, p.packing as product_packing 
        FROM purchase_item_invoice pi
        LEFT JOIN products p ON pi.product_id = p.id
        WHERE pi.invoice_id = :invoice_id
    ");
    $itemsQuery->execute(['invoice_id' => $invoiceId]);
    $invoiceItems = $itemsQuery->fetchAll(PDO::FETCH_ASSOC);
    
    // Use the invoice bill_no instead of generating a new one
    $newBillNo = $invoice['bill_no'];
} else {
    // Fetch the last bill_no from the database for new invoice
    $lastBillNo = $pdo->query("SELECT MAX(bill_no) as last_bill_no FROM purchase_invoice")->fetch(PDO::FETCH_ASSOC);
    $newBillNo = ($lastBillNo['last_bill_no'] ?? 0) + 1; // Auto-increment bill_no
}

// Fetch other data from the database
$vendors = $pdo->query("SELECT * FROM vendors")->fetchAll(PDO::FETCH_ASSOC);
$transport = $pdo->query("SELECT * FROM transport")->fetchAll(PDO::FETCH_ASSOC);
$warehouse = $pdo->query("SELECT * FROM warehouse")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("SELECT * FROM products")->fetchAll(PDO::FETCH_ASSOC);
$sale_man = $pdo->query("SELECT * FROM employees WHERE position LIKE '%Sales Officer%'")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Start a transaction
        $pdo->beginTransaction();

        // Fetch vendor name based on vendor_id
        $vendorId = $_POST['vendor_id'] ?? null;
        $vendorName = '';
        if ($vendorId) {
            $stmt = $pdo->prepare("SELECT Firm FROM vendors WHERE id = :vendor_id");
            $stmt->execute(['vendor_id' => $vendorId]);
            $vendor = $stmt->fetch(PDO::FETCH_ASSOC);
            $vendorName = $vendor['Firm'] ?? '';
        }

        // Extract main form data
        $data = [
            'bill_no' => $_POST['bill_no'] ?? $newBillNo,
            'vendor_id' => $vendorId,
            'vendor_name' => $vendorName,
            'transport_id' => $_POST['transport_id'] ?? null,
            'sale_man_id' => $_POST['sale_man_id'] ?? null,
            'bilty_no' => $_POST['bilty_no'] ?? null,
            'warehouse_id' => $_POST['warehouse_id'] ?? null,
            'address' => $_POST['address'] ?? null,
            'cell_no' => $_POST['cell_no'] ?? null,
            'date' => $_POST['date'] ?? null,
            'inv_date' => $_POST['inv_date'] ?? null,
            'purchase_invoice_no' => $_POST['purchase_invoice_no'] ?? null,
            'remarks' => $_POST['remarks'] ?? null,
            'total_bill' => $_POST['total_bill'] ?? null,
            'discount_percentage' => $_POST['discount_percentage'] ?? null,
            'discount_amount' => $_POST['discount_amount'] ?? null,
            'cash_paid' => $_POST['cash_paid'] ?? null,
            'net_amount' => $_POST['net_amount'] ?? null,
        ];

        if ($editMode) {
            // Update existing invoice
            $updateColumns = [];
            $updateParams = [];
            
            foreach ($data as $column => $value) {
                $updateColumns[] = "$column = ?";
                $updateParams[] = $value;
            }
            
            // Add invoice ID to the parameters
            $updateParams[] = $invoiceId;
            
            $stmt = $pdo->prepare("UPDATE purchase_invoice SET " . implode(", ", $updateColumns) . " WHERE id = ?");
            $stmt->execute($updateParams);
            
            // Delete existing items to replace with new ones
            $pdo->prepare("DELETE FROM purchase_item_invoice WHERE invoice_id = ?")->execute([$invoiceId]);
        } else {
            // Insert new invoice data
            $stmt = $pdo->prepare("INSERT INTO purchase_invoice (bill_no, vendor_id, vendor_name, transport_id, sale_man_id, bilty_no, warehouse_id, address, cell_no, date, inv_date, purchase_invoice_no, remarks, total_bill, discount_percentage, discount_amount, cash_paid, net_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute(array_values($data));

            // Get the last inserted invoice ID
            $invoiceId = $pdo->lastInsertId();
        }

        // Insert table row data (invoice items)
        if (!empty($_POST['rows'])) {
            foreach ($_POST['rows'] as $row) {
                // Ensure product_id is not null
                if (empty($row['product_id'])) {
                    continue; // Skip this row
                }

                // Extract row data dynamically
                $rowData = [
                    'invoice_id' => $invoiceId,
                    'product_id' => $row['product_id'],
                    'description' => $row['description'] ?? null,
                    'product_name' => $row['product_name'] ?? null,
                    'unit' => $row['unit'] ?? null,
                    'packing' => $row['packing'] ?? null,
                    'ctn' => $row['ctn'] ?? null,
                    'doz' => $row['doz'] ?? null,
                    'pcs' => $row['pcs'] ?? null,
                    'pprice' => $row['pprice'] ?? null, // Updated to pprice
                    'disc_percentage' => $row['disc-percentage'] ?? null,
                    'discount_rs' => $row['discount-rs'] ?? null,
                    'net_value' => $row['net-value'] ?? null,
                ];

                // Insert row data into the database
                $stmt = $pdo->prepare("INSERT INTO purchase_item_invoice (invoice_id, product_id, description, product_name, unit, packing, ctn, doz, pcs, pprice, disc_percentage, discount_rs, net_value) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute(array_values($rowData));
            }
        }

        // Commit the transaction
        $pdo->commit();

        // Send WhatsApp message after successful commit
        try {
            // Get vendor's phone number
            $phone_query = "SELECT P_CellNo, Firm FROM vendors WHERE id = ?";
            $phone_stmt = $pdo->prepare($phone_query);
            $phone_stmt->execute([$vendorId]);
            $vendor_data = $phone_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($vendor_data && !empty($vendor_data['P_CellNo'])) {
                $message = "Dear {$vendor_data['Firm']},\n\n";
                $message .= "Your purchase invoice has been processed.\n";
                $message .= "Purchase Invoice No: {$data['purchase_invoice_no']}\n";
                $message .= "Bill No: {$data['bill_no']}\n";
                $message .= "Date: {$data['date']}\n";
                $message .= "Amount: Rs. " . number_format($data['total_bill'], 2) . "\n";
                
                if (!empty($data['discount_amount'])) {
                    $message .= "Discount: Rs. " . number_format($data['discount_amount'], 2) . "\n";
                }
                
                $message .= "Net Amount: Rs. " . number_format($data['net_amount'], 2) . "\n";
                
                if (!empty($data['remarks'])) {
                    $message .= "\nRemarks: {$data['remarks']}\n";
                }
                
                $message .= "\nThank you for your business.";
                
                $whatsapp_result = sendWhatsAppMessage($vendor_data['P_CellNo'], $message);
                
                if ($whatsapp_result['success']) {
                    $response['whatsapp_message'] = 'WhatsApp notification sent successfully';
                } else {
                    if ($whatsapp_result['httpCode'] >= 400) {
                        $response['whatsapp_message'] = 'Failed to send WhatsApp notification: ' . 
                            ($whatsapp_result['error'] ?: 'API Error - ' . $whatsapp_result['httpCode']);
                    } else {
                        $response['whatsapp_message'] = 'WhatsApp notification sent successfully';
                    }
                }
            }
        } catch (Exception $e) {
            error_log("WhatsApp Error: " . $e->getMessage());
            // Don't set error status for WhatsApp - just log it
            $response['whatsapp_message'] = 'Purchase invoice processed successfully';
        }

        // Success Message with Redirect
        $successAction = $editMode ? 'updated' : 'saved';
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: 'Purchase invoice {$successAction} successfully!" . 
                    (isset($response['whatsapp_message']) ? " " . $response['whatsapp_message'] : "") . "',
                    showConfirmButton: true
                }).then(() => {
                    window.location.href = 'list.php';
                });
            });
        </script>";
    } catch (Exception $e) {
        // Rollback the transaction in case of error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Error Handling
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Failed to " . ($editMode ? 'update' : 'insert') . " data: " . addslashes($e->getMessage()) . "',
                showConfirmButton: true
            });
        </script>";
    }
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

// Add handler for barcode search
if (isset($_GET['fetch_product_by_barcode'])) {
    $barcode = $_GET['barcode'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE barcode = :barcode");
    $stmt->execute(['barcode' => $barcode]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode($product ?: ['error' => 'Product not found']);
    exit;
}

// Add handler for QR code search
if (isset($_GET['fetch_product_by_qrcode'])) {
    $qrcode = $_GET['qrcode'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE qrcode = :qrcode");
    $stmt->execute(['qrcode' => $qrcode]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode($product ?: ['error' => 'Product not found']);
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo $editMode ? 'Edit' : 'Create'; ?> Purchase Invoice</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    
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
                    d="M9.707 14.707a1 1 0 01-1.414 0l-4-4a 1 1 0 010-1.414l4-4a 1 1 0 011.414 1.414L7.414 9H15a1 1 0 110 2H7.414l2.293 2.293a 1 1 0 010 1.414z"
                    clip-rule="evenodd" />
            </svg>
            Back to Dashboard
        </a>
        <a href="list.php">
            <i class="fa-solid fa-list"></i>
            View Invoice List
        </a>
    </div>
    <form action="<?php echo $editMode ? 'edit.php?id=' . $invoiceId : 'index.php'; ?>" method="POST">
        <div class="main-content">
            <!-- Invoice Details Section -->
            <div class="invoice-details">
                <section id="seller">
                    <h2><?php echo $editMode ? 'Edit' : 'Create'; ?> Purchase Invoice
                        <div class="vendor-balance-container">
                            <?php if ($editMode && $invoice['vendor_id']): ?>
                                <span class="balance-label">Balance:</span> 
                                <span class="balance-amount">Loading...</span>
                            <?php endif; ?>
                        </div>
                    </h2>
                    <div>
                        <!-- Bill No -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Bill No</label>
                            <input type="number" name="bill_no" value="<?php echo $newBillNo; ?>" readonly>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-600">Date</label>
                            <input type="date" name="date" value="<?php echo $editMode ? $invoice['date'] : date('Y-m-d'); ?>">
                        </div>

                        <!-- Vendor ID Dropdown -->
                        <div>
                            <label class="text-sm font-medium text-gray-600">Vendor ID</label>
                            <select name="vendor_id" id="vendor-id-dropdown" required class="searchable-dropdown">
                                <option value="">Select Vendor</option>
                                <?php foreach($vendors as $vendor): ?>
                                    <option value="<?php echo $vendor['id']; ?>" 
                                            data-name="<?php echo htmlspecialchars($vendor['name'] ?? ''); ?>" 
                                            data-address="<?php echo htmlspecialchars($vendor['Address'] ?? ''); ?>" 
                                            data-cell="<?php echo htmlspecialchars($vendor['P_CellNo'] ?? ''); ?>"
                                            <?php echo $editMode && $invoice['vendor_id'] == $vendor['id'] ? 'selected' : ''; ?>>
                                        <?php echo $vendor['id']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Vendor Name Dropdown -->
                        <div>
                            <label class="text-sm font-medium text-gray-600">Vendor</label>
                            <select name="firm_name" id="vendor-dropdown" required class="searchable-dropdown">
                                <option value="">Select Vendor</option>
                                <?php foreach($vendors as $vendor): ?>
                                    <option value="<?php echo $vendor['id']; ?>"
                                            <?php echo $editMode && $invoice['vendor_id'] == $vendor['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($vendor['name'] ?? $vendor['Firm'] ?? ''); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-600">Cell No</label>
                            <input type="tel" id="cell-number-input" name="cell_no" placeholder="+92 XXX XXXXXXX" maxlength="16" readonly
                                   value="<?php echo $editMode ? $invoice['cell_no'] : ''; ?>">
                        </div>

                        <!-- Transport -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Transport</label>
                            <select name="transport_id" class="searchable-dropdown">
                                <option value="">Select Transport</option>
                                <?php foreach ($transport as $trans): ?>
                                    <option value="<?php echo $trans['id']; ?>"
                                            <?php echo $editMode && $invoice['transport_id'] == $trans['id'] ? 'selected' : ''; ?>>
                                        <?php echo $trans['transport_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Bilty No -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Bilty No</label>
                            <input type="text" name="bilty_no" value="<?php echo $editMode ? $invoice['bilty_no'] : ''; ?>">
                        </div>

                        <!-- Warehouse -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Warehouse</label>
                            <select name="warehouse_id" class="searchable-dropdown">
                                <option value="">Select Warehouse</option>
                                <?php foreach ($warehouse as $ware): ?>
                                    <option value="<?php echo $ware['id']; ?>"
                                            <?php echo $editMode && $invoice['warehouse_id'] == $ware['id'] ? 'selected' : ''; ?>>
                                        <?php echo $ware['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Address -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Address</label>
                            <input type="text" name="address" id="address" value="<?php echo $editMode ? $invoice['address'] : ''; ?>">
                        </div>

                        <!-- Sale Man -->
                        <div>
                            <label class="text-sm font-medium text-gray-600">Sale Man</label>
                            <select id="sale_man" name="sale_man_id" class="searchable-dropdown">
                                <option value="">Select Sale Man</option>
                                <?php foreach ($sale_man as $sale): ?>
                                    <option value="<?php echo $sale['id']; ?>"
                                            <?php echo $editMode && $invoice['sale_man_id'] == $sale['id'] ? 'selected' : ''; ?>>
                                        <?php echo $sale['first_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Purchase Invoice</label>
                            <input type="number" name="purchase_invoice_no" value="<?php echo $editMode ? $invoice['purchase_invoice_no'] : ''; ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-600">Inv Date</label>
                            <input type="date" name="inv_date" value="<?php echo $editMode ? $invoice['inv_date'] : date('Y-m-d'); ?>">
                        </div>

                        <!-- Remarks -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Remarks</label>
                            <textarea name="remarks"><?php echo $editMode ? $invoice['remarks'] : ''; ?></textarea>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Payment Section -->
            <div class="payment-section">
                <h2>Payment Section</h2>
                <div class="compact-payment-grid">
                    <!-- Total Bill -->
                    <div>
                        <label>Total Bill</label>
                        <input type="number" id="total-bill" name="total_bill" readonly step="0.01" 
                               value="<?php echo $editMode ? $invoice['total_bill'] : '0.00'; ?>">
                    </div>

                    <!-- Discount Percentage -->
                    <div>
                        <label>Discount %</label>
                        <input type="number" id="discount-percentage" name="discount_percentage" 
                            oninput="updateTotalBill()" min="0" max="100" step="0.01"
                            value="<?php echo $editMode ? $invoice['discount_percentage'] : '0.00'; ?>">
                    </div>

                    <!-- Discount Amount -->
                    <div>
                        <label>Discount Amount</label>
                        <input type="number" id="discount-amount" name="discount_amount" step="0.01" oninput="updateTotalBill()"
                               value="<?php echo $editMode ? $invoice['discount_amount'] : '0.00'; ?>">
                    </div>

                    <!-- Cash Paid -->
                    <div>
                        <label>Cash Paid</label>
                        <input type="number" id="cash-paid" name="cash_paid" step="0.01" oninput="updateTotalBill()"
                               value="<?php echo $editMode ? $invoice['cash_paid'] : '0.00'; ?>">
                    </div>

                    <!-- Net Amount -->
                    <div>
                        <label>Net Amount</label>
                        <input type="number" id="net-amount" name="net_amount" readonly step="0.01"
                               value="<?php echo $editMode ? $invoice['net_amount'] : '0.00'; ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- Barcode and QR Code fields moved here - between main content and table -->
            <div class="barcode-field">
                <label class="block text-sm font-medium text-gray-600">Bar Code Scan</label>
                <input type="text" id="barcode-search" name="barcode_search" placeholder="Scan or type barcode and press Enter...">
            </div>

            <div class="qrcode-field">
                <label class="block text-sm font-medium text-gray-600">QR Code Scan</label>
                <input type="text" id="qrcode-search" name="qrcode_search" placeholder="Scan or type QR code and press Enter...">
            </div>

        <!-- Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>S/NO</th>
                        <th>Code</th>
                        <th>Item Name</th>
                        <th>Unit</th>
                        <th>Packing</th>
                        <th>Ctn</th>
                        <th>Doz</th>
                        <th>Pcs</th>
                        <th>P.Price</th>
                        <th>Amount</th>
                        <th>Disc %</th>
                        <th>Discount</th>
                        <th>Discount Rs</th>
                        <th>Net Value</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="invoice-items">
                    <?php if ($editMode && count($invoiceItems) > 0): ?>
                        <?php foreach ($invoiceItems as $index => $item): ?>
                            <tr>
                                <td>
                                    <input type="number" id="serial-no-<?php echo $index+1; ?>" value="<?php echo $index+1; ?>" readonly>
                                </td>
                                <td>
                                    <select id="product-code-<?php echo $index+1; ?>" class="searchable-dropdown">
                                        <option value="">Code</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>" 
                                                    <?php echo $item['product_id'] == $product['id'] ? 'selected' : ''; ?>>
                                                <?php echo $product['code'] ?? $product['id']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="hidden" id="product-id-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][product_id]" value="<?php echo $item['product_id']; ?>">
                                </td>
                                <td>
                                    <select id="product-name-<?php echo $index+1; ?>" class="searchable-dropdown">
                                        <option value="">Item Name</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>"
                                                    <?php echo $item['product_id'] == $product['id'] ? 'selected' : ''; ?>>
                                                <?php echo $product['name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="hidden" id="product-name-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][product_name]" value="<?php echo $item['product_name']; ?>">
                                    <input type="hidden" id="description-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][description]" value="<?php echo $item['description']; ?>">
                                </td>
                                <td>
                                    <input type="text" id="unit-<?php echo $index+1; ?>" placeholder="Unit" value="<?php echo $item['unit']; ?>">
                                    <input type="hidden" id="unit-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][unit]" value="<?php echo $item['unit']; ?>">
                                </td>
                                <td>
                                    <input type="number" id="packing-<?php echo $index+1; ?>" placeholder="Packing" value="<?php echo $item['packing']; ?>">
                                    <input type="hidden" id="packing-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][packing]" value="<?php echo $item['packing']; ?>">
                                </td>
                                <td>
                                    <input type="number" id="ctn-<?php echo $index+1; ?>" placeholder="Ctn" value="<?php echo $item['ctn']; ?>" 
                                           oninput="calculateAmount(<?php echo $index+1; ?>)">
                                    <input type="hidden" id="ctn-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][ctn]" value="<?php echo $item['ctn']; ?>">
                                </td>
                                <td>
                                    <input type="number" id="doz-<?php echo $index+1; ?>" placeholder="Doz" value="<?php echo $item['doz']; ?>" 
                                           oninput="calculateAmount(<?php echo $index+1; ?>)">
                                    <input type="hidden" id="doz-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][doz]" value="<?php echo $item['doz']; ?>">
                                </td>
                                <td>
                                    <input type="number" id="pcs-<?php echo $index+1; ?>" placeholder="Pcs" value="<?php echo $item['pcs']; ?>" 
                                           oninput="calculateAmount(<?php echo $index+1; ?>)">
                                    <input type="hidden" id="pcs-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][pcs]" value="<?php echo $item['pcs']; ?>">
                                </td>
                                <td>
                                    <input type="number" id="pprice-<?php echo $index+1; ?>" placeholder="P.Price" value="<?php echo $item['pprice']; ?>" 
                                           oninput="calculateAmount(<?php echo $index+1; ?>)" step="0.01">
                                    <input type="hidden" id="pprice-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][pprice]" value="<?php echo $item['pprice']; ?>">
                                </td>
                                <td>
                                    <input type="number" id="amount-<?php echo $index+1; ?>" placeholder="Amount" readonly>
                                </td>
                                <td>
                                    <input type="number" id="disc-percentage-<?php echo $index+1; ?>" placeholder="Disc%" 
                                           value="<?php echo $item['disc_percentage']; ?>" 
                                           oninput="calculateDiscount(<?php echo $index+1; ?>)" step="0.01">
                                    <input type="hidden" id="disc-percentage-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][disc-percentage]" value="<?php echo $item['disc_percentage']; ?>">
                                </td>
                                <td>
                                    <input type="number" id="discount-<?php echo $index+1; ?>" placeholder="Discount" readonly>
                                </td>
                                <td>
                                    <input type="number" id="discount-rs-<?php echo $index+1; ?>" placeholder="Discount Rs" 
                                           value="<?php echo $item['discount_rs']; ?>"
                                           oninput="updateNetValue(<?php echo $index+1; ?>)" step="0.01">
                                    <input type="hidden" id="discount-rs-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][discount-rs]" value="<?php echo $item['discount_rs']; ?>">
                                </td>
                                <td>
                                    <input type="number" id="net-value-<?php echo $index+1; ?>" placeholder="Net Value" 
                                           value="<?php echo $item['net_value']; ?>" readonly>
                                    <input type="hidden" id="net-value-hidden-<?php echo $index+1; ?>" 
                                           name="rows[<?php echo $index; ?>][net-value]" value="<?php echo $item['net_value']; ?>">
                                </td>
                                <td>
                                    <button type="button" class="delete-row-btn" onclick="deleteRow(<?php echo $index+1; ?>)">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Initial row for new invoice -->
                        <tr>
                            <td>
                                <input type="number" id="serial-no-1" value="1" readonly>
                            </td>
                            <td>
                                <select id="product-code-1" class="searchable-dropdown">
                                    <option value="">Code</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"><?php echo $product['code'] ?? $product['id']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select id="product-name-1" class="searchable-dropdown">
                                    <option value="">Item Name</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"><?php echo $product['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="text" id="unit-1" placeholder="Unit">
                            </td>
                            <td>
                                <input type="number" id="packing-1" placeholder="Packing">
                            </td>
                            <td>
                                <input type="number" id="ctn-1" placeholder="Ctn" oninput="calculateAmount(1)">
                            </td>
                            <td>
                                <input type="number" id="doz-1" placeholder="Doz" oninput="calculateAmount(1)">
                            </td>
                            <td>
                                <input type="number" id="pcs-1" placeholder="Pcs" oninput="calculateAmount(1)">
                            </td>
                            <td>
                                <input type="number" id="pprice-1" placeholder="P.Price" oninput="calculateAmount(1)" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="amount-1" placeholder="Amount" readonly>
                            </td>
                            <td>
                                <input type="number" id="disc-percentage-1" placeholder="Disc%" oninput="calculateDiscount(1)" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="discount-1" placeholder="Discount" readonly>
                            </td>
                            <td>
                                <input type="number" id="discount-rs-1" placeholder="Discount Rs" oninput="updateNetValue(1)" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="net-value-1" placeholder="Net Value" readonly>
                            </td>
                            <td>
                                <button type="button" class="delete-row-btn" onclick="deleteRow(1)">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Save and Print Buttons -->
        <div class="action-buttons">
            <button type="submit" id="saveButton"><?php echo $editMode ? 'Update' : 'Save'; ?> Invoice</button>
            <button type="button" onclick="handlePrint()">Print Invoice</button>
        </div>
    </form>

    <script>
        // Function to fetch vendor balance from PHP
        function calculateVendorBalance(vendorId) {
            return new Promise((resolve, reject) => {
                fetch(`fetch_vendor_balance.php?vendor_id=${vendorId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            reject(data.error);
                        } else {
                            resolve(data.balance);
                        }
                    })
                    .catch(error => reject(error));
            });
        }
        
        // Initialize row items array with existing rows if in edit mode
        let rowItems = <?php echo $editMode && count($invoiceItems) > 0 ? 
                    json_encode(range(1, count($invoiceItems))) : 
                    '[1]'; ?>;
        
        $(document).ready(function() {
            // Initialize select2 on all dropdowns
            $('.searchable-dropdown').select2({
                width: '100%',
                placeholder: "Search...",
                allowClear: true
            });

            // Variable to prevent infinite loops between the two dropdowns
            let isProcessingVendorSelection = false;

            // Link the vendor dropdowns
            $('#vendor-id-dropdown, #vendor-dropdown').on('change', function() {
                if (isProcessingVendorSelection) return;
                
                isProcessingVendorSelection = true;
                const selectedId = $(this).val();
                
                if (this.id === 'vendor-id-dropdown') {
                    $('#vendor-dropdown').val(selectedId).trigger('change.select2');
                } else {
                    $('#vendor-id-dropdown').val(selectedId).trigger('change.select2');
                }
                
                // Fetch and display vendor details
                if (selectedId) {
                    const selectedVendor = $('#vendor-id-dropdown option:selected');
                    $('#address').val(selectedVendor.data('address') || '');
                    $('#cell-number-input').val(selectedVendor.data('cell') || '');
                    
                    // Fetch vendor balance
                    calculateVendorBalance(selectedId)
                        .then(balance => {
                            $('.vendor-balance-container').html(`<span class="balance-label">Balance:</span> <span class="balance-amount">Rs. ${parseFloat(balance).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`);
                        })
                        .catch(error => {
                            console.error("Error fetching balance:", error);
                            $('.vendor-balance-container').html('<span class="balance-error">Balance not available</span>');
                        });
                }
                
                isProcessingVendorSelection = false;
            });
            
            // Setup product selection handlers for each row
            setupProductSelectionHandlers();
            
            // Handle barcode search
            $('#barcode-search').on('keypress', function(e) {
                if (e.which === 13) { // Enter key
                    e.preventDefault();
                    const barcode = $(this).val().trim();
                    if (barcode) {
                        fetchProductByBarcode(barcode);
                        $(this).val('');
                    }
                }
            });
            
            // Handle QR code search
            $('#qrcode-search').on('keypress', function(e) {
                if (e.which === 13) { // Enter key
                    e.preventDefault();
                    const qrcode = $(this).val().trim();
                    if (qrcode) {
                        fetchProductByQRCode(qrcode);
                        $(this).val('');
                    }
                }
            });
            
            // If we're in edit mode, calculate invoice item amounts on page load
            <?php if ($editMode && count($invoiceItems) > 0): ?>
                <?php foreach ($invoiceItems as $index => $item): ?>
                    calculateAmount(<?php echo $index+1; ?>);
                <?php endforeach; ?>
            
                // If there's a vendor ID, fetch the balance
                const vendorId = $('#vendor-id-dropdown').val();
                if (vendorId) {
                    calculateVendorBalance(vendorId)
                        .then(balance => {
                            $('.vendor-balance-container').html(`<span class="balance-label">Balance:</span> <span class="balance-amount">Rs. ${parseFloat(balance).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`);
                        })
                        .catch(error => {
                            console.error("Error fetching balance:", error);
                            $('.vendor-balance-container').html('<span class="balance-error">Balance not available</span>');
                        });
                }
            <?php endif; ?>
        });
        
        // Setup product selection handlers
        function setupProductSelectionHandlers() {
            // For each row that exists, attach the product selection handlers
            rowItems.forEach(rowNum => {
                attachProductSelectionHandlers(rowNum);
            });
        }
        
        function attachProductSelectionHandlers(rowNum) {
            // Handle product code dropdown change
            $(`#product-code-${rowNum}`).off('change').on('change', function() {
                const productId = $(this).val();
                if (productId) {
                    // Update the product name dropdown
                    $(`#product-name-${rowNum}`).val(productId).trigger('change.select2');
                    // Fetch product details
                    fetchProductDetails(productId, rowNum);
                }
            });
            
            // Handle product name dropdown change
            $(`#product-name-${rowNum}`).off('change').on('change', function() {
                const productId = $(this).val();
                if (productId) {
                    // Update the product code dropdown
                    $(`#product-code-${rowNum}`).val(productId).trigger('change.select2');
                    // Fetch product details
                    fetchProductDetails(productId, rowNum);
                }
            });
        }
        
        // Fetch product details by ID and populate row fields
        function fetchProductDetails(productId, rowNum) {
            if (!productId) return;
            
            fetch(`?fetch_product=true&product_id=${productId}`)
                .then(response => response.json())
                .then(product => {
                    if (product && !product.error) {
                        // Update hidden product ID field
                        $(`#product-id-hidden-${rowNum}`).val(product.id);
                        
                        // Populate product details in the row
                        $(`#unit-${rowNum}`).val(product.unit || '');
                        $(`#packing-${rowNum}`).val(product.packing || '');
                        $(`#pprice-${rowNum}`).val(product.pprice || '0.00');
                        
                        // Set default quantities if available from product
                        $(`#ctn-${rowNum}`).val(product.default_ctn || '0');
                        $(`#doz-${rowNum}`).val(product.default_doz || '0');
                        $(`#pcs-${rowNum}`).val(product.default_pcs || '0');
                        
                        // Update hidden fields
                        updateHiddenField(rowNum, 'unit', product.unit || '');
                        updateHiddenField(rowNum, 'packing', product.packing || '');
                        updateHiddenField(rowNum, 'ctn', product.default_ctn || '0');
                        updateHiddenField(rowNum, 'doz', product.default_doz || '0');
                        updateHiddenField(rowNum, 'pcs', product.default_pcs || '0');
                        updateHiddenField(rowNum, 'pprice', product.pprice || '0.00');
                        updateHiddenField(rowNum, 'product-name', product.name || '');
                        updateHiddenField(rowNum, 'description', product.description || '');
                        
                        // Calculate the amount based on the populated values
                        calculateAmount(rowNum);
                        
                        // Show success notification
                        showToast(`Product "${product.name}" added to row ${rowNum}`);
                    } else {
                        showToast('Product not found or error occurred', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error fetching product details:', error);
                    showToast('Failed to fetch product details', 'error');
                });
        }
        
        // Fetch product by barcode
        function fetchProductByBarcode(barcode) {
            fetch(`?fetch_product_by_barcode=true&barcode=${barcode}`)
                .then(response => response.json())
                .then(product => {
                    if (product && !product.error) {
                        addProductToNewRow(product);
                    } else {
                        showToast('Product not found with this barcode', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error fetching product by barcode:', error);
                    showToast('Failed to fetch product by barcode', 'error');
                });
        }
        
        // Fetch product by QR code
        function fetchProductByQRCode(qrcode) {
            fetch(`?fetch_product_by_qrcode=true&qrcode=${qrcode}`)
                .then(response => response.json())
                .then(product => {
                    if (product && !product.error) {
                        addProductToNewRow(product);
                    } else {
                        showToast('Product not found with this QR code', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error fetching product by QR code:', error);
                    showToast('Failed to fetch product by QR code', 'error');
                });
        }
        
        // Function to clear a row
        function clearRow(rowNum) {
            $(`#product-id-hidden-${rowNum}`).val('');
            $(`#product-code-${rowNum}`).val('').trigger('change.select2');
            $(`#product-name-${rowNum}`).val('').trigger('change.select2');
            $(`#unit-${rowNum}`).val('');
            $(`#packing-${rowNum}`).val('');
            $(`#ctn-${rowNum}`).val('0');
            $(`#doz-${rowNum}`).val('0');
            $(`#pcs-${rowNum}`).val('0');
            $(`#pprice-${rowNum}`).val('0.00');
            $(`#amount-${rowNum}`).val('0.00');
            $(`#disc-percentage-${rowNum}`).val('0');
            $(`#discount-${rowNum}`).val('0.00');
            $(`#discount-rs-${rowNum}`).val('0.00');
            $(`#net-value-${rowNum}`).val('0.00');
            
            // Clear hidden fields
            updateHiddenField(rowNum, 'unit', '');
            updateHiddenField(rowNum, 'packing', '');
            updateHiddenField(rowNum, 'ctn', '0');
            updateHiddenField(rowNum, 'doz', '0');
            updateHiddenField(rowNum, 'pcs', '0');
            updateHiddenField(rowNum, 'pprice', '0.00');
            updateHiddenField(rowNum, 'product-name', '');
            updateHiddenField(rowNum, 'description', '');
            updateHiddenField(rowNum, 'disc-percentage', '0');
            updateHiddenField(rowNum, 'discount-rs', '0.00');
            updateHiddenField(rowNum, 'net-value', '0.00');
        }
        
        // Calculate amount based on quantity and price
        function calculateAmount(rowNum) {
            const ctn = parseFloat($(`#ctn-${rowNum}`).val()) || 0;
            const doz = parseFloat($(`#doz-${rowNum}`).val()) || 0;
            const pcs = parseFloat($(`#pcs-${rowNum}`).val()) || 0;
            const pprice = parseFloat($(`#pprice-${rowNum}`).val()) || 0;
            const packing = parseFloat($(`#packing-${rowNum}`).val()) || 0;
            
            // Update hidden fields
            updateHiddenField(rowNum, 'ctn', ctn);
            updateHiddenField(rowNum, 'doz', doz);
            updateHiddenField(rowNum, 'pcs', pcs);
            updateHiddenField(rowNum, 'pprice', pprice);
            
            // Calculate total pieces
            let totalPcs = 0;
            
            if (packing > 0) {
                // If packing exists, use it in calculation
                totalPcs = (ctn * packing) + (doz * 12) + pcs;
            } else {
                // Default calculation if packing is not specified
                totalPcs = (ctn * 144) + (doz * 12) + pcs;
            }
            
            // Calculate amount
            const amount = totalPcs * pprice;
            
            // Display the amount
            $(`#amount-${rowNum}`).val(amount.toFixed(2));
            
            // Calculate discount if applicable
            calculateDiscount(rowNum);
            
            // Update total bill
            updateTotalBill();
        }
        
        // Calculate discount based on percentage
        function calculateDiscount(rowNum) {
            const amount = parseFloat($(`#amount-${rowNum}`).val()) || 0;
            const discPercentage = parseFloat($(`#disc-percentage-${rowNum}`).val()) || 0;
            
            // Update hidden field
            updateHiddenField(rowNum, 'disc-percentage', discPercentage);
            
            // Calculate discount amount
            const discountAmount = (amount * discPercentage) / 100;
            
            // Display the discount amount
            $(`#discount-${rowNum}`).val(discountAmount.toFixed(2));
            
            // Update the discount-rs field if it's empty or zero
            const currentDiscountRs = parseFloat($(`#discount-rs-${rowNum}`).val()) || 0;
            if (currentDiscountRs === 0) {
                $(`#discount-rs-${rowNum}`).val(discountAmount.toFixed(2));
                updateHiddenField(rowNum, 'discount-rs', discountAmount.toFixed(2));
            }
            
            // Update net value
            updateNetValue(rowNum);
        }
        
        // Update net value based on amount and discount
        function updateNetValue(rowNum) {
            const amount = parseFloat($(`#amount-${rowNum}`).val()) || 0;
            const discountRs = parseFloat($(`#discount-rs-${rowNum}`).val()) || 0;
            
            // Update hidden field
            updateHiddenField(rowNum, 'discount-rs', discountRs);
            
            // Calculate net value
            const netValue = amount - discountRs;
            
            // Display the net value
            $(`#net-value-${rowNum}`).val(netValue.toFixed(2));
            updateHiddenField(rowNum, 'net-value', netValue.toFixed(2));
            
            // Update total bill
            updateTotalBill();
        }
        
        // Update the total bill
        function updateTotalBill() {
            let totalBill = 0;
            
            // Sum up all net values
            rowItems.forEach(rowNum => {
                const netValue = parseFloat($(`#net-value-${rowNum}`).val()) || 0;
                totalBill += netValue;
            });
            
            // Display the total bill
            $('#total-bill').val(totalBill.toFixed(2));
            
            // Calculate discount on total bill
            const discountPercentage = parseFloat($('#discount-percentage').val()) || 0;
            const discountAmount = (totalBill * discountPercentage) / 100;
            
            // Update discount amount if discount percentage changed
            if (discountPercentage > 0) {
                $('#discount-amount').val(discountAmount.toFixed(2));
            }
            
            // Calculate net amount
            const finalDiscountAmount = parseFloat($('#discount-amount').val()) || 0;
            const cashPaid = parseFloat($('#cash-paid').val()) || 0;
            const netAmount = totalBill - finalDiscountAmount - cashPaid;
            
            // Display the net amount
            $('#net-amount').val(netAmount.toFixed(2));
        }
        
        // Delete a row from the table
        function deleteRow(rowNum) {
            // Remove the row from the DOM
            $(`#serial-no-${rowNum}`).closest('tr').remove();
            
            // Remove the row number from the array
            rowItems = rowItems.filter(item => item !== rowNum);
            
            // Update the total bill
            updateTotalBill();
        }
        
        // Helper function to show toast notifications
        function showToast(message, type = 'success') {
            Toastify({
                text: message,
                duration: 3000,
                close: true,
                gravity: "top",
                position: "right",
                backgroundColor: type === 'success' ? "#4CAF50" : "#F44336"
            }).showToast();
        }

        // Update hidden fields when visible inputs change
        function updateHiddenField(rowNum, field, value) {
            $(`#${field}-hidden-${rowNum}`).val(value);
        }
        
        // Handle print functionality
        function handlePrint() {
            window.print();
        }
        
        // Add product to a new row (used for barcode/QR code scanning)
        function addProductToNewRow(product) {
            // Find the next row number
            let nextRowNum = 1;
            while (rowItems.includes(nextRowNum)) {
                nextRowNum++;
            }
            
            // Add new row first
            addNewRow(nextRowNum);
            
            // Then set the product in the dropdowns
            $(`#product-code-${nextRowNum}`).val(product.id).trigger('change.select2');
            
            // Focus on ctn field for quantity input
            setTimeout(() => {
                $(`#ctn-${nextRowNum}`).focus();
            }, 500);
        }
        
        // Function to add a new row to the table
        function addNewRow(rowNum) {
            if (!rowNum) {
                // If no rowNum is provided, find the next available row number
                rowNum = Math.max(...rowItems, 0) + 1;
            }
            
            // Create a new row with the same structure
            const newRow = `
                <tr>
                    <td>
                        <input type="number" id="serial-no-${rowNum}" value="${rowNum}" readonly>
                    </td>
                    <td>
                        <select id="product-code-${rowNum}" class="searchable-dropdown">
                            <option value="">Code</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['id']; ?>"><?php echo $product['code'] ?? $product['id']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" id="product-id-hidden-${rowNum}" name="rows[${rowNum-1}][product_id]" value="">
                    </td>
                    <td>
                        <select id="product-name-${rowNum}" class="searchable-dropdown">
                            <option value="">Item Name</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['id']; ?>"><?php echo $product['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" id="product-name-hidden-${rowNum}" name="rows[${rowNum-1}][product_name]" value="">
                        <input type="hidden" id="description-hidden-${rowNum}" name="rows[${rowNum-1}][description]" value="">
                    </td>
                    <td>
                        <input type="text" id="unit-${rowNum}" placeholder="Unit">
                        <input type="hidden" id="unit-hidden-${rowNum}" name="rows[${rowNum-1}][unit]" value="">
                    </td>
                    <td>
                        <input type="number" id="packing-${rowNum}" placeholder="Packing">
                        <input type="hidden" id="packing-hidden-${rowNum}" name="rows[${rowNum-1}][packing]" value="">
                    </td>
                    <td>
                        <input type="number" id="ctn-${rowNum}" placeholder="Ctn" oninput="calculateAmount(${rowNum})">
                        <input type="hidden" id="ctn-hidden-${rowNum}" name="rows[${rowNum-1}][ctn]" value="0">
                    </td>
                    <td>
                        <input type="number" id="doz-${rowNum}" placeholder="Doz" oninput="calculateAmount(${rowNum})">
                        <input type="hidden" id="doz-hidden-${rowNum}" name="rows[${rowNum-1}][doz]" value="0">
                    </td>
                    <td>
                        <input type="number" id="pcs-${rowNum}" placeholder="Pcs" oninput="calculateAmount(${rowNum})">
                        <input type="hidden" id="pcs-hidden-${rowNum}" name="rows[${rowNum-1}][pcs]" value="0">
                    </td>
                    <td>
                        <input type="number" id="pprice-${rowNum}" placeholder="P.Price" oninput="calculateAmount(${rowNum})" step="0.01">
                        <input type="hidden" id="pprice-hidden-${rowNum}" name="rows[${rowNum-1}][pprice]" value="0.00">
                    </td>
                    <td>
                        <input type="number" id="amount-${rowNum}" placeholder="Amount" readonly>
                    </td>
                    <td>
                        <input type="number" id="disc-percentage-${rowNum}" placeholder="Disc%" oninput="calculateDiscount(${rowNum})" step="0.01">
                        <input type="hidden" id="disc-percentage-hidden-${rowNum}" name="rows[${rowNum-1}][disc-percentage]" value="0">
                    </td>
                    <td>
                        <input type="number" id="discount-${rowNum}" placeholder="Discount" readonly>
                    </td>
                    <td>
                        <input type="number" id="discount-rs-${rowNum}" placeholder="Discount Rs" oninput="updateNetValue(${rowNum})" step="0.01">
                        <input type="hidden" id="discount-rs-hidden-${rowNum}" name="rows[${rowNum-1}][discount-rs]" value="0.00">
                    </td>
                    <td>
                        <input type="number" id="net-value-${rowNum}" placeholder="Net Value" readonly>
                        <input type="hidden" id="net-value-hidden-${rowNum}" name="rows[${rowNum-1}][net-value]" value="0.00">
                    </td>
                    <td>
                        <button type="button" class="delete-row-btn" onclick="deleteRow(${rowNum})">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </td>
                </tr>
            `;
            
            // Append the new row to the table
            $('#invoice-items').append(newRow);
            
            // Initialize Select2 for the new dropdowns
            $(`#product-code-${rowNum}, #product-name-${rowNum}`).select2({
                width: '100%',
                placeholder: "Search...",
                allowClear: true
            });
            
            // Add row number to the array
            rowItems.push(rowNum);
            
            // Attach product selection handlers to the new row
            attachProductSelectionHandlers(rowNum);
            
            // Return the row number
            return rowNum;
        }
        
        // Add a button to add new row
        $(document).ready(function() {
            // Add "Add Row" button after the table
            $('.table-container').after(`
                <div class="add-row-container">
                    <button type="button" id="add-row-btn" onclick="addNewRow()">
                        <i class="fas fa-plus"></i> Add New Row
                    </button>
                </div>
            `);
        });
    </script>
</body>
</html>