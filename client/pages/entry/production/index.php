<?php
session_start();

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', 'C:\wamp64\logs\php_error.log');

require_once('../../../../server/config/config.php');

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

try {
    $query = "SELECT DISTINCT job_no FROM bill_material ORDER BY job_no";
    $jobNumbers = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error fetching job numbers: ' . $e->getMessage()]);
    exit;
}

try {
    $lastserial_no = $conn->query("SELECT MAX(serial_no) as serial_no FROM production_assembly")->fetch(PDO::FETCH_ASSOC);
    $newserial_no = ($lastserial_no['serial_no'] ?? 0) + 1;
} catch (PDOException $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error fetching serial number: ' . $e->getMessage()]);
    exit;
}

if (isset($_GET['job_no'])) {
    try {
        $job_no = filter_var($_GET['job_no'], FILTER_SANITIZE_SPECIAL_CHARS);
        $query = "
            SELECT 
                bm.job_no,
                bm.product_code, 
                bm.product_name, 
                bm.production_unit, 
                bm.total_cost,
                bm.labour_cost,
                bm.factory_overheads,
                bm.machine_cost
            FROM bill_material bm
            WHERE bm.job_no = ?
        ";
        $stmt = $conn->prepare($query);
        $stmt->execute([$job_no]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: application/json');
        ob_clean();
        echo json_encode($items ?: []);
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        http_response_code(500);
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Error fetching items: ' . $e->getMessage()]);
    }
    exit;
}

if (isset($_GET['process_components'])) {
    try {
        $job_no = filter_var($_GET['process_components'], FILTER_SANITIZE_SPECIAL_CHARS);
        $query = "
            SELECT 
                job_no,
                product_id,
                product_name,
                quantity,
                unit,
                rate,
                amount
            FROM material_item
            WHERE job_no = ?
            ORDER BY id
        ";
        $stmt = $conn->prepare($query);
        $stmt->execute([$job_no]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: application/json');
        ob_clean();
        echo json_encode($items ?: []);
    } catch (odalException $e) {
        header('Content-Type: application/json');
        http_response_code(500);
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Error fetching process components: ' . $e->getMessage()]);
    }
    exit;
}

// Delete record
if (isset($_GET['delete_serial_no'])) {
    try {
        $serial_no = filter_var($_GET['delete_serial_no'], FILTER_VALIDATE_INT);
        $conn->beginTransaction();

        // Delete from production_assembly (cascading deletes will handle finished_product and process_component)
        $stmt = $conn->prepare("DELETE FROM production_assembly WHERE serial_no = ?");
        $stmt->execute([$serial_no]);

        $conn->commit();
        header('Content-Type: application/json');
        ob_clean();
        echo json_encode(['success' => true, 'message' => 'Record deleted successfully']);
    } catch (Exception $e) {
        $conn->rollBack();
        header('Content-Type: application/json');
        http_response_code(500);
        ob_clean();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input || !isset($input['csrf_token']) || $input['csrf_token'] !== $_SESSION['csrf_token']) {
            throw new Exception('Invalid CSRF token');
        }

        if (!$input) {
            throw new Exception('Invalid input data');
        }

        $required_fields = ['serial_no', 'date', 'inventory_location', 'job_no'];
        foreach ($required_fields as $field) {
            if (empty($input[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        $conn->beginTransaction();

        // Insert into production_assembly
        $stmt = $conn->prepare("
            INSERT INTO production_assembly (
                serial_no, date, inventory_location, job_no, employee_reference, remarks,
                total_amount_process_components, labour_cost, P_Outsource_to_party, factory_overheads,
                input_account_to_credited, material_cost, total_cost, outsourcingCharges
            ) VALUES (
                :serial_no, :date, :inventory_location, :job_no, :employee_reference, :remarks,
                :total_amount_process_components, :labour_cost, :P_Outsource_to_party, :factory_overheads,
                :input_account_to_credited, :material_cost, :total_cost, :outsourcingCharges
            )
        ");
        $stmt->execute([
            'serial_no' => filter_var($input['serial_no'], FILTER_VALIDATE_INT),
            'date' => filter_var($input['date'], FILTER_SANITIZE_SPECIAL_CHARS),
            'inventory_location' => filter_var($input['inventory_location'], FILTER_SANITIZE_SPECIAL_CHARS),
            'job_no' => filter_var($input['job_no'], FILTER_SANITIZE_SPECIAL_CHARS),
            'employee_reference' => filter_var($input['employee_reference'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS),
            'remarks' => filter_var($input['remarks'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS),
            'total_amount_process_components' => filter_var($input['total_amount_process_components'] ?? 0, FILTER_VALIDATE_FLOAT),
            'labour_cost' => filter_var($input['labour_cost'] ?? 0, FILTER_VALIDATE_FLOAT),
            'P_Outsource_to_party' => filter_var($input['P_Outsource_to_party'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS),
            'factory_overheads' => filter_var($input['factory_overheads'] ?? 0, FILTER_VALIDATE_FLOAT),
            'input_account_to_credited' => filter_var($input['input_account_to_credited'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS),
            'material_cost' => filter_var($input['material_cost'] ?? 0, FILTER_VALIDATE_FLOAT),
            'total_cost' => filter_var($input['total_cost'] ?? 0, FILTER_VALIDATE_FLOAT),
            'outsourcingCharges' => filter_var($input['outsourcingCharges'] ?? 0, FILTER_VALIDATE_FLOAT),
        ]);

        $production_assembly_id = $conn->lastInsertId();

        // Insert into finished_product
        if (!empty($input['finished_product'])) {
            $finishedProducts = json_decode($input['finished_product'], true);
            foreach ($finishedProducts as $product) {
                $stmt = $conn->prepare("
                    INSERT INTO finished_product (
                        production_assembly_id, job_no, product_code, product_name, quantity, production_unit, rate, amount
                    ) VALUES (
                        :production_assembly_id, :job_no, :product_code, :product_name, :quantity, :production_unit, :rate, :amount
                    )
                ");
                $stmt->execute([
                    'production_assembly_id' => $production_assembly_id,
                    'job_no' => filter_var($input['job_no'], FILTER_SANITIZE_SPECIAL_CHARS),
                    'product_code' => filter_var($product['product_code'] ?? null, FILTER_SANITIZE_SPECIAL_CHARS),
                    'product_name' => filter_var($product['product_name'], FILTER_SANITIZE_SPECIAL_CHARS),
                    'quantity' => filter_var($product['quantity'], FILTER_VALIDATE_FLOAT),
                    'production_unit' => filter_var($product['unit'], FILTER_SANITIZE_SPECIAL_CHARS),
                    'rate' => filter_var($product['rate'], FILTER_VALIDATE_FLOAT),
                    'amount' => filter_var($product['amount'], FILTER_VALIDATE_FLOAT),
                ]);
            }
        }

        // Insert into material_item for new process components
        if (!empty($input['process_components'])) {
            $processComponents = json_decode($input['process_components'], true);
            foreach ($processComponents as $component) {
                if (strpos($component['product_id'], 'NEW-PC-') === 0) {
                    $stmt = $conn->prepare("
                        INSERT INTO material_item (
                            job_no, product_id, product_name, quantity, unit, rate, amount
                        ) VALUES (
                            :job_no, :product_id, :product_name, :quantity, :unit, :rate, :amount
                        )
                    ");
                    $stmt->execute([
                        'job_no' => filter_var($input['job_no'], FILTER_SANITIZE_SPECIAL_CHARS),
                        'product_id' => filter_var($component['product_id'], FILTER_SANITIZE_SPECIAL_CHARS),
                        'product_name' => filter_var($component['product_name'], FILTER_SANITIZE_SPECIAL_CHARS),
                        'quantity' => filter_var($component['quantity'], FILTER_VALIDATE_FLOAT),
                        'unit' => filter_var($component['unit'], FILTER_SANITIZE_SPECIAL_CHARS),
                        'rate' => filter_var($component['rate'], FILTER_VALIDATE_FLOAT),
                        'amount' => filter_var($component['amount'], FILTER_VALIDATE_FLOAT),
                    ]);
                }
            }
        }

        // Insert into process_component
        if (!empty($input['process_components'])) {
            $processComponents = json_decode($input['process_components'], true);
            foreach ($processComponents as $component) {
                $stmt = $conn->prepare("
                    INSERT INTO process_component (
                        production_assembly_id, job_no, product_id, product_name, quantity, unit, rate, amount
                    ) VALUES (
                        :production_assembly_id, :job_no, :product_id, :product_name, :quantity, :unit, :rate, :amount
                    )
                ");
                $stmt->execute([
                    'production_assembly_id' => $production_assembly_id,
                    'job_no' => filter_var($input['job_no'], FILTER_SANITIZE_SPECIAL_CHARS),
                    'product_id' => filter_var($component['product_id'], FILTER_SANITIZE_SPECIAL_CHARS),
                    'product_name' => filter_var($component['product_name'], FILTER_SANITIZE_SPECIAL_CHARS),
                    'quantity' => filter_var($component['quantity'], FILTER_VALIDATE_FLOAT),
                    'unit' => filter_var($component['unit'], FILTER_SANITIZE_SPECIAL_CHARS),
                    'rate' => filter_var($component['rate'], FILTER_VALIDATE_FLOAT),
                    'amount' => filter_var($component['amount'], FILTER_VALIDATE_FLOAT),
                ]);
            }
        }

        $conn->commit();
        
        header('Content-Type: application/json');
        ob_clean();
        echo json_encode([
            'success' => true, 
            'message' => 'Data saved successfully',
            'redirect' => $_SERVER['PHP_SELF']
        ]);
        exit;
        
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        header('Content-Type: application/json');
        http_response_code(500);
        ob_clean();
        echo json_encode([
            'success' => false, 
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production & Assembly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://kit.fontawesome.com/343741ebda.js" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            scroll-behavior: smooth;
        }
        label {
            font-weight: 600;
        }
        th, td {
            text-align: left;
            border: 1px solid black;
            padding: 8px;
        }
        input[type="number"] {
            width: 100%;
        }
        .error-message {
            background-color: #fee2e2;
            border: 1px solid #ef4444;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 4px;
        }
    </style>
</head>
<body class="flex flex-col items-center py-[20px]">
    <div class="bg-white p-[20px] flex flex-col gap-[20px] rounded-[5px] w-[800px] items-center">
        <h1 class="font-semibold text-[24px]">Production & Assembly</h1>
        <form id="productionForm" action="" method="POST" class="flex justify-center flex-wrap gap-[30px] items-center">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="flex justify-center items-center gap-[20px]">
                <button type="button" class="bg-gray-500 py-[8px] px-[15px] rounded-[5px] text-white"><a href="list.php">List</a></button>
                <button type="button" class="bg-green-600 py-[8px] px-[15px] rounded-[5px] text-white" onclick="addRow()">Add</button>
                <button type="submit" class="bg-green-700 py-[8px] px-[15px] rounded-[5px] text-white">Save</button>
                <button type="button" class="bg-red-600 py-[8px] px-[15px] rounded-[5px] text-white" onclick="deleteRecord()">Delete</button>
                <button type="button" class="bg-yellow-400 py-[8px] px-[15px] rounded-[5px] text-white" onclick="printPage()">Print</button>
                <button type="button" class="bg-red-600 py-[8px] px-[15px] rounded-[5px] text-white" onclick="downloadPDF()">PDF</button>
            </div>

            <div class="w-[300px]">
                <label for="serial_no">Serial No</label><br>
                <input type="number" name="serial_no" placeholder="Enter Serial No" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]" value="<?php echo htmlspecialchars($newserial_no); ?>" readonly>
            </div>

            <div class="w-[300px]">
                <label for="date">Date</label><br>
                <input type="date" name="date" id="date" placeholder="Enter Date" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]" required>
            </div>

            <div class="w-[300px]">
                <label for="inventory_location">Inventory Location</label><br>
                <select name="inventory_location" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]" required>
                    <option value="Inventory Location" selected disabled>Inventory Location</option>
                    <option value="Inventory Location 1">Inventory Location 1</option>
                    <option value="Inventory Location 2">Inventory Location 2</option>
                    <option value="Inventory Location 3">Inventory Location 3</option>
                </select>
            </div>

            <div class="w-[300px]">
                <label for="job_no">Job No & Description</label><br>
                <select id="job_no" name="job_no" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]" required>
                    <option value="">Select Job No</option>
                    <?php foreach ($jobNumbers as $job): ?>
                        <option value="<?= htmlspecialchars($job['job_no']) ?>"><?= htmlspecialchars($job['job_no']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="w-[300px]">
                <label for="employee_reference">Employee Reference</label><br>
                <select name="employee_reference" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]">
                    <option value="Employee Reference" selected disabled>Employee Reference</option>
                    <option value="Employee Reference 1">Employee Reference 1</option>
                    <option value="Employee Reference 2">Employee Reference 2</option>
                    <option value="Employee Reference 3">Employee Reference 3</option>
                </select>
            </div>

            <div class="w-[300px]">
                <label for="remarks">Remarks</label><br>
                <textarea name="remarks" id="remarks" placeholder="Enter Remarks" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[70px] mt-[5px] rounded-[5px]"></textarea>
            </div>

            <!-- Finished Product Table -->
            <div class="bg-white p-[20px] flex flex-col gap-[20px] rounded-[5px] w-[800px] items-center justify-center">
                <h1 class="font-semibold text-[24px]">Finished Product</h1>
                <table id="product_table" class="w-full">
                    <thead>
                        <tr>
                            <th class="px-4 bg-white py-2">Sr No.</th>
                            <th class="px-4 bg-white py-2">Job No & Description No.</th>
                            <th class="px-4 bg-white py-2">Item Code</th>
                            <th class="px-4 bg-white py-2">Item Name</th>
                            <th class="px-4 bg-white py-2">Quantity</th>
                            <th class="px-4 bg-white py-2">Unit</th>
                            <th class="px-4 bg-white py-2">Rate</th>
                            <th class="px-4 bg-white py-2">Amount</th>
                        </tr>
                    </thead>
                    <tbody id="product_body"></tbody>
                </table>
            </div>

            <!-- Process Components Table -->
            <div class="bg-white p-[20px] flex flex-col gap-[20px] rounded-[5px] w-[800px] items-center justify-center">
                <h1 class="font-semibold text-[24px]">Process Components</h1>
                <table id="process_table" class="w-full">
                    <thead>
                        <tr>
                            <th class="px-4 bg-white py-2">Sr No.</th>
                            <th class="px-4 bg-white py-2">Job No & Description No.</th>
                            <th class="px-4 bg-white py-2">Item Code</th>
                            <th class="px-4 bg-white py-2">Item Name</th>
                            <th class="px-4 bg-white py-2">Quantity</th>
                            <th class="px-4 bg-white py-2">Unit</th>
                            <th class="px-4 bg-white py-2">Rate</th>
                            <th class="px-4 bg-white py-2">Amount</th>
                        </tr>
                    </thead>
                    <tbody id="process_body"></tbody>
                </table>
            </div>

            <div class="w-[300px]">
                <label for="total_amount_process_components">Total Amount of Process Components</label><br>
                <input type="number" name="total_amount_process_components" placeholder="Enter total Amount of Process Components" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]" readonly>
            </div>

            <div class="w-[300px]">
                <label for="labour_cost">Labour Cost</label><br>
                <input type="number" name="labour_cost" placeholder="Enter Labour Cost" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]" readonly>
            </div>

            <div class="w-[300px]">
                <label for="P_Outsource_to_party">Production Outsource to Party</label><br>
                <select name="P_Outsource_to_party" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]">
                    <option value="Production Outsource to Party" selected disabled>Production Outsource to Party</option>
                    <option value="Production Outsource to Party 1">Production Outsource to Party 1</option>
                    <option value="Production Outsource to Party 2">Production Outsource to Party 2</option>
                    <option value="Production Outsource to Party 3">Production Outsource to Party 3</option>
                </select>
            </div>

            <div class="w-[300px]">
                <label for="factory_overheads">Factory Overhead</label><br>
                <input type="number" name="factory_overheads" placeholder="Enter Factory Overhead" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]" readonly>
            </div>

            <div class="w-[300px]">
                <label for="input_account_to_credited">Input Account to be Credited</label><br>
                <select name="input_account_to_credited" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]">
                    <option value="Input Account to be Credited" selected disabled>Input Account to be Credited</option>
                    <option value="Input Account to be Credited 1">Input Account to be Credited 1</option>
                    <option value="Input Account to be Credited 2">Input Account to be Credited 2</option>
                    <option value="Input Account to be Credited 3">Input Account to be Credited 3</option>
                </select>
            </div>

            <div class="w-[300px]">
                <label for="material_cost">Material Cost</label><br>
                <input type="number" name="material_cost" placeholder="Enter Material Cost" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]" readonly>
            </div>

            <div class="w-[300px]">
                <label for="total_cost">Total Cost of Production</label><br>
                <input type="number" name="total_cost" placeholder="Enter Total Cost of Production" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]" readonly>
            </div>

            <div class="w-[300px]">
                <label for="outsourcingCharges">Outsourcing Charges</label><br>
                <input type="number" name="outsourcingCharges" placeholder="Enter Outsourcing Charges" class="border-gray-400 border-[1px] px-[5px] w-[300px] h-[35px] mt-[5px] rounded-[5px]">
            </div>

            <!-- Submit Button -->
            <div class="w-full flex justify-center">
                <button type="submit" class="bg-blue-500 py-[8px] px-[15px] rounded-[5px] text-white">Submit</button>
            </div>
        </form>
    </div>

    <!-- Footer Buttons -->
    <div class="flex justify-center items-center gap-[20px] mt-4">
        <button type="button" class="bg-gray-500 py-[8px] px-[15px] rounded-[5px] text-white"><a href="../../dashboard/dashboard.php"><i class="fa-solid fa-arrow-left mr-[5px]"></i>Back to Dashboard</a></button>
        <button class="flex justify-center items-center h-[50px] w-[50px] bg-green-700 rounded-full text-white" onclick="printPage()"><i class="fa-solid fa-print"></i></button>
        <button class="flex justify-center items-center h-[50px] w-[50px] bg-green-600 rounded-full text-white" onclick="sendWhatsApp()"><i class="fa-brands fa-whatsapp text-xl"></i></button>
        <button class="flex justify-center items-center h-[50px] w-[50px] bg-yellow-400 rounded-full text-white" onclick="sendSMS()"><i class="fa-solid fa-comment"></i></button>
        <button class="flex justify-center items-center h-[50px] w-[50px] bg-red-700 rounded-full text-white" onclick="downloadPDF()"><i class="fa-solid fa-file-pdf"></i></button>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            initPage();
            setupEventListeners();
            setupCalculationListeners();
            setupQuantitySync();
        });

        function initPage() {
            const dateInput = document.getElementById('date');
            const today = new Date().toISOString().split('T')[0];
            dateInput.value = today;
            dateInput.setAttribute('value', today);
        }

        function setupEventListeners() {
            document.getElementById('job_no').addEventListener('change', handleJobNoChange);
            
            document.addEventListener('input', function(e) {
                if (e.target.classList.contains('quantity')) {
                    updateRowCalculations(e.target);
                    updateCostCalculations();
                }
            });
            
            document.querySelector('input[name="outsourcingCharges"]').addEventListener('input', updateCostCalculations);
            
            document.getElementById('productionForm').addEventListener('submit', handleFormSubmit);
        }

        function setupCalculationListeners() {
            document.getElementById('process_body').addEventListener('input', function(e) {
                if (e.target.classList.contains('quantity')) {
                    updateCostCalculations();
                }
            });
        }

        function setupQuantitySync() {
            const productTable = document.getElementById('product_body');
            const processTable = document.getElementById('process_body');

            productTable.addEventListener('input', function(e) {
                if (e.target.classList.contains('quantity')) {
                    const newQuantity = e.target.value;
                    const processQuantityInputs = processTable.querySelectorAll('.quantity');
                    processQuantityInputs.forEach(input => {
                        input.value = newQuantity;
                        updateRowCalculations(input); 
                    });
                }
            });

            processTable.addEventListener('input', function(e) {
                if (e.target.classList.contains('quantity')) {
                    updateRowCalculations(e.target);
                }
            });
        }

        function handleJobNoChange() {
            const job_no = this.value;
            if (!job_no) {
                document.getElementById('product_body').innerHTML = '';
                document.getElementById('process_body').innerHTML = '';
                return;
            }

            document.getElementById('product_body').innerHTML = '<tr}><td colspan="8" class="text-center">Loading...</td></tr>';
            document.getElementById('process_body').innerHTML = '<tr><td colspan="8" class="text-center">Loading...</td></tr>';

            Promise.all([
                fetch(`?job_no=${encodeURIComponent(job_no)}`, { headers: { 'Accept': 'application/json' } }).then(response => {
                    if (!response.ok) throw new Error(`Failed to fetch products: ${response.statusText}`);
                    return response.text().then(text => {
                        console.log('Raw product response:', text);
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            throw new Error(`Invalid JSON response for products: ${text}`);
                        }
                    });
                }),
                fetch(`?process_components=${encodeURIComponent(job_no)}`, { headers: { 'Accept': 'application/json' } }).then(response => {
                    if (!response.ok) throw new Error(`Failed to fetch process components: ${response.statusText}`);
                    return response.text().then(text => {
                        console.log('Raw process components response:', text);
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            throw new Error(`Invalid JSON response for process components: ${text}`);
                        }
                    });
                })
            ])
                .then(([productData, processData]) => {
                    populateProductTable(productData);
                    populateProcessTable(processData);
                    updateCostCalculations();
                })
                .catch(error => {
                    console.error('Error fetching job data:', error);
                    showError(error.message || 'Error loading job data. Please try again.');
                    document.getElementById('product_body').innerHTML = '<tr><td colspan="8" class="text-center">No data found</td></tr>';
                    document.getElementById('process_body').innerHTML = '<tr><td colspan="8" class="text-center">No data found</td></tr>';
                });
        }

        function populateProductTable(data) {
            const tableBody = document.getElementById('product_body');
            tableBody.innerHTML = '';

            if (!data || data.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="8" class="text-center">No products found</td></tr>';
                return;
            }

            data.forEach((item, index) => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${item.job_no || 'N/A'}</td>
                    <td>${item.product_code || 'N/A'}</td>
                    <td>${item.product_name || 'N/A'}</td>
                    <td>
                        <input type="number" class="quantity" 
                               data-rate="${item.total_cost || 0}"
                               data-labour-cost="${item.labour_cost || 0}"
                               data-factory-overheads="${item.factory_overheads || 0}"
                               data-machine-cost="${item.machine_cost || 0}"
                               value="0" min="0">
                    </td>
                    <td>${item.production_unit || 'N/A'}</td>
                    <td class="rate">${item.total_cost || 0}</td>
                    <td class="amount">0</td>
                `;
                tableBody.appendChild(row);
            });
        }

        function populateProcessTable(data) {
            const tableBody = document.getElementById('process_body');
            tableBody.innerHTML = '';

            if (!data || data.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="8" class="text-center">No process components found</td></tr>';
                return;
            }

            data.forEach((item, index) => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${item.job_no || 'N/A'}</td>
                    <td>${item.product_id || 'N/A'}</td>
                    <td>${item.product_name || 'N/A'}</td>
                    <td>
                        <input type="number" class="quantity" 
                               data-rate="${item.rate || 0}"
                               value="0" min="0">
                    </td>
                    <td>${item.unit || 'N/A'}</td>
                    <td class="rate">${item.rate || 0}</td>
                    <td class="amount">${item.amount || 0}</td>
                `;
                tableBody.appendChild(row);
            });

            document.querySelectorAll('#process_body .quantity').forEach(input => {
                updateRowCalculations(input);
            });
        }

        function addRow() {
            const productTable = document.getElementById('product_body');
            const processTable = document.getElementById('process_body');
            const jobNo = document.getElementById('job_no').value;

            if (!jobNo) {
                showError('Please select a Job No first');
                return;
            }

            const productRowCount = productTable.querySelectorAll('tr').length + 1;
            const productRow = document.createElement('tr');
            productRow.innerHTML = `
                <td>${productRowCount}</td>
                <td>${jobNo}</td>
                <td>NEW-${productRowCount}</td>
                <td>New Product ${productRowCount}</td>
                <td>
                    <input type="number" class="quantity" 
                           data-rate="0"
                           data-labour-cost="0"
                           data-factory-overheads="0"
                           data-machine-cost="0"
                           value="0" min="0">
                </td>
                <td>Unit</td>
                <td class="rate">0</td>
                <td class="amount">0</td>
            `;
            productTable.appendChild(productRow);

            const processRowCount = processTable.querySelectorAll('tr').length + 1;
            const processRow = document.createElement('tr');
            processRow.innerHTML = `
                <td>${processRowCount}</td>
                <td>${jobNo}</td>
                <td>NEW-PC-${processRowCount}</td>
                <td>New Component ${processRowCount}</td>
                <td>
                    <input type="number" class="quantity" 
                           data-rate="0"
                           value="0" min="0">
                </td>
                <td>Unit</td>
                <td class="rate">0</td>
                <td class="amount">0</td>
            `;
            processTable.appendChild(processRow);

            updateCostCalculations();
        }

        function updateRowCalculations(input) {
            const quantity = parseFloat(input.value) || 0;
            const rate = parseFloat(input.dataset.rate) || 0;
            const row = input.closest('tr');
            
            if (row) {
                const amountCell = row.querySelector('.amount');
                if (amountCell) {
                    amountCell.textContent = (quantity * rate).toFixed(2);
                }
            }
        }

        function updateCostCalculations() {
            const productInputs = document.querySelectorAll('#product_body .quantity');
            const processInputs = document.querySelectorAll('#process_body .quantity');
            
            let processComponentsTotal = 0;
            let finishedProductTotal = 0;
            let totalLabourCost = 0;
            let totalFactoryOverheads = 0;
            let totalMachineCost = 0;

            productInputs.forEach(input => {
                const quantity = parseFloat(input.value) || 0;
                const rate = parseFloat(input.dataset.rate) || 0;
                
                finishedProductTotal += quantity * rate;
                
                totalLabourCost += quantity * (parseFloat(input.dataset.labourCost) || 0);
                totalFactoryOverheads += quantity * (parseFloat(input.dataset.factoryOverheads) || 0);
                totalMachineCost += quantity * (parseFloat(input.dataset.machineCost) || 0);
            });

            processInputs.forEach(input => {
                const quantity = parseFloat(input.value) || 0;
                const rate = parseFloat(input.dataset.rate) || 0;
                processComponentsTotal += quantity * rate;
            });

            const outsourcingCharges = parseFloat(document.querySelector('input[name="outsourcingCharges"]').value) || 0;

            setFormValue('total_amount_process_components', processComponentsTotal);
            setFormValue('labour_cost', totalLabourCost);
            setFormValue('factory_overheads', totalFactoryOverheads);
            setFormValue('material_cost', totalMachineCost);
            
            const totalCost = processComponentsTotal + totalLabourCost + totalFactoryOverheads + totalMachineCost + outsourcingCharges;
            setFormValue('total_cost', totalCost);
        }

        function setFormValue(name, value) {
            const element = document.querySelector(`[name="${name}"]`);
            if (element) {
                element.value = value.toFixed(2);
            }
        }

        function handleFormSubmit(e) {
            e.preventDefault();
            
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;

            const formData = {
                csrf_token: document.querySelector('input[name="csrf_token"]').value,
                serial_no: document.querySelector('input[name="serial_no"]').value,
                date: document.querySelector('input[name="date"]').value,
                inventory_location: document.querySelector('select[name="inventory_location"]').value,
                job_no: document.querySelector('select[name="job_no"]').value,
                employee_reference: document.querySelector('select[name="employee_reference"]').value,
                remarks: document.querySelector('textarea[name="remarks"]').value,
                total_amount_process_components: document.querySelector('input[name="total_amount_process_components"]').value,
                labour_cost: document.querySelector('input[name="labour_cost"]').value,
                P_Outsource_to_party: document.querySelector('select[name="P_Outsource_to_party"]').value,
                factory_overheads: document.querySelector('input[name="factory_overheads"]').value,
                input_account_to_credited: document.querySelector('select[name="input_account_to_credited"]').value,
                material_cost: document.querySelector('input[name="material_cost"]').value,
                total_cost: document.querySelector('input[name="total_cost"]').value,
                outsourcingCharges: document.querySelector('input[name="outsourcingCharges"]').value,
                finished_product: JSON.stringify(collectTableData('#product_body')),
                process_components: JSON.stringify(collectTableData('#process_body'))
            };

            // Validate required fields
            if (!formData.job_no || !formData.date || !formData.inventory_location) {
                showError('Please fill in all required fields');
                submitBtn.innerHTML = originalBtnText;
                submitBtn.disabled = false;
                return;
            }

            submitFormData(formData)
                .finally(() => {
                    submitBtn.innerHTML = originalBtnText;
                    submitBtn.disabled = false;
                });
        }

        function collectTableData(tableId) {
            const rows = document.querySelectorAll(`${tableId} tr`);
            const data = [];
            const jobNo = document.getElementById('job_no').value;

            rows.forEach(row => {
                if (row.cells.length < 8) return;

                const isProductTable = tableId === '#product_body';
                const quantityInput = row.querySelector('.quantity');

                data.push({
                    product_id: isProductTable ? '' : row.cells[2].textContent.trim(),
                    product_code: isProductTable ? row.cells[2].textContent.trim() : row.cells[2].textContent.trim(),
                    product_name: row.cells[3].textContent.trim(),
                    quantity: parseFloat(quantityInput.value) || 0,
                    unit: row.cells[5].textContent.trim(),
                    production_unit: row.cells[5].textContent.trim(),
                    rate: parseFloat(row.querySelector('.rate').textContent) || 0,
                    amount: parseFloat(row.querySelector('.amount').textContent) || 0,
                    job_no: jobNo
                });
            });

            return data;
        }

        function submitFormData(formData) {
            return fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            })
                .then(response => {
                    if (!response.ok) throw new Error(`Network response was not ok: ${response.statusText}`);
                    return response.text().then(text => {
                        console.log('Raw form submission response:', text);
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            throw new Error(`Invalid JSON response for form submission: ${text}`);
                        }
                    });
                })
                .then(data => {
                    if (data.success) {
                        alert('Data saved successfully!');
                        window.location.reload();
                    } else {
                        throw new Error(data.message || 'Failed to save data');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError(error.message || 'An error occurred. Please try again.');
                });
        }

        function deleteRecord() {
            const serialNo = document.querySelector('input[name="serial_no"]').value;
            if (!serialNo) {
                showError('No record selected for deletion');
                return;
            }

            if (!confirm('Are you sure you want to delete this record?')) {
                return;
            }

            fetch(`?delete_serial_no=${encodeURIComponent(serialNo)}`, { headers: { 'Accept': 'application/json' } })
                .then(response => {
                    if (!response.ok) throw new Error(`Failed to delete record: ${response.statusText}`);
                    return response.text().then(text => {
                        console.log('Raw delete response:', text);
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            throw new Error(`Invalid JSON response for delete: ${text}`);
                        }
                    });
                })
                .then(data => {
                    if (data.success) {
                        alert('Record deleted successfully!');
                        window.location.reload();
                    } else {
                        throw new Error(data.message || 'Failed to delete record');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError(error.message || 'An error occurred while deleting the record.');
                });
        }

        function showError(message) {
            const existingError = document.getElementById('error-message');
            if (existingError) {
                existingError.remove();
            }

            const errorDiv = document.createElement('div');
            errorDiv.id = 'error-message';
            errorDiv.className = 'error-message';
            errorDiv.innerHTML = `
                <strong class="font-bold">Error!</strong>
                <span class="block sm:inline">${message}</span>
                <span class="absolute top-0 bottom-0 right-0 px-4 py-3 cursor-pointer">
                    <svg class="fill-current h-6 w-6 text-red-500" role="button" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                        <title>Close</title>
                        <path d="M14.348 14.849a1.2 1.2 0 0 1-1.697 0L10 11.819l-2.651 3.029a1.2 1.2 0 1 1-1.697-1.697l2.758-3.15-2.759-3.152a1.2 1.2 0 1 1 1.697-1.697L10 8.183l2.651-3.031a1.2 1.2 0 1 1 1.697 1.697l-2.758 3.152 2.758 3.15a1.2 1.2 0 0 1 0 1.698z"/>
                    </svg>
                </span>
            `;

            errorDiv.querySelector('svg').addEventListener('click', () => {
                errorDiv.remove();
            });

            const form = document.getElementById('productionForm');
            form.insertBefore(errorDiv, form.firstChild);
        }

        function sendWhatsApp() {
            let phoneNumber = "+923000098765";
            let message = "Hello! How are you?";
            let url = `https://wa.me/${phoneNumber}?text=${encodeURIComponent(message)}`;
            window.open(url, "_blank");
        }

        function sendSMS() {
            let phoneNumber = "+923000098765";
            let message = "test message!";
            window.location.href = `sms:${phoneNumber}?body=${encodeURIComponent(message)}`;
        }

        function printPage() {
            window.print();
        }

        function downloadPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.setFontSize(18);
            doc.text('Production & Assembly Report', 20, 20);
            
            doc.setFontSize(12);
            doc.text(`Serial No: ${document.querySelector('input[name="serial_no"]').value}`, 20, 30);
            doc.text(`Date: ${document.querySelector('input[name="date"]').value}`, 20, 40);
            doc.text(`Job No: ${document.querySelector('select[name="job_no"]').value}`, 20, 50);
            
            doc.text('Finished Products', 20, 60);
            let y = 70;
            const productRows = document.querySelectorAll('#product_body tr');
            productRows.forEach(row => {
                const cells = row.cells;
                if (cells.length >= 8) {
                    doc.text(`${cells[0].textContent}. ${cells[3].textContent}: ${cells[4].querySelector('input').value} ${cells[5].textContent} @ ${cells[6].textContent} = ${cells[7].textContent}`, 20, y);
                    y += 10;
                }
            });

            doc.text('Process Components', 20, y + 10);
            y += 20;
            const processRows = document.querySelectorAll('#process_body tr');
            processRows.forEach(row => {
                const cells = row.cells;
                if (cells.length >= 8) {
                    doc.text(`${cells[0].textContent}. ${cells[3].textContent}: ${cells[4].querySelector('input').value} ${cells[5].textContent} @ ${cells[6].textContent} = ${cells[7].textContent}`, 20, y);
                    y += 10;
                }
            });

            // Summary
            y += 10;
            doc.text(`Total Process Components: ${document.querySelector('input[name="total_amount_process_components"]').value}`, 20, y);
            doc.text(`Labour Cost: ${document.querySelector('input[name="labour_cost"]').value}`, 20, y + 10);
            doc.text(`Factory Overheads: ${document.querySelector('input[name="factory_overheads"]').value}`, 20, y + 20);
            doc.text(`Material Cost: ${document.querySelector('input[name="material_cost"]').value}`, 20, y + 30);
            doc.text(`Total Cost: ${document.querySelector('input[name="total_cost"]').value}`, 20, y + 40);

            doc.save('production_assembly_report.pdf');
        }
    </script>
</body>
</html>