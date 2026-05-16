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

// Replace direct WhatsApp API function with a function that calls the API endpoint
function sendWhatsAppMessage($phone, $message) {
    $apiUrl = '../../../../server/services/whatsapp.php';
    
    $data = [
        'recipient' => $phone,
        'message' => $message
    ];
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json'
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
        'error' => $error ?: ($decoded_response['error'] ?? 'Unknown error'),
        'httpCode' => $httpCode,
        'raw_response' => $response
    ];
}

// Fetch the last bill_no from the database
$lastBillNo = $pdo->query("SELECT MAX(bill_no) as last_bill_no FROM purchase_invoice")->fetch(PDO::FETCH_ASSOC);
$newBillNo = ($lastBillNo['last_bill_no'] ?? 0) + 1; // Auto-increment bill_no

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
            'bill_no' => $newBillNo, // Use the auto-incremented bill_no
            'vendor_id' => $vendorId,
            'vendor_name' => $vendorName, // Include vendor name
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

        // Insert main invoice data
        $stmt = $pdo->prepare("INSERT INTO purchase_invoice (bill_no, vendor_id, vendor_name, transport_id, sale_man_id, bilty_no, warehouse_id, address, cell_no, date, inv_date, purchase_invoice_no, remarks, total_bill, discount_percentage, discount_amount, cash_paid, net_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(array_values($data));

        // Get the last inserted invoice ID
        $invoiceId = $pdo->lastInsertId();

        // Insert table row data (invoice items)
        if (!empty($_POST['rows'])) {
            foreach ($_POST['rows'] as $row) {
                // Ensure product_id is not null
                if (empty($row['product_id'])) {
                    // Replace SweetAlert with Toastify
                    echo "<script>
                        Toastify({
                            text: 'Error: Product ID cannot be null!',
                            duration: 3000,
                            close: true,
                            gravity: 'top',
                            position: 'right',
                            backgroundColor: '#ff6b6b'
                        }).showToast();
                    </script>";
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
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Toastify({
                    text: 'Purchase invoice saved successfully!" . 
                    (isset($response['whatsapp_message']) ? " " . $response['whatsapp_message'] : "") . "',
                    duration: 3000,
                    close: true,
                    gravity: 'top',
                    position: 'right',
                    backgroundColor: '#51cf66',
                    stopOnFocus: true,
                    callback: function() {
                        window.location.href = 'index.php';
                    }
                }).showToast();
            });
        </script>";
    } catch (Exception $e) {
        // Rollback the transaction in case of error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Error Handling with Toastify instead of SweetAlert
        echo "<script>
            Toastify({
                text: 'Failed to insert data: " . addslashes($e->getMessage()) . "',
                duration: 5000,
                close: true,
                gravity: 'top',
                position: 'right',
                backgroundColor: '#ff6b6b',
                stopOnFocus: true
            }).showToast();
        </script>";
    }
}

// Handle AJAX request for fetching product details
if (isset($_GET['fetch_product'])) {
    header('Content-Type: application/json');
    $productId = $_GET['product_id'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :product_id");
    $stmt->execute(['product_id' => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode($product ?: ['error' => 'Product not found']);
    exit;
}

// Add handler for barcode search
if (isset($_GET['fetch_product_by_barcode'])) {
    header('Content-Type: application/json');
    try {
        $barcode = $_GET['fetch_product_by_barcode'];
        $stmt = $pdo->prepare("SELECT * FROM products WHERE barcode = :barcode");
        $stmt->execute(['barcode' => $barcode]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode($product ?: ['error' => 'Product not found']);
    } catch (Exception $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Add handler for QR code search
if (isset($_GET['fetch_product_by_qrcode'])) {
    header('Content-Type: application/json');
    try {
        $qrcode = $_GET['fetch_product_by_qrcode'];
        $stmt = $pdo->prepare("SELECT * FROM products WHERE qrcode = :qrcode");
        $stmt->execute(['qrcode' => $qrcode]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode($product ?: ['error' => 'Product not found']);
    } catch (Exception $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Purchase Invoice</title>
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
                    d="M9.707 14.707a1 1 0 01-1.414 0l-4-4a 1 1 0 010-1.414l4-4a 1 1 0 011.414 1.414L7.414 9H15a1 1 0 110 2H7.414l2.293 2.293a1 1 0 010 1.414z"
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
                    <h2>Purchase Invoice
                        <div class="vendor-balance-container">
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
                            <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>">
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
                                            data-cell="<?php echo htmlspecialchars($vendor['P_CellNo'] ?? ''); ?>">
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
                                    <option value="<?php echo $vendor['id']; ?>">
                                        <?php echo htmlspecialchars($vendor['name'] ?? $vendor['Firm'] ?? ''); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-600">Cell No</label>
                            <input type="tel" id="cell-number-input" name="cell_no" placeholder="+92 XXX XXXXXXX" maxlength="16" readonly>
                        </div>

                        <!-- Transport -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Transport</label>
                            <select name="transport_id" class="searchable-dropdown">
                                <option value="">Select Transport</option>
                                <?php foreach ($transport as $trans): ?>
                                    <option value="<?php echo $trans['id']; ?>"><?php echo $trans['transport_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Bilty No -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Bilty No</label>
                            <input type="text" name="bilty_no">
                        </div>

                        <!-- Warehouse -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Warehouse</label>
                            <select name="warehouse_id" class="searchable-dropdown">
                                <option value="">Select Warehouse</option>
                                <?php foreach ($warehouse as $ware): ?>
                                    <option value="<?php echo $ware['id']; ?>"><?php echo $ware['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Address -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Address</label>
                            <input type="text" name="address" id="address">
                        </div>

                        <!-- Sale Man -->
                        <div>
                            <label class="text-sm font-medium text-gray-600">Sale Man</label>
                            <select id="sale_man" name="sale_man_id" class="searchable-dropdown">
                                <option value="">Select Sale Man</option>
                                <?php foreach ($sale_man as $sale): ?>
                                    <option value="<?php echo $sale['id']; ?>"><?php echo $sale['first_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Purchase Invoice</label>
                            <input type="number" name="purchase_invoice_no">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-600">Inv Date</label>
                            <input type="date" name="inv_date" value="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <!-- Remarks -->
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Remarks</label>
                            <textarea name="remarks"></textarea>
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
                        <input type="number" id="total-bill" name="total_bill" readonly step="0.01">
                    </div>

                    <!-- Discount Percentage -->
                    <div>
                        <label>Discount %</label>
                        <input type="number" id="discount-percentage" name="discount_percentage" 
                            oninput="updateTotalBill()" min="0" max="100" step="0.01">
                    </div>

                    <!-- Discount Amount -->
                    <div>
                        <label>Discount Amount</label>
                        <input type="number" id="discount-amount" name="discount_amount" step="0.01" oninput="updateTotalBill()">
                    </div>

                    <!-- Cash Paid -->
                    <div>
                        <label>Cash Paid</label>
                        <input type="number" id="cash-paid" name="cash_paid" step="0.01" oninput="updateTotalBill()">
                    </div>

                    <!-- Net Amount -->
                    <div>
                        <label>Net Amount</label>
                        <input type="number" id="net-amount" name="net_amount" readonly step="0.01">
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
                    <!-- Initial row -->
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
                </tbody>
            </table>
        </div>

        <!-- Save and Print Buttons -->
        <div class="action-buttons">
            <button type="submit" id="saveButton">Save Invoice</button>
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
        
        $(document).ready(function() {
            // Initialize select2 on both vendor dropdowns
            $('.searchable-dropdown').select2({
                width: '100%',
                placeholder: "Search...",
                allowClear: true
            });

            // Variable to prevent infinite loops between the two dropdowns
            let isProcessingVendorSelection = false;

            // Update the vendor dropdown change handler to use the correct IDs
            $('#vendor-id-dropdown').on('change', function() {
                if (isProcessingVendorSelection) return;
                isProcessingVendorSelection = true;
                
                const vendorId = $(this).val();
                if (!vendorId) {
                    // Clear fields if no vendor selected
                    clearVendorFields();
                    isProcessingVendorSelection = false;
                    return;
                }
                
                // Get the selected option
                const selectedOption = $(this).find('option:selected');
                
                // Update the vendor name dropdown to match
                $('#vendor-dropdown').val(vendorId).trigger('change.select2');
                
                // Fill in other fields directly from data attributes
                $('#address').val(selectedOption.data('address') || '');
                $('#cell-number-input').val(selectedOption.data('cell') || '');
                
                // Fetch and display vendor balance
                calculateVendorBalance(vendorId)
                    .then(balance => {
                        $('.vendor-balance-container').html(`<span class="balance-label">Balance:</span> <span class="balance-amount">Rs. ${parseFloat(balance).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`);
                    })
                    .catch(error => {
                        console.error("Error fetching balance:", error);
                        $('.vendor-balance-container').html('<span class="balance-error">Balance not available</span>');
                    });
                
                isProcessingVendorSelection = false;
            });

            // Handle vendor name dropdown change
            $('#vendor-dropdown').on('change', function() {
                if (isProcessingVendorSelection) return;
                isProcessingVendorSelection = true;
                
                const vendorId = $(this).val();
                if (!vendorId) {
                    // Clear fields if no vendor selected
                    clearVendorFields();
                    isProcessingVendorSelection = false;
                    return;
                }
                
                // Update the vendor ID dropdown to match
                $('#vendor-id-dropdown').val(vendorId).trigger('change.select2');
                
                // Get the corresponding option from vendor-id-dropdown to access data attributes
                const correspondingOption = $(`#vendor-id-dropdown option[value="${vendorId}"]`);
                
                // Fill in other fields directly from data attributes
                $('#address').val(correspondingOption.data('address') || '');
                $('#cell-number-input').val(correspondingOption.data('cell') || '');
                
                // Fetch and display vendor balance
                calculateVendorBalance(vendorId)
                    .then(balance => {
                        $('.vendor-balance-container').html(`<span class="balance-label">Balance:</span> <span class="balance-amount">Rs. ${parseFloat(balance).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`);
                    })
                    .catch(error => {
                        console.error("Error fetching balance:", error);
                        $('.vendor-balance-container').html('<span class="balance-error">Balance not available</span>');
                    });
                
                isProcessingVendorSelection = false;
            });
            
            // Helper function to clear vendor-related fields
            function clearVendorFields() {
                $('#address').val('');
                $('#cell-number-input').val('');
                $('.vendor-balance-container').text('');
            }

            // Barcode scan handler
            $('#barcode-search').on('keypress', function(e) {
                if (e.which === 13) { // Enter key
                    e.preventDefault();
                    const barcode = $(this).val();
                    if (barcode) {
                        fetchProductByBarcode(barcode);
                    }
                }
            });
            
            // QR code scan handler
            $('#qrcode-search').on('keypress', function(e) {
                if (e.which === 13) { // Enter key
                    e.preventDefault();
                    const qrcode = $(this).val();
                    if (qrcode) {
                        fetchProductByQRCode(qrcode);
                    }
                }
            });

            // Function to add a new empty row
            window.addNewRow = function() {
                const rowCount = $('#invoice-items tr').length + 1;
                console.log(`Creating new row ${rowCount}`);
                
                const newRow = `
                    <tr>
                        <td>
                            <input type="number" id="serial-no-${rowCount}" value="${rowCount}" readonly>
                        </td>
                        <td>
                            <select id="product-code-${rowCount}" class="searchable-dropdown">
                                <option value="">Code</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['id']; ?>"><?php echo isset($product['code']) ? $product['code'] : $product['id']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select id="product-name-${rowCount}" class="searchable-dropdown">
                                <option value="">Item Name</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['id']; ?>"><?php echo $product['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <input type="text" id="unit-${rowCount}" placeholder="Unit">
                        </td>
                        <td>
                            <input type="number" id="packing-${rowCount}" placeholder="Packing">
                        </td>
                        <td>
                            <input type="number" id="ctn-${rowCount}" placeholder="Ctn" oninput="calculateAmount(${rowCount})">
                        </td>
                        <td>
                            <input type="number" id="doz-${rowCount}" placeholder="Doz" oninput="calculateAmount(${rowCount})">
                        </td>
                        <td>
                            <input type="number" id="pcs-${rowCount}" placeholder="Pcs" oninput="calculateAmount(${rowCount})">
                        </td>
                        <td>
                            <input type="number" id="pprice-${rowCount}" placeholder="P.Price" oninput="calculateAmount(${rowCount})" step="0.01">
                        </td>
                        <td>
                            <input type="number" id="amount-${rowCount}" placeholder="Amount" readonly>
                        </td>
                        <td>
                            <input type="number" id="disc-percentage-${rowCount}" placeholder="Disc%" oninput="calculateDiscount(${rowCount})" step="0.01">
                        </td>
                        <td>
                            <input type="number" id="discount-${rowCount}" placeholder="Discount" readonly>
                        </td>
                        <td>
                            <input type="number" id="discount-rs-${rowCount}" placeholder="Discount Rs" oninput="updateNetValue(${rowCount})" step="0.01">
                        </td>
                        <td>
                            <input type="number" id="net-value-${rowCount}" placeholder="Net Value" readonly>
                        </td>
                        <td>
                            <button type="button" class="delete-row-btn" onclick="deleteRow(${rowCount})">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                `;
                $('#invoice-items').append(newRow);
                
                // Add to rowItems array if not already included
                if (!rowItems.includes(rowCount)) {
                    rowItems.push(rowCount);
                    console.log(`Added ${rowCount} to rowItems array:`, rowItems);
                }
                
                // Initialize select2 on the new dropdowns
                $(`#product-code-${rowCount}`).select2({
                    width: '100%',
                    placeholder: "Search...",
                    allowClear: true
                });
                
                $(`#product-name-${rowCount}`).select2({
                    width: '100%',
                    placeholder: "Search...",
                    allowClear: true
                });
                
                // Ensure the newly added row has event handlers for the dropdowns
                $(`#product-code-${rowCount}, #product-name-${rowCount}`).on('change', function(e) {
                    const elementId = $(this).attr('id');
                    const rowNum = elementId.split('-').pop();
                    const productId = $(this).val();
                    
                    // Store the event object to access in fetchProductDetails
                    window.event = e;
                    
                    if (productId) {
                        fetchProductDetails(productId, rowNum);
                    }
                });
                
                return rowCount;
            };

            // Update the select dropdowns to pass event to fetchProductDetails
            $('#invoice-items').on('change', '.searchable-dropdown', function(event) {
                const elementId = $(this).attr('id');
                if (elementId && (elementId.startsWith('product-code-') || elementId.startsWith('product-name-'))) {
                    const rowNum = elementId.split('-').pop();
                    const productId = $(this).val();
                    
                    // Store the event to access in fetchProductDetails
                    window.event = event;
                    
                    if (productId) {
                        fetchProductDetails(productId, rowNum);
                    }
                }
            });
            
            // Remove the inline onchange attributes from select elements
            $('#invoice-items select[id^="product-code-"], #invoice-items select[id^="product-name-"]').each(function() {
                $(this).removeAttr('onchange');
            });
        });

        // Global variables for tracking rows
        let rowItems = [1]; // Start with the first row

        // Function to fetch product details by product ID
        function fetchProductDetails(productId, rowNum) {
            console.log(`fetchProductDetails called: productId=${productId}, rowNum=${rowNum}`);
            if (!productId) return;

            // Ensure rowNum is parsed as an integer
            rowNum = parseInt(rowNum);

            // Prevent duplicate row numbers in the array
            if (!rowItems.includes(rowNum)) {
                rowItems.push(rowNum);
            }

            // Store the source element that triggered this function
            const sourceElement = event ? event.target : null;
            const sourceElementId = sourceElement ? sourceElement.id : null;
            console.log(`Source element ID: ${sourceElementId}`);
            
            fetch(`index.php?fetch_product=true&product_id=${productId}`)
                .then(response => response.json())
                .then(product => {
                    console.log(`Product data received:`, product);
                    if (product.error) {
                        console.error(product.error);
                        return;
                    }

                    // Determine which dropdown triggered the change based on the source element ID
                    if (sourceElementId === `product-code-${rowNum}`) {
                        console.log(`Updating name dropdown from code dropdown`);
                        // If code dropdown triggered the change, update name dropdown
                        $(`#product-name-${rowNum}`).val(productId).trigger('change.select2');
                    } else if (sourceElementId === `product-name-${rowNum}`) {
                        console.log(`Updating code dropdown from name dropdown`);
                        // If name dropdown triggered the change, update code dropdown
                        $(`#product-code-${rowNum}`).val(productId).trigger('change.select2');
                    } else {
                        // If we can't determine the source, update both to be safe
                        console.log(`Updating both dropdowns`);
                        $(`#product-name-${rowNum}`).val(productId).trigger('change.select2');
                        $(`#product-code-${rowNum}`).val(productId).trigger('change.select2');
                    }

                    // Populate relevant fields with product data
                    $(`#unit-${rowNum}`).val(product.unit || '');
                    $(`#packing-${rowNum}`).val(product.packing || '');
                    $(`#pprice-${rowNum}`).val(product.pprice || '0');
                    $(`#disc-percentage-${rowNum}`).val(product.discount || '0');
                    
                    // Set hidden input for form submission
                    const rowsName = `rows[${rowNum - 1}]`;
                    
                    // Add hidden inputs for form submission if they don't exist
                    if (!$(`#product-id-hidden-${rowNum}`).length) {
                        $(`<input type="hidden" id="product-id-hidden-${rowNum}" name="${rowsName}[product_id]" value="${product.id}">`).insertAfter(`#product-name-${rowNum}`);
                        $(`<input type="hidden" id="product-name-hidden-${rowNum}" name="${rowsName}[product_name]" value="${product.name}">`).insertAfter(`#product-id-hidden-${rowNum}`);
                        $(`<input type="hidden" id="unit-hidden-${rowNum}" name="${rowsName}[unit]">`).insertAfter(`#product-name-hidden-${rowNum}`);
                        $(`<input type="hidden" id="packing-hidden-${rowNum}" name="${rowsName}[packing]">`).insertAfter(`#unit-hidden-${rowNum}`);
                        $(`<input type="hidden" id="ctn-hidden-${rowNum}" name="${rowsName}[ctn]">`).insertAfter(`#packing-hidden-${rowNum}`);
                        $(`<input type="hidden" id="doz-hidden-${rowNum}" name="${rowsName}[doz]">`).insertAfter(`#ctn-hidden-${rowNum}`);
                        $(`<input type="hidden" id="pcs-hidden-${rowNum}" name="${rowsName}[pcs]">`).insertAfter(`#doz-hidden-${rowNum}`);
                        $(`<input type="hidden" id="pprice-hidden-${rowNum}" name="${rowsName}[pprice]">`).insertAfter(`#pcs-hidden-${rowNum}`);
                        $(`<input type="hidden" id="disc-percentage-hidden-${rowNum}" name="${rowsName}[disc-percentage]">`).insertAfter(`#pprice-hidden-${rowNum}`);
                        $(`<input type="hidden" id="discount-rs-hidden-${rowNum}" name="${rowsName}[discount-rs]">`).insertAfter(`#disc-percentage-hidden-${rowNum}`);
                        $(`<input type="hidden" id="net-value-hidden-${rowNum}" name="${rowsName}[net-value]">`).insertAfter(`#discount-rs-hidden-${rowNum}`);
                        $(`<input type="hidden" id="description-hidden-${rowNum}" name="${rowsName}[description]" value="${product.description || ''}">`).insertAfter(`#net-value-hidden-${rowNum}`);
                    } else {
                        $(`#product-id-hidden-${rowNum}`).val(product.id);
                        $(`#product-name-hidden-${rowNum}`).val(product.name);
                        $(`#description-hidden-${rowNum}`).val(product.description || '');
                    }

                    // Update hidden fields
                    $(`#unit-hidden-${rowNum}`).val(product.unit || '');
                    $(`#packing-hidden-${rowNum}`).val(product.packing || '');
                    $(`#ctn-hidden-${rowNum}`).val($(`#ctn-${rowNum}`).val() || '0');
                    $(`#doz-hidden-${rowNum}`).val($(`#doz-${rowNum}`).val() || '0');
                    $(`#pcs-hidden-${rowNum}`).val($(`#pcs-${rowNum}`).val() || '0');

                    // Debug row creation logic
                    console.log(`Row items array:`, rowItems);
                    console.log(`Current row number: ${rowNum}`);
                    
                    // Check if we need to add a new row
                    // Create a new row if this is the last row in the table
                    const nextRowNum = rowNum + 1;
                    
                    if ($(`#serial-no-${nextRowNum}`).length === 0) {
                        console.log(`Adding new row ${nextRowNum} after filling row ${rowNum}`);
                        addNewRow();
                    } else {
                        console.log(`Row ${nextRowNum} already exists, not creating a new one`);
                    }

                    // Calculate amounts
                    calculateAmount(rowNum);
                })
                .catch(error => {
                    console.error('Error fetching product details:', error);
                });
        }

        // Function to calculate amount based on quantity and price
        function calculateAmount(rowNum) {
            console.log("Calculating amount for row " + rowNum);
            const ctn = parseFloat($(`#ctn-${rowNum}`).val()) || 0;
            const doz = parseFloat($(`#doz-${rowNum}`).val()) || 0;
            const pcs = parseFloat($(`#pcs-${rowNum}`).val()) || 0;
            const packing = parseFloat($(`#packing-${rowNum}`).val()) || 1;
            const pprice = parseFloat($(`#pprice-${rowNum}`).val()) || 0;
            
            // Calculate the total number of pieces
            const totalPcs = (ctn * packing) + (doz * 12) + pcs;
            
            // Calculate the amount
            const amount = totalPcs * pprice;
            
            // Update the amount field
            $(`#amount-${rowNum}`).val(amount.toFixed(2));
            
            // Calculate discount based on percentage
            const discPercentage = parseFloat($(`#disc-percentage-${rowNum}`).val()) || 0;
            const discount = (amount * discPercentage) / 100;
            
            // Update discount fields
            $(`#discount-${rowNum}`).val(discount.toFixed(2));
            $(`#discount-rs-${rowNum}`).val(discount.toFixed(2));
            
            // Calculate net value
            const netValue = amount - discount;
            $(`#net-value-${rowNum}`).val(netValue.toFixed(2));
            
            // Update hidden fields for form submission
            $(`#ctn-hidden-${rowNum}`).val(ctn);
            $(`#doz-hidden-${rowNum}`).val(doz);
            $(`#pcs-hidden-${rowNum}`).val(pcs);
            $(`#pprice-hidden-${rowNum}`).val(pprice);
            $(`#disc-percentage-hidden-${rowNum}`).val(discPercentage);
            $(`#discount-rs-hidden-${rowNum}`).val(discount.toFixed(2));
            $(`#net-value-hidden-${rowNum}`).val(netValue.toFixed(2));
            
            // Update total bill
            updateTotalBill();
        }

        // Function to calculate discount when percentage changes
        function calculateDiscount(rowNum) {
            const amount = parseFloat($(`#amount-${rowNum}`).val()) || 0;
            const discPercentage = parseFloat($(`#disc-percentage-${rowNum}`).val()) || 0;
            
            // Calculate discount amount
            const discount = (amount * discPercentage) / 100;
            
            // Update discount fields
            $(`#discount-${rowNum}`).val(discount.toFixed(2));
            $(`#discount-rs-${rowNum}`).val(discount.toFixed(2));
            
            // Calculate net value
            const netValue = amount - discount;
            $(`#net-value-${rowNum}`).val(netValue.toFixed(2));
            
            // Update total bill
            updateTotalBill();
        }

        // Function to update net value when discount amount changes
        function updateNetValue(rowNum) {
            const amount = parseFloat($(`#amount-${rowNum}`).val()) || 0;
            const discountRs = parseFloat($(`#discount-rs-${rowNum}`).val()) || 0;
            
            // Calculate net value
            const netValue = amount - discountRs;
            $(`#net-value-${rowNum}`).val(netValue.toFixed(2));
            
            // Update discount percentage (only if amount > 0)
            if (amount > 0) {
                const newPercentage = (discountRs / amount) * 100;
                $(`#disc-percentage-${rowNum}`).val(newPercentage.toFixed(2));
                $(`#discount-${rowNum}`).val(discountRs);
            }
            
            // Update total bill
            updateTotalBill();
        }

        // Function to update total bill
        function updateTotalBill() {
            let totalAmount = 0;
            let totalDiscount = 0;
            let totalNetValue = 0;
            
            // Loop through all rows and sum up the values
            $('#invoice-items tr').each(function() {
                const rowId = $(this).find('input[id^="serial-no-"]').attr('id');
                if (rowId) {
                    const rowNum = rowId.split('-').pop();
                    
                    const amount = parseFloat($(`#amount-${rowNum}`).val()) || 0;
                    const discountRs = parseFloat($(`#discount-rs-${rowNum}`).val()) || 0;
                    const netValue = parseFloat($(`#net-value-${rowNum}`).val()) || 0;
                    
                    totalAmount += amount;
                    totalDiscount += discountRs;
                    totalNetValue += netValue;
                }
            });
            
            // Update total bill field
            $('#total-bill').val(totalNetValue.toFixed(2));
            
            // Calculate payment section values
            const discountPercentage = parseFloat($('#discount-percentage').val()) || 0;
            const additionalDiscount = (totalNetValue * discountPercentage) / 100;
            const cashPaid = parseFloat($('#cash-paid').val()) || 0;
            
            // Update discount amount field
            $('#discount-amount').val(additionalDiscount.toFixed(2));
            
            // Calculate final net amount
            const finalNetAmount = totalNetValue - additionalDiscount - cashPaid;
            $('#net-amount').val(finalNetAmount.toFixed(2));
        }
        
        // Add event handlers
        $(document).ready(function() {
            // Add handlers for discount percentage
            $('#invoice-items').on('input', 'input[id^="disc-percentage-"]', function() {
                const rowNum = $(this).attr('id').split('-').pop();
                calculateDiscount(rowNum);
            });
            
            // Add handlers for discount Rs
            $('#invoice-items').on('input', 'input[id^="discount-rs-"]', function() {
                const rowNum = $(this).attr('id').split('-').pop();
                updateNetValue(rowNum);
            });
            
            // Add handlers for payment section
            $('#discount-percentage').on('input', function() {
                updateTotalBill();
            });
            
            $('#discount-amount').on('input', function() {
                const totalNetValue = parseFloat($('#total-bill').val()) || 0;
                if (totalNetValue > 0) {
                    const percentage = (parseFloat($(this).val()) / totalNetValue) * 100;
                    $('#discount-percentage').val(percentage.toFixed(2));
                }
                updateTotalBill();
            });
            
            $('#cash-paid').on('input', function() {
                updateTotalBill();
            });
        });

        // Function to fetch product by barcode
        function fetchProductByBarcode(barcode) {
            fetch(`index.php?fetch_product_by_barcode=${barcode}`)
                .then(response => response.json())
                .then(product => {
                    if (product.error) {
                        Toastify({
                            text: `Product not found with barcode: ${barcode}`,
                            duration: 3000,
                            close: true,
                            gravity: "top",
                            position: "right",
                            backgroundColor: "#ff6b6b"
                        }).showToast();
                        return;
                    }

                    // Find the next available row
                    const currentRow = Math.max(...rowItems);
                    
                    // Set the product ID in both dropdowns
                    $(`#product-code-${currentRow}`).val(product.id).trigger('change.select2');
                    $(`#product-name-${currentRow}`).val(product.id).trigger('change.select2');
                    
                    // Populate all product fields directly
                    $(`#unit-${currentRow}`).val(product.unit || '');
                    $(`#packing-${currentRow}`).val(product.packing || '');
                    $(`#pprice-${currentRow}`).val(product.pprice || '0');
                    $(`#disc-percentage-${currentRow}`).val(product.discount || '0');
                    
                    // Update hidden fields for form submission
                    const rowsName = `rows[${currentRow - 1}]`;
                    if (!$(`#product-id-hidden-${currentRow}`).length) {
                        $(`<input type="hidden" id="product-id-hidden-${currentRow}" name="${rowsName}[product_id]" value="${product.id}">`).insertAfter(`#product-name-${currentRow}`);
                        $(`<input type="hidden" id="product-name-hidden-${currentRow}" name="${rowsName}[product_name]" value="${product.name}">`).insertAfter(`#product-id-hidden-${currentRow}`);
                        $(`<input type="hidden" id="unit-hidden-${currentRow}" name="${rowsName}[unit]" value="${product.unit || ''}">`).insertAfter(`#product-name-hidden-${currentRow}`);
                        $(`<input type="hidden" id="packing-hidden-${currentRow}" name="${rowsName}[packing]" value="${product.packing || ''}">`).insertAfter(`#unit-hidden-${currentRow}`);
                        $(`<input type="hidden" id="ctn-hidden-${currentRow}" name="${rowsName}[ctn]" value="0">`).insertAfter(`#packing-hidden-${currentRow}`);
                        $(`<input type="hidden" id="doz-hidden-${currentRow}" name="${rowsName}[doz]" value="0">`).insertAfter(`#ctn-hidden-${currentRow}`);
                        $(`<input type="hidden" id="pcs-hidden-${currentRow}" name="${rowsName}[pcs]" value="0">`).insertAfter(`#doz-hidden-${currentRow}`);
                        $(`<input type="hidden" id="pprice-hidden-${currentRow}" name="${rowsName}[pprice]" value="${product.pprice || '0'}">`).insertAfter(`#pcs-hidden-${currentRow}`);
                        $(`<input type="hidden" id="disc-percentage-hidden-${currentRow}" name="${rowsName}[disc-percentage]" value="${product.discount || '0'}">`).insertAfter(`#pprice-hidden-${currentRow}`);
                        $(`<input type="hidden" id="discount-rs-hidden-${currentRow}" name="${rowsName}[discount-rs]" value="0">`).insertAfter(`#disc-percentage-hidden-${currentRow}`);
                        $(`<input type="hidden" id="net-value-hidden-${currentRow}" name="${rowsName}[net-value]" value="0">`).insertAfter(`#discount-rs-hidden-${currentRow}`);
                        $(`<input type="hidden" id="description-hidden-${currentRow}" name="${rowsName}[description]" value="${product.description || ''}">`).insertAfter(`#net-value-hidden-${currentRow}`);
                    } else {
                        $(`#product-id-hidden-${currentRow}`).val(product.id);
                        $(`#product-name-hidden-${currentRow}`).val(product.name);
                        $(`#unit-hidden-${currentRow}`).val(product.unit || '');
                        $(`#packing-hidden-${currentRow}`).val(product.packing || '');
                        $(`#pprice-hidden-${currentRow}`).val(product.pprice || '0');
                        $(`#disc-percentage-hidden-${currentRow}`).val(product.discount || '0');
                        $(`#description-hidden-${currentRow}`).val(product.description || '');
                    }
                    
                    // Clear the barcode field
                    $('#barcode-search').val('');
                    
                    // Calculate amounts for this row
                    calculateAmount(currentRow);
                    
                    // Show success notification
                    Toastify({
                        text: `Product found: ${product.name}`,
                        duration: 3000,
                        close: true,
                        gravity: "top",
                        position: "right",
                        backgroundColor: "#51cf66"
                    }).showToast();
                    
                    // Add a new row if needed
                    const nextRowNum = currentRow + 1;
                    if ($(`#serial-no-${nextRowNum}`).length === 0) {
                        addNewRow();
                    }
                })
                .catch(error => {
                    console.error('Error fetching product by barcode:', error);
                    Toastify({
                        text: "Error searching for product",
                        duration: 3000,
                        close: true,
                        gravity: "top",
                        position: "right",
                        backgroundColor: "#ff6b6b"
                    }).showToast();
                });
        }

        // Function to fetch product by QR code
        function fetchProductByQRCode(qrcode) {
            fetch(`index.php?fetch_product_by_qrcode=${qrcode}`)
                .then(response => response.json())
                .then(product => {
                    if (product.error) {
                        Toastify({
                            text: `Product not found with QR code: ${qrcode}`,
                            duration: 3000,
                            close: true,
                            gravity: "top",
                            position: "right",
                            backgroundColor: "#ff6b6b"
                        }).showToast();
                        return;
                    }

                    // Find the next available row
                    const currentRow = Math.max(...rowItems);
                    
                    // Set the product ID in both dropdowns
                    $(`#product-code-${currentRow}`).val(product.id).trigger('change.select2');
                    $(`#product-name-${currentRow}`).val(product.id).trigger('change.select2');
                    
                    // Populate all product fields directly
                    $(`#unit-${currentRow}`).val(product.unit || '');
                    $(`#packing-${currentRow}`).val(product.packing || '');
                    $(`#pprice-${currentRow}`).val(product.pprice || '0');
                    $(`#disc-percentage-${currentRow}`).val(product.discount || '0');
                    
                    // Update hidden fields for form submission
                    const rowsName = `rows[${currentRow - 1}]`;
                    if (!$(`#product-id-hidden-${currentRow}`).length) {
                        $(`<input type="hidden" id="product-id-hidden-${currentRow}" name="${rowsName}[product_id]" value="${product.id}">`).insertAfter(`#product-name-${currentRow}`);
                        $(`<input type="hidden" id="product-name-hidden-${currentRow}" name="${rowsName}[product_name]" value="${product.name}">`).insertAfter(`#product-id-hidden-${currentRow}`);
                        $(`<input type="hidden" id="unit-hidden-${currentRow}" name="${rowsName}[unit]" value="${product.unit || ''}">`).insertAfter(`#product-name-hidden-${currentRow}`);
                        $(`<input type="hidden" id="packing-hidden-${currentRow}" name="${rowsName}[packing]" value="${product.packing || ''}">`).insertAfter(`#unit-hidden-${currentRow}`);
                        $(`<input type="hidden" id="ctn-hidden-${currentRow}" name="${rowsName}[ctn]" value="0">`).insertAfter(`#packing-hidden-${currentRow}`);
                        $(`<input type="hidden" id="doz-hidden-${currentRow}" name="${rowsName}[doz]" value="0">`).insertAfter(`#ctn-hidden-${currentRow}`);
                        $(`<input type="hidden" id="pcs-hidden-${currentRow}" name="${rowsName}[pcs]" value="0">`).insertAfter(`#doz-hidden-${currentRow}`);
                        $(`<input type="hidden" id="pprice-hidden-${currentRow}" name="${rowsName}[pprice]" value="${product.pprice || '0'}">`).insertAfter(`#pcs-hidden-${currentRow}`);
                        $(`<input type="hidden" id="disc-percentage-hidden-${currentRow}" name="${rowsName}[disc-percentage]" value="${product.discount || '0'}">`).insertAfter(`#pprice-hidden-${currentRow}`);
                        $(`<input type="hidden" id="discount-rs-hidden-${currentRow}" name="${rowsName}[discount-rs]" value="0">`).insertAfter(`#disc-percentage-hidden-${currentRow}`);
                        $(`<input type="hidden" id="net-value-hidden-${currentRow}" name="${rowsName}[net-value]" value="0">`).insertAfter(`#discount-rs-hidden-${currentRow}`);
                        $(`<input type="hidden" id="description-hidden-${currentRow}" name="${rowsName}[description]" value="${product.description || ''}">`).insertAfter(`#net-value-hidden-${currentRow}`);
                    } else {
                        $(`#product-id-hidden-${currentRow}`).val(product.id);
                        $(`#product-name-hidden-${currentRow}`).val(product.name);
                        $(`#unit-hidden-${currentRow}`).val(product.unit || '');
                        $(`#packing-hidden-${currentRow}`).val(product.packing || '');
                        $(`#pprice-hidden-${currentRow}`).val(product.pprice || '0');
                        $(`#disc-percentage-hidden-${currentRow}`).val(product.discount || '0');
                        $(`#description-hidden-${currentRow}`).val(product.description || '');
                    }
                    
                    // Clear the QR code field
                    $('#qrcode-search').val('');
                    
                    // Calculate amounts for this row
                    calculateAmount(currentRow);
                    
                    // Show success notification
                    Toastify({
                        text: `Product found: ${product.name}`,
                        duration: 3000,
                        close: true,
                        gravity: "top",
                        position: "right",
                        backgroundColor: "#51cf66"
                    }).showToast();
                    
                    // Add a new row if needed
                    const nextRowNum = currentRow + 1;
                    if ($(`#serial-no-${nextRowNum}`).length === 0) {
                        addNewRow();
                    }
                })
                .catch(error => {
                    console.error('Error fetching product by QR code:', error);
                    Toastify({
                        text: "Error searching for product",
                        duration: 3000,
                        close: true,
                        gravity: "top",
                        position: "right",
                        backgroundColor: "#ff6b6b"
                    }).showToast();
                });
        }

        // Function to delete a row
        function deleteRow(rowNum) {
            if (rowItems.length <= 1) {
                // Don't allow deleting the last row
                Toastify({
                    text: "Cannot delete the only row",
                    duration: 3000,
                    close: true,
                    gravity: "top",
                    position: "right",
                    backgroundColor: "#ff6b6b"
                }).showToast();
                return;
            }
            
            // Remove the row from the DOM
            $(`#serial-no-${rowNum}`).closest('tr').remove();
            
            // Remove the row number from the rowItems array
            rowItems = rowItems.filter(item => item !== rowNum);
            
            // Renumber the remaining rows
            let newIndex = 1;
            rowItems.forEach(rowNum => {
                $(`#serial-no-${rowNum}`).val(newIndex++);
            });
            
            // Recalculate the total bill
            updateTotalBill();
        }

        // Function to handle printing
        function handlePrint() {
            // Open a new window for printing
            const printWindow = window.open('', '_blank');
            
            // Get vendor details
            const vendorId = $('#vendor-id-dropdown').val();
            const vendorName = $('#vendor-dropdown option:selected').text();
            const address = $('#address').val();
            const cellNo = $('#cell-number-input').val();
            const billNo = $('input[name="bill_no"]').val();
            const date = $('input[name="date"]').val();
            const totalBill = $('#total-bill').val();
            const discountAmount = $('#discount-amount').val();
            const netAmount = $('#net-amount').val();
            
            // Create the print HTML
            let printContent = `
            <html>
            <head>
                <title>Purchase Invoice #${billNo}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    h1 { text-align: center; }
                    .invoice-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
                    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                    th { background-color: #f2f2f2; }
                    .totals { text-align: right; margin-top: 20px; }
                </style>
            </head>
            <body>
                <h1>Purchase Invoice</h1>
                <div class="invoice-header">
                    <div>
                        <p><strong>Bill No:</strong> ${billNo}</p>
                        <p><strong>Date:</strong> ${date}</p>
                    </div>
                    <div>
                        <p><strong>Vendor:</strong> ${vendorName}</p>
                        <p><strong>Address:</strong> ${address}</p>
                        <p><strong>Cell No:</strong> ${cellNo}</p>
                    </div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>S/NO</th>
                            <th>Item Name</th>
                            <th>Unit</th>
                            <th>Packing</th>
                            <th>Ctn</th>
                            <th>Doz</th>
                            <th>Pcs</th>
                            <th>P.Price</th>
                            <th>Amount</th>
                            <th>Discount</th>
                            <th>Net Value</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            // Add rows to the print HTML
            rowItems.forEach(rowNum => {
                const productName = $(`#product-name-${rowNum} option:selected`).text();
                const unit = $(`#unit-${rowNum}`).val();
                const packing = $(`#packing-${rowNum}`).val();
                const ctn = $(`#ctn-${rowNum}`).val() || '0';
                const doz = $(`#doz-${rowNum}`).val() || '0';
                const pcs = $(`#pcs-${rowNum}`).val() || '0';
                const pprice = $(`#pprice-${rowNum}`).val() || '0';
                const amount = $(`#amount-${rowNum}`).val() || '0';
                const discountRs = $(`#discount-rs-${rowNum}`).val() || '0';
                const netValue = $(`#net-value-${rowNum}`).val() || '0';
                
                if (productName && productName !== 'Item Name') {
                    printContent += `
                        <tr>
                            <td>${rowNum}</td>
                            <td>${productName}</td>
                            <td>${unit}</td>
                            <td>${packing}</td>
                            <td>${ctn}</td>
                            <td>${doz}</td>
                            <td>${pcs}</td>
                            <td>${pprice}</td>
                            <td>${amount}</td>
                            <td>${discountRs}</td>
                            <td>${netValue}</td>
                        </tr>
                    `;
                }
            });
            
            // Add totals to the print HTML
            printContent += `
                    </tbody>
                </table>
                <div class="totals">
                    <p><strong>Total Bill:</strong> Rs. ${parseFloat(totalBill).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</p>
                    <p><strong>Discount:</strong> Rs. ${parseFloat(discountAmount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</p>
                    <p><strong>Net Amount:</strong> Rs. ${parseFloat(netAmount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</p>
                </div>
            </body>
            </html>
            `;
            
            // Write the content to the print window and print it
            printWindow.document.write(printContent);
            printWindow.document.close();
            printWindow.onload = function() {
                printWindow.print();
                // printWindow.close();
            };
        }
    </script>
</body>
</html>