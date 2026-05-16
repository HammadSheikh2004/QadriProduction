<?php
session_start();

require_once('../../../../server/config/config.php');

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function fetchJobData($conn, $job_no) {
    $data = [];
    
    $stmt = $conn->prepare("SELECT * FROM production_assembly WHERE job_no = ?");
    $stmt->execute([$job_no]);
    $data['production_assembly'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $conn->prepare("SELECT * FROM finished_product WHERE job_no = ?");
    $stmt->execute([$job_no]);
    $data['finished_product'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $conn->prepare("SELECT * FROM process_component WHERE job_no = ?");
    $stmt->execute([$job_no]);
    $data['process_component'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $data;
}

function updateJobData($conn, $job_no, $data) {
    try {
        $conn->beginTransaction();
        
        $stmt = $conn->prepare("UPDATE production_assembly SET 
            serial_no = :serial_no,
            date = :date,
            inventory_location = :inventory_location,
            employee_reference = :employee_reference,
            remarks = :remarks,
            input_account_to_credited = :input_account_to_credited,
            P_Outsource_to_party = :P_Outsource_to_party,
            labour_cost = :labour_cost,
            factory_overheads = :factory_overheads,
            material_cost = :material_cost,
            outsourcingCharges = :outsourcingCharges,
            total_cost = :total_cost,
            total_amount_process_components = :total_amount_process_components
            WHERE job_no = :job_no");
        
        $stmt->execute([
            ':serial_no' => $data['production_assembly']['serial_no'],
            ':date' => $data['production_assembly']['date'],
            ':inventory_location' => $data['production_assembly']['inventory_location'],
            ':employee_reference' => $data['production_assembly']['employee_reference'],
            ':remarks' => $data['production_assembly']['remarks'],
            ':input_account_to_credited' => $data['production_assembly']['input_account_to_credited'],
            ':P_Outsource_to_party' => $data['production_assembly']['P_Outsource_to_party'],
            ':labour_cost' => $data['production_assembly']['labour_cost'],
            ':factory_overheads' => $data['production_assembly']['factory_overheads'],
            ':material_cost' => $data['production_assembly']['material_cost'],
            ':outsourcingCharges' => $data['production_assembly']['outsourcingCharges'],
            ':total_cost' => $data['production_assembly']['total_cost'],
            ':total_amount_process_components' => $data['production_assembly']['total_amount_process_components'],
            ':job_no' => $job_no
        ]);
        
        $stmt = $conn->prepare("DELETE FROM finished_product WHERE job_no = ?");
        $stmt->execute([$job_no]);
        
        $stmt = $conn->prepare("DELETE FROM process_component WHERE job_no = ?");
        $stmt->execute([$job_no]);
        
        foreach ($data['finished_product'] as $product) {
            $stmt = $conn->prepare("INSERT INTO finished_product (
                job_no, product_code, product_name, quantity, production_unit, rate, amount, created_at
            ) VALUES (
                :job_no, :product_code, :product_name, :quantity, :production_unit, :rate, :amount, NOW()
            )");
            
            $stmt->execute([
                ':job_no' => $job_no,
                ':product_code' => $product['product_code'],
                ':product_name' => $product['product_name'],
                ':quantity' => $product['quantity'],
                ':production_unit' => $product['production_unit'],
                ':rate' => $product['rate'],
                ':amount' => $product['amount']
            ]);
        }
        
        foreach ($data['process_component'] as $component) {
            $stmt = $conn->prepare("INSERT INTO process_component (
                job_no, product_id, product_name, quantity, unit, rate, amount, created_at
            ) VALUES (
                :job_no, :product_id, :product_name, :quantity, :unit, :rate, :amount, NOW()
            )");
            
            $stmt->execute([
                ':job_no' => $job_no,
                ':product_id' => $component['product_id'],
                ':product_name' => $component['product_name'],
                ':quantity' => $component['quantity'],
                ':unit' => $component['unit'],
                ':rate' => $component['rate'],
                ':amount' => $component['amount']
            ]);
        }
        
        $conn->commit();
        return ["success" => true, "message" => "Job data updated successfully"];
    } catch(PDOException $e) {
        $conn->rollBack();
        return ["success" => false, "message" => "Error updating job data: " . $e->getMessage()];
    }
}

function deleteJobRecords($conn, $job_no) {
    try {
        $conn->beginTransaction();
        
        $stmt = $conn->prepare("DELETE FROM process_component WHERE job_no = ?");
        $stmt->execute([$job_no]);
        
        $stmt = $conn->prepare("DELETE FROM finished_product WHERE job_no = ?");
        $stmt->execute([$job_no]);
        
        $stmt = $conn->prepare("DELETE FROM production_assembly WHERE job_no = ?");
        $stmt->execute([$job_no]);
        
        $conn->commit();
        return ["success" => true, "message" => "All records for Job No $job_no deleted successfully"];
    } catch(PDOException $e) {
        $conn->rollBack();
        return ["success" => false, "message" => "Error deleting records: " . $e->getMessage()];
    }
}

function fetchAllJobs($conn) {
    $stmt = $conn->query("
        SELECT pa.id, pa.serial_no, pa.job_no, pa.date, 
               fp.product_name, fp.quantity, fp.production_unit
        FROM production_assembly pa
        LEFT JOIN finished_product fp ON pa.job_no = fp.job_no
        ORDER BY pa.serial_no, pa.job_no
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$status_message = "";
if (isset($_GET['delete_job'])) {
    $result = deleteJobRecords($conn, $_GET['job_no']);
    $status_message = $result['message'];
    if ($result['success']) {
        $_SESSION['status_message'] = $status_message;
        header("Location: ".strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['edit_job'])) {
        $job_no = $_POST['job_no'];
        $data = [
            'production_assembly' => [
                'serial_no' => $_POST['serial_no'],
                'date' => $_POST['date'],
                'inventory_location' => $_POST['inventory_location'],
                'employee_reference' => $_POST['employee_reference'],
                'remarks' => $_POST['remarks'],
                'input_account_to_credited' => $_POST['input_account_to_credited'],
                'P_Outsource_to_party' => $_POST['P_Outsource_to_party'],
                'labour_cost' => $_POST['labour_cost'],
                'factory_overheads' => $_POST['factory_overheads'],
                'material_cost' => $_POST['material_cost'],
                'outsourcingCharges' => $_POST['outsourcingCharges'],
                'total_cost' => $_POST['total_cost'],
                'total_amount_process_components' => $_POST['total_amount_process_components']
            ],
            'finished_product' => [],
            'process_component' => []
        ];
        
        if (isset($_POST['product_code'])) {
            foreach ($_POST['product_code'] as $index => $product_code) {
                $data['finished_product'][] = [
                    'product_code' => $product_code,
                    'product_name' => $_POST['product_name'][$index],
                    'quantity' => $_POST['product_quantity'][$index],
                    'production_unit' => $_POST['production_unit'][$index],
                    'rate' => $_POST['product_rate'][$index],
                    'amount' => $_POST['product_amount'][$index]
                ];
            }
        }
        
        if (isset($_POST['component_product_id'])) {
            foreach ($_POST['component_product_id'] as $index => $product_id) {
                $data['process_component'][] = [
                    'product_id' => $product_id,
                    'product_name' => $_POST['component_product_name'][$index],
                    'quantity' => $_POST['component_quantity'][$index],
                    'unit' => $_POST['component_unit'][$index],
                    'rate' => $_POST['component_rate'][$index],
                    'amount' => $_POST['component_amount'][$index]
                ];
            }
        }
        
        $result = updateJobData($conn, $job_no, $data);
        $status_message = $result['message'];
        if ($result['success']) {
            $_SESSION['status_message'] = $status_message;
            header("Location: ".strtok($_SERVER['REQUEST_URI'], '?'));
            exit;
        }
    }
}

if (isset($_SESSION['status_message'])) {
    $status_message = $_SESSION['status_message'];
    unset($_SESSION['status_message']);
}

$all_jobs = fetchAllJobs($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production & Assembly Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .table-container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .action-buttons { white-space: nowrap; }
        .btn-action { margin-right: 5px; }
        .status-message { margin-bottom: 20px; }
        h1 { color: #343a40; margin-bottom: 20px; }
        .no-records { text-align: center; padding: 20px; color: #6c757d; }
        .no-product { color: #6c757d; font-style: italic; }
        .product-row, .component-row { margin-bottom: 15px; padding: 10px; border: 1px solid #dee2e6; border-radius: 5px; }
        .add-btn { margin-top: 10px; }
        .modal-lg { max-width: 90%; }
        .readonly-field { 
            background-color: #f8f9fa;
            border: none; }

        .go-back-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            padding: 10px 20px;
            background-color: rgb(9, 31, 4);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        .go-back-btn:hover {
            background-color: rgb(21, 43, 6);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-center">Production & Assembly Management</h1>
        <a href="index.php" class="go-back-btn" type="button" >Go Back</a>
        
        <?php if (!empty($status_message)): ?>
            <div class="alert <?= (strpos($status_message, 'Error') !== false) ? 'alert-danger' : 'alert-success' ?> status-message">
                <?= htmlspecialchars($status_message) ?>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>S.No</th>
                        <th>Job No</th>
                        <th>Date</th>
                        <th>Product Name</th>
                        <th>Quantity</th>
                        <th>Unit</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($all_jobs)): ?>
                        <tr>
                            <td colspan="7" class="no-records">No records found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($all_jobs as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['serial_no']) ?></td>
                                <td><?= htmlspecialchars($row['job_no']) ?></td>
                                <td><?= htmlspecialchars($row['date']) ?></td>
                                <td><?= isset($row['product_name']) ? htmlspecialchars($row['product_name']) : '<span class="no-product">No product assigned</span>' ?></td>
                                <td><?= isset($row['quantity']) ? number_format($row['quantity'], 2) : '<span class="no-product">No product assigned</span>' ?></td>
                                <td><?= isset($row['production_unit']) ? htmlspecialchars($row['production_unit']) : '<span class="no-product">No product assigned</span>' ?></td>
                                <td class="action-buttons">
                                    <button class="btn btn-info btn-sm btn-action" data-bs-toggle="modal" data-bs-target="#viewJobModal<?= $row['id'] ?>">
                                        View
                                    </button>
                                    <button class="btn btn-primary btn-sm btn-action" data-bs-toggle="modal" data-bs-target="#editJobModal<?= $row['id'] ?>">
                                        Edit
                                    </button>
                                    <a href="?delete_job=1&job_no=<?= $row['job_no'] ?>" class="btn btn-danger btn-sm btn-action" onclick="return confirm('Delete ALL records for Job No <?= $row['job_no'] ?>? This cannot be undone!')">
                                        Delete
                                    </a>
                                </td>
                            </tr>

                            <?php 
                            $job_data = fetchJobData($conn, $row['job_no']);
                            ?>
                            <div class="modal fade" id="viewJobModal<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">View Job No <?= $row['job_no'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <h4>Production Assembly</h4>
                                            <div class="row mb-3">
                                                <div class="col-md-3">
                                                    <label class="form-label">Serial No</label>
                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['serial_no']) ?>" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Date</label>
                                                    <input type="date" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['date']) ?>" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Inventory Location</label>
                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['inventory_location']) ?>" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Employee Reference</label>
                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['employee_reference']) ?>" readonly>
                                                </div>
                                            </div>
                                            
                                            <div class="row mb-3">
                                                <div class="col-md-4">
                                                    <label class="form-label">Remarks</label>
                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['remarks']) ?>" readonly>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Input Account to be Credited</label>
                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['input_account_to_credited']) ?>" readonly>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Production Outsource to Party</label>
                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['P_Outsource_to_party']) ?>" readonly>
                                                </div>
                                            </div>
                                            
                                            <div class="row mb-3">
                                                <div class="col-md-3">
                                                    <label class="form-label">Labour Cost</label>
                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['labour_cost']) ?>" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Factory Overheads</label>
                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['factory_overheads']) ?>" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Material Cost</label>
                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['material_cost']) ?>" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Outsourcing Charges</label>
                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['outsourcingCharges']) ?>" readonly>
                                                </div>
                                            </div>
                                            
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Total Cost</label>
                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['total_cost']) ?>" readonly>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Total Amount Process Components</label>
                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($job_data['production_assembly']['total_amount_process_components']) ?>" readonly>
                                                </div>
                                            </div>
                                            
                                            <hr>
                                            <h4>Finished Products</h4>
                                            <div id="finished-products-view-container-<?= $row['id'] ?>">
                                                <?php if (!empty($job_data['finished_product'])): ?>
                                                    <?php foreach ($job_data['finished_product'] as $index => $product): ?>
                                                        <div class="product-row">
                                                            <div class="row">
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Product Code</label>
                                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($product['product_code']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <label class="form-label">Product Name</label>
                                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($product['product_name']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Quantity</label>
                                                                    <input type="number" step="0.01" class-Mediums readonly-field" value="<?= htmlspecialchars($product['quantity']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Unit</label>
                                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($product['production_unit']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-1">
                                                                    <label class="form-label">Rate</label>
                                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($product['rate']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Amount</label>
                                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($product['amount']) ?>" readonly>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <p>No finished products assigned.</p>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <hr>
                                            <h4>Process Components</h4>
                                            <div id="process-components-view-container-<?= $row['id'] ?>">
                                                <?php if (!empty($job_data['process_component'])): ?>
                                                    <?php foreach ($job_data['process_component'] as $index => $component): ?>
                                                        <div class="component-row">
                                                            <div class="row">
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Product ID</label>
                                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($component['product_id']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <label class="form-label">Product Name</label>
                                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($component['product_name']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Quantity</label>
                                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($component['quantity']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Unit</label>
                                                                    <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($component['unit']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-1">
                                                                    <label class="form-label">Rate</label>
                                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($component['rate']) ?>" readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Amount</label>
                                                                    <input type="number" step="0.01" class="form-control readonly-field" value="<?= htmlspecialchars($component['amount']) ?>" readonly>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <p>No process components assigned.</p>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Edit Job Modal -->
                            <div class="modal fade" id="editJobModal<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Job No <?= $row['job_no'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <form method="POST">
                                                <input type="hidden" name="edit_job" value="1">
                                                <input type="hidden" name="job_no" value="<?= $row['job_no'] ?>">
                                                
                                                <h4>Production Assembly</h4>
                                                <div class="row mb-3">
                                                    <div class="col-md-3">
                                                        <label class="form-label">Serial No</label>
                                                        <input type="text" class="form-control" name="serial_no" value="<?= htmlspecialchars($job_data['production_assembly']['serial_no']) ?>" required>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label">Date</label>
                                                        <input type="date" class="form-control" name="date" value="<?= htmlspecialchars($job_data['production_assembly']['date']) ?>" required>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label">Inventory Location</label>
                                                        <input type="text" class="form-control" name="inventory_location" value="<?= htmlspecialchars($job_data['production_assembly']['inventory_location']) ?>">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label">Employee Reference</label>
                                                        <input type="text" class="form-control" name="employee_reference" value="<?= htmlspecialchars($job_data['production_assembly']['employee_reference']) ?>">
                                                    </div>
                                                </div>
                                                
                                                <div class="row mb-3">
                                                    <div class="col-md-4">
                                                        <label class="form-label">Remarks</label>
                                                        <input type="text" class="form-control" name="remarks" value="<?= htmlspecialchars($job_data['production_assembly']['remarks']) ?>">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label">Input Account to be Credited</label>
                                                        <input type="text" class="form-control" name="input_account_to_credited" value="<?= htmlspecialchars($job_data['production_assembly']['input_account_to_credited']) ?>">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label">Production Outsource to Party</label>
                                                        <input type="text" class="form-control" name="P_Outsource_to_party" value="<?= htmlspecialchars($job_data['production_assembly']['P_Outsource_to_party']) ?>">
                                                    </div>
                                                </div>
                                                
                                                <div class="row mb-3">
                                                    <div class="col-md-3">
                                                        <label class="form-label">Labour Cost</label>
                                                        <input type="number" step="0.01" class="form-control" name="labour_cost" value="<?= htmlspecialchars($job_data['production_assembly']['labour_cost']) ?>">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label">Factory Overheads</label>
                                                        <input type="number" step="0.01" class="form-control" name="factory_overheads" value="<?= htmlspecialchars($job_data['production_assembly']['factory_overheads']) ?>">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label">Material Cost</label>
                                                        <input type="number" step="0.01" class="form-control" name="material_cost" value="<?= htmlspecialchars($job_data['production_assembly']['material_cost']) ?>">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label">Outsourcing Charges</label>
                                                        <input type="number" step="0.01" class="form-control" name="outsourcingCharges" value="<?= htmlspecialchars($job_data['production_assembly']['outsourcingCharges']) ?>">
                                                    </div>
                                                </div>
                                                
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label">Total Cost</label>
                                                        <input type="number" step="0.01" class="form-control" name="total_cost" value="<?= htmlspecialchars($job_data['production_assembly']['total_cost']) ?>">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Total Amount Process Components</label>
                                                        <input type="number" step="0.01" class="form-control" name="total_amount_process_components" value="<?= htmlspecialchars($job_data['production_assembly']['total_amount_process_components']) ?>">
                                                    </div>
                                                </div>
                                                
                                                <hr>
                                                <h4>Finished Products</h4>
                                                <div id="finished-products-container-<?= $row['id'] ?>">
                                                    <?php if (!empty($job_data['finished_product'])): ?>
                                                        <?php foreach ($job_data['finished_product'] as $index => $product): ?>
                                                            <div class="product-row">
                                                                <div class="row">
                                                                    <div class="col-md-2">
                                                                        <label class="form-label">Product Code</label>
                                                                        <input type="text" class="form-control" name="product_code[]" value="<?= htmlspecialchars($product['product_code']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-3">
                                                                        <label class="form-label">Product Name</label>
                                                                        <input type="text" class="form-control" name="product_name[]" value="<?= htmlspecialchars($product['product_name']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-2">
                                                                        <label class="form-label">Quantity</label>
                                                                        <input type="number" step="0.01" class="form-control" name="product_quantity[]" value="<?= htmlspecialchars($product['quantity']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-2">
                                                                        <label class="form-label">Unit</label>
                                                                        <input type="text" class="form-control" name="production_unit[]" value="<?= htmlspecialchars($product['production_unit']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-1">
                                                                        <label class="form-label">Rate</label>
                                                                        <input type="number" step="0.01" class="form-control" name="product_rate[]" value="<?= htmlspecialchars($product['rate']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-2">
                                                                        <label class="form-label">Amount</label>
                                                                        <input type="number" step="0.01" class="form-control" name="product_amount[]" value="<?= htmlspecialchars($product['amount']) ?>" required>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <div class="product-row">
                                                            <div class="row">
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Product Code</label>
                                                                    <input type="text" class="form-control" name="product_code[]" required>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <label class="form-label">Product Name</label>
                                                                    <input type="text" class="form-control" name="product_name[]" required>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Quantity</label>
                                                                    <input type="number" step="0.01" class="form-control" name="product_quantity[]" required>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Unit</label>
                                                                    <input type="text" class="form-control" name="production_unit[]" required>
                                                                </div>
                                                                <div class="col-md-1">
                                                                    <label class="form-label">Rate</label>
                                                                    <input type="number" step="0.01" class="form-control" name="product_rate[]" required>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Amount</label>
                                                                    <input type="number" step="0.01" class="form-control" name="product_amount[]" required>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <button type="button" class="btn btn-secondary add-btn" onclick="addProductRow(<?= $row['id'] ?>)">Add Product</button>
                                                
                                                <hr>
                                                <h4>Process Components</h4>
                                                <div id="process-components-container-<?= $row['id'] ?>">
                                                    <?php if (!empty($job_data['process_component'])): ?>
                                                        <?php foreach ($job_data['process_component'] as $index => $component): ?>
                                                            <div class="component-row">
                                                                <div class="row">
                                                                    <div class="col-md-2">
                                                                        <label class="form-label">Product ID</label>
                                                                        <input type="text" class="form-control" name="component_product_id[]" value="<?= htmlspecialchars($component['product_id']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-3">
                                                                        <label class="form-label">Product Name</label>
                                                                        <input type="text" class="form-control" name="component_product_name[]" value="<?= htmlspecialchars($component['product_name']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-2">
                                                                        <label class="form-label">Quantity</label>
                                                                        <input type="number" step="0.01" class="form-control" name="component_quantity[]" value="<?= htmlspecialchars($component['quantity']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-2">
                                                                        <label class="form-label">Unit</label>
                                                                        <input type="text" class="form-control" name="component_unit[]" value="<?= htmlspecialchars($component['unit']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-1">
                                                                        <label class="form-label">Rate</label>
                                                                        <input type="number" step="0.01" class="form-control" name="component_rate[]" value="<?= htmlspecialchars($component['rate']) ?>" required>
                                                                    </div>
                                                                    <div class="col-md-2">
                                                                        <label class="form-label">Amount</label>
                                                                        <input type="number" step="0.01" class="form-control" name="component_amount[]" value="<?= htmlspecialchars($component['amount']) ?>" required>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <div class="component-row">
                                                            <div class="row">
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Product ID</label>
                                                                    <input type="text" class="form-control" name="component_product_id[]" required>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <label class="form-label">Product Name</label>
                                                                    <input type="text" class="form-control" name="component_product_name[]" required>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Quantity</label>
                                                                    <input type="number" step="0.01" class="form-control" name="component_quantity[]" required>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Unit</label>
                                                                    <input type="text" class="form-control" name="component_unit[]" required>
                                                                </div>
                                                                <div class="col-md-1">
                                                                    <label class="form-label">Rate</label>
                                                                    <input type="number" step="0.01" class="form-control" name="component_rate[]" required>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <label class="form-label">Amount</label>
                                                                    <input type="number" step="0.01" class="form-control" name="component_amount[]" required>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <button type="button" class="btn btn-secondary add-btn" onclick="addComponentRow(<?= $row['id'] ?>)">Add Component</button>
                                                
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    <button type="submit" class="btn btn-primary">Update Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 1s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 1000);
            });
        }, 5000);
        
        function addProductRow(jobId) {
            const container = document.getElementById(`finished-products-container-${jobId}`);
            const newRow = document.createElement('div');
            newRow.className = 'product-row';
            newRow.innerHTML = `
                <div class="row">
                    <div class="col-md-2">
                        <label class="form-label">Product Code</label>
                        <input type="text" class="form-control" name="product_code[]" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Product Name</label>
                        <input type="text" class="form-control" name="product_name[]" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Quantity</label>
                        <input type="number" step="0.01" class="form-control" name="product_quantity[]" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Unit</label>
                        <input type="text" class="form-control" name="production_unit[]" required>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">Rate</label>
                        <input type="number" step="0.01" class="form-control" name="product_rate[]" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Amount</label>
                        <input type="number" step="0.01" class="form-control" name="product_amount[]" required>
                    </div>
                </div>
            `;
            container.appendChild(newRow);
        }
        
        // Add new component row
        function addComponentRow(jobId) {
            const container = document.getElementById(`process-components-container-${jobId}`);
            const newRow = document.createElement('div');
            newRow.className = 'component-row';
            newRow.innerHTML = `
                <div class="row">
                    <div class="col-md-2">
                        <label class="form-label">Product ID</label>
                        <input type="text" class="form-control" name="component_product_id[]" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Product Name</label>
                        <input type="text" class="form-control" name="component_product_name[]" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Quantity</label>
                        <input type="number" step="0.01" class="form-control" name="component_quantity[]" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Unit</label>
                        <input type="text" class="form-control" name="component_unit[]" required>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">Rate</label>
                        <input type="number" step="0.01" class="form-control" name="component_rate[]" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Amount</label>
                        <input type="number" step="0.01" class="form-control" name="component_amount[]" required>
                    </div>
                </div>
            `;
            container.appendChild(newRow);
        }
    </script>
</body>
</html>