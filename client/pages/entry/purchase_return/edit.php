<?php
require_once('../../../../server/config/config.php');

if (!isset($_GET['id'])) {
    header('Location: list.php');
    exit;
}

$invoice_id = $_GET['id'];

// Fetch existing invoice data
$stmt = $pdo->prepare("
    SELECT pir.*, v.Firm as vendor_name 
    FROM purchase_invoice_return pir 
    LEFT JOIN vendors v ON pir.vendor_id = v.id 
    WHERE pir.id = ?
");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    header('Location: list.php');
    exit;
}

// Fetch invoice items
$stmt = $pdo->prepare("
    SELECT piri.*, p.name as product_name, p.id as product_code 
    FROM purchase_invoice_return_items piri
    LEFT JOIN products p ON piri.product_id = p.id
    WHERE piri.invoice_id = ?
");
$stmt->execute([$invoice_id]);
$invoice_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch other necessary data
$vendors = $pdo->query("SELECT * FROM vendors")->fetchAll(PDO::FETCH_ASSOC);
$transport = $pdo->query("SELECT * FROM transport")->fetchAll(PDO::FETCH_ASSOC);
$warehouse = $pdo->query("SELECT * FROM warehouse")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("SELECT * FROM products")->fetchAll(PDO::FETCH_ASSOC);
$sale_man = $pdo->query("SELECT * FROM employees WHERE position LIKE '%Sales Officer%'")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Update main invoice data
        $data = [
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
            'selected_bill_no' => $_POST['selected_bill_no'] ?? null,
            'id' => $invoice_id
        ];

        $stmt = $pdo->prepare("UPDATE purchase_invoice_return SET 
            vendor_id = ?, transport_id = ?, sale_man_id = ?, bilty_no = ?, 
            warehouse_id = ?, address = ?, cell_no = ?, date = ?,
            purchase_invoice_no = ?, remarks = ?, total_bill = ?, 
            discount_percentage = ?, discount_amount = ?, cash_paid = ?,
            net_amount = ?, previous_balance = ?, selected_bill_no = ?
            WHERE id = ?");
        $stmt->execute(array_values($data));

        // Delete existing items
        $stmt = $pdo->prepare("DELETE FROM purchase_invoice_return_items WHERE invoice_id = ?");
        $stmt->execute([$invoice_id]);

        // Insert updated items
        if (!empty($_POST['rows'])) {
            foreach ($_POST['rows'] as $row) {
                if (empty($row['product_id']))
                    continue;

                $rowData = [
                    'invoice_id' => $invoice_id,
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

                $stmt = $pdo->prepare("INSERT INTO purchase_invoice_return_items 
                    (invoice_id, product_id, description, product_name, unit, packing, 
                    ctn, doz, pcs, fu, pprice, disc_percentage, discount_rs, net_value) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute(array_values($rowData));
            }
        }

        $pdo->commit();

        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: 'Purchase return updated successfully!'
            }).then(() => {
                window.location.href = 'list.php';
            });
        </script>";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Failed to update purchase return: " . addslashes($e->getMessage()) . "'
            });
        </script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Purchase Return Invoice</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 p-6">
    <!-- Back and Form Navigation -->
    <div class="max-w-4xl mx-auto mb-6 flex justify-between">
        <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
            Back to List
        </a>
    </div>
    
    <!-- Change form action to edit.php -->
    <form action="edit.php?id=<?php echo $invoice_id; ?>" method="POST">
        <div class="max-w-4xl mx-auto bg-white rounded-lg shadow-md p-6">
            <section class="mb-8" id="seller">
                <h2 class="text-2xl text-center font-bold text-gray-700 mb-4">Purchase Return Invoice</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Date</label>
                        <input type="date" name="date"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>
                    <!-- Bill No -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Bill No</label>
                        <input type="number" name="bill_no" value="<?php echo $newBillNo; ?>"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" readonly>
                    </div>

                    <!-- Vendor ID Dropdown -->
                    <div>
                        <label class="text-sm font-medium text-gray-600">Vendor id</label>
                        <div class="flex grid sm:grid-cols-12 gap-x-2 gap-y-2 sm:gap-y-0">
                            <input type="number" id="vendor-id-input" name="vendorId"
                                class="block w-full rounded-md border border-gray-300 shadow-sm p-2 col-span-4"
                                placeholder="Enter value" readonly>
                            <div class="sm:col-span-7 col-span-6">
                                <select id="vendor-dropdown" name="vendor_id"
                                    class="w-full rounded-md border border-gray-300 shadow-sm p-2 h-[2.6em]">
                                    <option value="">Select Vendor</option>
                                    <?php foreach ($vendors as $vendor): ?>
                                        <option value="<?php echo $vendor['id']; ?>"
                                            data-cell="<?php echo $vendor['P_CellNo']; ?>" <?php echo (isset($_SESSION['form_data']['vendorId']) && $_SESSION['form_data']['vendorId'] == $vendor['id']) ? 'selected' : ''; ?>>
                                            <?php echo $vendor['Firm']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-600">Cell No</label>
                        <input type="tel" id="cell-number-input" name="cell_no"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            placeholder="+92 XXX XXXXXXX" maxlength="16"
                            value="<?php echo isset($_SESSION['form_data']['cellNo']) ? $_SESSION['form_data']['cellNo'] : ''; ?>"
                            readonly>
                    </div>


                    <!-- Transport -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Transport</label>
                        <select name="transport_id"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                            <option value="">Select Transport</option>
                            <?php foreach ($transport as $trans): ?>
                                <option value="<?php echo $trans['id']; ?>"><?php echo $trans['transport_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Previous Balance Dropdown -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Previous Balance</label>
                        <select id="previous-balance" name="previous_balance"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            onchange="updatePreviousBalance(this.value)">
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
                        <input type="text" name="bilty_no"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>

                    <!-- Warehouse -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Warehouse</label>
                        <select name="warehouse_id"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                            <option value="">Select Warehouse</option>
                            <?php foreach ($warehouse as $ware): ?>
                                <option value="<?php echo $ware['id']; ?>"><?php echo $ware['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Address -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Address</label>
                        <input type="text" name="address"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>

                    <!-- Cell No -->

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
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Purchase Invoice</label>
                        <input type="number" name="purchase_invoice_no"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2">
                    </div>




                    <!-- Date -->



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
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" readonly
                            step="0.01">
                    </div>

                    <!-- Discount Percentage -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Discount %</label>
                        <input type="number" id="discount-percentage" name="discount_percentage"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            oninput="calculatePaymentDiscount()" step="0.01">
                    </div>

                    <!-- Discount Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Discount Amount</label>
                        <input type="number" id="discount-amount" name="discount_amount"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            oninput="calculatePaymentDiscount()" step="0.01">
                    </div>

                    <!-- Cash Paid -->
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Cash Paid</label>
                        <input type="number" id="cash-paid" name="cash_paid"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2"
                            oninput="calculateNetAmount()" step="0.01">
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
                        <input type="number" id="net-amount" name="net_amount"
                            class="mt-1 block w-full rounded-md border border-gray-300 shadow-sm p-2" readonly
                            step="0.01">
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
                                <th class="px-4 py-2 border-b">Action</th>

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
                                    <input type="text" id="description-1" placeholder="Description"
                                        class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <select id="product-code-1"
                                        class="mt-1 w-[15em] rounded-md border border-gray-300 shadow-sm p-2 h-[2.8em]"
                                        onchange="fetchProductDetails(this.value, 1)">
                                        <option value="">Code</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>"><?php echo $product['id']; ?>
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
                                    <input type="number" id="pprice-1" placeholder="P.Price"
                                        class="border border-black rounded-md px-2 w-[5em]"> <!-- Updated to pprice -->
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="amount-1" placeholder="Amount"
                                        class="border border-black rounded-md px-2 w-[7em]" readonly>
                                </td>

                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="disc-percentage-1" placeholder="Disc%"
                                        class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="discount-1" placeholder="Discount"
                                        class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="discount-rs-1" placeholder="Discount Rs"
                                        class="border border-black rounded-md px-2 w-[5em]">
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <input type="number" id="net-value-1" placeholder="Net Value"
                                        class="border border-black rounded-md px-2 w-[7em]" readonly>
                                </td>
                                <td class="px-4 py-2 border-b text-center">
                                    <button type="button" onclick="deleteRow(1)" 
                                            class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600">
                                        Delete
                                    </button>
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

                const cellNumber = selectedOption.getAttribute('data-cell') || '';
                document.getElementById('cell-number-input').value = cellNumber;

                // Fetch previous balances for the selected vendor
                fetchPreviousBalances(selectedOption.value);
            } else {
                document.getElementById('vendor-id-input').value = '';
                document.getElementById('cell-number-input').value = '';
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
            <input type="number" id="pprice-${serialNo}" placeholder="P.Price" class="border border-black rounded-md px-2 w-[5em]">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="amount-${serialNo}" placeholder="Amount" class="border border-black rounded-md px-2 w-[7em]" readonly>
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="disc-percentage-${serialNo}" placeholder="Disc%" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${serialNo})">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="discount-${serialNo}" placeholder="Discount" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${serialNo})">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="discount-rs-${serialNo}" placeholder="Discount Rs" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${serialNo})">
        </td>
        <td class="px-4 py-2 border-b text-center">
            <input type="number" id="net-value-${serialNo}" placeholder="Net Value" class="border border-black rounded-md px-2 w-[7em]" readonly>
        </td>
        <td class="px-4 py-2 border-b text-center">
            <button type="button" onclick="deleteRow(${serialNo})" 
                    class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600">
                Delete
            </button>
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
            prepareFormData();
        });

        // Populate form fields with existing data
        document.addEventListener('DOMContentLoaded', function() {
            // Populate main invoice fields
            document.querySelector('[name="date"]').value = '<?php echo $invoice['date']; ?>';
            document.querySelector('[name="bill_no"]').value = '<?php echo $invoice['bill_no']; ?>';
            document.querySelector('[name="vendor_id"]').value = '<?php echo $invoice['vendor_id']; ?>';
            document.querySelector('[name="transport_id"]').value = '<?php echo $invoice['transport_id']; ?>';
            document.querySelector('[name="bilty_no"]').value = '<?php echo $invoice['bilty_no']; ?>';
            document.querySelector('[name="warehouse_id"]').value = '<?php echo $invoice['warehouse_id']; ?>';
            document.querySelector('[name="address"]').value = '<?php echo $invoice['address']; ?>';
            document.querySelector('[name="cell_no"]').value = '<?php echo $invoice['cell_no']; ?>';
            document.querySelector('[name="purchase_invoice_no"]').value = '<?php echo $invoice['purchase_invoice_no']; ?>';
            document.querySelector('[name="remarks"]').value = '<?php echo $invoice['remarks']; ?>';
            document.querySelector('[name="sale_man_id"]').value = '<?php echo $invoice['sale_man_id']; ?>';
            document.querySelector('[name="previous_balance"]').value = '<?php echo $invoice['previous_balance']; ?>';
            document.querySelector('[name="selected_bill_no"]').value = '<?php echo $invoice['selected_bill_no']; ?>';
            
            // Payment section
            document.getElementById('total-bill').value = '<?php echo $invoice['total_bill']; ?>';
            document.getElementById('discount-percentage').value = '<?php echo $invoice['discount_percentage']; ?>';
            document.getElementById('discount-amount').value = '<?php echo $invoice['discount_amount']; ?>';
            document.getElementById('cash-paid').value = '<?php echo $invoice['cash_paid']; ?>';
            document.getElementById('net-amount').value = '<?php echo $invoice['net_amount']; ?>';

            // Clear existing rows
            const tbody = document.getElementById('invoice-items');
            tbody.innerHTML = '';

            // Track the maximum row number used
            let maxRowNumber = 0;

            // Populate invoice items
            <?php foreach ($invoice_items as $index => $item): ?>
                const rowNumber = <?php echo $index + 1; ?>;
                maxRowNumber = Math.max(maxRowNumber, rowNumber);
                
                // Create new row
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="serial-no-${rowNumber}" class="border border-black rounded-md px-2 w-[5em]" value="${rowNumber}" readonly>
                    </td>
                    <td class="px-4 py-2 border-b">
                        <input type="text" id="description-${rowNumber}" placeholder="Description" class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <select id="product-code-${rowNumber}" class="mt-1 w-[15em] rounded-md border border-gray-300 shadow-sm p-2 h-[2.8em]" onchange="fetchProductDetails(this.value, ${rowNumber})">
                            <option value="">Code</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['id']; ?>"><?php echo $product['id']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="px-4 py-2 border-b">
                        <select id="product-name-${rowNumber}" class="mt-1 w-[15em] rounded-md p-2 resize-none border border-black" onchange="fetchProductDetails(this.value, ${rowNumber})">
                            <option value="">Item Name</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['id']; ?>"><?php echo $product['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="text" id="unit-${rowNumber}" placeholder="Unit" class="border border-black rounded-md px-2 w-[5em]">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="packing-${rowNumber}" placeholder="Packing" class="border border-black rounded-md px-2 w-[7em]">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="ctn-${rowNumber}" placeholder="Ctn" class="border border-black rounded-md px-2 w-[5em]">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="doz-${rowNumber}" placeholder="Doz" class="border border-black rounded-md px-2 w-[5em]">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="pcs-${rowNumber}" placeholder="Pcs" class="border border-black rounded-md px-2 w-[5em]">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="fu-${rowNumber}" placeholder="Fu" class="border border-black rounded-md px-2 w-[5em]">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="pprice-${rowNumber}" placeholder="P.Price" class="border border-black rounded-md px-2 w-[5em]">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="amount-${rowNumber}" placeholder="Amount" class="border border-black rounded-md px-2 w-[7em]" readonly>
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="disc-percentage-${rowNumber}" placeholder="Disc%" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${rowNumber})">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="discount-${rowNumber}" placeholder="Discount" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${rowNumber})">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="discount-rs-${rowNumber}" placeholder="Discount Rs" class="border border-black rounded-md px-2 w-[5em]" oninput="calculateDiscount(${rowNumber})">
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <input type="number" id="net-value-${rowNumber}" placeholder="Net Value" class="border border-black rounded-md px-2 w-[7em]" readonly>
                    </td>
                    <td class="px-4 py-2 border-b text-center">
                        <button type="button" onclick="deleteRow(${rowNumber})" 
                                class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600">
                            Delete
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
                
                // Set values after adding the row
                document.getElementById(`description-${rowNumber}`).value = '<?php echo addslashes($item['description'] ?? ''); ?>';
                document.getElementById(`unit-${rowNumber}`).value = '<?php echo addslashes($item['unit'] ?? ''); ?>';
                document.getElementById(`packing-${rowNumber}`).value = '<?php echo $item['packing'] ?? 0; ?>';
                document.getElementById(`ctn-${rowNumber}`).value = '<?php echo $item['ctn'] ?? 0; ?>';
                document.getElementById(`doz-${rowNumber}`).value = '<?php echo $item['doz'] ?? 0; ?>';
                document.getElementById(`pcs-${rowNumber}`).value = '<?php echo $item['pcs'] ?? 0; ?>';
                document.getElementById(`fu-${rowNumber}`).value = '<?php echo $item['fu'] ?? 0; ?>';
                document.getElementById(`pprice-${rowNumber}`).value = '<?php echo $item['pprice'] ?? 0; ?>';
                document.getElementById(`disc-percentage-${rowNumber}`).value = '<?php echo $item['disc_percentage'] ?? 0; ?>';
                document.getElementById(`discount-rs-${rowNumber}`).value = '<?php echo $item['discount_rs'] ?? 0; ?>';
                
                // Set dropdown values first
                const productCode = document.getElementById(`product-code-${rowNumber}`);
                const productName = document.getElementById(`product-name-${rowNumber}`);
                
                if (productCode) {
                    productCode.value = '<?php echo $item['product_id']; ?>';
                }
                if (productName) {
                    productName.value = '<?php echo $item['product_id']; ?>';
                    
                    // Also update the text content
                    const selectedOption = productName.querySelector(`option[value="<?php echo $item['product_id']; ?>"]`);
                    if (selectedOption) {
                        selectedOption.selected = true;
                    }
                }
                
                // Calculate values
                calculateAmount(rowNumber);
                calculateDiscount(rowNumber);
            <?php endforeach; ?>

            // Update the global serialNo to the next number
            serialNo = maxRowNumber;

            // Always add one empty row at the end
            addNewRow();

            // Update totals
            updateTotalBill();
            calculateNetAmount();
        });
    </script>
</body>

</html>