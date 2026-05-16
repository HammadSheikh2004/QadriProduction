<?php
require_once('../../../../server/config/config.php');

// Get invoice ID from URL
$invoice_id = $_GET['id'] ?? null;
if (!$invoice_id) {
    header('Location: list.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Update main invoice data
        $sql = "UPDATE sale_invoice SET 
                customer_id = ?, business_name = ?, transport_id = ?, 
                dc_no = ?, warehouse_id = ?, sale_man_id = ?, 
                address = ?, cell_no = ?, zone = ?, date = ?, 
                area = ?, remarks = ?, total_bill = ?, 
                discount_percentage = ?, discount_amount = ?, 
                cash_paid = ?, net_amount = ? 
                WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['customer_id'],
            $_POST['business_name'],
            $_POST['transport_id'],
            $_POST['dc_no'],
            $_POST['warehouse_id'],
            $_POST['sale_man_id'],
            $_POST['address'],
            $_POST['cell_no'],
            $_POST['zone'],
            $_POST['date'],
            $_POST['area'],
            $_POST['remarks'],
            $_POST['total_bill'],
            $_POST['discount_percentage'],
            $_POST['discount_amount'],
            $_POST['cash_paid'],
            $_POST['net_amount'],
            $invoice_id
        ]);

        // Delete existing invoice items
        $stmt = $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
        $stmt->execute([$invoice_id]);

        // Insert updated invoice items
        if (!empty($_POST['rows'])) {
            $stmt = $pdo->prepare("INSERT INTO invoice_items 
                (invoice_id, product_id, product_name, unit, packing, 
                ctn, doz, pcs, fu, tp, amount, whole_sale_price, 
                disc_percentage, discount, discount_rs, net_value) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            foreach ($_POST['rows'] as $row) {
                if (empty($row['product_id'])) continue;
                
                $stmt->execute([
                    $invoice_id,
                    $row['product_id'],
                    $row['product_name'],
                    $row['unit'],
                    $row['packing'],
                    $row['ctn'],
                    $row['doz'],
                    $row['pcs'],
                    $row['fu'],
                    $row['tp'],
                    $row['amount'],
                    $row['whole_sale_price'],
                    $row['disc_percentage'],
                    $row['discount'],
                    $row['discount_rs'],
                    $row['net_value']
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

// Fetch invoice data
$stmt = $pdo->prepare("SELECT * FROM sale_invoice WHERE id = ?");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    header('Location: list.php');
    exit;
}

// Fetch invoice items
$stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ?");
$stmt->execute([$invoice_id]);
$invoice_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch data needed for dropdowns
$customers = $pdo->query("SELECT * FROM customers_details")->fetchAll(PDO::FETCH_ASSOC);
$transport = $pdo->query("SELECT * FROM transport")->fetchAll(PDO::FETCH_ASSOC);
$warehouse = $pdo->query("SELECT * FROM warehouse")->fetchAll(PDO::FETCH_ASSOC);
$sale_man = $pdo->query("SELECT * FROM employees WHERE position = 'Sales Officer'")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("SELECT * FROM products")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Sale Invoice</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <!-- Back to Dashboard and List Buttons -->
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

    <form action="edit.php?id=<?php echo $invoice_id; ?>" method="POST">
        <div class="main-content">
            <!-- Invoice Details Section -->
            <div class="invoice-details">
                <section id="seller">
                    <div class="heading-balance-container">
                        <h2>Edit Sale Invoice #<?php echo $invoice['bill_no']; ?></h2>
                        <div id="customer-balance-display" class="balance-display">
                            Customer Balance: <span id="balance-amount">0.00</span>
                        </div>
                    </div>
                    <div>
                        <!-- Bill No -->
                        <div>
                            <label>Bill No</label>
                            <input type="number" name="bill_no" value="<?php echo $invoice['bill_no']; ?>" readonly>
                        </div>

                        <div>
                            <label>Date</label>
                            <input type="date" name="date" value="<?php echo $invoice['date']; ?>">
                        </div>

                        <!-- Customer -->
                        <div>
                            <label>Customer</label>
                            <select id="customer" name="customer_id" class="searchable-dropdown"
                                onchange="fetchCustomerDetails(this.value, 'id')" required>
                                <option value="">Select Customer</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo $customer['customer_id']; ?>" 
                                        <?php echo ($customer['customer_id'] == $invoice['customer_id']) ? 'selected' : ''; ?>>
                                        <?php echo $customer['customer_id']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Business Name -->
                        <div>
                            <label>Customer Name</label>
                            <select id="business_name" name="business_name" class="searchable-dropdown"
                                onchange="fetchCustomerDetails(this.value, 'name')" required>
                                <option value="">Select customer Name</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo $customer['business_name']; ?>"
                                        <?php echo ($customer['business_name'] == $invoice['business_name']) ? 'selected' : ''; ?>>
                                        <?php echo $customer['business_name'] . ' | ' . $customer['address']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Address -->
                        <div>
                            <label>Address</label>
                            <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($invoice['address']); ?>">
                        </div>

                        <!-- Cell No -->
                        <div>
                            <label>Cell No</label>
                            <input type="tel" id="cell-no" name="cell_no" value="<?php echo htmlspecialchars($invoice['cell_no']); ?>">
                        </div>

                        <!-- Zone -->
                        <div>
                            <label>Zone</label>
                            <input type="text" id="zone" name="zone" value="<?php echo htmlspecialchars($invoice['zone']); ?>">
                        </div>

                        <!-- Area -->
                        <div>
                            <label>Area</label>
                            <input type="text" id="area" name="area" value="<?php echo htmlspecialchars($invoice['area']); ?>">
                        </div>

                        <!-- Transport -->
                        <div>
                            <label>Transport</label>
                            <select id="transport" name="transport_id">
                                <option value="">Select Transport</option>
                                <?php foreach ($transport as $trans): ?>
                                    <option value="<?php echo $trans['id']; ?>"
                                        <?php echo ($trans['id'] == $invoice['transport_id']) ? 'selected' : ''; ?>>
                                        <?php echo $trans['transport_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- DC No -->
                        <div>
                            <label>DC NO</label>
                            <input type="text" id="dc-no" name="dc_no" value="<?php echo htmlspecialchars($invoice['dc_no']); ?>">
                        </div>

                        <!-- Warehouse -->
                        <div>
                            <label>Warehouse</label>
                            <select id="warehouse" name="warehouse_id">
                                <option value="">Select Warehouse</option>
                                <?php foreach ($warehouse as $ware): ?>
                                    <option value="<?php echo $ware['id']; ?>"
                                        <?php echo ($ware['id'] == $invoice['warehouse_id']) ? 'selected' : ''; ?>>
                                        <?php echo $ware['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Sale Man -->
                        <div>
                            <label>Sale Man</label>
                            <select id="sale_man" name="sale_man_id">
                                <option value="">Select Sale Man</option>
                                <?php foreach ($sale_man as $sale): ?>
                                    <option value="<?php echo $sale['id']; ?>"
                                        <?php echo ($sale['id'] == $invoice['sale_man_id']) ? 'selected' : ''; ?>>
                                        <?php echo $sale['first_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Remarks -->
                        <div>
                            <label>Remarks</label>
                            <textarea name="remarks"><?php echo htmlspecialchars($invoice['remarks']); ?></textarea>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Payment Section -->
            <div class="payment-section">
                <h2>Payment Section</h2>
                <div>
                    <!-- Total Bill -->
                    <div>
                        <label>Total Bill</label>
                        <input type="number" id="total-bill" name="total_bill" value="<?php echo htmlspecialchars($invoice['total_bill']); ?>" step="0.01">
                    </div>

                    <!-- Discount Percentage -->
                    <div>
                        <label>Discount %</label>
                        <input type="number" id="discount-percentage" name="discount_percentage"
                            oninput="calculatePaymentDiscount()" value="<?php echo htmlspecialchars($invoice['discount_percentage']); ?>" step="0.01">
                    </div>

                    <!-- Discount Amount -->
                    <div>
                        <label>Discount Amount</label>
                        <input type="number" id="discount-amount" name="discount_amount" 
                            value="<?php echo htmlspecialchars($invoice['discount_amount']); ?>" step="0.01">
                    </div>

                    <!-- Cash Paid -->
                    <div>
                        <label>Cash Paid</label>
                        <input type="number" id="cash-paid" name="cash_paid" 
                            value="<?php echo htmlspecialchars($invoice['cash_paid']); ?>" step="0.01">
                    </div>

                    <!-- Net Amount -->
                    <div>
                        <label>Net Amount</label>
                        <input type="number" id="net-amount" name="net_amount" 
                            value="<?php echo htmlspecialchars($invoice['net_amount']); ?>" step="0.01" readonly>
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
                        <th>Action</th>
                        <th>Add</th>
                    </tr>
                </thead>
                <tbody id="invoice-items">
                    <?php foreach ($invoice_items as $index => $item): ?>
                        <tr>
                            <td>
                                <input type="number" id="serial-no-<?php echo $index + 1; ?>"
                                    class="small-input" 
                                    value="<?php echo $index + 1; ?>" readonly>
                            </td>
                            <td>
                                <select id="product-code-<?php echo $index + 1; ?>"
                                    class="searchable-dropdown"
                                    onchange="fetchProductDetails(this.value, <?php echo $index + 1; ?>)">
                                    <option value="">Code</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"
                                            <?php echo ($product['id'] == $item['product_id']) ? 'selected' : ''; ?>>
                                            <?php echo $product['id']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select id="product-name-<?php echo $index + 1; ?>"
                                    class="searchable-dropdown"
                                    onchange="fetchProductDetails(this.value, <?php echo $index + 1; ?>)">
                                    <option value="">Item Name</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"
                                            <?php echo ($product['id'] == $item['product_id']) ? 'selected' : ''; ?>>
                                            <?php echo $product['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="stock-status-cell" id="stock-status-cell-<?php echo $index + 1; ?>">
                                <!-- Stock status will be inserted here -->
                            </td>
                            <td>
                                <input type="text" id="unit-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['unit']); ?>">
                            </td>
                            <td>
                                <input type="number" id="packing-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['packing']); ?>">
                            </td>
                            <td>
                                <input type="number" id="ctn-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['ctn']); ?>"
                                    oninput="calculateAmount(<?php echo $index + 1; ?>)">
                            </td>
                            <td>
                                <input type="number" id="doz-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['doz']); ?>"
                                    oninput="calculateAmount(<?php echo $index + 1; ?>)">
                            </td>
                            <td>
                                <input type="number" id="pcs-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['pcs']); ?>"
                                    oninput="calculateAmount(<?php echo $index + 1; ?>)">
                            </td>
                            <td>
                                <input type="number" id="fu-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['fu']); ?>">
                            </td>
                            <td>
                                <input type="number" id="tp-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['tp']); ?>"
                                    oninput="calculateAmount(<?php echo $index + 1; ?>)" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="amount-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['amount']); ?>"
                                    readonly step="0.01">
                            </td>
                            <td>
                                <input type="number" id="whole-sale-price-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['whole_sale_price']); ?>"
                                    step="0.01">
                            </td>
                            <td>
                                <input type="number" id="disc-percentage-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['disc_percentage']); ?>"
                                    oninput="calculateDiscount(<?php echo $index + 1; ?>)" step="0.01">
                            </td>
                            <td>
                                <input type="number" id="discount-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['discount']); ?>"
                                    step="0.01">
                            </td>
                            <td>
                                <input type="number" id="discount-rs-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['discount_rs']); ?>"
                                    step="0.01">
                            </td>
                            <td>
                                <input type="number" id="net-value-<?php echo $index + 1; ?>" 
                                    value="<?php echo htmlspecialchars($item['net_value']); ?>"
                                    readonly>
                            </td>
                            <td>
                                <button type="button" onclick="deleteRow(<?php echo $index + 1; ?>)" 
                                    class="delete-row-btn">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                            <td>
                                <button type="button" onclick="addRowAfter(<?php echo $index + 1; ?>)" 
                                    class="add-button">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <input type="text" id="scanner-input" style="position: absolute; left: -9999px;" autofocus>

        <!-- Save Button -->
        <div class="action-buttons">
            <button type="submit" id="saveButton">Save Invoice</button>
            <button type="button" onclick="openPrintView()">Print Invoice</button>
        </div>
    </form>

    <script>
        // Initialize Select2 for searchable dropdowns
        $(document).ready(function() {
            $('.searchable-dropdown').select2({
                width: '100%',
                placeholder: "Search...",
                allowClear: true
            });
            
            // Attach event handlers to quantity fields
            $(document).on('input', 'input[id^="ctn-"], input[id^="doz-"], input[id^="pcs-"], input[id^="tp-"]', function() {
                const rowId = parseInt(this.id.split('-').pop());
                if (rowId) calculateAmount(rowId);
            });
            
            // Attach event handlers to discount fields
            $(document).on('input', 'input[id^="disc-percentage-"]', function() {
                const rowId = parseInt(this.id.split('-').pop());
                if (rowId) calculateDiscount(rowId);
            });
            
            // Calculate initial values
            calculateTotalBill();
        });

        // Function to fetch customer details
        function fetchCustomerDetails(value, type) {
            if (!value) return;
            
            console.log(`Fetching customer details for ${type}: ${value}`);
            
            let url = type === 'id'
                ? `index.php?fetch_customer=1&customer_id=${encodeURIComponent(value)}`
                : `index.php?fetch_customer=1&business_name=${encodeURIComponent(value)}`;

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        console.error('Customer data error:', data.error);
                        showNotification(data.error, 'error');
                        return;
                    }
                    
                    console.log('Customer data received:', data);
                    
                    // When customer ID is selected, update the business_name dropdown
                    if (type === 'id') {
                        $('#business_name').val(data.business_name).trigger('change.select2');
                    } else if (type === 'name') {
                        $('#customer').val(data.customer_id).trigger('change.select2');
                    }
                    
                    // Fill in other fields
                    document.getElementById('address').value = data.address || '';
                    document.getElementById('cell-no').value = data.primary_cell_no || '';
                    document.getElementById('zone').value = data.zone || '';
                    document.getElementById('area').value = data.area || '';
                    
                    // Update balance display
                    const balanceAmount = document.getElementById('balance-amount');
                    balanceAmount.textContent = data.balance || '0.00';
                    
                    // Apply styling based on balance
                    balanceAmount.className = '';
                    const balance = parseFloat(data.balance.replace(/,/g, '')) || 0;
                    if (balance > 0) {
                        balanceAmount.classList.add('balance-positive');
                    } else if (balance < 0) {
                        balanceAmount.classList.add('balance-negative');
                    }
                })
                .catch(error => {
                    console.error('Error fetching customer details:', error);
                    showNotification('Failed to fetch customer details: ' + error.message, 'error');
                });
        }

        // Function to fetch product details
        function fetchProductDetails(productId, rowId) {
            if (!productId) return;
            
            fetch(`index.php?fetch_product=1&product_id=${encodeURIComponent(productId)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        showNotification(data.error, 'error');
                        return;
                    }
                    
                    try {
                        // Sync both dropdowns
                        $(`#product-code-${rowId}`).val(data.id).trigger('change.select2');
                        $(`#product-name-${rowId}`).val(data.id).trigger('change.select2');
                        
                        // Populate fields
                        document.getElementById(`unit-${rowId}`).value = data.unit || '';
                        document.getElementById(`packing-${rowId}`).value = data.packing || '';
                        document.getElementById(`tp-${rowId}`).value = data.tp || '0.00';
                        document.getElementById(`whole-sale-price-${rowId}`).value = data.wholesaleprice || '0.00';
                        
                        // Check stock status
                        checkStockStatusForProduct(data.id, rowId);
                        
                        // Calculate the amount
                        calculateAmount(rowId);
                    } catch (error) {
                        console.error('Error processing product data:', error);
                        showNotification('Failed to process product data', 'error');
                    }
                })
                .catch(error => {
                    console.error('Fetch Error:', error);
                    showNotification('Failed to fetch product details', 'error');
                });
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
            
            // Loop through all rows and sum up the net values
            $('#invoice-items tr').each(function() {
                const rowId = $(this).find('input[id^="serial-no-"]').val();
                if (!rowId) return; // Skip if no row ID
                
                const netValueField = document.getElementById(`net-value-${rowId}`);
                if (!netValueField) return; // Skip if field doesn't exist
                
                const netValue = parseFloat(netValueField.value) || 0;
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
            
            // Calculate and update net amount
            const netAmount = totalBill - discountAmount;
            document.getElementById('net-amount').value = netAmount.toFixed(2);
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

        // Function to add a new row after a specific row
        function addRowAfter(afterRowId) {
            const newRowId = $('#invoice-items tr').length + 1;
            
            // Get products from current selections
            const productOptions = [];
            const productOptionsName = [];
            
            // Create options for both dropdowns
            $('#product-code-1 option').each(function() {
                const value = $(this).val();
                const text = $(this).text();
                if (value) {
                    productOptions.push(`<option value="${value}">${text}</option>`);
                } else {
                    productOptions.push(`<option value="">${text}</option>`);
                }
            });
            
            $('#product-name-1 option').each(function() {
                const value = $(this).val();
                const text = $(this).text();
                if (value) {
                    productOptionsName.push(`<option value="${value}">${text}</option>`);
                } else {
                    productOptionsName.push(`<option value="">${text}</option>`);
                }
            });
            
            const newRow = `
                <tr>
                    <td>
                        <input type="number" id="serial-no-${newRowId}" value="${newRowId}" readonly>
                    </td>
                    <td>
                        <select id="product-code-${newRowId}" class="searchable-dropdown" onchange="fetchProductDetails(this.value, ${newRowId})">
                            ${productOptions.join('')}
                        </select>
                    </td>
                    <td>
                        <select id="product-name-${newRowId}" class="searchable-dropdown" onchange="fetchProductDetails(this.value, ${newRowId})">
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
                        <input type="number" id="ctn-${newRowId}" placeholder="Ctn" oninput="calculateAmount(${newRowId})">
                    </td>
                    <td>
                        <input type="number" id="doz-${newRowId}" placeholder="Doz" oninput="calculateAmount(${newRowId})">
                    </td>
                    <td>
                        <input type="number" id="pcs-${newRowId}" placeholder="Pcs" oninput="calculateAmount(${newRowId})">
                    </td>
                    <td>
                        <input type="number" id="fu-${newRowId}" placeholder="Fu">
                    </td>
                    <td>
                        <input type="number" id="tp-${newRowId}" placeholder="T.P" oninput="calculateAmount(${newRowId})" step="0.01">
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
                    <td>
                        <button type="button" class="add-button" onclick="addRowAfter(${newRowId})">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </td>
                </tr>
            `;
            
            // If afterRowId is specified, insert after that row
            if (afterRowId) {
                $(`#invoice-items tr:has(#serial-no-${afterRowId})`).after(newRow);
            } else {
                // Otherwise append to the end
                $('#invoice-items').append(newRow);
            }
            
            // Initialize Select2 for the new row's dropdowns
            $(`#product-code-${newRowId}, #product-name-${newRowId}`).select2({
                width: '100%',
                placeholder: "Search...",
                allowClear: true
            });
            
            return newRowId;
        }

        // Prepare form data for submission
        document.querySelector('form').addEventListener('submit', function(e) {
            e.preventDefault(); // Prevent default to handle manually
            
            // Check for items
            const hasItems = Array.from(document.querySelectorAll('select[id^="product-code-"]')).some(select => select.value);
            if (!hasItems) {
                showNotification('Please add at least one item to the invoice', 'error');
                return;
            }
            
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
                    description: "", // Add description field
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
            
            // Remove any existing row input fields
            const existingRows = document.querySelector('input[name="rows"]');
            if (existingRows) existingRows.remove();
            
            // Add row data as a hidden field
            const rowsInput = document.createElement('input');
            rowsInput.type = 'hidden';
            rowsInput.name = 'rows';
            rowsInput.value = JSON.stringify(rows);
            this.appendChild(rowsInput);
            
            // Submit the form
            this.submit();
        });

        // Stock checking functions
        function checkStockStatusForProduct(productId, rowId) {
            if (!productId) return;
            
            fetch(`index.php?check_stock=1&product_id=${productId}`)
                .then(response => response.json())
                .then(stockInfo => {
                    // Get the status cell for this row
                    const statusCell = document.getElementById(`stock-status-cell-${rowId}`);
                    if (!statusCell) return;
                    
                    // Clear any existing status indicators
                    statusCell.innerHTML = '';
                    
                    // Create status element
                    const statusElement = document.createElement('span');
                    statusElement.id = `stock-status-${rowId}`;
                    statusElement.classList.add('stock-status');
                    
                    if (stockInfo.available <= 0) {
                        // Out of stock
                        statusElement.classList.add('stock-status-out');
                        statusElement.textContent = 'Out of Stock';
                        $(statusCell).closest('tr').addClass('tr-stock-error');
                    } else if (stockInfo.available <= 10) {
                        // Low stock
                        statusElement.classList.add('stock-status-low');
                        statusElement.textContent = `Low Stock (${stockInfo.available})`;
                        $(statusCell).closest('tr').addClass('tr-stock-warning');
                    } else {
                        // In stock
                        statusElement.classList.add('stock-status-in');
                        statusElement.textContent = 'In Stock';
                    }
                    
                    // Append to cell
                    statusCell.appendChild(statusElement);
                })
                .catch(error => {
                    console.error('Error checking stock:', error);
                });
        }

        // Helper function for notifications
        function showNotification(message, type = 'success', duration = 3000) {
            Toastify({
                text: message,
                duration: duration,
                gravity: "top",
                position: "right",
                backgroundColor: type === 'success' ? 
                    'linear-gradient(to right, #00b09b, #96c93d)' : 
                    type === 'error' ?
                    'linear-gradient(to right, #ff5f6d, #ffc371)' :
                    'linear-gradient(to right, #f6d365, #fda085)',
                stopOnFocus: true
            }).showToast();
        }

        // Function for print preview
        function openPrintView() {
            // Collect form data
            const formData = {
                bill_no: document.querySelector('input[name="bill_no"]').value,
                date: document.querySelector('input[name="date"]').value,
                business_name: document.querySelector('#business_name option:checked').text,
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
                const rowId = index + 1;
                const productId = $(`#product-code-${rowId}`).val();
                if (!productId) return;

                items.push({
                    product_code: $(`#product-code-${rowId} option:checked`).text(),
                    product_name: $(`#product-name-${rowId} option:checked`).text(),
                    unit: document.getElementById(`unit-${rowId}`).value,
                    packing: document.getElementById(`packing-${rowId}`).value,
                    ctn: document.getElementById(`ctn-${rowId}`).value,
                    doz: document.getElementById(`doz-${rowId}`).value,
                    pcs: document.getElementById(`pcs-${rowId}`).value,
                    tp: document.getElementById(`tp-${rowId}`).value,
                    amount: document.getElementById(`amount-${rowId}`).value,
                    disc_percentage: document.getElementById(`disc-percentage-${rowId}`).value,
                    net_value: document.getElementById(`net-value-${rowId}`).value
                });
            });

            // Create form to submit for print view
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'print_view.php';
            form.target = '_blank';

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
</body>

</html>