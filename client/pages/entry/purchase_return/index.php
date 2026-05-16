<?php
// Include the database connection file
require_once('../../../../server/config/config.php');

// Fetch the last bill_no from the database
$lastBillNo = $pdo->query("SELECT MAX(bill_no) as last_bill_no FROM purchase_invoice_return")->fetch(PDO::FETCH_ASSOC);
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

        // Extract main form data
        $data = [
            'bill_no' => $newBillNo, // Use the auto-incremented bill_no
            'vendor_id' => $_POST['vendor_id'] ?? null,
            'transport_id' => $_POST['transport_id'] ?? null,
            'sale_man_id' => $_POST['sale_man_id'] ?? null,
            'bilty_no' => $_POST['bilty_no'] ?? null,
            'warehouse_id' => $_POST['warehouse_id'] ?? null,
            'address' => $_POST['address'] ?? null,
            'cell_no' => $_POST['cell_no'] ?? null,
            'date' => $_POST['date'] ?? null,
            
            'purchase_invoice_no' => $_POST['purchase_invoice_no'] ?? null,
            'remarks' => $_POST['remarks'] ?? null,
            'total_bill' => $_POST['total_bill'] ?? null,
            'discount_percentage' => $_POST['discount_percentage'] ?? null,
            'discount_amount' => $_POST['discount_amount'] ?? null,
            'cash_paid' => $_POST['cash_paid'] ?? null,
            'net_amount' => $_POST['net_amount'] ?? null,
            'previous_balance' => $_POST['previous_balance'] ?? null,
            'selected_bill_no' => $_POST['selected_bill_no'] ?? null, // New field
        ];

        // Insert main return invoice data
        $stmt = $pdo->prepare("INSERT INTO purchase_invoice_return (bill_no, vendor_id, transport_id, sale_man_id, bilty_no, warehouse_id, address, cell_no, date,  purchase_invoice_no, remarks, total_bill, discount_percentage, discount_amount, cash_paid, net_amount, previous_balance, selected_bill_no) VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(array_values($data));

        // Get the last inserted invoice ID
        $invoiceId = $pdo->lastInsertId();

        // Insert table row data (return invoice items)
        if (!empty($_POST['rows'])) {
            foreach ($_POST['rows'] as $row) {
                if (empty($row['product_id'])) continue;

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
                    'fu' => $row['fu'] ?? null,
                    'pprice' => $row['pprice'] ?? null,
                    'disc_percentage' => $row['disc-percentage'] ?? null,
                    'discount_rs' => $row['discount-rs'] ?? null,
                    'net_value' => $row['net-value'] ?? null,
                ];

                // Insert row data into the database
                $stmt = $pdo->prepare("INSERT INTO purchase_invoice_return_items (invoice_id, product_id, description, product_name, unit, packing, ctn, doz, pcs, fu, pprice, disc_percentage, discount_rs, net_value) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute(array_values($rowData));
            }
        }

        // Commit the transaction
        $pdo->commit();

         // Success Message with Redirect
         echo "<script>
         document.addEventListener('DOMContentLoaded', function() {
             Swal.fire({
                 icon: 'success',
                 title: 'Success!',
                 text: 'Purchase invoice saved successfully!',
                 showConfirmButton: true
             }).then(() => {
                 window.location.href = 'index.php'; // Redirect after success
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
             text: 'Failed to insert data: " . addslashes($e->getMessage()) . "',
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

// Fetch previous balances for the selected vendor
if (isset($_GET['fetch_previous_balances'])) {
    $vendorId = $_GET['vendor_id'] ?? null;

    if ($vendorId) {
        $stmt = $pdo->prepare("SELECT bill_no, net_amount FROM purchase_invoice WHERE vendor_id = :vendor_id AND net_amount > 0 ORDER BY bill_no DESC");
        $stmt->execute(['vendor_id' => $vendorId]);
        $previousBalances = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode($previousBalances ?: ['error' => 'No previous balances found']);
        exit;
    } else {
        echo json_encode(['error' => 'No vendor ID provided']);
        exit;
    }
}
?>
 <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Return Invoice</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Add Select2 Library -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        /* Custom Select2 styling to match your existing style */
        .select2-container--default .select2-selection--single {
            height: 2.6em;
            padding: 0.3rem;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 2.6em;
        }
        .select2-dropdown {
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
        }
    </style>
</head>
<body class="bg-gray-100 p-6">
    <!-- Back to Dashboard Button -->
    <div class="max-w-4xl mx-auto mb-6">
        <div class="flex gap-4 justify-between">
            <a href="../../dashboard/dashboard.php"
                class="inline-flex items-center px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 transition duration-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd" />
                </svg>
                Back to Dashboard
            </a>
            <a href="list.php"
                class="inline-flex items-center px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600 transition duration-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z" />
                    <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd" />
                </svg>
                View Returns List
            </a>
        </div>
    </div>
    <form action="index.php" method="POST">
        <div class="max-w-4xl mx-auto bg-white rounded-lg shadow-md p-6">
            <section class="mb-8" id="seller">
                <h2 class="text-2xl text-center font-bold text-gray-700 mb-4">Purchase Return Invoice</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                        <label class="block text-sm font-medium text-gray-600">Date</label>
                        <input type="date" name="date" 
                            value="<?php echo date('Y-m-d'); ?>"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>
                    <!-- Bill No -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Bill No</label>
                        <input type="number" name="bill_no" value="<?php echo $newBillNo; ?>" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" readonly>
                    </div>

                    <!-- Vendor ID Dropdown -->
<div>
    <label class="text-sm font-medium text-gray-600">Vendor id</label>
    <div class="flex grid sm:grid-cols-12 gap-x-2 gap-y-2 sm:gap-y-0">
        <input type="number" id="vendor-id-input" name="vendorId" class="block w-full rounded-md border border-gray-300 shadow-sm p-2 col-span-4" placeholder="Enter value" readonly>
        <div class="sm:col-span-7 col-span-6">
            <select id="vendor-dropdown" name="vendor_id" class="w-full rounded-md border border-gray-300 shadow-sm p-2 h-[2.6em]" required>
                <option value="">Select Vendor</option>
                <?php foreach ($vendors as $vendor): ?>
                    <option value="<?php echo $vendor['id']; ?>" 
                            data-cell="<?php echo $vendor['P_CellNo']; ?>"
                            data-address="<?php echo htmlspecialchars($vendor['Address']); ?>">
                        <?php echo $vendor['Firm']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<div>
                        <label class="block text-sm font-medium text-gray-600">Cell No</label>
                        <input type="tel" id="cell-number-input" name="cell_no" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" placeholder="+92 XXX XXXXXXX" maxlength="16" value="<?php echo isset($_SESSION['form_data']['cellNo']) ? $_SESSION['form_data']['cellNo'] : ''; ?>" readonly>
                    </div>


                    <!-- Transport -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Transport</label>
                        <select name="transport_id" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                            <option value="">Select Transport</option>
                            <?php foreach ($transport as $trans): ?>
                                <option value="<?php echo $trans['id']; ?>"><?php echo $trans['transport_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Previous Balance Dropdown -->
<div>
    <label class="block text-sm font-medium text-gray-600">Previous Balance</label>
    <select id="previous-balance" name="previous_balance" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" onchange="updatePreviousBalance(this.value)">
        <option value="">Select Previous Balance</option>
        <?php
        // Fetch previous balances and bill numbers from purchase_invoice
        $previousBalances = $pdo->query("SELECT bill_no, net_amount FROM purchase_invoice ORDER BY bill_no DESC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($previousBalances as $balance) {
            echo "<option value='{$balance['net_amount']}' data-bill-no='{$balance['bill_no']}'>
                    {$balance['net_amount']} | Bill No: {$balance['bill_no']}
                  </option>";
        }
        ?>
    </select>
</div>

<!-- Hidden field to store the selected bill_no -->
<input type="hidden" id="selected-bill-no" name="selected_bill_no">

                    <!-- Bilty No -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Bilty No</label>
                        <input type="text" name="bilty_no" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>

                    <!-- Warehouse -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Warehouse</label>
                        <select name="warehouse_id" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                            <option value="">Select Warehouse</option>
                            <?php foreach ($warehouse as $ware): ?>
                                <option value="<?php echo $ware['id']; ?>"><?php echo $ware['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Address -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Address</label>
                        <input type="text" name="address" id="address" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>

                    <!-- Cell No -->
                   
                     <!-- Sale Man -->
                     <div>
                        <label class="text-sm font-medium text-gray-600">Sale Man</label>
                        <select id="sale_man" name="sale_man_id" class="w-full rounded-md border border-gray-300 shadow-sm p-2 h-[2.6em]" >
                            <option value="">Select Sale Man</option>
                            <?php foreach ($sale_man as $sale): ?>
                                <option value="<?php echo $sale['id']; ?>"><?php echo $sale['first_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Purchase Invoice</label>
                        <input type="number" name="purchase_invoice_no" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" >
                    </div>

                   


                    <!-- Date -->
                   


                    <!-- Remarks -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Remarks</label>
                        <textarea name="remarks" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2 resize-none"></textarea>
                    </div>
                </div>

                <!-- Payment Section -->
                <div class="my-9">
                    <h2 class="text-2xl text-center font-bold text-gray-700 mb-4">Payment Section</h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Total Bill -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Total Bill</label>
                        <input type="number" id="total-bill" name="total_bill" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" readonly step="0.01" required>
                    </div>

                    <!-- Discount Percentage -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Discount %</label>
                        <input type="number" id="discount-percentage" name="discount_percentage" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" oninput="calculatePaymentDiscount()" min="0" max="100" step="0.01">
                    </div>

                    <!-- Discount Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Discount Amount</label>
                        <input type="number" id="discount-amount" name="discount_amount" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" oninput="calculatePaymentDiscount()" step="0.01">
                    </div>

                    <!-- Cash Paid -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Cash Paid</label>
                        <input type="number" id="cash-paid" name="cash_paid" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" oninput="calculateNetAmount()" step="0.01">
                    </div>

                    <div>
                        <label class=" text-sm font-medium text-gray-600">Catage/Fright</label>
                        <div class="flex grid sm:grid-cols-12 gap-x-2">
                            <input type="text"
                                class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2   col-span-4"
                                placeholder="Enter value">
                            <div class="col-span-8">
                                <select id=""
                                    class="mt-1  w-full rounded-md border border-gray-300 shadow-sm p-2   h-[2.8em]">
                                    <option value="">Catage/Fright</option>
                                    <option value="">Catage/Fright1</option>
                                    <option value="">Catage/Fright2</option>
                                    <option value="">Catage/Fright3</option>
                                </select>
                            </div>
                            <div>

                            </div>
                        </div>

                    </div>

                    <div>
                        <label class=" text-sm font-medium text-gray-600">Provision</label>
                        <div class="flex grid sm:grid-cols-12 gap-x-2 sm:gap-y-0 gap-y-3">
                            <input type="text"
                                class=" block w-full rounded-md border border-gray-300 shadow-sm p-2   col-span-4"
                                placeholder="Enter value">
                            <div class="col-span-8">
                                <select id=""
                                    class="w-full rounded-md border border-gray-300 shadow-sm p-2   h-[2.8em]">
                                    <option value="">Provision</option>
                                    <option value="">Provision1</option>
                                    <option value="">Provision2</option>
                                    <option value="">Provision3</option>
                                </select>
                            </div>
                            <div>

                            </div>
                        </div>

                    </div>

                    <!-- Net Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Net Amount</label>
                        <input type="number" id="net-amount" name="net_amount" class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" readonly step="0.01">
                    </div>
                </div>
            </section>
        </div>

 
      
  
               


        <!-- Table -->
        <div class="grid grid-cols-1 gap-4 mt-10">
            <div class="flex justify-center font-semibold">
                <div class="overflow-x-auto w-[1300px]">
                    <table class="min-w-full w-full rounded-md">
                        <thead>
                            <tr class="bg-gray-200 rounded-md">
                                <th class="px-4 py-2 border-b">S/NO</th>
                               
                                <th class="px-4 py-2 border-b">Description</th>
                                <th class="px-4 py-2 border-b">Code</th>
                                <th class="px-4 py-2 border-b">Item Name</th>
                                <th class="px-4 py-2 border-b">Unit</th>
                                <th class="px-4 py-2 border-b">Packing</th>
                                <th class="px-4 py-2 border-b">Ctn</th>
                                <th class="px-4 py-2 border-b">Doz</th>
                                <th class="px-4 py-2 border-b">Pcs</th>
                                <th class="px-4 py-2 border-b">Fu</th>
                                <th class="px-4 py-2 border-b">P.Price</th>
                                <th class="px-4 py-2 border-b">Amount</th>
                                
                                <th class="px-4 py-2 border-b">Disc %</th>
                                <th class="px-4 py-2 border-b">Discount</th>
                                <th class="px-4 py-2 border-b">Discount Rs</th>
                                <th class="px-4 py-2 border-b">Net Value</th>
                               
                            </tr>
                        </thead>
                        <tbody class="text-gray-600" id="invoice-items">
                            <!-- Initial row -->
                            <tr>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="serial-no-1" class="border border-black rounded-md px-2 w-[5em]" value="1" readonly>
                                </td>
                               
                                <td class="px-4 py-2 border-b">
                                    <input type="text" id="description-1" placeholder="Description" class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <select id="product-code-1" class="mt-1 w-[15em] rounded-md border border-gray-300 shadow-sm p-2 h-[2.8em]" onchange="fetchProductDetails(this.value, 1)">
                                        <option value="">Code</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>"><?php echo $product['code']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-4 py-2 border-b">
                                    <select id="product-name-1" class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black" onchange="fetchProductDetails(this.value, 1)">
                                        <option value="">Item Name</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>"><?php echo $product['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="text" id="unit-1" placeholder="Unit" class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="packing-1" placeholder="Packing" class="border border-black rounded-md px-2 w-[7em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="ctn-1" placeholder="Ctn" class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="doz-1" placeholder="Doz" class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="pcs-1" placeholder="Pcs" class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="fu-1" placeholder="Fu" class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="pprice-1" placeholder="P.Price" class="border border-black rounded-md px-2 w-[5em]" step="0.01"> <!-- Updated to support decimals -->
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="amount-1" placeholder="Amount" class="border border-black rounded-md px-2 w-[7em]" readonly step="0.01"> <!-- Updated to support decimals -->
                                </td>
                               
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="disc-percentage-1" placeholder="Disc%" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(1)" step="0.01">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="discount-1" placeholder="Discount" class="border border-black rounded-md px-2 w-[5em]" step="0.01"> <!-- Updated to support decimals -->
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="discount-rs-1" placeholder="Discount Rs" class="border border-black rounded-md px-2 w-[5em]" step="0.01"> <!-- Updated to support decimals -->
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="net-value-1" placeholder="Net Value" class="border border-black rounded-md px-2 w-[7em]" readonly step="0.01"> <!-- Updated to support decimals -->
                                </td>
                                
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>  

        
         
        <!-- Save Button -->
        <div class="mt-6 text-center">
              
               <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded-md">Save Invoice</button>
           
        </div>
    </form>

    <script>
let serialNo = 1;

// Fetch previous balances for the selected vendor
function fetchPreviousBalances(vendorId) {
    if (!vendorId) return;

    fetch(`index.php?fetch_previous_balances=1&vendor_id=${encodeURIComponent(vendorId)}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                // Show error message in Swal popup
                Swal.fire({
                    icon: 'info',
                    title: '',
                    text: data.error,
                });
            } else {
                // Clear the previous balance dropdown
                const previousBalanceDropdown = document.getElementById('previous-balance');
                previousBalanceDropdown.innerHTML = '<option value="">Select Previous Balance</option>';

                // Populate the dropdown with the fetched balances
                if (data.length > 0) {
                    data.forEach(balance => {
                        const option = document.createElement('option');
                        option.value = balance.net_amount;
                        option.textContent = `${balance.net_amount} | Bill No: ${balance.bill_no}`;
                        option.setAttribute('data-bill-no', balance.bill_no);
                        previousBalanceDropdown.appendChild(option);
                    });
                } else {
                    // Show "No previous balances found" in Swal popup as info
                    Swal.fire({
                        icon: 'info',
                        title: 'Info',
                        text: 'No previous balances found for this vendor.',
                    });
                }
            }
        }).catch(error => {
            console.error('Fetch Error:', error);
            // Show fetch error in Swal popup
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to fetch previous balances. Please try again.',
            });
        });
}

// Update the hidden field with the selected bill_no
function updatePreviousBalance(selectedValue) {
    const selectedOption = document.querySelector(`#previous-balance option[value="${selectedValue}"]`);
    const selectedBillNo = selectedOption ? selectedOption.getAttribute('data-bill-no') : '';

    // Update the hidden field with the selected bill_no
    document.getElementById('selected-bill-no').value = selectedBillNo;
}

// Fill vendor details when a vendor is selected
const fillVendorDetails = () => {
    const vendorDropdown = document.getElementById('vendor-dropdown');
    const selectedOption = vendorDropdown.options[vendorDropdown.selectedIndex];

    if (selectedOption.value) {
        document.getElementById('vendor-id-input').value = selectedOption.value;
        document.getElementById('cell-number-input').value = selectedOption.getAttribute('data-cell') || '';
        document.getElementById('address').value = selectedOption.getAttribute('data-address') || '';

        // Fetch previous balances for the selected vendor
        fetchPreviousBalances(selectedOption.value);
    } else {
        document.getElementById('vendor-id-input').value = '';
        document.getElementById('cell-number-input').value = '';
        document.getElementById('address').value = '';
    }
};

document.getElementById('vendor-dropdown').addEventListener('change', fillVendorDetails);

// Add a new row to the invoice items table
function addNewRow() {
    serialNo++;
    const newRow = document.createElement('tr');
    newRow.innerHTML = `
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="serial-no-${serialNo}" class="border border-black rounded-md px-2 w-[5em]" value="${serialNo}" readonly>
        </td>
        <td class="px-4 py-2 border-b">
            <input type="text" id="description-${serialNo}" placeholder="Description" class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <select id="product-code-${serialNo}" class="mt-1 w-[15em] rounded-md border border-gray-300 shadow-sm p-2 h-[2.8em]" onchange="fetchProductDetails(this.value, ${serialNo})">
                <option value="">Code</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?php echo $product['id']; ?>"><?php echo $product['code']; ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="px-4 py-2 border-b">
            <select id="product-name-${serialNo}" class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black" onchange="fetchProductDetails(this.value, ${serialNo})">
                <option value="">Item Name</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?php echo $product['id']; ?>"><?php echo $product['name']; ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="text" id="unit-${serialNo}" placeholder="Unit" class="border border-black rounded-md px-2 w-[5em]">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="packing-${serialNo}" placeholder="Packing" class="border border-black rounded-md px-2 w-[7em]">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="ctn-${serialNo}" placeholder="Ctn" class="border border-black rounded-md px-2 w-[5em]">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="doz-${serialNo}" placeholder="Doz" class="border border-black rounded-md px-2 w-[5em]">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="pcs-${serialNo}" placeholder="Pcs" class="border border-black rounded-md px-2 w-[5em]">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="fu-${serialNo}" placeholder="Fu" class="border border-black rounded-md px-2 w-[5em]">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="pprice-${serialNo}" placeholder="P.Price" class="border border-black rounded-md px-2 w-[5em]" step="0.01"> <!-- Updated to support decimals -->
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="amount-${serialNo}" placeholder="Amount" class="border border-black rounded-md px-2 w-[7em]" readonly step="0.01"> <!-- Updated to support decimals -->
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="disc-percentage-${serialNo}" placeholder="Disc%" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${serialNo})" step="0.01">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="discount-${serialNo}" placeholder="Discount" class="border border-black rounded-md px-2 w-[5em]" step="0.01"> <!-- Updated to support decimals -->
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="discount-rs-${serialNo}" placeholder="Discount Rs" class="border border-black rounded-md px-2 w-[5em]" step="0.01"> <!-- Updated to support decimals -->
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="net-value-${serialNo}" placeholder="Net Value" class="border border-black rounded-md px-2 w-[7em]" readonly step="0.01"> <!-- Updated to support decimals -->
        </td>
    `;
    document.getElementById('invoice-items').appendChild(newRow);
}

// Delete a row from the invoice items table
function deleteRow(rowNumber) {
    const row = document.querySelector(`#invoice-items tr:nth-child(${rowNumber})`);
    if (row) {
        row.remove();
        updateSerialNumbers();
        updateTotalBill();
    }
}

// Update serial numbers after deleting a row
function updateSerialNumbers() {
    const rows = document.querySelectorAll('#invoice-items tr');
    rows.forEach((row, index) => {
        const serialNoInput = row.querySelector('input[type="number"]');
        if (serialNoInput) {
            serialNoInput.value = index + 1;
            serialNoInput.id = `serial-no-${index + 1}`;
        }
    });
}

// Fetch product details when a product is selected
function fetchProductDetails(productId, rowNumber) {
    if (productId) {
        fetch(`index.php?fetch_product=1&product_id=${productId}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                } else {
                    document.getElementById(`description-${rowNumber}`).value = data.description;
                    document.getElementById(`unit-${rowNumber}`).value = data.unit;
                    document.getElementById(`packing-${rowNumber}`).value = data.packing;
                    document.getElementById(`pprice-${rowNumber}`).value = data.pprice; // Updated to pprice

                    // Auto-select the corresponding option in the other dropdown
                    document.getElementById(`product-code-${rowNumber}`).value = data.id;
                    document.getElementById(`product-name-${rowNumber}`).value = data.id;

                    // Calculate amount for the row
                    calculateAmount(rowNumber);

                    // Add a new row only if the current row is not empty
                    if (productId) {
                        addNewRow();
                    }
                }
            });
    }
}

// Calculate the amount for a row
function calculateAmount(rowNumber) {
    const ctn = parseFloat(document.getElementById(`ctn-${rowNumber}`).value) || 0;
    const doz = parseFloat(document.getElementById(`doz-${rowNumber}`).value) || 0;
    const pcs = parseFloat(document.getElementById(`pcs-${rowNumber}`).value) || 0;
    const packing = parseFloat(document.getElementById(`packing-${rowNumber}`).value) || 0;
    const pprice = parseFloat(document.getElementById(`pprice-${rowNumber}`).value) || 0; // Updated to pprice

    // Calculate amount
    const ctnAmount = ctn * packing * pprice; // Updated to pprice
    const dozAmount = doz * (pprice * 12); // Updated to pprice
    const pcsAmount = pcs * pprice; // Updated to pprice
    const totalAmount = ctnAmount + dozAmount + pcsAmount;

    // Update the amount field
    document.getElementById(`amount-${rowNumber}`).value = totalAmount.toFixed(2);

    // Calculate Net Value
    calculateNetValue(rowNumber);
}

// Calculate discount for a row
function calculateDiscount(rowNumber) {
    const amount = parseFloat(document.getElementById(`amount-${rowNumber}`).value) || 0;
    const discountPercentage = parseFloat(document.getElementById(`disc-percentage-${rowNumber}`).value) || 0;
    const discountRs = parseFloat(document.getElementById(`discount-rs-${rowNumber}`).value) || 0;

    if (discountPercentage > 0) {
        // Calculate discount amount in rupees with 2 decimal precision
        const calculatedDiscountRs = (amount * discountPercentage) / 100;
        document.getElementById(`discount-rs-${rowNumber}`).value = calculatedDiscountRs.toFixed(2);
        document.getElementById(`discount-${rowNumber}`).value = calculatedDiscountRs.toFixed(2);
    } else if (discountRs > 0) {
        // Calculate discount percentage with 2 decimal precision
        const calculatedPercentage = (discountRs / amount) * 100;
        document.getElementById(`disc-percentage-${rowNumber}`).value = calculatedPercentage.toFixed(2);
        document.getElementById(`discount-${rowNumber}`).value = discountRs.toFixed(2);
    }

    // Calculate Net Value
    calculateNetValue(rowNumber);
}

// Calculate net value for a row
function calculateNetValue(rowNumber) {
    const amount = parseFloat(document.getElementById(`amount-${rowNumber}`).value) || 0;
    const discountRs = parseFloat(document.getElementById(`discount-rs-${rowNumber}`).value) || 0;

    // Calculate Net Value
    const netValue = amount - discountRs;

    // Update the Net Value field
    document.getElementById(`net-value-${rowNumber}`).value = netValue.toFixed(2);

    // Update the total bill
    updateTotalBill();
}

// Update function to automatically update net amount whenever total bill changes
function updateTotalBill() {
    let totalBill = 0;
    const rows = document.querySelectorAll('#invoice-items tr');
    rows.forEach((row, index) => {
        const netValue = parseFloat(row.querySelector(`#net-value-${index + 1}`).value) || 0;
        totalBill += netValue;
    });

    // Update the total bill field in the payment section
    document.getElementById('total-bill').value = totalBill.toFixed(2);
    
    // Automatically update the Net Amount whenever Total Bill changes
    calculateNetAmount();
}

// Function to calculate Net Amount
function calculateNetAmount() {
    const totalBill = parseFloat(document.getElementById('total-bill').value) || 0;
    const discountAmount = parseFloat(document.getElementById('discount-amount').value) || 0;
    const cashPaid = parseFloat(document.getElementById('cash-paid').value) || 0;

    // Calculate Net Amount
    const netAmount = totalBill - discountAmount - cashPaid;

    // Update the Net Amount field
    document.getElementById('net-amount').value = netAmount.toFixed(2);
}

// Add event listeners for payment fields
document.addEventListener('input', function (e) {
    if (['total-bill', 'discount-amount', 'cash-paid'].includes(e.target.id)) {
        calculateNetAmount();
    }
});

// Add event listeners for Ctn, Doz, Pcs, and P.Price fields
document.addEventListener('input', function (e) {
    if (e.target.id && (e.target.id.startsWith('ctn-') || e.target.id.startsWith('doz-') || e.target.id.startsWith('pcs-') || e.target.id.startsWith('pprice-'))) {
        const rowNumber = e.target.id.split('-')[1];
        calculateAmount(rowNumber);
    }
});

// Add event listeners for discount fields
document.addEventListener('input', function (e) {
    if (e.target.id && (e.target.id.startsWith('disc-percentage-') || e.target.id.startsWith('discount-') || e.target.id.startsWith('discount-rs-'))) {
        const rowNumber = e.target.id.split('-')[2];
        calculateDiscount(rowNumber);
    }
});

// Function to calculate Net Amount for the payment section
function calculateNetAmount() {
    const totalBill = parseFloat(document.getElementById('total-bill').value) || 0;
    const discountAmount = parseFloat(document.getElementById('discount-amount').value) || 0;
    const cashPaid = parseFloat(document.getElementById('cash-paid').value) || 0;

    // Calculate Net Amount
    const netAmount = totalBill - discountAmount - cashPaid;

    // Update the Net Amount field
    document.getElementById('net-amount').value = netAmount.toFixed(2);
}

// Add event listeners for discount fields in the payment section
document.addEventListener('input', function (e) {
    if (e.target.id && (e.target.id === 'discount-percentage' || e.target.id === 'discount-amount')) {
        calculatePaymentDiscount();
    }
});

// Add event listener for Cash Paid
document.addEventListener('input', function (e) {
    if (e.target.id && e.target.id === 'cash-paid') {
        calculateNetAmount();
    }
});

// Function to calculate discount for the payment section
function calculatePaymentDiscount() {
    const totalBill = parseFloat(document.getElementById('total-bill').value) || 0;
    const discountPercentageInput = document.getElementById('discount-percentage');
    const discountAmountInput = document.getElementById('discount-amount');
    
    // Get values, allowing for zero and decimals
    const discountPercentage = discountPercentageInput.value === '' ? 0 : parseFloat(discountPercentageInput.value);
    const discountAmount = discountAmountInput.value === '' ? 0 : parseFloat(discountAmountInput.value);

    // Clear both fields first to avoid recursive calculations
    if (document.activeElement === discountPercentageInput) {
        discountAmountInput.value = '';
    } else if (document.activeElement === discountAmountInput) {
        discountPercentageInput.value = '';
    }

    // Calculate based on which field was modified
    if (document.activeElement === discountPercentageInput) {
        // Calculate discount amount from percentage with 2 decimal precision
        const calculatedDiscountAmount = (totalBill * discountPercentage) / 100;
        discountAmountInput.value = calculatedDiscountAmount.toFixed(2);
    } else if (document.activeElement === discountAmountInput) {
        // Calculate percentage from amount with 2 decimal precision
        if (totalBill > 0) {
            const calculatedPercentage = (discountAmount / totalBill) * 100;
            discountPercentageInput.value = calculatedPercentage.toFixed(2);
        }
    }

    // Calculate Net Amount
    calculateNetAmount();
}

// Prepare form data before submission
function prepareFormData() {
    const form = document.querySelector('form');
    const rows = document.querySelectorAll('#invoice-items tr');

    rows.forEach((row, index) => {
        const productId = row.querySelector(`#product-code-${index + 1}`).value;
        if (productId) {
            const inputs = row.querySelectorAll('input, select');
            inputs.forEach(input => {
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = `rows[${index}][${input.id.replace(`-${index + 1}`, '')}]`;
                hiddenInput.value = input.value;
                form.appendChild(hiddenInput);
            });

            const productCode = row.querySelector(`#product-code-${index + 1}`);
            const productName = row.querySelector(`#product-name-${index + 1}`);

            if (productCode && productName) {
                const hiddenProductId = document.createElement('input');
                hiddenProductId.type = 'hidden';
                hiddenProductId.name = `rows[${index}][product_id]`;
                hiddenProductId.value = productCode.value;
                form.appendChild(hiddenProductId);

                const hiddenProductName = document.createElement('input');
                hiddenProductName.type = 'hidden';
                hiddenProductName.name = `rows[${index}][product_name]`;
                hiddenProductName.value = productName.options[productName.selectedIndex].text;
                form.appendChild(hiddenProductName);
            }
        }
    });
}

// Add form submission event listener
document.querySelector('form').addEventListener('submit', function (e) {
    // Get required values
    const vendorId = document.getElementById('vendor-dropdown').value;
    const totalBill = parseFloat(document.getElementById('total-bill').value) || 0;

    // Validate required fields
    if (!vendorId || totalBill <= 0) {
        e.preventDefault(); // Prevent form submission
        
        // Show error message
        Swal.fire({
            icon: 'error',
            title: 'Required Fields Missing',
            text: 'Please select a vendor and add at least one invoice item.',
            confirmButtonText: 'OK'
        });
        return false;
    }

    // If validation passes, prepare form data
    prepareFormData();
});

// Initialize Select2 for vendor dropdown
$(document).ready(function() {
    $('#vendor-dropdown').select2();
});
    </script>
</body>
</html>