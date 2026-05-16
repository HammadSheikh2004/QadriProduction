<?php
require_once('../../../../server/config/config.php');

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$newJobNo = 1;
$Unit = [];
$BOM = [];
$products = [];
$successMessage = "";

$lastJobNo = $conn->query("SELECT MAX(job_no) as job_no FROM bill_material")->fetch(PDO::FETCH_ASSOC);
$newJobNo = ($lastJobNo['job_no'] ?? 0) + 1;

$Unit = $conn->query("SELECT * FROM material_unit")->fetchAll(PDO::FETCH_ASSOC);
$BOM = $conn->query("SELECT * FROM material_bom")->fetchAll(PDO::FETCH_ASSOC);
$products = $conn->query("SELECT * FROM products WHERE active = 'on'")->fetchAll(PDO::FETCH_ASSOC);

// Handle success message
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) {
        echo '<script>sessionStorage.removeItem("billOfMaterialFormData");</script>';
        $successMessage = "Bill of Material saved successfully!";
    } elseif ($_GET['success'] == 'clear') {
        echo '<script>sessionStorage.removeItem("billOfMaterialFormData");</script>';
    }
}

// Handle product fetch request
if (isset($_GET['fetch_product'])) {
    $value = trim($_GET['product_value']);
    $type = $_GET['type'];
    
    try {
        if ($type === 'code') {
            $stmt = $conn->prepare("SELECT code, name, unit, tp FROM products WHERE code = :value AND active = 'on'");
        } else {
            $stmt = $conn->prepare("SELECT code, name, unit, tp FROM products WHERE name = :value AND active = 'on'");
        }
        
        $stmt->execute(['value' => $value]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            echo json_encode([
                'code' => $product['code'],
                'name' => $product['name'],
                'unit' => $product['unit'],
                'tp' => $product['tp']
            ]);
        } else {
            echo json_encode(['error' => 'Product not found or inactive']);
        }
        exit;
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        error_log("POST rows: " . print_r($_POST['rows'], true));

        $conn->beginTransaction();

        $data = [
            'job_no' => $_POST['job_no'] ?? null,
            'bom_type' => $_POST['bom_type'] ?? null,
            'bom_conversion' => $_POST['BOM_Conversion'] ?? null,
            'product_name' => $_POST['product_name'] ?? null,
            'product_code' => $_POST['product_code'] ?? null,
            'production_of' => $_POST['Production_of'] ?? null,
            'production_type' => $_POST['Production_type'] ?? null,
            'sfg_consumption' => $_POST['SFG_Consumption'] ?? null,
            'standard_loss' => $_POST['Standard_Loss'] ?? null,
            'production_unit' => $_POST['Production_Unit'] ?? null,
            'output_size' => $_POST['Output_Size'] ?? null,
            'remarks' => $_POST['remarks'] ?? null,
            'total_amount' => $_POST['total-amount'] ?? 0,
            'labour_cost' => $_POST['labour-cost'] ?? 0,
            'factory_overheads' => $_POST['factory-overheads'] ?? 0,
            'machine_cost' => $_POST['machine-cost'] ?? 0,
            'by_product' => $_POST['by-product'] ?? 0,
            'total_cost' => $_POST['total-cost'] ?? 0,
        ];

        $stmt = $conn->prepare("INSERT INTO bill_material
                              (job_no, bom_type, bom_conversion, product_name, product_code, production_of, 
                              production_type, sfg_consumption, standard_loss, production_unit, output_size, 
                              remarks, total_amount, labour_cost, factory_overheads, machine_cost, 
                              by_product, total_cost) 
                              VALUES (:job_no, :bom_type, :bom_conversion, :product_name, :product_code, 
                              :production_of, :production_type, :sfg_consumption, :standard_loss, 
                              :production_unit, :output_size, :remarks, :total_amount, :labour_cost, 
                              :factory_overheads, :machine_cost, :by_product, :total_cost)");
        $stmt->execute($data);

        $job_no = $conn->lastInsertId();

        if (!empty($_POST['rows'])) {
            foreach ($_POST['rows'] as $index => $row) {
                if (empty($row['product_id']) || $row['product_id'] === '') {
                    error_log("Skipping row $index: product_id is empty or invalid");
                    continue;
                }

                $rowData = [
                    'job_no' => $job_no,
                    'product_id' => $row['product_id'],
                    'product_name' => $row['product_name'] ?? null,
                    'quantity' => $row['quantity'] ?? 0,
                    'unit' => $row['unit'] ?? null,
                    'rate' => $row['rate'] ?? 0,
                    'amount' => $row['amount'] ?? 0,
                    'process' => $row['process'] ?? null,
                ];

                error_log("Inserting row $index: product_id={$row['product_id']}, product_name={$row['product_name']}");

                $stmt = $conn->prepare("INSERT INTO material_item
                                      (job_no, product_id, product_name, quantity, unit, rate, amount, process) 
                                      VALUES (:job_no, :product_id, :product_name, :quantity, :unit, :rate, :amount, :process)");
                $stmt->execute($rowData);
            }
        }

        // Commit transaction
        $conn->commit();

        echo '<script>
            sessionStorage.removeItem("billOfMaterialFormData");
            window.location.href = "'.$_SERVER['PHP_SELF'].'?success=1";
        </script>';
        exit;
    } catch (PDOException $e) {
        $conn->rollBack();
        error_log("Database error: " . $e->getMessage());
        die("Error inserting data: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Bill of Material</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@10/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="header">
        <h1>Bill of Material</h1>
        <div class="buttons">
            <button type="button" class="save" onclick="saveData()"><i class="fas fa-save"></i> SAVE</button>
            <button type="button" class="edit" onclick="list()"><i class="fas fa-edit"></i> Edit List</button>
            <button type="button" class="delete" onclick="deleteAllData()"><i class="fas fa-trash"></i> Clear Data</button>
            <button type="button" class="print" onclick="printPage()"><i class="fas fa-print"></i> Print</button>
            <button type="button" class="go-to-dashboard" onclick="goToDashboard()">
                <i class="fas fa-home"></i> Go to Dashboard
            </button>
        </div>
        <div class="double-line"></div>
    </div>
    
    <form id="bomForm" action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST">
    <div class="form-grid">
        <div>
            <label>Job No</label>
            <div class="inputj">
                <input type="text" id="job_no" name="job_no" value="<?php echo $newJobNo; ?>" readonly>
            </div>
        </div>

        <div>
            <label>BOM Type</label>
            <div class="inputt">
                <select id="bom_type" name="bom_type" required>
                    <option value="" selected hidden>Select BOM Type</option>
                    <?php foreach ($BOM as $bom): ?>
                        <option value="<?php echo htmlspecialchars($bom['bom_type']); ?>">
                            <?php echo htmlspecialchars($bom['bom_type']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="add-buttonn" onclick="addname('bom_type')">+</div>
                <div class="remove" onclick="remove('bom_type')">-</div>
            </div>
        </div>

        <div>
            <label>BOM Conversion</label>
            <div class="inputt">
                <select id="BOM_Conversion" name="BOM_Conversion" required>
                    <option value="" selected hidden>Select BOM Conversion</option>
                    <?php foreach ($BOM as $bom): ?>
                        <option value="<?php echo htmlspecialchars($bom['bom_column']); ?>">
                            <?php echo htmlspecialchars($bom['bom_column']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="add-buttonn" onclick="addname('BOM_Conversion')">+</div>
                <div class="remove" onclick="remove('BOM_Conversion')">-</div>
            </div>
        </div>

        <div>
            <label>BOM Code</label>
            <select id="product-c" name="product_code" onchange="fetchPDetails('code', this.value)">
                <option value="" selected hidden>Select BOM Code</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?php echo htmlspecialchars($product['code']); ?>">
                        <?php echo htmlspecialchars($product['code']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Name of BOM</label>
            <select id="product-n" name="product_name" onchange="fetchPDetails('name', this.value)">
                <option value="" selected hidden>Select Name of BOM</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php echo htmlspecialchars($product['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Production of</label>
            <div class="inputt">
                <select id="Production_of" name="Production_of">
                    <option value="" selected hidden>Select Production of</option>
                    <option value="Fruits">Fruits</option>
                    <option value="Denim Fabric">Denim Fabric</option>
                </select>
                <div class="add-buttonn" onclick="addname('Production_of')">+</div>
                <div class="remove" onclick="remove('Production_of')">-</div>
            </div>
        </div>

        <div>
            <label>Production Type</label>
            <div class="inputt">
                <select id="Production_type" name="Production_type">
                    <option value="" selected hidden>Select Production Type</option>
                    <option value="Batch">Batch</option>
                    <option value="Single">Single</option>
                </select>
                <div class="add-buttonn" onclick="addname('Production_type')">+</div>
                <div class="remove" onclick="remove('Production_type')">-</div>
            </div>
        </div>

        <div>
            <label>SFG Consumption</label>
            <div class="inputt">
                <select id="SFG_Consumption" name="SFG_Consumption">
                    <option value="" selected hidden>Select SFG Consumption</option>
                    <option value="Manual">Manual</option>
                </select>
                <div class="add-buttonn" onclick="addname('SFG_Consumption')">+</div>
                <div class="remove" onclick="remove('SFG_Consumption')">-</div>
            </div>
        </div>

        <div>
            <label>Standard Loss</label>
            <div class="inputt">
                <select id="Standard_Loss" name="Standard_Loss">
                    <option value="" selected hidden>Select Standard Loss</option>
                    <option value="None">None</option>
                    <option value="Item Wise">Item Wise</option>
                    <option value="Gross">Gross</option>
                </select>
                <div class="add-buttonn" onclick="addname('Standard_Loss')">+</div>
                <div class="remove" onclick="remove('Standard_Loss')">-</div>
            </div>
        </div>

        <div>
            <label>Use At</label>
            <select>
                <option value="" selected hidden>Select Use At</option>
                <option value="Manufacturing Journal">Manufacturing Journal</option>
            </select>
        </div>

        <div>
            <label>Production Unit</label>
            <div class="inputt">
                <select id="Production_Unit" name="Production_Unit" required>
                    <option value="" selected hidden>Select Production Unit</option>
                    <?php foreach ($Unit as $unit): ?>
                        <option value="<?php echo htmlspecialchars($unit['unit']); ?>">
                            <?php echo htmlspecialchars($unit['unit']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="add-buttonn" onclick="addname('Production_Unit')">+</div>
                <div class="remove" onclick="remove('Production_Unit')">-</div>
            </div>
        </div>

        <div>
            <label>Output Size</label>
            <div class="inputt">
                <select id="Output_Size" name="Output_Size">
                    <option value="" selected hidden>Select Output Size</option>
                    <option value="None">None</option>
                    <option value="Adjustment">Adjustment</option>
                    <option value="Wastage">Wastage</option>
                    <option value="Scrap">Scrap</option>
                    <option value="Scrap Of Wastage">Scrap Of Wastage</option>
                </select>
                <div class="add-buttonn" onclick="addname('Output_Size')">+</div>
                <div class="remove" onclick="remove('Output_Size')">-</div>
            </div>
        </div>

        <div>
            <label>Loss Stock Adjustment</label>
            <select>
                <option value="" selected hidden>Select Use At</option>
                <option value="No Adjustment">No Adjustment</option>
            </select>
        </div>
    </div>

    <div class="good-field">
        <table>
            <thead>
                <tr>
                    <th class="s-no">S.No.</th>
                    <th class="item-code">Item Code</th>
                    <th class="item-name">Item Name</th>
                    <th class="quantity">Quantity</th>
                    <th class="unit">Unit</th>
                    <th class="rate">Rate</th>
                    <th class="amount">Amount</th>
                    <th class="process">Process</th>
                    <th class="action">Action</th>
                </tr>
            </thead>
            <tbody id="material_item">
                <tr id="row-1">
                    <td class="s-no">1</td>
                    <td class="item-code">
                        <select id="product-code-1" name="rows[0][product_id]" class="product-code" onchange="fetchProductDetails(this.value, 1, 'code')">
                            <option value="">Select Code</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo htmlspecialchars($product['code']); ?>">
                                    <?php echo htmlspecialchars($product['code']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="item-name">
                        <select id="product-name-1" name="rows[0][product_name]" class="product-name" onchange="fetchProductDetails(this.value, 1, 'name')">
                            <option value="">Select Item</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="quantity">
                        <input type="number" step="0.01" id="quantity-1" name="rows[0][quantity]" oninput="calculateAmount(1)">
                    </td>
                    <td class="unit">
                        <input type="text" id="unit-1" name="rows[0][unit]" readonly>
                    </td>
                    <td class="rate">
                        <input type="number" step="0.01" id="rate-1" name="rows[0][rate]" oninput="calculateAmount(1)" readonly>
                    </td>
                    <td class="amount">
                        <input type="number" step="0.01" id="amount-1" name="rows[0][amount]" readonly>
                    </td>
                    <td class="process">
                        <select id="process-1" name="rows[0][process]">
                            <option value="" selected hidden>Select Process</option>
                            <option value="xyz">xyz</option>
                        </select>
                    </td>
                    <td class="action">
                        <button type="button" class="delete-btn" onclick="deleteRow(1)">Delete</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="container">
        <div class="flex">
            <div class="w-1-2">
                <label for="remarks" class="block text-green-700 mb-2 remarks-label">Remarks</label>
                <textarea id="remarks" class="textarea h-60" name="remarks"></textarea>
            </div>
            
            <div class="w-1-3">
                <div class="mb-2 flex items-center">
                    <label for="total-amount" class="block text-green-700 label large-label">Total Amount</label>
                    <input type="number" step="0.01" id="total-amount" class="input text-blue-700 font-bold" name="total-amount" value="0.00" readonly>
                </div>
                <div class="mb-2 flex items-center">
                    <label for="labour-cost" class="block text-green-700 label large-label">Estimated Labour Cost</label>
                    <input type="number" step="0.01" id="labour-cost" class="input" name="labour-cost" value="0.00">
                    <div class="add-button" onclick="labour()">+</div>
                </div>
                <div class="mb-2 flex items-center">
                    <label for="factory-overheads" class="block text-green-700 label large-label">Estimated Factory Overheads</label>
                    <input type="number" step="0.01" id="factory-overheads" class="input" name="factory-overheads" value="0.00">
                    <div class="add-button" onclick="factory_overhead()">+</div>
                </div>
                <div class="mb-2 flex items-center">
                    <label for="machine-cost" class="block text-green-700 label large-label">Estimated Machine Cost</label>
                    <input type="number" step="0.01" id="machine-cost" class="input" name="machine-cost" value="0.00">
                    <div class="add-button" onclick="mashine()">+</div>
                </div>
                <div class="mb-2 flex items-center">
                    <label for="by-product" class="block text-green-700 label large-label">Estimated By Product Manufactured</label>
                    <input type="number" step="0.01" id="by-product" class="input" name="by-product" value="0.00">
                    <div class="add-button" onclick="addData('by-product')">+</div>
                </div>
                <div class="mt-4 flex items-center">
                    <label for="total-cost" class="block text-blue-700 font-bold total-cost-label">Total Cost</label>
                    <input type="number" step="0.01" id="total-cost" class="input text-blue-700 font-bold" name="total-cost" value="0.00" readonly>
                </div>
            </div>
        </div>
        <div class="mt-2">
            <p class="amount-in-words">Amount in Words: <span id="amount-in-words" class="font-bold"></span></p>
        </div>
    </div>
</form>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@10/dist/sweetalert2.min.js"></script>
<script>
let rowCount = 1;
let isNavigatingViaActionButton = false;
let hasUserInteracted = false;
let isDeleting = false; // Flag to track delete operation

document.addEventListener('DOMContentLoaded', function() {
    restoreFormData();
    setupEventListeners();
    
    // Check if we have any saved data
    const savedData = sessionStorage.getItem('billOfMaterialFormData');
    if (savedData) {
        const formData = JSON.parse(savedData);
        if (formData.rows && formData.rows.length > 0) {
            hasUserInteracted = true;
        }
    }
    
    if (document.querySelectorAll('#material_item tr').length === 0) {
        addNewRow();
    }
});

window.addEventListener('beforeunload', function(e) {
    // Skip confirmation if:
    // 1. Navigating via action buttons
    // 2. Save button was clicked
    // 3. Page is being reloaded
    if (isNavigatingViaActionButton || 
        sessionStorage.getItem('saveButtonClicked') === 'true' || 
        performance.navigation.type === 1) {
        sessionStorage.removeItem('saveButtonClicked');
        return undefined;
    }

    // Only show confirmation if user has interacted with the form
    if (!hasUserInteracted) {
        return undefined;
    }

    // Check if there's any actual data in the form
    const form = document.querySelector('form');
    let hasData = false;
    
    // Check main form fields
    const inputs = form.querySelectorAll('input:not([type="hidden"]):not([readonly]), select, textarea');
    for (const input of inputs) {
        if (input.value && input.value.trim() !== '' && !input.disabled && !input.readOnly) {
            hasData = true;
            break;
        }
    }
    
    // Check material items rows
    if (!hasData) {
        const rows = document.querySelectorAll('#material_item tr');
        for (const row of rows) {
            const productId = row.querySelector('.product-code').value;
            if (productId && productId.trim() !== '') {
                hasData = true;
                break;
            }
        }
    }

    if (hasData) {
        e.preventDefault();
        e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
        return e.returnValue;
    }

    return undefined;
});

function saveFormData() {
    const formData = new FormData(document.querySelector('form'));
    const formDataObj = {};
    formData.forEach((value, key) => {
        formDataObj[key] = value;
    });
    
    const rows = [];
    document.querySelectorAll('#material_item tr').forEach((row, index) => {
        const rowData = {};
        row.querySelectorAll('input, select').forEach(input => {
            const cleanKey = input.name.replace(`rows[${index}]`, '').replace(/[\[\]]/g, '');
            rowData[cleanKey] = input.value;
        });
        rows.push(rowData);
    });
    
    formDataObj['rows'] = rows;
    sessionStorage.setItem('billOfMaterialFormData', JSON.stringify(formDataObj));
    hasUserInteracted = true;
}

function restoreFormData() {
    const savedData = sessionStorage.getItem('billOfMaterialFormData');
    if (savedData) {
        const formData = JSON.parse(savedData);
        
        for (const key in formData) {
            if (key !== 'rows') {
                const element = document.querySelector(`[name="${key}"]`);
                if (element) {
                    element.value = formData[key];
                }
            }
        }
        
        if (formData.rows && formData.rows.length > 0) {
            const tbody = document.getElementById('material_item');
            while (tbody.children.length > 1) {
                tbody.removeChild(tbody.lastChild);
            }
            
            const firstRow = formData.rows[0];
            for (const key in firstRow) {
                const element = document.querySelector(`[name="rows[0][${key}]"]`);
                if (element) {
                    element.value = firstRow[key];
                }
            }
            
            for (let i = 1; i < formData.rows.length; i++) {
                addNewRow();
                const rowData = formData.rows[i];
                for (const key in rowData) {
                    const element = document.querySelector(`[name="rows[${i}][${key}]"]`);
                    if (element) {
                        element.value = rowData[key];
                    }
                }
            }
            
            rowCount = formData.rows.length;
        }
        
        calculateTotalAmount();
        calculateTotalCost();
    }
}

function setupEventListeners() {
    document.querySelector('form').addEventListener('submit', function(e) {
        prepareFormData();
    });
    
    // Track user interaction with form fields
    document.querySelectorAll('input, select, textarea').forEach(element => {
        element.addEventListener('change', function() {
            hasUserInteracted = true;
            saveFormData();
        });
        element.addEventListener('input', function() {
            hasUserInteracted = true;
            saveFormData();
        });
    });
    
    // Use event delegation for action buttons
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('delete')) {
            e.preventDefault();
            deleteAllData();
        } else if (e.target.classList.contains('save')) {
            e.preventDefault();
            saveData();
        } else if (e.target.classList.contains('edit')) {
            e.preventDefault();
            list();
        } else if (e.target.classList.contains('print')) {
            e.preventDefault();
            printPage();
        } else if (e.target.classList.contains('go-to-dashboard')) {
            e.preventDefault();
            goToDashboard();
        }
    });
    
    document.getElementById('total-amount').addEventListener('input', calculateTotalCost);
    document.getElementById('labour-cost').addEventListener('input', calculateTotalCost);
    document.getElementById('factory-overheads').addEventListener('input', calculateTotalCost);
    document.getElementById('machine-cost').addEventListener('input', calculateTotalCost);
    document.getElementById('by-product').addEventListener('input', calculateTotalCost);
}

function addNewRow() {
    rowCount++;
    const newRow = document.createElement('tr');
    newRow.id = `row-${rowCount}`;
    newRow.innerHTML = `
        <td class="s-no">${rowCount}</td>
        <td class="item-code">
            <select id="product-code-${rowCount}" name="rows[${rowCount - 1}][product_id]" class="product-code" onchange="fetchProductDetails(this.value, ${rowCount}, 'code')">
                <option value="">Select Code</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?php echo htmlspecialchars($product['code']); ?>">
                        <?php echo htmlspecialchars($product['code']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="item-name">
            <select id="product-name-${rowCount}" name="rows[${rowCount - 1}][product_name]" class="product-name" onchange="fetchProductDetails(this.value, ${rowCount}, 'name')">
                <option value="">Select Item</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php echo htmlspecialchars($product['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="quantity">
            <input type="number" step="0.01" id="quantity-${rowCount}" name="rows[${rowCount - 1}][quantity]" oninput="calculateAmount(${rowCount})">
        </td>
        <td class="unit">
            <input type="text" id="unit-${rowCount}" name="rows[${rowCount - 1}][unit]" readonly>
        </td>
        <td class="rate">
            <input type="number" step="0.01" id="rate-${rowCount}" name="rows[${rowCount - 1}][rate]" oninput="calculateAmount(${rowCount})" readonly>
        </td>
        <td class="amount">
            <input type="number" step="0.01" id="amount-${rowCount}" name="rows[${rowCount - 1}][amount]" readonly>
        </td>
        <td class="process">
            <select id="process-${rowCount}" name="rows[${rowCount - 1}][process]">
                <option value="" selected hidden>Select Process</option>
                <option value="xyz">xyz</option>
            </select>
        </td>
        <td class="action">
            <button type="button" class="delete-btn" onclick="deleteRow(${rowCount})">Delete</button>
        </td>
    `;
    document.getElementById('material_item').appendChild(newRow);
    
    // Add event listeners to new row elements
    const rowElements = newRow.querySelectorAll('input, select');
    rowElements.forEach(element => {
        element.addEventListener('change', function() {
            hasUserInteracted = true;
            saveFormData();
        });
        element.addEventListener('input', function() {
            hasUserInteracted = true;
            saveFormData();
        });
    });
    
    console.log(`addNewRow: Added row ${rowCount}`);
}

function deleteRow(rowNumber) {
    const rows = document.querySelectorAll('#material_item tr');
    
    // Don't delete if it's the last row and empty
    if (rows.length === 1) {
        const productId = document.getElementById(`product-code-${rowNumber}`).value;
        if (!productId || productId.trim() === '') {
            return; // Don't delete the last empty row
        }
    }
    
    const row = document.getElementById(`row-${rowNumber}`);
    if (row) {
        row.remove();
        updateSerialNumbers();
        calculateTotalAmount();
        saveFormData();
        console.log(`deleteRow: Removed row ${rowNumber}`);
    }
}

function updateSerialNumbers() {
    const rows = document.querySelectorAll('#material_item tr');
    rows.forEach((row, index) => {
        row.querySelector('.s-no').textContent = index + 1;
        // Update the row's name attributes to maintain sequential numbering
        const rowPrefix = `rows[${index}]`;
        row.querySelectorAll('[name^="rows["]').forEach(input => {
            const name = input.name.replace(/rows\[\d+\]/, rowPrefix);
            input.name = name;
        });
    });
}

function fetchProductDetails(value, rowNumber, type) {
    if (!value) {
        console.log(`fetchProductDetails: No value provided for row ${rowNumber}, type ${type}`);
        document.getElementById(`unit-${rowNumber}`).value = '';
        document.getElementById(`rate-${rowNumber}`).value = '';
        return;
    }

    console.log(`fetchProductDetails: Fetching for value=${value}, row=${rowNumber}, type=${type}`);

    fetch(`?fetch_product=1&type=${type}&product_value=${encodeURIComponent(value)}`)
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(data => {
            if (data.error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.error,
                    timer: 2000,
                    showConfirmButton: false
                });
                document.getElementById(`unit-${rowNumber}`).value = '';
                document.getElementById(`rate-${rowNumber}`).value = '';
                console.log(`fetchProductDetails: Error - ${data.error}`);
                return;
            }

            console.log(`fetchProductDetails: Received data for row ${rowNumber}:`, data);

            document.getElementById(`unit-${rowNumber}`).value = data.unit || '';
            document.getElementById(`rate-${rowNumber}`).value = data.tp || '';

            // Sync the other dropdown
            const otherType = type === 'code' ? 'name' : 'code';
            const otherSelect = document.getElementById(`product-${otherType}-${rowNumber}`);
            if (otherSelect) {
                let found = false;
                for (let i = 0; i < otherSelect.options.length; i++) {
                    if (otherSelect.options[i].value === (type === 'code' ? data.name : data.code)) {
                        otherSelect.selectedIndex = i;
                        found = true;
                        console.log(`fetchProductDetails: Synced ${otherType} dropdown to ${type === 'code' ? data.name : data.code}`);
                        break;
                    }
                }
                if (!found) {
                    console.warn(`fetchProductDetails: Option not found for ${otherType}: ${type === 'code' ? data.name : data.code}`);
                }
            } else {
                console.warn(`fetchProductDetails: ${otherType} dropdown not found for row ${rowNumber}`);
            }

            // Ensure product-code is set when selecting by name
            if (type === 'name') {
                const codeSelect = document.getElementById(`product-code-${rowNumber}`);
                if (codeSelect) {
                    let found = false;
                    for (let i = 0; i < codeSelect.options.length; i++) {
                        if (codeSelect.options[i].value === data.code) {
                            codeSelect.selectedIndex = i;
                            found = true;
                            console.log(`fetchProductDetails: Set product-code to ${data.code} for row ${rowNumber}`);
                            break;
                        }
                    }
                    if (!found) {
                        console.warn(`fetchProductDetails: Code option ${data.code} not found for row ${rowNumber}`);
                    }
                } else {
                    console.warn(`fetchProductDetails: product-code dropdown not found for row ${rowNumber}`);
                }
            }

            calculateAmount(rowNumber);
            
            // Only add new row if this is the last row and has a valid product
            const rows = document.querySelectorAll('#material_item tr');
            if (rowNumber === rows.length && value && value.trim() !== '') {
                addNewRow();
            }
            
            saveFormData();
            hasUserInteracted = true;
        })
        .catch(error => {
            console.error(`fetchProductDetails: Error fetching product details for row ${rowNumber}:`, error);
            document.getElementById(`unit-${rowNumber}`).value = '';
            document.getElementById(`rate-${rowNumber}`).value = '';
        });
}

function fetchPDetails(type, value) {
    if (!value) {
        console.log(`fetchPDetails: No value provided for type ${type}`);
        return;
    }

    console.log(`fetchPDetails: Fetching for value=${value}, type=${type}`);

    fetch(`?fetch_product=1&type=${type}&product_value=${encodeURIComponent(value)}`)
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(product => {
            if (product.error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: product.error,
                    timer: 2000,
                    showConfirmButton: false
                });
                console.log(`fetchPDetails: Error - ${product.error}`);
                return;
            }

            console.log(`fetchPDetails: Received data:`, product);

            if (type === 'code') {
                const nameSelect = document.getElementById('product-n');
                let found = false;
                for (let i = 0; i < nameSelect.options.length; i++) {
                    if (nameSelect.options[i].value === product.name) {
                        nameSelect.selectedIndex = i;
                        found = true;
                        console.log(`fetchPDetails: Set product-name to ${product.name}`);
                        break;
                    }
                }
                if (!found) {
                    console.warn(`fetchPDetails: Name option ${product.name} not found`);
                }
            } else if (type === 'name') {
                const codeSelect = document.getElementById('product-c');
                let found = false;
                for (let i = 0; i < codeSelect.options.length; i++) {
                    if (codeSelect.options[i].value === product.code) {
                        codeSelect.selectedIndex = i;
                        found = true;
                        console.log(`fetchPDetails: Set product-code to ${product.code}`);
                        break;
                    }
                }
                if (!found) {
                    console.warn(`fetchPDetails: Code option ${product.code} not found`);
                }
            }

            saveFormData();
            hasUserInteracted = true;
        })
        .catch(error => {
            console.error(`fetchPDetails: Error fetching product details:`, error);
        });
}

function calculateAmount(rowNumber) {
    const quantity = parseFloat(document.getElementById(`quantity-${rowNumber}`).value) || 0;
    const rate = parseFloat(document.getElementById(`rate-${rowNumber}`).value) || 0;

    const amount = quantity * rate;

    document.getElementById(`amount-${rowNumber}`).value = amount.toFixed(2);

    calculateTotalAmount();
    saveFormData();
    hasUserInteracted = true;
}

function calculateTotalAmount() {
    let totalAmount = 0;

    const rows = document.querySelectorAll('#material_item tr');
    rows.forEach((row, index) => {
        const amountField = document.getElementById(`amount-${index + 1}`);
        if (amountField) {
            const amount = parseFloat(amountField.value) || 0;
            totalAmount += amount;
        }
    });

    document.getElementById('total-amount').value = totalAmount.toFixed(2);
    calculateTotalCost();
}

function prepareFormData() {
    const form = document.querySelector('form');
    const rows = document.querySelectorAll('#material_item tr');

    // Remove existing hidden inputs
    document.querySelectorAll('input[type="hidden"][name^="rows["]').forEach(el => el.remove());

    rows.forEach((row, index) => {
        const productId = row.querySelector(`#product-code-${index + 1}`)?.value;
        if (productId && productId.trim() !== '') {
            const inputs = row.querySelectorAll('input:not([type="hidden"]), select');
            inputs.forEach(input => {
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = input.name;
                hiddenInput.value = input.value || '';
                form.appendChild(hiddenInput);
            });
            console.log(`prepareFormData: Added row ${index} with product_id=${productId}`);
        } else {
            console.log(`prepareFormData: Skipped row ${index} - no product_id`);
        }
    });

    // Log form data before submission
    const formData = new FormData(form);
    const formDataObj = {};
    formData.forEach((value, key) => {
        formDataObj[key] = value;
    });
    console.log(`prepareFormData: Form data to be submitted:`, formDataObj);
}

function calculateTotalCost() {
    const totalAmount = parseFloat(document.getElementById('total-amount').value) || 0;
    const labourCost = parseFloat(document.getElementById('labour-cost').value) || 0;
    const factoryOverheads = parseFloat(document.getElementById('factory-overheads').value) || 0;
    const machineCost = parseFloat(document.getElementById('machine-cost').value) || 0;
    const byProduct = parseFloat(document.getElementById('by-product').value) || 0;

    const totalCost = totalAmount + labourCost + factoryOverheads + machineCost - byProduct;
    document.getElementById('total-cost').value = totalCost.toFixed(2);

    updateAmountInWords(totalCost);
    saveFormData();
    hasUserInteracted = true;
}

function numberToWords(num) {
    const units = ["", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine"];
    const teens = ["Ten", "Eleven", "Twelve", "Thirteen", "Fourteen", "Fifteen", "Sixteen", "Seventeen", "Eighteen", "Nineteen"];
    const tens = ["", "Ten", "Twenty", "Thirty", "Forty", "Fifty", "Sixty", "Seventy", "Eighty", "Ninety"];

    if (num === 0) return "Zero";

    let words = "";

    if (Math.floor(num / 1000000) > 0) {
        words += numberToWords(Math.floor(num / 1000000)) + " Million ";
        num %= 1000000;
    }

    if (Math.floor(num / 1000) > 0) {
        words += numberToWords(Math.floor(num / 1000)) + " Thousand ";
        num %= 1000;
    }

    if (Math.floor(num / 100) > 0) {
        words += numberToWords(Math.floor(num / 100)) + " Hundred ";
        num %= 100;
    }

    if (num > 0) {
        if (words !== "") words += "and ";

        if (num < 10) words += units[num];
        else if (num >= 10 && num < 20) words += teens[num - 10];
        else {
            words += tens[Math.floor(num / 10)];
            if (num % 10 > 0) words += " " + units[num % 10];
        }
    }

    return words.trim();
}

function updateAmountInWords(totalCost) {
    const amountInWordsSpan = document.getElementById('amount-in-words');
    const amountInWords = numberToWords(Math.floor(totalCost)) + " Rupees";
    if (totalCost % 1 !== 0) {
        const cents = Math.round((totalCost % 1) * 100);
        amountInWords += " and " + numberToWords(cents) + " Cents";
    }
    amountInWordsSpan.textContent = amountInWords;
}

function remove(dropdownId) {
    const confirmReset = confirm("Are you sure you want to clear the selection?");
    if (!confirmReset) return; 

    const dropdown = document.getElementById(dropdownId);

    if (dropdown) {
        dropdown.selectedIndex = 0;
        saveFormData();
        hasUserInteracted = true;
        console.log(`remove: Cleared dropdown ${dropdownId}`);
    } else {
        console.error(`remove: Dropdown with ID "${dropdownId}" not found.`);
    }
}

function addname(dropdownId) {
    let promptMessage = "Enter a new value:";

    switch (dropdownId) {
        case "bom_type":
            promptMessage = "Enter a new BOM Type:";
            break;
        case "BOM_Conversion":
            promptMessage = "Enter a new BOM Conversion:";
            break;
        case "Production_of":
            promptMessage = "Enter a new Production of:";
            break;
        case "Production_type":
            promptMessage = "Enter a new Production Type:";
            break;
        case "SFG_Consumption":
            promptMessage = "Enter a new SFG Consumption:";
            break;
        case "Standard_Loss":
            promptMessage = "Enter a new Standard Loss:";
            break;
        case "Production_Unit":
            promptMessage = "Enter a new Production Unit:";
            break;
        case "Output_Size":
            promptMessage = "Enter a new Output Size:";
            break;
    }

    const value = prompt(promptMessage);
    
    if (value !== null && value.trim() !== "") {
        const dropdown = document.getElementById(dropdownId);
        
        let exists = false;
        for (let option of dropdown.options) {
            if (option.value === value) {
                exists = true;
                break;
            }
        }

        if (!exists) {
            const newOption = document.createElement("option");
            newOption.value = value;
            newOption.textContent = value;
            dropdown.appendChild(newOption);
        }

        dropdown.value = value;
        saveFormData();
        hasUserInteracted = true;
        console.log(`addname: Added ${value} to dropdown ${dropdownId}`);
    }
}

function labour() {
    isNavigatingViaActionButton = true;
    saveFormData();
    window.location.href = "labour.php";
}

function factory_overhead() {
    isNavigatingViaActionButton = true;
    saveFormData();
    window.location.href = "factory_overhead.php";
}

function mashine() {
    isNavigatingViaActionButton = true;
    saveFormData();
    window.location.href = "mashine.php";
}

function list() {
    isNavigatingViaActionButton = true;
    saveFormData();
    window.location.href = "list.php";
}

function saveData() {
    const form = document.querySelector('form');
    let isValid = true;
    let errorMessages = [];

    // Validate main form fields
    const requiredFields = ['bom_type', 'BOM_Conversion', 'product_code', 'product_name', 'Production_Unit'];
    requiredFields.forEach(field => {
        const element = document.querySelector(`[name="${field}"]`);
        if (element && !element.value) {
            element.style.borderColor = 'red';
            isValid = false;
            errorMessages.push(`${field.replace('_', ' ')} is required`);
            console.log(`saveData: Required field ${field} is empty`);
        } else if (element) {
            element.style.borderColor = '';
        }
    });

    // Validate material items
    const materialItems = document.querySelectorAll('#material_item tr');
    let hasValidItems = false;
    materialItems.forEach((row, index) => {
        const productId = row.querySelector(`#product-code-${index + 1}`)?.value;
        const quantity = parseFloat(row.querySelector(`#quantity-${index + 1}`)?.value) || 0;
        
        if (productId && productId.trim() !== '') {
            hasValidItems = true;
            row.querySelector(`#product-code-${index + 1}`).style.borderColor = '';
            
            if (quantity <= 0) {
                row.querySelector(`#quantity-${index + 1}`).style.borderColor = 'red';
                isValid = false;
                errorMessages.push(`Quantity must be greater than 0 for row ${index + 1}`);
            } else {
                row.querySelector(`#quantity-${index + 1}`).style.borderColor = '';
            }
            
            console.log(`saveData: Valid product_id=${productId} for row ${index + 1}`);
        } else {
            // Only mark as error if it's not the last empty row
            if (index !== materialItems.length - 1 || (productId && productId.trim() !== '')) {
                row.querySelector(`#product-code-${index + 1}`).style.borderColor = 'red';
                isValid = false;
                errorMessages.push(`Please select a product for row ${index + 1}`);
                console.log(`saveData: Invalid product_id for row ${index + 1}`);
            }
        }
    });

    if (!hasValidItems) {
        errorMessages.push('Please add at least one material item with a valid product');
        isValid = false;
        console.log(`saveData: No valid material items`);
    }

    if (!isValid) {
        Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            html: errorMessages.join('<br>'),
            showConfirmButton: true
        });
        console.log(`saveData: Form validation failed`);
        return;
    }

    sessionStorage.setItem('saveButtonClicked', 'true');
    prepareFormData();
    document.querySelector('form').submit();
    console.log(`saveData: Submitting form`);
}

function goToDashboard() {
    isNavigatingViaActionButton = true;
    saveFormData();
    window.location.href = "../../dashboard/dashboard.php";
}

function addData(fieldId) {
    const value = prompt("Enter value:");
    if (value !== null) {
        document.getElementById(fieldId).value = value;
        calculateTotalCost();
        saveFormData();
        hasUserInteracted = true;
        console.log(`addData: Set ${fieldId} to ${value}`);
    }
}

function deleteAllData() {
    // Prevent multiple confirmations
    if (isDeleting) return;
    isDeleting = true;
    
    const confirmed = confirm("Are you sure you want to clear all data?");
    if (!confirmed) {
        isDeleting = false;
        return;
    }

    const form = document.querySelector('form');
    form.reset();
    
    document.getElementById('job_no').value = <?php echo $newJobNo; ?>;
    
    const tbody = document.getElementById('material_item');
    while (tbody.children.length > 1) {
        tbody.removeChild(tbody.lastChild);
    }
    
    const firstRow = tbody.firstChild;
    if (firstRow) {
        firstRow.querySelectorAll('input').forEach(input => input.value = '');
        firstRow.querySelectorAll('select').forEach(select => select.selectedIndex = 0);
    }
    
    document.getElementById('total-amount').value = '0.00';
    document.getElementById('labour-cost').value = '0.00';
    document.getElementById('factory-overheads').value = '0.00';
    document.getElementById('machine-cost').value = '0.00';
    document.getElementById('by-product').value = '0.00';
    document.getElementById('total-cost').value = '0.00';
    document.getElementById('amount-in-words').textContent = '';
    
    rowCount = 1;
    sessionStorage.removeItem('billOfMaterialFormData');
    sessionStorage.setItem('saveButtonClicked', 'true');
    hasUserInteracted = false;
    isDeleting = false; // Reset the flag
    console.log(`deleteAllData: Form reset`);
}

function printPage() {
    window.print();
}

if (window.location.href.indexOf('success=1') > -1) {
    history.replaceState(null, '', window.location.pathname);
    
    Swal.fire({
        icon: 'success',
        title: 'Success!',
        text: '<?php echo $successMessage; ?>',
        showConfirmButton: true
    });
}
</script>
</body>
</html>