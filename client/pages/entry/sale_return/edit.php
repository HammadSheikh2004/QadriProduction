<?php
require_once('../../../../server/config/config.php');
if (isset($_GET['fetch_customer'])) {
    header('Content-Type: application/json');
    try {
        $customerId = $_GET['customer_id'] ?? null;
        $businessName = $_GET['business_name'] ?? null;

        if ($customerId) {
            $query = "SELECT * FROM customers_details WHERE customer_id = ?";
            $params = [$customerId];
        } else if ($businessName) {
            $query = "SELECT * FROM customers_details WHERE business_name = ?";
            $params = [$businessName];
        } else {
            echo json_encode(['error' => 'No identifier provided']);
            exit;
        }

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Simply return the data or an empty object
        echo json_encode($customer ?: new stdClass());
        exit;

    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        echo json_encode(new stdClass());
    }
    exit;
}

// Get return ID from URL
$return_id = $_GET['id'] ?? null;
if (!$return_id) {
    header('Location: list.php');
    exit;
}

// Fetch return data
$stmt = $pdo->prepare("SELECT * FROM salereturn_invoice WHERE id = ?");
$stmt->execute([$return_id]);
$return = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$return) {
    header('Location: list.php');
    exit;
}

// Fetch return items
$stmt = $pdo->prepare("SELECT * FROM salereturn_invoice_items WHERE invoice_id = ?");
$stmt->execute([$return_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch required data with modified customer query
$customers = $pdo->query("SELECT * FROM customers_details")->fetchAll(PDO::FETCH_ASSOC); // Changed to fetch all customers

// Fetch other required data
$transport = $pdo->query("SELECT * FROM transport")->fetchAll(PDO::FETCH_ASSOC);
$warehouse = $pdo->query("SELECT * FROM warehouse")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("SELECT * FROM products")->fetchAll(PDO::FETCH_ASSOC);
$sale_man = $pdo->query("SELECT * FROM employees WHERE position LIKE '%Sales Officer%'")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Update main invoice data
        $sql = "UPDATE salereturn_invoice SET 
                customer_id = ?, business_name = ?, transport_id = ?, 
                warehouse_id = ?, sale_man_id = ?, address = ?, 
                cell_no = ?, date = ?, remarks = ?, total_bill = ?, 
                discount_percentage = ?, discount_amount = ?, 
                cash_paid = ?, net_amount = ? 
                WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['customer_id'],
            $_POST['business_name'],
            $_POST['transport_id'],
            $_POST['warehouse_id'],
            $_POST['sale_man_id'],
            $_POST['address'],
            $_POST['cell_no'],
            $_POST['date'],
            $_POST['remarks'],
            $_POST['total_bill'],
            $_POST['discount_percentage'],
            $_POST['discount_amount'],
            $_POST['cash_paid'],
            $_POST['net_amount'],
            $return_id
        ]);

        // Delete existing items
        $stmt = $pdo->prepare("DELETE FROM salereturn_invoice_items WHERE invoice_id = ?");
        $stmt->execute([$return_id]);

        // Insert updated items
        if (!empty($_POST['rows'])) {
            $stmt = $pdo->prepare("INSERT INTO salereturn_invoice_items (invoice_id, product_id, description, product_name, unit, packing, ctn, doz, pcs, tp, amount, whole_sale_price, disc_percentage, discount_rs, net_value) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            foreach ($_POST['rows'] as $row) {
                if (empty($row['product_id']))
                    continue;

                $stmt->execute([
                    $return_id,
                    $row['product_id'],
                    $row['description'] ?? null,
                    $row['product_name'] ?? null,
                    $row['unit'] ?? null,
                    $row['packing'] ?? null,
                    $row['ctn'] ?? null,
                    $row['doz'] ?? null,
                    $row['pcs'] ?? null,
                    $row['tp'] ?? null,
                    $row['amount'] ?? null,
                    $row['whole_sale_price'] ?? null,
                    $row['disc_percentage'] ?? null,
                    $row['discount_rs'] ?? null,
                    $row['net_value'] ?? null
                ]);
            }
        }

        $pdo->commit();
        header('Location: list.php?success=1');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Sale Return</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="bg-gray-100 p-6">
    <!-- Form header -->
    <div class="max-w-4xl mx-auto mb-6 flex justify-between items-center">
        <h1 class="text-2xl font-bold">Edit Sale Return #<?php echo $return['bill_no']; ?></h1>
        <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
            Back to List
        </a>
    </div>

    <form action="edit.php?id=<?php echo $return_id; ?>" method="POST">
        <div class="max-w-4xl mx-auto bg-white rounded-lg shadow-md p-6">
            <section class="mb-8" id="seller">
                <h2 class="text-2xl text-center font-bold text-gray-700 mb-4">Edit Sale Return Invoice</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Bill No -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Bill No</label>
                        <input type="number" name="bill_no" value="<?php echo $return['bill_no']; ?>"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" readonly>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-600">Date</label>
                        <input type="date" name="date" value="<?php echo $return['date']; ?>"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>

                    <!-- Customer ID -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Customer ID</label>
                        <input type="text" id="customer" name="customer_id"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            onchange="fetchCustomerDetails(this.value, 'id')" 
                            value="<?php echo htmlspecialchars($return['customer_id']); ?>"
                            required>
                    </div>
                    <!-- Business Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Customer Name</label>
                        <input type="text" id="business_name" name="business_name"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            onchange="fetchCustomerDetails(this.value, 'name')"
                            value="<?php echo htmlspecialchars($return['business_name']); ?>"
                            required>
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
                                <option value="<?php echo $sale['id']; ?>"><?php echo $sale['first_name']; ?></option>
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
                            oninput="calculateDiscount()" step="0.01">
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
                            <?php foreach ($items as $index => $item): ?>
                            <tr>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="serial-no-<?php echo $index + 1; ?>"
                                        class="border border-black rounded-md px-2 w-[5em]"
                                        value="<?php echo $index + 1; ?>" readonly>
                                </td>
                                <td class="px-4 py-2 border-b">
                                    <input type="text" id="barcode-<?php echo $index + 1; ?>" placeholder="Bar-Code"
                                        class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black"
                                        value="<?php echo htmlspecialchars($item['barcode'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b">
                                    <input type="text" id="qrcode-<?php echo $index + 1; ?>" placeholder="QR-Code"
                                        class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black"
                                        value="<?php echo htmlspecialchars($item['qrcode'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b">
                                    <input type="text" id="description-<?php echo $index + 1; ?>"
                                        placeholder="Description"
                                        class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black"
                                        value="<?php echo htmlspecialchars($item['description'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <select id="product-code-<?php echo $index + 1; ?>"
                                        class="mt-1 w-[15em] rounded-md border border-gray-300 shadow-sm p-2 h-[2.8em]"
                                        onchange="fetchProductDetails(this.value, <?php echo $index + 1; ?>)">
                                        <option value="">Code</option>
                                        <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"
                                            <?php echo ($product['id'] == ($item['product_id'] ?? '')) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($product['id']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-4 py-2 border-b">
                                    <select id="product-name-<?php echo $index + 1; ?>"
                                        class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black"
                                        onchange="fetchProductDetails(this.value, <?php echo $index + 1; ?>)">
                                        <option value="">Item Name</option>
                                        <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"
                                            <?php echo ($product['id'] == ($item['product_id'] ?? '')) ? 'selected' : ''; ?>>
                                            <?php echo $product['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="text" id="unit-<?php echo $index + 1; ?>" placeholder="Unit"
                                        class="border border-black rounded-md px-2 w-[5em]"
                                        value="<?php echo htmlspecialchars($item['unit'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="packing-<?php echo $index + 1; ?>" placeholder="Packing"
                                        class="border border-black rounded-md px-2 w-[7em]"
                                        value="<?php echo htmlspecialchars($item['packing'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="ctn-<?php echo $index + 1; ?>" placeholder="Ctn"
                                        class="border border-black rounded-md px-2 w-[5em]"
                                        value="<?php echo htmlspecialchars($item['ctn'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="doz-<?php echo $index + 1; ?>" placeholder="Doz"
                                        class="border border-black rounded-md px-2 w-[5em]"
                                        value="<?php echo htmlspecialchars($item['doz'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="pcs-<?php echo $index + 1; ?>" placeholder="Pcs"
                                        class="border border-black rounded-md px-2 w-[5em]"
                                        value="<?php echo htmlspecialchars($item['pcs'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="fu-<?php echo $index + 1; ?>" placeholder="Fu"
                                        class="border border-black rounded-md px-2 w-[5em]"
                                        value="<?php echo htmlspecialchars($item['fu'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="tp-<?php echo $index + 1; ?>" placeholder="T.P"
                                        class="border border-black rounded-md px-2 w-[5em]"
                                        value="<?php echo htmlspecialchars($item['tp'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="amount-<?php echo $index + 1; ?>" placeholder="Amount"
                                        class="border border-black rounded-md px-2 w-[7em]" readonly
                                        value="<?php echo htmlspecialchars($item['amount'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="whole-sale-price-<?php echo $index + 1; ?>"
                                        placeholder="W/S Price" class="border border-black rounded-md px-2 w-[8em]"
                                        value="<?php echo htmlspecialchars($item['whole_sale_price'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="disc-percentage-<?php echo $index + 1; ?>"
                                        placeholder="Disc%" class="border border-black rounded-md px-2 w-[5em]"
                                        value="<?php echo htmlspecialchars($item['disc_percentage'] ?? ''); ?>">
                                </td>

                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="discount-rs-<?php echo $index + 1; ?>"
                                        placeholder="Discount Rs" class="border border-black rounded-md px-2 w-[5em]"
                                        value="<?php echo htmlspecialchars($item['discount_rs'] ?? ''); ?>">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="net-value-<?php echo $index + 1; ?>" placeholder="Net Value"
                                        class="border border-black rounded-md px-2 w-[7em]" readonly
                                        value="<?php echo htmlspecialchars($item['net_value'] ?? ''); ?>">
                                </td>

                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <input type="text" id="scanner-input" style="position: absolute; left: -9999px;" autofocus>

        <!-- Save Button -->
        <div class="mt-6 text-center">
            <!-- QR Scanner -->
            <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded-md">Update Invoice</button>

        </div>





    </form>
    <script>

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
                                        option.style.backgroundColor = 'lightgreen';
                                    } else {
                                        option.style.backgroundColor = '';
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
                    <option value="<?php echo $product['id']; ?>"><?php echo $product['id']; ?></option>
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
            <input type="number" id="tp-${serialNo}" placeholder="T.P" class="border border-black rounded-md px-2 w-[5em]">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="amount-${serialNo}" placeholder="Amount" class="border border-black rounded-md px-2 w-[7em]" readonly>
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="whole-sale-price-${serialNo}" placeholder="W/S Price" class="border border-black rounded-md px-2 w-[8em]">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="disc-percentage-${serialNo}" placeholder="Disc%" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${serialNo})">
        </td>
      
         <td class="px-4 py-2 border-b text-center">
            <input type="number" id="discount-rs-${serialNo}" placeholder="Discount Rs" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${serialNo})">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="net-value-${serialNo}" placeholder="Net Value" class="border border-black rounded-md px-2 w-[7em]" readonly>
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
                // Calculate discount amount in rupees
                const calculatedDiscountRs = (amount * discountPercentage) / 100;
                document.getElementById(`discount-rs-${rowNumber}`).value = calculatedDiscountRs.toFixed(2);
                document.getElementById(`discount-${rowNumber}`).value = calculatedDiscountRs.toFixed(2);
            } else if (discountRs > 0) {
                // Calculate discount percentage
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
            const discountPercentage = parseFloat(document.getElementById('discount-percentage').value) || 0;
            const discountAmount = parseFloat(document.getElementById('discount-amount').value) || 0;

            if (discountPercentage > 0) {
                // Calculate discount amount in rupees
                const calculatedDiscountAmount = (totalBill * discountPercentage) / 100;
                document.getElementById('discount-amount').value = calculatedDiscountAmount.toFixed(2);
            } else if (discountAmount > 0) {
                // Calculate discount percentage
                const calculatedPercentage = (discountAmount / totalBill) * 100;
                document.getElementById('discount-percentage').value = calculatedPercentage.toFixed(2);
            }

            // Calculate Net Amount
            calculateNetAmount();
        }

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

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize data from PHP
            const returnData = <?php echo json_encode($return); ?>;
            const itemsData = <?php echo json_encode($items); ?>;

            // Set customer details immediately
            if (returnData.customer_id) {
                fetchCustomerDetails(returnData.customer_id, 'id');
            }

            // Populate form fields
            Object.keys(returnData).forEach(key => {
                const element = document.getElementById(key.replace(/_/g, '-'));
                if (element) {
                    if (element.tagName === 'SELECT') {
                        // For select elements, trigger change event after setting value
                        element.value = returnData[key];
                        const event = new Event('change');
                        element.dispatchEvent(event);
                    } else {
                        element.value = returnData[key];
                    }
                }
            });

            // Calculate totals
            updateTotalBill();
            calculateNetAmount();
        });

        // Update the fetchCustomerDetails JavaScript function
        function fetchCustomerDetails(value, type) {
            if (!value) return;

            let url = `edit.php?fetch_customer=1&${type === 'id' ? 'customer_id' : 'business_name'}=${encodeURIComponent(value)}`;

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    // Only update fields if we have data
                    if (data && data.customer_id) {
                        document.getElementById('customer').value = data.customer_id;
                        document.getElementById('business_name').value = data.business_name;
                        document.getElementById('address').value = data.address || '';
                        document.getElementById('cell-no').value = data.cell_no || '';
                        document.getElementById('zone').value = data.zone || '';
                        document.getElementById('area').value = data.area || '';

                        // Handle wholesale customer status
                        isWholesaleCustomer = data.whole_sale === 'yes';
                        if (isWholesaleCustomer) {
                            highlightWholesaleProducts();
                        } else {
                            resetWholesaleHighlighting();
                        }
                    }
                })
                .catch(console.error);
        }
    </script>
</body>

</html>