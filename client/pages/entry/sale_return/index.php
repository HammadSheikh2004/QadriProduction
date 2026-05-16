<?php
require_once('../../../../server/config/config.php');

// Fetch the last bill_no from the database
$lastBillNo = $pdo->query("SELECT MAX(bill_no) as last_bill_no FROM salereturn_invoice")->fetch(PDO::FETCH_ASSOC);
$newBillNo = ($lastBillNo['last_bill_no'] ?? 0) + 1; // Auto-increment bill_no

$customers = $pdo->query("SELECT * FROM customers_details")->fetchAll(PDO::FETCH_ASSOC);
$transport = $pdo->query("SELECT * FROM transport")->fetchAll(PDO::FETCH_ASSOC);
$warehouse = $pdo->query("SELECT * FROM warehouse")->fetchAll(PDO::FETCH_ASSOC);
$sale_man = $pdo->query("SELECT * FROM employees WHERE position LIKE '%Sales Officer%'")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("SELECT * FROM products")->fetchAll(PDO::FETCH_ASSOC);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {


        // Extract main form data
        $data = [
            'bill_no' => $_POST['bill_no'] ?? null,
            'customer_id' => $_POST['customer_id'] ?? null,
            'business_name' => $_POST['business_name'] ?? null,
            'transport_id' => $_POST['transport_id'] ?? null,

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
            'previous_balance' => $_POST['previous_balance'] ?? null,
            'selected_bill_no' => $_POST['selected_bill_no'] ?? null, // New field
        ];

        // Insert main return invoice data
        $stmt = $pdo->prepare("INSERT INTO salereturn_invoice (bill_no, customer_id, business_name, transport_id,  warehouse_id, sale_man_id, address, cell_no, zone, date, area, remarks, total_bill, discount_percentage, discount_amount, cash_paid, net_amount, previous_balance, selected_bill_no) VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(array_values($data));

        // Get the last inserted invoice ID
        $invoiceId = $pdo->lastInsertId();

        // Insert table row data (return invoice items)
        if (!empty($_POST['rows'])) {
            foreach ($_POST['rows'] as $row) {
                if (empty($row['product_id']))
                    continue;

                $rowData = [
                    'invoice_id' => $invoiceId,
                    'product_id' => $row['product_id'],
                    'product_name' => $row['product_name'] ?? null,
                    'unit' => $row['unit'] ?? null,
                    'description' => $row['description'] ?? null,
                    'packing' => $row['packing'] ?? null,
                    'ctn' => $row['ctn'] ?? null,
                    'doz' => $row['doz'] ?? null,
                    'pcs' => $row['pcs'] ?? null,
                    'fu' => $row['fu'] ?? null,
                    'tp' => $row['tp'] ?? null,
                    'amount' => $row['amount'] ?? null,
                    'whole_sale_price' => $row['whole_sale_price'] ?? null,
                    'disc_percentage' => $row['disc_percentage'] ?? null,

                    'discount_rs' => $row['discount_rs'] ?? null,
                    'net_value' => $row['net_value'] ?? null,
                ];

                $stmt = $pdo->prepare("INSERT INTO salereturn_invoice_items (invoice_id, product_id, product_name, unit, description, packing, ctn, doz, pcs, fu, tp, amount, whole_sale_price, disc_percentage,  discount_rs, net_value) VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute(array_values($rowData)); // Fixed array_values syntax
                echo "Row inserted successfully!<br>"; // Debugging
            }
        }

        // Success Message with Redirect
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: 'Invoice saved successfully!',
                    showConfirmButton: true
                }).then(() => {
                    window.location.href = 'index.php'; // Redirect after success
                });
            });
        </script>";
    } catch (Exception $e) {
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
// Fetch customer details
if (isset($_GET['fetch_customer'])) {
    $customerId = $_GET['customer_id'] ?? null;
    $businessName = $_GET['business_name'] ?? null;

    $query = "SELECT * FROM customers_details WHERE ";
    if ($customerId) {
        $query .= "customer_id = :customer_id";
        $params = ['customer_id' => $customerId];
    } elseif ($businessName) {
        $query .= "business_name = :business_name";
        $params = ['business_name' => $businessName];
    } else {
        echo json_encode(['error' => 'No customer ID or business name provided']);
        exit;
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($customer) {
        // Check if the customer is a wholesale customer
        $isWholesale = $customer['whole_sale'] === 'yes';

        // Fetch products based on wholesale status
        $productQuery = $isWholesale
            ? "SELECT * FROM products WHERE wholesaleprice > 0 " // Only fetch products with a wholesale price
            : "SELECT * FROM products"; // Fetch all products

        $products = $pdo->query($productQuery)->fetchAll(PDO::FETCH_ASSOC);

        // Add products to the response
        $customer['products'] = $products;
    }

    echo json_encode($customer ?: ['error' => 'Customer not found']);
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

// Fetch previous balances for the selected customer where net_amount > 0
if (isset($_GET['fetch_previous_balances'])) {
    $customerId = $_GET['customer_id'] ?? null;

    if ($customerId) {
        $stmt = $pdo->prepare("SELECT bill_no, net_amount FROM sale_invoice WHERE customer_id = :customer_id AND net_amount > 0 ORDER BY bill_no DESC");
        $stmt->execute(['customer_id' => $customerId]);
        $previousBalances = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode($previousBalances ?: ['error' => 'No previous balances found']);
        exit;
    } else {
        echo json_encode(['error' => 'No customer ID provided']);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sale Return Invoice</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Select2 CSS and JS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/instascan/1.0.0/instascan.min.js"></script>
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
                <h2 class="text-2xl text-center font-bold text-gray-700 mb-4">Sale Return Invoice</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Bill No -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Bill No</label>
                        <input type="number" name="bill_no" value="<?php echo $newBillNo; ?>"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" readonly>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-600">Date</label>
                        <input type="date" name="date"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            value="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <!-- Customer -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Customer</label>
                        <select id="customer" name="customer_id"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2 h-[2.8em]"
                            onchange="fetchCustomerDetails(this.value, 'id')" required>
                            <option value="">Select Customer</option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?php echo $customer['customer_id']; ?>">
                                    <?php echo $customer['customer_id']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-- Business Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Customer Name</label>
                        <select id="business_name" name="business_name"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2 h-[2.8em]"
                            onchange="fetchCustomerDetails(this.value, 'name')" required>
                            <option value="">Select customer Name</option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?php echo $customer['business_name']; ?>">
                                    <?php echo $customer['business_name'] . ' | ' . $customer['address']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>



                    <!-- Address -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Address</label>
                        <input type="text" id="address" name="address"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>

                    <!-- Cell No -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Cell No</label>
                        <input type="tel" id="cell-no" name="cell_no"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>

                    <!-- Zone -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Zone</label>
                        <input type="text" id="zone" name="zone"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>

                    <!-- Date -->


                    <!-- Area -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Area</label>
                        <input type="text" id="area" name="area"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>


                    <!-- Previous Balance Dropdown -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Previous Balance</label>
                        <select id="previous-balance" name="previous_balance"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            onchange="updatePreviousBalance(this.value)">
                            <option value="">Select Previous Balance</option>
                            <?php
                            // Fetch previous balances and bill numbers from sale_invoice
                            $stmt = $pdo->prepare("SELECT bill_no, net_amount FROM sale_invoice ORDER BY bill_no DESC");
                            $stmt->execute();
                            $previousBalances = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

                    <!-- Transport -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Transport</label>
                        <select id="transport" name="transport_id"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                            <option value="">Select Transport</option>
                            <?php foreach ($transport as $trans): ?>
                                <option value="<?php echo $trans['id']; ?>"><?php echo $trans['transport_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- DC No -->


                    <!-- Warehouse -->
                    <div>
                        <label class="text-sm font-medium text-gray-600">Warehouse</label>
                        <select id="warehouse" name="warehouse_id"
                            class="w-full rounded-md border border-gray-300 shadow-sm p-2 h-[2.6em]">
                            <option value="">Select Warehouse</option>
                            <?php foreach ($warehouse as $ware): ?>
                                <option value="<?php echo $ware['id']; ?>"><?php echo $ware['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Sale Man -->
                    <div>
                        <label class="text-sm font-medium text-gray-600">Sale Man</label>
                        <select id="sale_man" name="sale_man_id"
                            class="w-full rounded-md border border-gray-300 shadow-sm p-2 h-[2.6em]">
                            <option value="">Select Sale Man</option>
                            <?php foreach ($sale_man as $sale): ?>
                                <option value="<?php echo $sale['id']; ?>">
                                    <?php echo htmlspecialchars($sale['first_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Remarks -->    
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Remarks</label>
                        <textarea name="remarks"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2 resize-none"></textarea>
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
                        <input type="number" id="total-bill" name="total_bill"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" step="0.01">
                    </div>

                    <!-- Discount Percentage -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Discount %</label>
                        <input type="number" id="discount-percentage" name="discount_percentage"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            oninput="calculatePaymentDiscount()" min="0" max="100" step="0.01">
                    </div>

                    <!-- Discount Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Discount Amount</label>
                        <input type="number" id="discount-amount" name="discount_amount"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2 " step="0.01">
                    </div>

                    <!-- Cash Paid -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Cash Paid</label>
                        <input type="number" id="cash-paid" name="cash_paid"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" step="0.01">
                    </div>

                    <div class="w-[300px]">
                        <label for="Catage">Catage</label><br>
                        <input type="text" placeholder="Enter Value"
                            class="border-gray-400 border-[1px] px-[5px] w-[100px] h-[35px] mt-[5px] rounded-[5px]">
                        <select name="Catage"
                            class="border-gray-400 border-[1px] px-[5px] w-[195px] h-[35px] mt-[5px] rounded-[5px]">
                            <option value="Catage" selected disabled>Catage</option>
                            <option value="Catage 1">Catage 1</option>
                            <option value="Catage 2">Catage 2</option>
                            <option value="Catage 3">Catage 3</option>
                        </select>
                    </div>

                    <!-- Net Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Net Amount</label>
                        <input type="number" id="net-amount" name="net_amount"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" step="0.01">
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
                                <th class="px-4 py-2 border-b">Bar Code</th>
                                <th class="px-4 py-2 border-b">QR Code</th>
                                <th class="px-4 py-2 border-b">Description</th>
                                <th class="px-4 py-2 border-b">Code</th>
                                <th class="px-4 py-2 border-b">Item Name</th>
                                <th class="px-4 py-2 border-b">Unit</th>
                                <th class="px-4 py-2 border-b">Packing</th>
                                <th class="px-4 py-2 border-b">Ctn</th>
                                <th class="px-4 py-2 border-b">Doz</th>
                                <th class="px-4 py-2 border-b">Pcs</th>
                                <th class="px-4 py-2 border-b">Fu</th>
                                <th class="px-4 py-2 border-b">T.P</th>
                                <th class="px-4 py-2 border-b">Amount</th>
                                <th class="px-4 py-2 border-b">Whole Sale Price</th>
                                <th class="px-4 py-2 border-b">Disc %</th>

                                <th class="px-4 py-2 border-b">Discount Rs</th>


                                <th class="px-4 py-2 border-b">Net Value</th>

                            </tr>
                        </thead>
                        <tbody class="text-gray-600" id="invoice-items">
                            <!-- Initial row -->
                            <tr>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="serial-no-1"
                                        class="border border-black rounded-md px-2 w-[5em]" value="1" readonly>
                                </td>
                                <td class="px-4 py-2 border-b">
                                    <input type="text" id="barcode-1" placeholder="Bar-Code"
                                        class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black">
                                </td>
                                <td class="px-4 py-2 border-b">
                                    <input type="text" id="qrcode-1" placeholder="QR-Code"
                                        class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black">
                                </td>
                                <td class="px-4 py-2 border-b">
                                    <input type="text" id="description-1" placeholder="Description"
                                        class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <select id="product-code-1"
                                        class="mt-1 w-[15em] rounded-md border border-gray-300 shadow-sm p-2 h-[2.8em]"
                                        onchange="fetchProductDetails(this.value, 1)">
                                        <option value="">Code</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>"><?php echo $product['code']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-4 py-2 border-b">
                                    <select id="product-name-1"
                                        class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black"
                                        onchange="fetchProductDetails(this.value, 1)">
                                        <option value="">Item Name</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>"><?php echo $product['name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="text" id="unit-1" placeholder="Unit"
                                        class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="packing-1" placeholder="Packing"
                                        class="border border-black rounded-md px-2 w-[7em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="ctn-1" placeholder="Ctn"
                                        class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="doz-1" placeholder="Doz"
                                        class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="pcs-1" placeholder="Pcs"
                                        class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="fu-1" placeholder="Fu"
                                        class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="tp-1" placeholder="T.P"
                                        class="border border-black rounded-md px-2 w-[5em]" step="0.01">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="amount-1" placeholder="Amount"
                                        class="border border-black rounded-md px-2 w-[7em]" readonly step="0.01">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="whole-sale-price-1" placeholder="W/S Price"
                                        class="border border-black rounded-md px-2 w-[8em]" step="0.01">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="disc-percentage-1" placeholder="Disc%"
                                        class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(1)" step="0.01">
                                </td>

                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="discount-rs-1" placeholder="Discount Rs"
                                        class="border border-black rounded-md px-2 w-[5em]" step="0.01">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="net-value-1" placeholder="Net Value"
                                        class="border border-black rounded-md px-2 w-[7em]" readonly step="0.01">
                                </td>

                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <input type="text" id="scanner-input" style="position: absolute; left: -9999px;" autofocus>

        <!-- Save Button -->
        <div class="mt-6 text-center">
            <!-- QR Scanner -->
            <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded-md">Save Invoice</button>

        </div>







    </form>

    <script>

        // Initialize Select2 for searchable dropdowns
        $(document).ready(function() {
            // Make Customer dropdown searchable
            $('#customer').select2({
                placeholder: 'Select Customer',
                allowClear: true,
                width: '100%'
            });

            // Make Customer Name dropdown searchable
            $('#business_name').select2({
                placeholder: 'Select Customer Name',
                allowClear: true,
                width: '100%'
            });

            // Make other dropdown fields searchable as well for better usability
            $('#transport').select2({
                placeholder: 'Select Transport',
                allowClear: true,
                width: '100%'
            });

            $('#warehouse').select2({
                placeholder: 'Select Warehouse',
                allowClear: true,
                width: '100%'
            });

            $('#sale_man').select2({
                placeholder: 'Select Sale Man',
                allowClear: true,
                width: '100%'
            });
            
            $('#previous-balance').select2({
                placeholder: 'Select Previous Balance',
                allowClear: true,
                width: '100%'
            });
        });

        function updatePreviousBalance(selectedValue) {
            const selectedOption = document.querySelector(`#previous-balance option[value="${selectedValue}"]`);
            const selectedBillNo = selectedOption ? selectedOption.getAttribute('data-bill-no') : '';

            // Update the hidden field with the selected bill_no
            document.getElementById('selected-bill-no').value = selectedBillNo;
        }

        document.getElementById('scanner-input').addEventListener('input', function (event) {
            const scannedData = event.target.value; // Get the scanned data
            console.log('Scanned Data:', scannedData);

            // Fetch product details based on the scanned data
            fetchProductDetailsFromQR(scannedData);

            // Clear the input field for the next scan
            event.target.value = '';
        });

        function fetchProductDetailsFromQR(qrContent) {
            const productId = qrContent;

            // Fetch product details from the server
            fetch(`index.php?fetch_product=1&product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert(data.error); // Show error if product not found
                    } else {
                        // Insert the product into the invoice row
                        insertProductIntoRow(data);
                    }
                })
                .catch(error => console.error('Fetch Error:', error));
        }
        function insertProductIntoRow(product) {
            // Find the first empty row or add a new row
            const rows = document.querySelectorAll('#invoice-items tr');
            let rowNumber = rows.length; // Default to the last row

            // Check if the last row is empty
            const lastRow = rows[rowNumber - 1];
            const lastRowProductId = lastRow.querySelector(`#product-code-${rowNumber}`).value;
            if (lastRowProductId) {
                // Add a new row if the last row is not empty
                addNewRow();
                rowNumber = rows.length;
            }

            // Populate the row with product details
            document.getElementById(`product-code-${rowNumber}`).value = product.id;
            document.getElementById(`product-name-${rowNumber}`).value = product.name;
            document.getElementById(`barcode-${rowNumber}`).value = product.barcode;
            document.getElementById(`qrcode-${rowNumber}`).value = product.qrcode;
            document.getElementById(`description-${rowNumber}`).value = product.description;
            document.getElementById(`unit-${rowNumber}`).value = product.unit;
            document.getElementById(`packing-${rowNumber}`).value = product.packing;
            document.getElementById(`tp-${rowNumber}`).value = product.tp;
            document.getElementById(`whole-sale-price-${rowNumber}`).value = product.wholesaleprice;

            // Calculate the amount for the row
            calculateAmount(rowNumber);

            // Update the total bill
            updateTotalBill();
        }



        let serialNo = 1;


        let isWholesaleCustomer = false;

        function highlightWholesaleProducts() {
            if (!isWholesaleCustomer) return; // Only highlight if the customer is a wholesale customer

            const rows = document.querySelectorAll('#invoice-items tr');
            rows.forEach((row, index) => {
                const productNameDropdown = row.querySelector(`#product-name-${index + 1}`);
                const productCodeDropdown = row.querySelector(`#product-code-${index + 1}`);

                if (productNameDropdown && productCodeDropdown) {
                    const productNameOptions = productNameDropdown.querySelectorAll('option');
                    const productCodeOptions = productCodeDropdown.querySelectorAll('option');

                    // Highlight product name options
                    productNameOptions.forEach(option => {
                        const productId = option.value;
                        if (productId) {
                            fetch(`index.php?fetch_product=1&product_id=${productId}`)
                                .then(response => response.json())
                                .then(data => {
                                    if (data.wholesaleprice > 0) {
                                        option.style.backgroundColor = 'lightgreen'; // Highlight wholesale products
                                    } else {
                                        option.style.backgroundColor = ''; // Reset background color for non-wholesale products
                                    }
                                });
                        }
                    });

                    // Highlight product code options
                    productCodeOptions.forEach(option => {
                        const productId = option.value;
                        if (productId) {
                            fetch(`index.php?fetch_product=1&product_id=${productId}`)
                                .then(response => response.json())
                                .then(data => {
                                    if (data.wholesaleprice > 0) {
                                        option.style.backgroundColor = 'lightgreen'; // Highlight wholesale products
                                    } else {
                                        option.style.backgroundColor = ''; // Reset background color for non-wholesale products
                                    }
                                });
                        }
                    });
                }
            });
        }
        function fetchCustomerDetails(value, type) {
            if (!value) return;

            let url = type === 'id'
                ? `index.php?fetch_customer=1&customer_id=${encodeURIComponent(value)}`
                : `index.php?fetch_customer=1&business_name=${encodeURIComponent(value)}`;

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert(data.error);
                    } else {
                        // Set fields properly
                        document.getElementById('customer').value = data.customer_id;
                        document.getElementById('business_name').value = data.business_name;
                        document.getElementById('address').value = data.address;
                        document.getElementById('cell-no').value = data.primary_cell_no;
                        document.getElementById('zone').value = data.zone;
                        document.getElementById('area').value = data.area;

                        // Check if the customer is a wholesale customer
                        isWholesaleCustomer = data.whole_sale === 'yes';

                        // Highlight wholesale products only if the customer is a wholesale customer
                        if (isWholesaleCustomer) {
                            highlightWholesaleProducts();
                        } else {
                            // Reset the highlighting if the customer is not a wholesale customer
                            resetWholesaleHighlighting();
                        }

                        // Fetch previous balances for the selected customer
                        fetchPreviousBalances(data.customer_id);
                    }
                }).catch(error => console.error('Fetch Error:', error));
        }

        function resetWholesaleHighlighting() {
            const rows = document.querySelectorAll('#invoice-items tr');
            rows.forEach((row, index) => {
                const productDropdown = row.querySelector(`#product-name-${index + 1}`);
                if (productDropdown) {
                    const productOptions = productDropdown.querySelectorAll('option');
                    productOptions.forEach(option => {
                        option.style.backgroundColor = '';
                    });
                }
            });
        }
        document.addEventListener('DOMContentLoaded', function () {
            if (isWholesaleCustomer) {
                highlightWholesaleProducts();
            }
        });

        function deleteRow(rowNumber) {
            const row = document.querySelector(`#invoice-items tr:nth-child(${rowNumber})`);
            if (row) {
                row.remove();
                updateSerialNumbers();
                updateTotalBill();
            }
        }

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


        function fetchPreviousBalances(customerId) {
            if (!customerId) return;

            fetch(`index.php?fetch_previous_balances=1&customer_id=${encodeURIComponent(customerId)}`)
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
                            // Show "No previous balances found" in Swal popup
                            Swal.fire({
                                icon: 'info', // Use 'info' icon
                                title: 'Info', // Change the title to "Info"
                                text: 'No previous balances found for this customer.',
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
        function fetchProductDetails(productId, rowNumber) {
            if (productId) {
                fetch(`index.php?fetch_product=1&product_id=${productId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            alert(data.error);
                        } else {
                            document.getElementById(`barcode-${rowNumber}`).value = data.barcode;
                            document.getElementById(`qrcode-${rowNumber}`).value = data.qrcode;
                            document.getElementById(`description-${rowNumber}`).value = data.description;
                            document.getElementById(`unit-${rowNumber}`).value = data.unit;
                            document.getElementById(`packing-${rowNumber}`).value = data.packing;

                            // Use wholesaleprice if the customer is a wholesale customer
                            if (isWholesaleCustomer) {
                                document.getElementById(`tp-${rowNumber}`).value = data.wholesaleprice;
                            } else {
                                document.getElementById(`tp-${rowNumber}`).value = data.tp;
                            }

                            document.getElementById(`whole-sale-price-${rowNumber}`).value = data.wholesaleprice;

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


        function calculateAmount(rowNumber) {
            const ctn = parseFloat(document.getElementById(`ctn-${rowNumber}`).value) || 0;
            const doz = parseFloat(document.getElementById(`doz-${rowNumber}`).value) || 0;
            const pcs = parseFloat(document.getElementById(`pcs-${rowNumber}`).value) || 0;
            const packing = parseFloat(document.getElementById(`packing-${rowNumber}`).value) || 0;
            const tp = parseFloat(document.getElementById(`tp-${rowNumber}`).value) || 0;

            // Calculate amount
            const ctnAmount = ctn * packing * tp;
            const dozAmount = doz * (tp * 12);
            const pcsAmount = pcs * tp;
            const totalAmount = ctnAmount + dozAmount + pcsAmount;

            // Update the amount field
            document.getElementById(`amount-${rowNumber}`).value = totalAmount.toFixed(2);

            // Calculate Net Value
            calculateNetValue(rowNumber);
        }



        function addNewRow() {
            serialNo++;


            const newRow = document.createElement('tr');
            newRow.innerHTML = `
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="serial-no-${serialNo}" class="border border-black rounded-md px-2 w-[5em]" value="${serialNo}" readonly>
        </td>
        <td class="px-4 py-2 border-b">
            <input type="text" id="barcode-${serialNo}" placeholder="Bar-Code" class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black">
        </td>
        <td class="px-4 py-2 border-b">
            <input type="text" id="qrcode-${serialNo}" placeholder="QR-Code" class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black">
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
            <input type="number" id="tp-${serialNo}" placeholder="T.P" class="border border-black rounded-md px-2 w-[5em]" step="0.01">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="amount-${serialNo}" placeholder="Amount" class="border border-black rounded-md px-2 w-[7em]" readonly step="0.01">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="whole-sale-price-${serialNo}" placeholder="W/S Price" class="border border-black rounded-md px-2 w-[8em]" step="0.01">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="disc-percentage-${serialNo}" placeholder="Disc%" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${serialNo})" step="0.01">
        </td>
      
       
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="discount-rs-${serialNo}" placeholder="Discount Rs" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${serialNo})" step="0.01">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="net-value-${serialNo}" placeholder="Net Value" class="border border-black rounded-md px-2 w-[7em]" readonly step="0.01">
        </td>
       
    `;
            document.getElementById('invoice-items').appendChild(newRow);
            if (isWholesaleCustomer) {
                highlightWholesaleProducts();
            }


        }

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

        // Add event listeners for Ctn, Doz, Pcs, and T.P fields
        document.addEventListener('input', function (e) {
            if (e.target.id && (e.target.id.startsWith('ctn-') || e.target.id.startsWith('doz-') || e.target.id.startsWith('pcs-') || e.target.id.startsWith('tp-'))) {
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

            // Calculate Net Amount (Total Bill - Discount Amount - Cash Paid)
            const netAmount = totalBill - discountAmount - cashPaid;

            // Update the Net Amount field
            document.getElementById('net-amount').value = netAmount.toFixed(2);
        }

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

        // Add event listeners for all payment fields
        document.addEventListener('input', function (e) {
            if (['total-bill', 'discount-percentage', 'discount-amount', 'cash-paid'].includes(e.target.id)) {
                if (e.target.id === 'discount-percentage') {
                    calculatePaymentDiscount();
                } else {
                    calculateNetAmount();
                }
            }
        });

        function prepareFormData() {
            const form = document.querySelector('form');
            const rows = document.querySelectorAll('#invoice-items tr');

            rows.forEach((row, index) => {
                const productId = row.querySelector(`#product-code-${index + 1}`).value;
                if (productId) { // Only include rows with a product selected
                    const inputs = row.querySelectorAll('input, select');
                    inputs.forEach(input => {
                        const hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = `rows[${index}][${input.id.replace(`-${index + 1}`, '')}]`; // Remove row number from the name
                        hiddenInput.value = input.value;
                        form.appendChild(hiddenInput);
                    });

                    // Add product_id and product_name from dropdowns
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

                    // Add additional fields
                    const wholeSalePrice = row.querySelector(`#whole-sale-price-${index + 1}`).value;
                    const discPercentage = row.querySelector(`#disc-percentage-${index + 1}`).value;
                    const discountRs = row.querySelector(`#discount-rs-${index + 1}`).value;
                    const netValue = row.querySelector(`#net-value-${index + 1}`).value;

                    const hiddenWholeSalePrice = document.createElement('input');
                    hiddenWholeSalePrice.type = 'hidden';
                    hiddenWholeSalePrice.name = `rows[${index}][whole_sale_price]`;
                    hiddenWholeSalePrice.value = wholeSalePrice;
                    form.appendChild(hiddenWholeSalePrice);

                    const hiddenDiscPercentage = document.createElement('input');
                    hiddenDiscPercentage.type = 'hidden';
                    hiddenDiscPercentage.name = `rows[${index}][disc_percentage]`;
                    hiddenDiscPercentage.value = discPercentage;
                    form.appendChild(hiddenDiscPercentage);

                    const hiddenDiscountRs = document.createElement('input');
                    hiddenDiscountRs.type = 'hidden';
                    hiddenDiscountRs.name = `rows[${index}][discount_rs]`;
                    hiddenDiscountRs.value = discountRs;
                    form.appendChild(hiddenDiscountRs);

                    const hiddenNetValue = document.createElement('input');
                    hiddenNetValue.type = 'hidden';
                    hiddenNetValue.name = `rows[${index}][net_value]`;
                    hiddenNetValue.value = netValue;
                    form.appendChild(hiddenNetValue);
                }
            });
        }
        document.querySelector('form').addEventListener('submit', function (e) {
            prepareFormData(); // Append table row data to the form before submission
        });

    </script>
</body>

</html>