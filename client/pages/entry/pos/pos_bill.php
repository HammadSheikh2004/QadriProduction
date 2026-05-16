<?php
require_once('../../../../server/config/config.php');
date_default_timezone_set('Asia/Karachi');

function generateBillNumber($pdo) {
    $date = date('Ymd');
    $query = "SELECT MAX(bill_no) as last_bill FROM sale_invoice";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return ($row['last_bill'] ?? 0) + 1;
}

function getProductDetails($pdo, $productId) {
    $query = "SELECT id, product_name, unit, whole_sale_price FROM products WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$productId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getSalesMen($pdo) {
    $query = "SELECT id, CONCAT(first_name, ' ', last_name) as name, position 
             FROM employees 
             WHERE (position = 'Sales Officer' OR position = 'Owner')
             AND status = 'Active' 
             ORDER BY first_name, last_name";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$salesMen = getSalesMen($pdo);
// Find the Owner's ID
$ownerId = null;
foreach ($salesMen as $officer) {
    if ($officer['position'] === 'Owner' && $officer['name'] === 'Ahsan Adil') {
        $ownerId = $officer['id'];
        break;
    }
}
$newBillNo = generateBillNumber($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Sales Invoice</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .pos-input {
            font-size: 1.2rem;
            padding: 0.5rem;
            height: auto;
            width: 100%;
        }
        .pos-button {
            padding: 0.75rem 1.5rem;
            font-size: 1.1rem;
            width: 100%;
        }
        @media (max-width: 768px) {
            .pos-input {
                font-size: 1rem;
                padding: 0.4rem;
            }
            .pos-button {
                padding: 0.5rem 1rem;
                font-size: 1rem;
            }
        }
        @media print {
            body * {
                visibility: hidden;
            }
            .print-content, .print-content * {
                visibility: visible;
            }
            .print-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            @page {
                margin: 0.5cm;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Header Section -->
    <div class="bg-white shadow-sm fixed w-full top-0 z-10">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-col md:flex-row justify-between items-center space-y-2 md:space-y-0">
            <div class="flex flex-col md:flex-row items-center space-y-2 md:space-y-0 md:space-x-4 w-full">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 w-full">
                    <div class="relative flex items-center space-x-2">
                        <div class="relative flex-1">
                            <input type="text" placeholder="Search Customer" id="customer-search"
                                   class="pos-input border-2 border-blue-500 rounded-lg focus:outline-none"
                                   value="Cash Customer"
                                   oninput="searchCustomer(this)">
                            <input type="hidden" id="customer-id" value="50">
                            <div id="customer-results" class="absolute w-full bg-white border rounded-lg shadow-lg mt-1 z-50 hidden"></div>
                        </div>
                        <button onclick="window.open('../Setup Forms/customersetup/index.php', '_blank')" 
                                class="bg-green-500 text-white rounded-lg px-3 py-2 hover:bg-green-600">
                            <span class="text-xl font-bold">+</span>
                        </button>
                    </div>
                    <select id="sales-man" class="pos-input border-2 border-blue-500 rounded-lg focus:outline-none">
                        <option value="">Select Sales Officer</option>
                        <?php foreach ($salesMen as $officer): ?>
                            <option value="<?php echo $officer['id']; ?>" <?php echo $officer['id'] == $ownerId ? 'selected' : ''; ?>>
                                <?php echo $officer['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" placeholder="Scan/Search Item" 
                           class="pos-input border-2 border-blue-500 rounded-lg focus:outline-none"
                           id="global-item-search"
                           onkeydown="handleGlobalSearch(event)">
                </div>
                <div class="flex space-x-2 w-full md:w-auto">
                    <button type="button" onclick="window.location.href='../../dashboard/dashboard.php'" class="bg-gray-500 text-white rounded-lg px-4 py-2">
                        Back (Esc)
                    </button>
                    <button type="button" onclick="newInvoice()" class="bg-blue-500 text-white rounded-lg px-4 py-2">
                        New Invoice (F11)
                    </button>
                </div>
            </div>
            <div class="text-center md:text-right">
                <div class="text-xl md:text-2xl font-bold">Bill # <?php echo $newBillNo; ?></div>
                <div class="text-gray-600"><?php echo date('Y-m-d h:i A'); ?></div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 pt-32 md:pt-24 pb-24">
        <div class="flex flex-col lg:flex-row gap-6">
            <!-- Items Section -->
            <div class="flex-1 bg-white rounded-lg shadow-sm p-4 overflow-x-auto">
                <div class="grid grid-cols-7 md:grid-cols-9 gap-2 mb-2 font-bold text-sm md:text-base">
                    <div class="col-span-2 md:col-span-3">Item</div>
                    <div>Price</div>
                    <div>Qty</div>
                    <div class="hidden md:block">Unit</div>
                    <div>Disc Rs.</div>
                    <div>Total</div>
                    <div></div>
                </div>
                
                <div id="items-list" class="space-y-2">
                    <!-- Item rows will be dynamically added here -->
                </div>

                <div class="mt-4 border-t pt-4">
                    <button onclick="addNewItem()" 
                            class="w-full bg-green-500 text-white rounded-lg pos-button">
                        Add Item (F3)
                    </button>
                </div>
            </div>

            <!-- Payment Section -->
            <div class="w-full lg:w-96 bg-white rounded-lg shadow-sm p-4 h-fit lg:sticky lg:top-24">
                <div class="space-y-4">
                    <div class="text-xl font-bold">Payment Summary</div>
                    
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span>Subtotal:</span>
                            <span id="subtotal">0.00</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>Discount:</span>
                            <input type="number" id="discount" value="0" 
                                   class="w-24 p-1 text-right focus:outline-none ml-2" 
                                   step="0.01" onchange="updateTotals()">
                        </div>
                        <div class="flex justify-between font-bold">
                            <span>Total:</span>
                            <span id="total">0.00</span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <input type="number" placeholder="Cash Received" 
                               class="pos-input w-full border rounded" 
                               id="cash-received" onchange="updateBalance()">
                        <input type="number" placeholder="Cash Return" 
                               class="pos-input w-full border rounded" 
                               id="cash-return" onchange="updateBalance()">
                        <div class="flex justify-between font-bold text-lg">
                            <span>Balance:</span>
                            <span id="balance">0.00</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button class="bg-blue-500 text-white rounded-lg pos-button">Print (F9)</button>
                        <button class="bg-green-600 text-white rounded-lg pos-button">Pay Now (F10)</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Footer -->
    <div class="fixed bottom-0 w-full bg-white border-t">
        <div class="max-w-7xl mx-auto px-4 py-2 flex flex-col md:flex-row justify-between space-y-2 md:space-y-0">
            <!-- <div class="flex flex-wrap gap-2">
                <button class="px-3 py-1 md:px-4 md:py-2 bg-gray-200 rounded text-sm md:text-base">Hold (F1)</button>
                <button class="px-3 py-1 md:px-4 md:py-2 bg-gray-200 rounded text-sm md:text-base">Customer (F2)</button>
                <button class="px-3 py-1 md:px-4 md:py-2 bg-gray-200 rounded text-sm md:text-base">Discount (F4)</button>
            </div> -->
            <div class="flex items-center justify-center md:justify-end space-x-4 text-sm md:text-base">
                <span class="font-bold">Items: <span id="item-count">0</span></span>
                <span class="font-bold">Total Qty: <span id="total-qty">0</span></span>
            </div>
        </div>
    </div>

    <script>
        let items = [];
        let itemCounter = 0;

        async function searchProduct(input) {
            try {
                const response = await fetch(`../../../server/api/products/search.php?term=${input.value}`);
                const data = await response.json();
                
                if (data.success && data.data.length > 0) {
                    showProductResults(input, data.data);
                }
            } catch (error) {
                console.error('Error searching product:', error);
            }
        }

        function showProductResults(input, products) {
            const row = input.closest('.item-row');
            let resultsDiv = document.createElement('div');
            resultsDiv.className = 'absolute bg-white border rounded-lg shadow-lg z-50 mt-1 w-full max-h-60 overflow-y-auto';
            
            products.forEach(product => {
                const item = document.createElement('div');
                item.className = 'p-2 hover:bg-gray-100 cursor-pointer';
                item.innerHTML = `${product.name} (${product.barcode || 'No Barcode'})`;
                item.onclick = () => selectProduct(row, product);
                resultsDiv.appendChild(item);
            });
            
            // Remove any existing results
            const oldResults = row.querySelector('.search-results');
            if (oldResults) oldResults.remove();
            
            resultsDiv.className += ' search-results';
            input.parentNode.appendChild(resultsDiv);
        }

        function selectProduct(row, product) {
            row.dataset.productId = product.id;
            row.querySelector('input[type="text"]').value = product.name;
            row.querySelector('.price').value = product.tp || product.tp || 0;
            row.querySelector('.discount').value = product.discount || 0;
            
            // Set unit from product
            const unitSelect = row.querySelector('.unit');
            if (product.unit) {
                // Add the product's unit if it doesn't exist in dropdown
                let exists = false;
                Array.from(unitSelect.options).forEach(option => {
                    if (option.value.toLowerCase() === product.unit.toLowerCase()) {
                        exists = true;
                    }
                });
                
                if (!exists) {
                    const newOption = document.createElement('option');
                    newOption.value = product.unit;
                    newOption.textContent = product.unit;
                    unitSelect.appendChild(newOption);
                }
                
                // Set the unit value
                unitSelect.value = product.unit;
            } else {
                unitSelect.value = 'PCS'; // Default to PCS if no unit specified
            }
            
            // Remove search results
            const results = row.querySelector('.search-results');
            if (results) results.remove();
            
            updateItemTotal(row.querySelector('.price'));
        }

        async function loadUnits() {
            try {
                const response = await fetch('../../../server/api/products/units.php');
                const data = await response.json();
                
                if (data.success) {
                    window.availableUnits = data.data;
                }
            } catch (error) {
                console.error('Error loading units:', error);
            }
        }

        function addNewItem() {
            itemCounter++;
            const itemRow = document.createElement('div');
            itemRow.className = 'item-row grid grid-cols-7 md:grid-cols-9 gap-2 items-center text-sm md:text-base relative';
            itemRow.innerHTML = `
                <div class="col-span-2 md:col-span-3 relative">
                    <input type="text" class="pos-input w-full border rounded item-name" 
                           placeholder="Search item" 
                           onkeydown="handleItemNavigation(event, this)"
                           oninput="searchProduct(this)">
                </div>
                <div>
                    <input type="number" class="pos-input border rounded price" 
                           value="0.00" step="0.01" onchange="updateItemTotal(this)">
                </div>
                <div>
                    <input type="number" class="pos-input border rounded qty" 
                           value="1" 
                           onkeydown="handleItemNavigation(event, this)"
                           onchange="updateItemTotal(this)">
                </div>
                <div class="hidden md:block">
                    <select class="pos-input border rounded unit" readonly>
                        ${window.availableUnits ? window.availableUnits.map(unit => 
                            `<option value="${unit}">${unit}</option>`
                        ).join('') : '<option value="">-</option>'}
                    </select>
                </div>
                <div>
                    <input type="number" class="pos-input border rounded discount" 
                           value="0" min="0" step="0.01" 
                           onkeydown="handleItemNavigation(event, this)"
                           onchange="updateItemTotal(this)"
                           onkeyup="validateDiscount(this)">
                </div>
                <div class="font-bold total">0.00</div>
                <div>
                    <button onclick="removeItem(this)" 
                            class="bg-red-500 text-white px-2 py-1 md:px-3 md:py-2 rounded">
                        ×
                    </button>
                </div>
            `;
            document.getElementById('items-list').appendChild(itemRow);
            updateTotals();
            const discountInput = itemRow.querySelector('.discount');
            discountInput.addEventListener('input', () => validateDiscount(discountInput));
        }

        function handleItemNavigation(event, input) {
            if (event.key === 'Enter') {
                event.preventDefault();
                const row = input.closest('.item-row');
                
                if (input.classList.contains('item-name')) {
                    row.querySelector('.qty').focus();
                    row.querySelector('.qty').select();
                }
                else if (input.classList.contains('qty')) {
                    row.querySelector('.discount').focus();
                    row.querySelector('.discount').select();
                }
                else if (input.classList.contains('discount')) {
                    let nextRow = row.nextElementSibling;
                    if (!nextRow) {
                        addNewItem();
                        nextRow = row.nextElementSibling;
                    }
                    const nextItemField = nextRow.querySelector('.item-name');
                    nextItemField.focus();
                }
            }
        }

        function removeItem(button) {
            button.closest('.item-row').remove();
            updateTotals();
        }

        function updateItemTotal(input) {
            const row = input.closest('.item-row');
            const price = parseFloat(row.querySelector('.price').value) || 0;
            const qty = parseFloat(row.querySelector('.qty').value) || 0;
            const discount = (parseFloat(row.querySelector('.discount').value) || 0) * qty; // Multiply discount by quantity
            
            const subtotal = price * qty;
            
            if (discount > subtotal) {
                row.querySelector('.discount').value = (subtotal / qty).toFixed(2); // Adjust discount per unit
                Swal.fire('Warning', 'Discount cannot exceed total amount', 'warning');
                return updateItemTotal(input);
            }
            
            const total = subtotal - discount;
            
            row.querySelector('.total').textContent = total.toFixed(2);
            
            updateTotals();
        }

        function validateDiscount(input) {
            const row = input.closest('.item-row');
            const price = parseFloat(row.querySelector('.price').value) || 0;
            const qty = parseFloat(row.querySelector('.qty').value) || 0;
            const discount = parseFloat(input.value) || 0;
            const subtotal = price * qty;

            if (discount > subtotal) {
                input.style.color = 'red';
            } else {
                input.style.color = '';
                updateTotals();
            }
            
            input.addEventListener('input', () => {
                if (parseFloat(input.value) <= subtotal) {
                    updateTotals();
                }
            });
        }

        function sumItemDiscounts() {
            let totalDiscount = 0;
            document.querySelectorAll('.item-row').forEach(row => {
                const qty = parseFloat(row.querySelector('.qty').value) || 0;
                const discount = parseFloat(row.querySelector('.discount').value) || 0;
                totalDiscount += discount * qty; // Multiply discount by quantity
            });
            return totalDiscount;
        }

        function updateTotals() {
            let subtotal = 0;
            let totalQty = 0;
            const itemDiscounts = sumItemDiscounts();
            
            document.querySelectorAll('.item-row').forEach(row => {
                const price = parseFloat(row.querySelector('.price').value) || 0;
                const qty = parseFloat(row.querySelector('.qty').value) || 0;
                subtotal += price * qty;
                totalQty += qty;
            });

            const discountInput = document.getElementById('discount');
            // Always show the total of item-level discounts
            discountInput.value = itemDiscounts.toFixed(2);
            discountInput.disabled = true;
            const total = subtotal - itemDiscounts;
            document.getElementById('total').textContent = total.toFixed(2);

            document.getElementById('subtotal').textContent = subtotal.toFixed(2);
            document.getElementById('item-count').textContent = document.querySelectorAll('.item-row').length;
            document.getElementById('total-qty').textContent = totalQty;
        }

        function updateBalance() {
            const total = parseFloat(document.getElementById('total').textContent) || 0;
            const cashReceived = parseFloat(document.getElementById('cash-received').value) || 0;
            const cashReturn = parseFloat(document.getElementById('cash-return').value) || 0;
            const balance = cashReceived - cashReturn - total;
            
            const balanceElement = document.getElementById('balance');
            balanceElement.textContent = Math.abs(balance).toFixed(2);
            
            if (balance < 0) {
                balanceElement.classList.remove('text-green-600');
                balanceElement.classList.add('text-red-600');
                balanceElement.previousElementSibling.textContent = 'Short:';
            } else {
                balanceElement.classList.remove('text-red-600');
                balanceElement.classList.add('text-green-600');
                balanceElement.previousElementSibling.textContent = 'Balance:';
            }
        }

        const payButton = document.querySelector('.bg-green-600.pos-button');
        document.getElementById('cash-received').addEventListener('keyup', updateBalance);
        document.getElementById('cash-return').addEventListener('keyup', updateBalance);

        async function saveInvoice() {
            const itemRows = document.querySelectorAll('.item-row');
            if (itemRows.length === 0) {
                Swal.fire('Error', 'Please add at least one item', 'error');
                return;
            }

            for (const row of itemRows) {
                if (!row.dataset.productId) {
                    Swal.fire('Error', 'Please select a valid product for all items', 'error');
                    return;
                }
            }

            if (!document.getElementById('customer-id').value) {
                Swal.fire('Error', 'Please select a customer', 'error');
                return;
            }

            if (!document.getElementById('sales-man').value) {
                Swal.fire('Error', 'Please select a sales officer', 'error');
                return;
            }

            const total = parseFloat(document.getElementById('total').textContent) || 0;
            const cashReceived = parseFloat(document.getElementById('cash-received').value) || 0;

            const items = Array.from(itemRows).map(row => ({
                product_id: row.dataset.productId,
                product_name: row.querySelector('input[type="text"]').value,
                unit: row.querySelector('.unit').value,
                pcs: row.querySelector('.qty').value,
                tp: row.querySelector('.price').value,
                discount_rs: row.querySelector('.discount').value,
                net_value: row.querySelector('.total').textContent
            }));

            const invoiceData = {
                bill_no: <?php echo $newBillNo; ?>,
                customer_id: document.getElementById('customer-id').value,
                sale_man_id: document.getElementById('sales-man').value,
                business_name: document.getElementById('customer-search').value,
                total_bill: document.getElementById('subtotal').textContent,
                discount_amount: document.getElementById('discount').value,
                net_amount: document.getElementById('total').textContent,
                cash_paid: document.getElementById('cash-received').value,
                cash_return: document.getElementById('cash-return').value || 0,
                invoice_date: new Date().toISOString().split('T')[0],
                items: items
            };

            try {
                const response = await fetch('../../../server/api/sales/create.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(invoiceData)
                });

                const result = await response.json();
                if (result.success) {
                    let whatsappStatus = '';
                    try {
                        const customerId = document.getElementById('customer-id').value;
                        console.log('Fetching customer details for ID:', customerId);
                        
                        const customerResponse = await fetch(`../../../server/api/customers/get_customer.php?customer_id=${customerId}`);
                        const customerData = await customerResponse.json();
                        
                        if (customerData.success && customerData.data && customerData.data.primary_cell_no) {
                            const phoneNumber = customerData.data.primary_cell_no;
                            console.log('Original phone number:', phoneNumber);

                            const message = `Dear ${customerData.data.business_name},\n\n` +
                                `Your POS Bill #${<?php echo $newBillNo; ?>} has been generated.\n\n` +
                                `Total Amount: Rs. ${document.getElementById('total').textContent}\n` +
                                `Discount: Rs. ${document.getElementById('discount').value}\n` +
                                `Net Amount: Rs. ${document.getElementById('total').textContent}\n\n` +
                                `Thank you for your business!`;

                            // Send message through the WhatsApp API endpoint
                            const whatsappResponse = await fetch('../../../server/api/whatsapp_message.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({
                                    recipient: phoneNumber,
                                    message: message
                                })
                            });

                            const whatsappResult = await whatsappResponse.json();
                            console.log('WhatsApp API Response:', whatsappResult);

                            if (!whatsappResult.success) {
                                throw new Error(whatsappResult.error || 'Failed to send message');
                            }

                            whatsappStatus = '<br>WhatsApp message sent successfully!';
                        }
                    } catch (error) {
                        console.error('WhatsApp Error:', error);
                        whatsappStatus = '<br>WhatsApp message note: ' + error.message;
                    }

                    // Show success message with WhatsApp status
                    await Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        html: `Invoice saved successfully!${whatsappStatus}`,
                        showConfirmButton: true
                    });

                    window.location.reload();
                }
            } catch (error) {
                console.error('Save Invoice Error:', error);
                Swal.fire('Error', error.message, 'error');
            }
        }

        async function loadSalesOfficers() {
            try {
                const response = await fetch('../../../server/api/employees/search.php');
                const data = await response.json();
                
                if (data.success) {
                    const select = document.getElementById('sales-man');
                    data.data.forEach(officer => {
                        const option = document.createElement('option');
                        option.value = officer.id;
                        option.textContent = officer.name;
                        select.appendChild(option);
                    });
                }
            } catch (error) {
                console.error('Error loading sales officers:', error);
            }
        }

        async function searchCustomer(input) {
            try {
                const response = await fetch(`../../../server/api/customers/search.php?term=${input.value}`);
                const data = await response.json();
                
                const resultsDiv = document.getElementById('customer-results');
                resultsDiv.innerHTML = '';
                
                if (data.success && data.data.length > 0) {
                    resultsDiv.classList.remove('hidden');
                    data.data.forEach(customer => {
                        const div = document.createElement('div');
                        div.className = 'p-2 hover:bg-gray-100 cursor-pointer';
                        div.textContent = `${customer.business_name} | ${customer.address}`;
                        div.onclick = () => selectCustomer(customer);
                        resultsDiv.appendChild(div);
                    });
                } else {
                    resultsDiv.classList.add('hidden');
                }
            } catch (error) {
                console.error('Error searching customer:', error);
            }
        }

        function selectCustomer(customer) {
            document.getElementById('customer-search').value = customer.business_name;
            document.getElementById('customer-id').value = customer.customer_id;
            document.getElementById('customer-results').classList.add('hidden');
        }

        function initializeCashCustomer() {
            document.getElementById('customer-search').value = 'Cash Customer';
            document.getElementById('customer-id').value = '1';
        }

        function initializeDefaultValues() {
            initializeCashCustomer();
            document.getElementById('sales-man').value = '<?php echo $ownerId; ?>';
        }

        loadUnits().then(() => {
            addNewItem();
            initializeDefaultValues();
        });

        loadSalesOfficers();

        document.addEventListener('keydown', (e) => {
            if (e.key === 'F3') {
                addNewItem();
                e.preventDefault();
            }
            if (e.key === 'F9') {
                printInvoice();
                e.preventDefault();
            }
        });

        document.querySelector('.bg-green-600.pos-button').onclick = saveInvoice;

        document.addEventListener('click', (e) => {
            if (!e.target.closest('.item-row')) {
                document.querySelectorAll('.search-results').forEach(el => el.remove());
            }
            if (!e.target.closest('#customer-search')) {
                document.getElementById('customer-results').classList.add('hidden');
            }
        });

        function newInvoice() {
            initializeDefaultValues();
            document.getElementById('cash-received').value = '';
            document.getElementById('cash-return').value = '';
            document.getElementById('discount').value = '0';
            document.getElementById('balance').textContent = '0.00';
            document.getElementById('balance').classList.remove('text-red-600', 'text-green-600');
            document.getElementById('balance').previousElementSibling.textContent = 'Balance:';
            
            document.getElementById('items-list').innerHTML = '';
            
            document.getElementById('subtotal').textContent = '0.00';
            document.getElementById('total').textContent = '0.00';
            document.getElementById('item-count').textContent = '0';
            document.getElementById('total-qty').textContent = '0';
            
            addNewItem();
            
            const payButton = document.querySelector('.bg-green-600.pos-button');
            payButton.disabled = false;
            payButton.classList.remove('opacity-50', 'cursor-not-allowed');
            
            document.getElementById('customer-search').focus();
        }

        async function getCompanySettings() {
            try {
                const response = await fetch('../../../server/api/settings/company.php');
                const data = await response.json();
                return data.success ? data.data : null;
            } catch (error) {
                console.error('Error fetching company settings:', error);
                return null;
            }
        }

        function printInvoice() {
            getCompanySettings().then(companyInfo => {
                const printContent = `
                    <div class="print-content" style="font-family: 'Courier New', monospace; width: 100%; margin: 0 auto; color: #000000; padding: 10px;">
                        <div style="text-align: center; margin-bottom: 10px; max-width: 100%;">
                            <h2 style="font-size: 24px; font-weight: 900; margin: 5px 0; color: #000000;">${companyInfo?.company_name || 'ACCURA DISTRIBUTION'}</h2>
                            <p style="font-size: 18px; margin: 3px 0; font-weight: 700; color: #000000;">${companyInfo?.address_line1 || ''}</p>
                            <p style="font-size: 18px; margin: 3px 0; font-weight: 700; color: #000000;">${companyInfo?.address_line2 || ''}</p>
                            <p style="font-size: 18px; margin: 3px 0; font-weight: 700; color: #000000;">${companyInfo?.city || ''}, ${companyInfo?.state || ''} ${companyInfo?.postal_code || ''}</p>
                            <p style="font-size: 18px; margin: 3px 0; font-weight: 700; color: #000000;">Tel: ${companyInfo?.phone_1 || ''} ${companyInfo?.phone_2 ? '/ ' + companyInfo.phone_2 : ''}</p>
                            ${companyInfo?.email ? `<p style="font-size: 18px; margin: 3px 0; font-weight: 700; color: #000000;">Email: ${companyInfo.email}</p>` : ''}
                            ${companyInfo?.tax_id ? `<p style="font-size: 18px; margin: 3px 0; font-weight: 700; color: #000000;">Tax ID: ${companyInfo.tax_id}</p>` : ''}
                            <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>
                            
                            <p style="font-size: 22px; margin: 3px 0; font-weight: 900; color: #000000;">SALES INVOICE</p>
                            <p style="font-size: 18px; margin: 3px 0; font-weight: 700; color: #000000;">Bill #: ${<?php echo $newBillNo; ?>}</p>
                            <p style="font-size: 18px; margin: 3px 0; font-weight: 700; color: #000000;">Date: ${new Date().toLocaleString()}</p>
                        </div>

                        <div style="margin: 10px 0; font-size: 18px; font-weight: 700; color: #000000;">
                            <p style="color: #000000; font-size: 18px; font-weight: 700;">Customer: ${document.getElementById('customer-search').value}</p>
                            <p style="color: #000000; font-size: 18px; font-weight: 700;">Sales Officer: ${document.getElementById('sales-man').options[document.getElementById('sales-man').selectedIndex].text}</p>
                        </div>

                        <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>

                        <div style="font-size: 18px; color: #000000; max-width: 100%;">
                            <div style="margin-bottom: 10px; font-weight: 900; color: #000000; font-size: 20px;">Items:</div>
                            <div style="display: grid; grid-template-columns: 60px 45px 80px 70px 80px; gap: 12px; margin-bottom: 10px; padding: 0 2px;">
                                <div style="font-weight: 700; color: #000000; font-size: 16px; text-align: center;">Qty</div>
                                <div style="font-weight: 700; color: #000000; font-size: 16px; text-align: center;">Unit</div>
                                <div style="font-weight: 700; color: #000000; font-size: 16px; text-align: center;">TP</div>
                                <div style="font-weight: 700; color: #000000; font-size: 16px; text-align: center;">Disc</div>
                                <div style="font-weight: 700; color: #000000; font-size: 16px; text-align: center;">Total</div>
                            </div>
                            
                            ${Array.from(document.querySelectorAll('.item-row')).map(row => {
                                const price = parseFloat(row.querySelector('.price').value);
                                const qty = parseFloat(row.querySelector('.qty').value);
                                const discount = parseFloat(row.querySelector('.discount').value);
                                const total = parseFloat(row.querySelector('.total').textContent);
                                const unit = row.querySelector('.unit').value;
                                
                                return `
                                    <div style="margin-bottom: 15px; color: #000000;">
                                        <div style="font-size: 20px; font-weight: 800; margin-bottom: 5px; color: #000000;">
                                            ${row.querySelector('input[type="text"]').value}
                                        </div>
                                        <div style="display: grid; grid-template-columns: 60px 45px 80px 70px 80px; gap: 12px; padding: 0 2px;">
                                            <div style="color: #000000; font-size: 18px; font-weight: 700; text-align: center;">${qty}</div>
                                            <div style="color: #000000; font-size: 18px; font-weight: 700; text-align: center;">${unit}</div>
                                            <div style="color: #000000; font-size: 18px; font-weight: 700; text-align: left;">${price.toFixed(2)}</div>
                                            <div style="color: #000000; font-size: 18px; font-weight: 700; text-align: left;">${discount.toFixed(2)}</div>
                                            <div style="color: #000000; font-size: 18px; font-weight: 700; text-align: left;">${total.toFixed(2)}</div>
                                        </div>
                                    </div>
                                `;
                            }).join('')}
                        </div>

                        <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>

                        <div style="font-size: 18px; font-weight: 700; color: #000000;">
                            <div style="display: grid; grid-template-columns: 1fr 150px; gap: 0; margin: 5px 0;">
                                <div style="color: #000000; text-align: left;">Subtotal:</div>
                                <div style="color: #000000; font-weight: 800; text-align: right; padding-right: 25px;">${document.getElementById('subtotal').textContent}</div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 150px; gap: 0; margin: 5px 0;">
                                <div style="color: #000000; text-align: left;">Discount:</div>
                                <div style="color: #000000; font-weight: 800; text-align: right; padding-right: 25px;">-${document.getElementById('discount').value}</div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 150px; gap: 0; margin: 5px 0; font-weight: 900; font-size: 22px;">
                                <div style="color: #000000; text-align: left;">Total:</div>
                                <div style="color: #000000; text-align: right; padding-right: 25px;">${document.getElementById('total').textContent}</div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 150px; gap: 0; margin: 5px 0;">
                                <div style="color: #000000; text-align: left;">Cash Received:</div>
                                <div style="color: #000000; font-weight: 800; text-align: right; padding-right: 25px;">${document.getElementById('cash-received').value}</div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 150px; gap: 0; margin: 5px 0;">
                                <div style="color: #000000; text-align: left;">Cash Return:</div>
                                <div style="color: #000000; font-weight: 800; text-align: right; padding-right: 25px;">${document.getElementById('cash-return').value || '0.00'}</div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 150px; gap: 0; margin: 5px 0;">
                                <div style="color: #000000; text-align: left;">Change:</div>
                                <div style="color: #000000; font-weight: 800; text-align: right; padding-right: 25px;">${document.getElementById('balance').textContent}</div>
                            </div>
                        </div>

                        <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>

                        <div style="text-align: center; font-size: 18px; font-weight: 700;">
                            <p style="margin: 5px 0; color: #000000;">Thank you for your business!</p>
                            <p style="margin: 5px 0; color: #000000;">Please visit again</p>
                        </div>

                        <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>

                        <div style="text-align: center; font-size: 16px; font-weight: 700; color: #333333;">
                            <p style="margin: 2px 0;">Developed by InnovaTech</p>
                            <p style="margin: 2px 0;"><strong>Website: www.innova-tech.link</strong></p>
                            <p style="margin: 2px 0;"><strong>WhatsApp: 03468918711</strong></p>
                        </div>
                    </div>
                `;

                const printWindow = window.open('', '_blank');
                printWindow.document.write(`
                    <html>
                        <head>
                            <title>Invoice #${<?php echo $newBillNo; ?>}</title>
                            <style>
                                @page { 
                                    margin: 0;
                                    size: 80mm auto;
                                }
                                body { 
                                    margin: 0;
                                    padding: 15px;
                                    width: 100%;
                                    box-sizing: border-box;
                                }
                                .print-content {
                                    max-width: 100%;
                                    margin: 0 auto;
                                }
                            </style>
                        </head>
                        <body>
                            ${printContent}
                        </body>
                    </html>
                `);

                printWindow.document.close();
                printWindow.focus();

                setTimeout(() => {
                    printWindow.print();
                    printWindow.close();
                }, 250);
            });
        }

        function initializeApp() {
            document.querySelector('.bg-blue-500.pos-button').onclick = newInvoice;
            document.querySelector('.bg-green-600.pos-button').onclick = saveInvoice;
            document.querySelector('.pos-button:nth-child(1)').onclick = printInvoice;
            document.getElementById('cash-received').addEventListener('keyup', updateBalance);
        }

        document.querySelector('.pos-button:nth-child(1)').onclick = printInvoice;

        document.addEventListener('DOMContentLoaded', function() {
            initializeDefaultValues();
            
            const printBtn = document.querySelector('.grid-cols-2 .bg-blue-500.pos-button');
            if (printBtn) {
                printBtn.onclick = printInvoice;
            }
            
            document.addEventListener('keydown', (e) => {
                if (e.key === 'F3') {
                    addNewItem();
                    e.preventDefault();
                }
                if (e.key === 'F9') {
                    printInvoice();
                    e.preventDefault();
                }
            });
        });

        async function handleGlobalSearch(event) {
            if (event.key === 'Enter' || event.key === 'Tab') {
                event.preventDefault();
                const searchInput = document.getElementById('global-item-search');
                const searchTerm = searchInput.value.trim();
                
                if (!searchTerm) return;

                try {
                    const response = await fetch(`../../../server/api/products/search.php?term=${searchTerm}&exact=true`);
                    const data = await response.json();
                    
                    if (data.success) {
                        if (data.exact_match && data.data.length > 0) {
                            const product = data.data[0];
                            await addScannedProduct(product);
                            searchInput.value = '';
                            searchInput.focus();
                        } else if (data.data.length > 0) {
                            showGlobalSearchResults(data.data);
                        } else {
                            Swal.fire('Not Found', 'No matching product found', 'warning');
                        }
                    }
                } catch (error) {
                    console.error('Error searching product:', error);
                    Swal.fire('Error', 'Failed to search product', 'error');
                }
            }
        }

        function showGlobalSearchResults(products) {
            const searchInput = document.getElementById('global-item-search');
            let resultsDiv = document.createElement('div');
            resultsDiv.className = 'absolute bg-white border rounded-lg shadow-lg z-50 mt-1 w-full max-h-60 overflow-y-auto';
            
            products.forEach(product => {
                const item = document.createElement('div');
                item.className = 'p-2 hover:bg-gray-100 cursor-pointer';
                item.innerHTML = `${product.name} (${product.barcode || 'No Barcode'})`;
                item.onclick = async () => {
                    await addScannedProduct(product);
                    resultsDiv.remove();
                    searchInput.value = '';
                    searchInput.focus();
                };
                resultsDiv.appendChild(item);
            });
            
            const oldResults = document.querySelector('.global-search-results');
            if (oldResults) oldResults.remove();
            
            resultsDiv.className += ' global-search-results';
            searchInput.parentNode.appendChild(resultsDiv);
        }

        async function addScannedProduct(product) {
            let lastRow = Array.from(document.querySelectorAll('.item-row')).pop();
            if (!lastRow || lastRow.querySelector('input[type="text"]').value.trim() !== '') {
                addNewItem();
                lastRow = Array.from(document.querySelectorAll('.item-row')).pop();
            }
            
            selectProduct(lastRow, product);
            
            const qtyInput = lastRow.querySelector('.qty');
            qtyInput.select();
            qtyInput.focus();
            
            if (document.querySelectorAll('.item-row').length === 
                document.querySelectorAll('.item-row input[type="text"]:not([value=""])').length) {
                addNewItem();
            }
        }

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#global-item-search')) {
                const results = document.querySelector('.global-search-results');
                if (results) results.remove();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (['F1', 'F2', 'F3', 'F4', 'F9', 'F10', 'F11', 'Escape'].includes(e.key)) {
                e.preventDefault();
            }

            switch (e.key) {
                case 'F3':
                    addNewItem();
                    break;
                case 'F9':
                    printInvoice();
                    break;
                case 'F10':
                    saveInvoice();
                    break;
                case 'F11':
                    newInvoice();
                    break;
                case 'Escape':
                    window.location.href = '../Navigation Forms/dashboard.php';
                    break;
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            initializeDefaultValues();
            
            const addItemBtn = document.querySelector('.bg-green-500.pos-button');
            if (addItemBtn) {
                addItemBtn.onclick = addNewItem;
            }

            const printBtn = document.querySelector('.grid-cols-2 .bg-blue-500.pos-button');
            if (printBtn) {
                printBtn.onclick = printInvoice;
            }

            const payBtn = document.querySelector('.bg-green-600.pos-button');
            if (payBtn) {
                payBtn.onclick = saveInvoice;
            }

            const newInvoiceBtn = document.querySelector('.bg-blue-500.pos-button.w-full');
            if (newInvoiceBtn) {
                newInvoiceBtn.onclick = newInvoice;
            }
        });
    </script>
</body>
</html>