<?php
require_once('../../../../../server/config/config.php');
    
// Set timezone to Pakistan
date_default_timezone_set('Asia/Karachi');
$current_date = date('Y-m-d');

// Get the next voucher number
$voucher_query = "SELECT COALESCE(MAX(id), 0) + 1 AS next_voucher_id FROM receive_voucher";
$voucher_result = $pdo->query($voucher_query);
$next_voucher_id = $voucher_result->fetch(PDO::FETCH_ASSOC)['next_voucher_id'];
    
// Fetch Sales Officers
$query = "SELECT id, first_name FROM employees WHERE position LIKE '%Sales Officer%'";
$result = $pdo->query($query);

// Fetch Banks
$bank_query = "SELECT id, bank_name, branch_name, account_number FROM bank_info";
$bank_result = $pdo->query($bank_query);
$banks = $bank_result->fetchAll(PDO::FETCH_ASSOC);

// Fetch Zones
$zone_query = "SELECT DISTINCT zone FROM customers_details WHERE zone IS NOT NULL ORDER BY zone";
$zone_result = $pdo->query($zone_query);
$zones = $zone_result->fetchAll(PDO::FETCH_ASSOC);

// Fetch Customers with Business Name and Address
$customer_query = "SELECT cd.customer_id, cd.business_name, cd.address, cd.id as code, cd.zone 
                  FROM customers_details cd 
                  ORDER BY cd.business_name";
$customer_result = $pdo->query($customer_query);
$customers = $customer_result->fetchAll(PDO::FETCH_ASSOC);

// Fetch distinct invoice numbers from both balance_invoice_entries and sale_invoice tables
$invoice_query = "
    (SELECT DISTINCT inv_no as bill_no, 'balance_entry' as source FROM balance_invoice_entries)
    UNION
    (SELECT DISTINCT bill_no, 'sale_invoice' as source FROM sale_invoice 
     WHERE bill_no NOT IN (SELECT inv_no FROM balance_invoice_entries))
    ORDER BY bill_no DESC
";
$invoice_result = $pdo->query($invoice_query);
$invoices = $invoice_result->fetchAll(PDO::FETCH_ASSOC);

// Fetch Payment Methods from Chart of Accounts
$payment_methods_query = "
    SELECT a.id, a.name as account_name 
    FROM accounts a 
    INNER JOIN sub_accounts sa ON a.sub_account_id = sa.id 
    INNER JOIN accounts_head ah ON sa.account_head_id = ah.id 
    WHERE ah.name = 'Assets' AND sa.name = 'Narration'
    ORDER BY a.name";
$payment_methods_result = $pdo->query($payment_methods_query);
$payment_methods = $payment_methods_result->fetchAll(PDO::FETCH_ASSOC);

// Add these functions before the if ($_SERVER['REQUEST_METHOD'] === 'POST') check
function formatPhoneForWhatsApp($phone) {
    try {
        // Remove any non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Remove leading zeros and international prefixes
        $phone = ltrim($phone, '0');
        $phone = preg_replace('/^92/', '', $phone);
        
        // Make sure phone number is at least 10 digits
        if (strlen($phone) < 10) {
            throw new Exception("Invalid phone number length");
        }
        
        // Add Pakistan country code
        return '92' . $phone;
    } catch (Exception $e) {
        error_log("Phone formatting error: " . $e->getMessage());
        return false;
    }
}

function validateAndFormatMessage($data) {
    try {
        if (empty($data['business_name'])) {
            throw new Exception("Business name is required");
        }
        
        $message = "Dear " . htmlspecialchars($data['business_name']) . ",\n\n";
        $message .= "Your payment has been received.\n\n";
        $message .= "Receipt Details:\n";
        $message .= sprintf("Date: %s\n", date('d-m-Y'));
        $message .= sprintf("Time: %s\n\n", date('h:i A'));
        
        // Add payment details
        foreach ($data['payments'] as $payment) {
            $message .= sprintf(
                "Invoice #%s\nAmount: Rs. %s\n",
                htmlspecialchars($payment['invoice_no']),
                number_format($payment['receipt'], 2)
            );
            
            if ($payment['discount'] > 0) {
                $message .= sprintf("Discount: Rs. %s\n", number_format($payment['discount'], 2));
            }
            
            if ($payment['balance'] > 0) {
                $message .= sprintf("Remaining Balance: Rs. %s\n", number_format($payment['balance'], 2));
            }
            
            $message .= "-------------------------\n";
        }
        
        // Add totals
        $message .= sprintf("\nTotal Amount: Rs. %s\n", number_format($data['total_receipt'], 2));
        if ($data['total_discount'] > 0) {
            $message .= sprintf("Total Discount: Rs. %s\n", number_format($data['total_discount'], 2));
        }
        
        $message .= "\nThank you for your business!\nRegards,\nSuper Badri";
        
        return $message;
    } catch (Exception $e) {
        error_log("Message formatting error: " . $e->getMessage());
        return false;
    }
}

function sendWhatsAppMessage($phone, $message) {
    try {
        $instanceId = '56550';
        $token = 'l896WfmBhHqa4isMDdwWMf6wpRhrJpGVjWDthEye6959be37';
        $endpoint = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/send-message";

        // Validate phone number format
        if (!preg_match('/^92\d{10}$/', $phone)) {
            throw new Exception("Invalid phone number format: $phone");
        }

        error_log("Attempting to send WhatsApp message to: $phone");
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'chatId' => $phone . '@c.us',
                'message' => $message
            ]),
            CURLOPT_HTTPHEADER => [
                "Accept: application/json",
                "Content-Type: application/json",
                "Authorization: Bearer " . $token
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $errno = curl_errno($ch);
        
        error_log("WhatsApp API Response Code: $httpCode");
        error_log("WhatsApp API Response: $response");
        
        if ($errno || $error) {
            throw new Exception("Connection error ($errno): $error");
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception("API error: HTTP $httpCode - " . ($response ? $response : 'No response'));
        }

        curl_close($ch);
        return true;

    } catch (Exception $e) {
        error_log("WhatsApp Send Error: " . $e->getMessage());
        throw $e;
    }
}

// Update the WhatsApp endpoint handler
if (isset($_POST['send_whatsapp'])) {
    try {
        $data = json_decode($_POST['data'], true);
        if (!$data) {
            throw new Exception("Invalid data format");
        }

        // Format phone number
        $phone = preg_replace('/[^0-9]/', '', $data['phone']);
        if (empty($phone)) {
            throw new Exception("Invalid phone number");
        }

        // Format for Pakistan
        $phone = preg_replace('/^0/', '', $phone);
        if (!str_starts_with($phone, '92')) {
            $phone = '92' . $phone;
        }

        // Validate phone number length
        if (strlen($phone) !== 12) {
            throw new Exception("Invalid phone number length: " . $phone);
        }

        // Format message
        $message = "Dear {$data['customer_name']},\n\n";
        $message .= "Your payment has been received.\n\n";
        $message .= "Receipt Details:\n";
        if (!empty($data['invoice_no'])) {
            $message .= "Invoice #: {$data['invoice_no']}\n";
        }
        $message .= "Amount Received: Rs. " . number_format($data['receipt'], 2) . "\n";
        if (!empty($data['discount']) && $data['discount'] > 0) {
            $message .= "Discount: Rs. " . number_format($data['discount'], 2) . "\n";
        }
        if (!empty($data['balance'])) {
            $message .= "Balance: Rs. " . number_format($data['balance'], 2) . "\n";
        }
        $message .= "\nThank you for your business!\n- Super Badri";

        error_log("Sending WhatsApp to $phone: " . $message);

        // Send WhatsApp message with improved error handling
        $instanceId = '56550';
        $token = 'l896WfmBhHqa4isMDdwWMf6wpRhrJpGVjWDthEye6959be37';
        $endpoint = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/send-message";

        $ch = curl_init();
        if ($ch === false) {
            throw new Exception("Failed to initialize cURL");
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'chatId' => $phone . '@c.us',
                'message' => $message
            ]),
            CURLOPT_HTTPHEADER => [
                "Accept: application/json",
                "Content-Type: application/json",
                "Authorization: Bearer " . $token
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $errno = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($errno || $error) {
            throw new Exception("Connection error ($errno): $error");
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception("API error: HTTP $httpCode - " . ($response ? $response : 'No response'));
        }

        echo json_encode(['success' => true]);
        exit;

    } catch (Exception $e) {
        error_log("WhatsApp Error: " . $e->getMessage());
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

// Add this endpoint near the top with other POST handlers
if (isset($_GET['fetch_customer_details'])) {
    try {
        $customerId = $_GET['customer_id'];
        $stmt = $pdo->prepare("SELECT business_name, primary_cell_no FROM customers_details WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$customer) {
            throw new Exception('Customer not found');
        }
        
        echo json_encode([
            'success' => true,
            'data' => $customer
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate incoming data
        if (empty($_POST['voucher_no']) || empty($_POST['date'])) {
            throw new Exception("Missing required fields");
        }

        // Parse and validate rows data
        $rows = json_decode($_POST['rows'], true);
        if (!$rows || !is_array($rows)) {
            throw new Exception("Invalid row data received");
        }

        error_log("Starting to process WhatsApp messages...");
        error_log("Number of rows to process: " . count($rows));

        // Group payments by customer
        $customerPayments = [];
        foreach ($rows as $row) {
            if (empty($row['customer_id']) || empty($row['invoice_no'])) {
                continue;
            }

            $customerId = $row['customer_id'];
            if (!isset($customerPayments[$customerId])) {
                // Get customer details first
                $stmt = $pdo->prepare("SELECT business_name, primary_cell_no FROM customers_details WHERE customer_id = ?");
                $stmt->execute([$customerId]);
                $customerData = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$customerData) {
                    error_log("Customer not found for ID: $customerId");
                    continue;
                }

                $customerPayments[$customerId] = [
                    'business_name' => $customerData['business_name'],
                    'phone' => $customerData['primary_cell_no'],
                    'total_receipt' => 0,
                    'total_discount' => 0,
                    'payments' => []
                ];
            }

            // Add payment details
            $payment = [
                'invoice_no' => $row['invoice_no'],
                'receipt' => floatval($row['receipt']),
                'discount' => floatval($row['discount'] ?? 0),
                'balance' => floatval($row['balance'] ?? 0)
            ];

            $customerPayments[$customerId]['payments'][] = $payment;
            $customerPayments[$customerId]['total_receipt'] += $payment['receipt'];
            $customerPayments[$customerId]['total_discount'] += $payment['discount'];
        }

        error_log("Processed customer payments: " . print_r($customerPayments, true));

        // Send messages for each customer
        foreach ($customerPayments as $customerId => $data) {
            try {
                // Skip if no phone number
                if (empty($data['phone'])) {
                    error_log("No phone number found for customer ID: $customerId");
                    continue;
                }

                // Format phone number
                $phone = formatPhoneForWhatsApp($data['phone']);
                if (!$phone) {
                    error_log("Invalid phone number for customer ID: $customerId");
                    continue;
                }

                // Prepare WhatsApp message
                $message = validateAndFormatMessage($data);
                if (!$message) {
                    error_log("Failed to format message for customer ID: $customerId");
                    continue;
                }

                sendWhatsAppMessage($phone, $message);
                error_log("Successfully sent WhatsApp message to customer ID: $customerId");

            } catch (Exception $e) {
                error_log("Failed to process customer $customerId: " . $e->getMessage());
                continue;
            }
        }

        echo json_encode(['success' => true]);
        exit;

    } catch (Exception $e) {
        error_log("Error in main process: " . $e->getMessage());
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

// Add these helper functions at the end of the PHP section
function formatPhoneNumber($phone) {
    // Remove all non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Remove international prefixes
    $phone = preg_replace('/^00/', '', $phone);
    $phone = preg_replace('/^\+/', '', $phone);
    
    // Format for Pakistan
    if (strlen($phone) >= 10) {
        if (substr($phone, 0, 2) === '92') {
            return $phone;
        } elseif (substr($phone, 0, 1) === '0') {
            return '92' . substr($phone, 1);
        } elseif (strlen($phone) === 10) {
            return '92' . $phone;
        }
    }
    
    return false;
}

function formatWhatsAppMessage($data, $voucherNo, $date) {
    $message = "Dear " . $data['business_name'] . ",\n\n";
    $message .= "Your payment has been received.\n\n";
    $message .= "Receipt Details:\n";
    $message .= "Voucher No: " . $voucherNo . "\n";
    $message .= "Date: " . $date . "\n\n";
    $message .= "Payment Summary:\n";
    $message .= "-------------------------\n";
    
    foreach ($data['payments'] as $payment) {
        $message .= sprintf(
            "Invoice #%s\nAmount: Rs. %s\n%s%s\n",
            $payment['invoice_no'],
            number_format($payment['receipt'], 2),
            $payment['discount'] > 0 ? sprintf("Discount: Rs. %s\n", number_format($payment['discount'], 2)) : '',
            sprintf("Balance: Rs. %s\n", number_format($payment['balance'], 2))
        );
        $message .= "-------------------------\n";
    }
    
    $message .= sprintf("\nTotal Amount: Rs. %s\n", number_format($data['total_receipt'], 2));
    if ($data['total_discount'] > 0) {
        $message .= sprintf("Total Discount: Rs. %s\n", number_format($data['total_discount'], 2));
    }
    $message .= "\nThank you for your business!\n- Super Badri";
    
    return $message;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt Voucher</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://kit.fontawesome.com/343741ebda.js" crossorigin="anonymous"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="h-[100vh]">
    <header class="bg-[#143D60] px-[50px] py-[20px] text-white flex justify-between items-center">
        <p>Voucher No: <span class="underline"><?php echo str_pad($next_voucher_id, 3, '0', STR_PAD_LEFT); ?></span></p>
        <h1 class="font-bold text-center text-[30px]">Receipt Voucher</h1>
        <button type="button" class="bg-[#007074] py-[8px] px-[15px] rounded-[5px] text-white"><a href="../../../dashboard/dashboard.php"><i class="fa-solid fa-arrow-left mr-[5px]"></i>Back to Dashboard</a></button>
    </header>

    <form method="POST" id="receiptForm">
        <main class="flex flex-col justify-center items-center gap-[50px] my-[30px] py-[30px] bg-[#F0FCFF] border-y-[2px] border-gray-300 ">

            <div class="w-[700px] flex justify-between items-center">

                <div class="w-[300px]">
                    <label for="Voucher Date">Voucher Date:</label>
                    <input type="date" name="voucher_date" value="<?php echo $current_date; ?>" class="bg-gray-200 rounded-[5px] text-black px-[10px] py-[5px] w-[300px] border-b-[2px] border-black">
                </div>

                <div class="w-[300px]">
                    <label for="Sales Officer">Sales Officer</label><br>
                    <div class="mt-[5px]">
                        <select name="sales_officer" id="Sales Officer" class="bg-gray-200 rounded-[5px] text-black px-[10px] py-[5px] w-[300px] border-b-[2px] border-black">
                            <option value="" disabled selected>Select an Option</option>
                            <?php while($row = $result->fetch(PDO::FETCH_ASSOC)) { ?>
                                <option value="<?php echo $row['id']; ?>"><?php echo $row['first_name']; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="w-[300px]">
                <div class="w-[300px]">
                    <label for="Remarks">Remarks:</label>
                    <textarea name="remarks" id="Remarks" placeholder="Remarks" class="bg-gray-200 rounded-[5px] text-black px-[10px] py-[5px] w-[300px] border-b-[2px] border-black"></textarea>
                </div>
            </div>
        </main>

        <main class="flex flex-col justify-center items-center gap-[50px] my-[30px] py-[30px] bg-[#F0FCFF] border-y-[2px] border-gray-300 ">
            
            <!-- Add Zone filter before the table -->
            <div class="w-[300px]">
                <label for="Zone">Zone Filter:</label><br>
                <select name="zone" id="Zone" class="bg-gray-200 rounded-[5px] text-black px-[10px] py-[5px] w-[300px] border-b-[2px] border-black">
                    <option value="">All Zones</option>
                    <?php foreach($zones as $zone) { ?>
                        <option value="<?php echo $zone['zone']; ?>"><?php echo $zone['zone']; ?></option>
                    <?php } ?>
                </select>
            </div>

            <table class="mt-[30px] w-[80%] border-collapse border border-black">
                <thead>
                    <tr>
                        <th>Sales Inv. No.</th>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Payment Method</th>
                        <th>Bank</th>
                        <th>Check/Slip No.</th>
                        <th>Inv Bal.</th>
                        <th>Receipt</th>
                        <th>Diff / Discount</th>
                        <th>Bal Amt</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <tr class="tablerow">
                        <td>
                            <select name="rows[0][invoice_no]" id="SaleInvNo_1" class="w-[120px]">
                                <option value="" disabled selected>Sale Inv. No</option>
                            </select>
                        </td>
                        <td>
                            <select name="rows[0][code]" id="Code_1" class="customerCode">
                                <option value="" disabled selected>Code</option>
                                <?php foreach($customers as $customer) { ?>
                                    <option value="<?php echo $customer['code']; ?>" 
                                            data-customer-id="<?php echo $customer['customer_id']; ?>">
                                        <?php echo $customer['code']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </td>
                        <td class="w-[250px]">
                            <select name="rows[0][customer_id]" id="Name_1" class="customerName w-[250px]">
                                <option value="" disabled selected>Name</option>
                                <?php foreach($customers as $customer) { ?>
                                    <option value="<?php echo $customer['customer_id']; ?>"
                                            data-code="<?php echo $customer['code']; ?>"
                                            data-zone="<?php echo $customer['zone']; ?>">
                                        <?php echo $customer['business_name'] . ' | ' . $customer['address']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </td>
                        <td>
                            <select name="rows[0][payment_method]" id="PaymentMethod_1" class="w-[150px]">
                                <option value="" disabled selected>Select Method</option>
                                <?php foreach($payment_methods as $method) { ?>
                                    <option value="<?php echo $method['id']; ?>"><?php echo $method['account_name']; ?></option>
                                <?php } ?>
                            </select>
                        </td>
                        <td class="w-[150px]">
                            <select name="rows[0][bank]" id="Bank" class="w-[150px]">
                                <option value="" disabled selected>Bank</option>
                                <?php foreach($banks as $bank) { ?>
                                    <option value="<?php echo $bank['id']; ?>">
                                        <?php echo $bank['bank_name'] . ' - ' . $bank['branch_name']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </td>
                        <td>
                            <input type="text" name="rows[0][slip_no]" class="w-[120px] bg-white border border-gray-300 px-2 py-1 rounded" placeholder="Enter slip no">
                        </td>
                        <td>0.00</td>
                        <td>
                            <input type="number" name="rows[0][receipt]" step="0.01" class="w-[100px] bg-white border border-gray-300 px-2 py-1 rounded" value="0.00">
                        </td>
                        <td>
                            <input type="number" name="rows[0][discount]" step="0.01" class="w-[100px] bg-white border border-gray-300 px-2 py-1 rounded" value="0.00">
                        </td>
                        <td class="balAmt">0.00</td>
                        <td class="flex justify-center items-center gap-[10px]">
                            <button type="button" onclick="sendWhatsApp(this)" class="bg-green-600 text-white px-[5px]" title="Send WhatsApp">
                                <i class="fa-brands fa-whatsapp"></i>
                            </button>
                            <button type="button" class="bg-red-600 text-white px-[5px]"><i class="fa-solid fa-print"></i></button>
                            <button type="button" onclick="deleteTableRow(this)" class="bg-red-600 text-white px-[5px]"><i class="fa-solid fa-trash"></i></button>
                            <button type="button" onclick="cloneThisRow(this); return false;" class="bg-green-600 text-white px-[5px]">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </td>
                    </tr>

                    <tr class="total-row">
                        <td colspan="5"></td>
                        <td class="font-bold">Total</td>
                        <td id="total-invbal">0.00</td>
                        <td id="total-receipt">0.00</td>
                        <td id="total-discount">0.00</td>
                        <td id="total-balance">0.00</td>
                        <td></td>
                    </tr>

                    
                </tbody>
            </table>

            <div class="flex justify-center items-center gap-[30px]">
                <button type="submit" class="bg-green-600 py-[8px] px-[15px] rounded-[5px] text-white">Save Voucher</button>
                <button type="button" class="bg-red-600 py-[8px] px-[15px] rounded-[5px] text-white"><a href="">Print</a></button>
                <button type="button" class="bg-red-700 py-[8px] px-[15px] rounded-[5px] text-white relative"><a href="">Download as PDF</a></button> 
                <button type="button" class="bg-yellow-600 py-[8px] px-[15px] rounded-[5px] text-white relative"><a href="">Send SMS</a></button> 
            </div>
        
        </main>
    </form>

    <script>
    // Enable debugging mode
    const DEBUG = true;

    function debugLog(message, data = null) {
        if (DEBUG) {
            if (data) {
                console.log(`%c[Name Dropdown Debug] ${message}`, 'color: blue; font-weight: bold;', data);
            } else {
                console.log(`%c[Name Dropdown Debug] ${message}`, 'color: blue; font-weight: bold;');
            }
        }
    }

    // Initialize Select2 for customer names with simplified configuration
    $(document).ready(function() {
        debugLog('Initializing customer dropdown');
        
        try {
            // Initialize Select2 
            $('.customerName').select2({
                width: '250px',
                placeholder: 'Select Customer',
                allowClear: true
            });
            
            debugLog('Select2 initialization completed');
        } catch (error) {
            console.error('Error initializing Select2:', error);
            
            // Fallback to native select
            $('.customerName').css({
                'width': '250px',
                'padding': '5px',
                'border': '1px solid #ccc',
                'border-radius': '4px',
                'background-color': '#fff'
            });
        }
    });

    // Improved Zone filtering
    document.getElementById('Zone').addEventListener('change', function() {
        const selectedZone = this.value;
        const customerDropdowns = document.querySelectorAll('.customerName');
        
        debugLog('Zone filter changed to:', selectedZone);
        
        customerDropdowns.forEach((dropdown) => {
            // Get current selection
            const currentValue = $(dropdown).val();
            
            try {
                // Reinitialize select2 with filtered data
                $(dropdown).select2('destroy');
                
                // Clear all options except the placeholder
                const placeholderOption = dropdown.querySelector('option[disabled][selected]');
                dropdown.innerHTML = '';
                dropdown.appendChild(placeholderOption);
                
                // Add only options matching the selected zone
                <?php echo json_encode($customers); ?>.forEach(customer => {
                    if (!selectedZone || customer.zone === selectedZone) {
                        const option = document.createElement('option');
                        option.value = customer.customer_id;
                        option.textContent = customer.business_name + ' | ' + customer.address;
                        option.setAttribute('data-code', customer.code);
                        option.setAttribute('data-zone', customer.zone);
                        dropdown.appendChild(option);
                    }
                });
                
                // Reinitialize Select2
                $(dropdown).select2({
                    width: '250px',
                    placeholder: 'Select Customer',
                    allowClear: true
                });
                
                // Restore selected value if it's still valid
                if (currentValue) {
                    const validOption = Array.from(dropdown.options)
                        .find(opt => opt.value === currentValue);
                    
                    if (validOption) {
                        $(dropdown).val(currentValue).trigger('change');
                    }
                }
            } catch (e) {
                console.error('Error in zone filtering:', e);
            }
        });
        
        // Also update code dropdowns to match
        updateCodeDropdowns();
    });
    
    // Helper function to update code dropdowns based on filtered customers
    function updateCodeDropdowns() {
        const customerNameDropdowns = document.querySelectorAll('.customerName');
        const codeDropdowns = document.querySelectorAll('.customerCode');
        
        codeDropdowns.forEach((codeDropdown, index) => {
            const nameDropdown = customerNameDropdowns[index];
            if (!nameDropdown) return;
            
            // Get current selection
            const currentValue = $(codeDropdown).val();
            
            // Clear all options except placeholder
            const placeholderOption = codeDropdown.querySelector('option[disabled][selected]');
            codeDropdown.innerHTML = '';
            codeDropdown.appendChild(placeholderOption);
            
            // Add options matching available customers in the name dropdown
            Array.from(nameDropdown.options).forEach(nameOption => {
                if (nameOption.disabled) return; // Skip placeholder
                
                const code = nameOption.getAttribute('data-code');
                if (code) {
                    const option = document.createElement('option');
                    option.value = code;
                    option.textContent = code;
                    option.setAttribute('data-customer-id', nameOption.value);
                    codeDropdown.appendChild(option);
                }
            });
            
            // Restore selected value if it's still valid
            if (currentValue) {
                const validOption = Array.from(codeDropdown.options)
                    .find(opt => opt.value === currentValue);
                
                if (validOption) {
                    $(codeDropdown).val(currentValue);
                }
            }
        });
    }

    // Update cloneThisRow to handle the modified dropdown
    function cloneThisRow(button) {
        try {
            // ...existing code for cloning...
            
            // Rest of the function follows original implementation
        } catch (error) {
            console.error('Error cloning row:', error);
            alert('Failed to add a new row. Error: ' + error.message);
            return false;
        }
    }

    // Rest of your functions remain the same
    // ...existing code...
    </script>

</body>
</html>


