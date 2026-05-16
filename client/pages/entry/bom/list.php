<?php
session_start();

require_once('../../../../server/config/config.php');

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$Unit = $pdo->query("SELECT * FROM material_unit")->fetchAll(PDO::FETCH_ASSOC);
$BOM = $pdo->query("SELECT * FROM material_bom")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("SELECT * FROM products")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    try {
        $pdo->beginTransaction();
        
        $stmt1 = $pdo->prepare("DELETE FROM material_item WHERE job_no = ?");
        $stmt1->execute([$id]);
        
        $stmt2 = $pdo->prepare("DELETE FROM bill_material WHERE id = ?");
        $stmt2->execute([$id]);
        
        $pdo->commit();
        
        $_SESSION['success_msg'] = "Record and all related items deleted successfully";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error_msg'] = "Error deleting record: " . $e->getMessage();
    }
    
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $job_no = $_POST['job_no'];
    $bom_type = $_POST['bom_type'];
    $bom_conversion = $_POST['bom_conversion'];
    $production_of = $_POST['production_of'];
    $production_type = $_POST['production_type'];
    $sfg_consumption = $_POST['sfg_consumption'];
    $standard_loss = $_POST['standard_loss'];
    $production_unit = $_POST['production_unit'];
    $output_size = $_POST['output_size'];
    $remarks = $_POST['remarks'];
    $labour_cost = floatval($_POST['labour_cost']);
    $factory_overheads = floatval($_POST['factory_overheads']);
    $machine_cost = floatval($_POST['machine_cost']);
    $by_product = floatval($_POST['by_product']);
    $total_cost = floatval($_POST['total_cost']);
    $total_amount = floatval($_POST['total_amount']);
    $product_name = $_POST['product_name'];
    $product_code = $_POST['product_code'];
    
    try {
        $stmt = $pdo->prepare("UPDATE bill_material SET 
                job_no = ?, 
                bom_type = ?, 
                bom_conversion = ?, 
                production_of = ?, 
                production_type = ?, 
                sfg_consumption = ?, 
                standard_loss = ?, 
                production_unit = ?, 
                output_size = ?, 
                remarks = ?, 
                labour_cost = ?, 
                factory_overheads = ?, 
                machine_cost = ?, 
                by_product = ?, 
                total_cost = ?, 
                total_amount = ?, 
                product_name = ?, 
                product_code = ? 
                WHERE id = ?");
        
        $stmt->execute([
            $job_no, $bom_type, $bom_conversion, $production_of, $production_type,
            $sfg_consumption, $standard_loss, $production_unit, $output_size, $remarks,
            $labour_cost, $factory_overheads, $machine_cost, $by_product, $total_cost,
            $total_amount, $product_name, $product_code, $id
        ]);
        
        $_SESSION['success_msg'] = "Record updated successfully";
    } catch (PDOException $e) {
        $_SESSION['error_msg'] = "Error updating record: " . $e->getMessage();
    }
    
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

$sql = "SELECT * FROM bill_material";
$result = $pdo->query($sql);
$rows = $result->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill of Material List</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .print {
            background-color: #4CAF50;
            color: white;
        }

        .good-field {
            background-color: white;
            margin: 20px;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 8px 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 13px;
        }
        th {
            background-color: #f8f9fa;
            font-weight: 600;
            position: sticky;
            top: 0;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .action {
            white-space: nowrap;
        }
        .edit-btn, .delete-btn {
            padding: 4px 8px;
            margin: 0 2px;
            font-size: 12px;
        }
        .edit-btn {
            background-color: #FFC107;
            color: black;
        }
        .delete-btn {
            background-color: #F44336;
            color: white;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 2% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 900px;
            border-radius: 5px;
            max-height: 90vh;
            overflow-y: auto;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: black;
        }
        .form-group {
            margin-bottom: 10px;
            display: inline-block;
            width: 48%;
            padding: 0 1%;
            vertical-align: top;
        }
        .form-group label {
            display: block;
            margin-bottom: 3px;
            font-weight: 500;
            font-size: 13px;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 6px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 13px;
        }
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 15px;
            clear: both;
        }
        .save-btn {
            background-color: #4CAF50;
            color: white;
        }
        .cancel-btn {
            background-color: #f44336;
            color: white;
        }
        .alert {
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid transparent;
            border-radius: 4px;
            font-size: 13px;
        }
        .alert-success {
            color: #3c763d;
            background-color: #dff0d8;
            border-color: #d6e9c6;
        }
        .alert-error {
            color: #a94442;
            background-color: #f2dede;
            border-color: #ebccd1;
        }
        .alert {
            padding: 10px 35px 10px 15px;
            margin-bottom: 15px;
            border: 1px solid transparent;
            border-radius: 4px;
            font-size: 13px;
            position: relative;
        }
        .alert-success {
            color: #3c763d;
            background-color: #dff0d8;
            border-color: #d6e9c6;
        }
        .alert-error {
            color: #a94442;
            background-color: #f2dede;
            border-color: #ebccd1;
        }
        .close-alert {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: inherit;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
            opacity: 0.7;
            transition: 0.3s;
        }
        .close-alert:hover {
            opacity: 1;
        }
      
    </style>
</head>
<body>
    <div class="header">
        <h1>List of Material Bill</h1>
        <div class="buttons">
            <button class="print" onclick="printPage()"><i class="fas fa-print"></i> Print</button>
            <button class="save" onclick="goback()">
                <i class="fas fa-home"></i> Go back
            </button>
            <button class="go-to-dashboard" onclick="goToDashboard()">
                <i class="fas fa-home"></i> Go to Dashboard
            </button>
        </div>
        <div class="double-line"></div>
    </div>

    <div class="good-field">
        <?php if (isset($_SESSION['success_msg'])): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($_SESSION['success_msg'] ?? ''); ?>
                <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
                <?php unset($_SESSION['success_msg']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_msg'])): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($_SESSION['error_msg'] ?? ''); ?>
                <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
                <?php unset($_SESSION['error_msg']); ?>
            </div>
        <?php endif; ?>
        
        <table id="bomTable">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Job No</th>
                    <th>BOM Type</th>
                    <th>BOM Conversion</th>
                    <th>Product Name</th>
                    <th>Product Code</th>
                    <th>Production Of</th>
                    <th>Production Type</th>
                    <th>SFG Consumption</th>
                    <th>Standard Loss</th>
                    <th>Production Unit</th>
                    <th>Output Size</th>
                    <th>Remarks</th>
                    <th>Labour Cost</th>
                    <th>Factory Overheads</th>
                    <th>Machine Cost</th>
                    <th>By Product</th>
                    <th>Total Cost</th>
                    <th>Total Amount</th>
                    <th class="action">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $index => $row): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($row['job_no'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['bom_type'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['bom_conversion'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['product_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['product_code'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['production_of'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['production_type'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['sfg_consumption'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['standard_loss'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['production_unit'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['output_size'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['remarks'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['labour_cost'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['factory_overheads'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['machine_cost'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['by_product'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['total_cost'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['total_amount'] ?? ''); ?></td>
                            <td class='action'>
                                <button class='edit-btn' onclick='openEditModal(<?php echo $row['id']; ?>)'><i class='fas fa-edit'></i> Edit</button>
                                <button class='delete-btn' onclick='confirmDelete(<?php echo $row['id']; ?>)'><i class='fas fa-trash'></i> Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan='20'>No records found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Edit Bill of Material</h2>
            <form id="editForm" method="POST" action="">
                <input type="hidden" id="editId" name="id">
                <input type="hidden" name="update" value="1">
                
                <div class="form-group">
                    <label for="editJobNo">Job No</label>
                    <input type="text" id="editJobNo" name="job_no" readonly>
                </div>
                
                <div class="form-group">
                    <label for="editBomType">BOM Type</label>                        
                    <select id="editBomType" name="bom_type" required>
                    <?php foreach ($BOM as $bom): ?>
                        <option value="<?php echo htmlspecialchars($bom['bom_type'] ?? ''); ?>"><?php echo htmlspecialchars($bom['bom_type'] ?? ''); ?></option>
                    <?php endforeach; ?>
                </select>
                </div>
                
                <div class="form-group">
                    <label for="editBomConversion">BOM Conversion</label>
                    <select id="editBomConversion" name="bom_conversion">
                    <?php foreach ($BOM as $bom): ?>
                        <option value="<?php echo htmlspecialchars($bom['bom_column'] ?? ''); ?>"><?php echo htmlspecialchars($bom['bom_column'] ?? ''); ?></option>
                    <?php endforeach; ?>
                </select>
                </div>
                
                <div class="form-group">
                    <label for="editProductName">Product Name</label>
                    <select id="editProductName" name="product_name" required>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"><?php echo htmlspecialchars($product['name'] ?? ''); ?></option>
                    <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editProductCode">Product Code</label>
                    <select id="editProductCode" name="product_code" required>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo htmlspecialchars($product['code'] ?? ''); ?>"><?php echo htmlspecialchars($product['code'] ?? ''); ?></option>
                    <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editProductionOf">Production Of</label>
                    <select id="editProductionOf" name="production_of" required>
                        <option>Fruits</option>
                        <option>Denim Fabric</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editProductionType">Production Type</label>
                    <select id="editProductionType" name="production_type">
                        <option>Batch</option>
                        <option>single</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editSfgConsumption">SFG Consumption</label>
                    <select id="editSfgConsumption" name="sfg_consumption">
                        <option>Manual</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editStandardLoss">Standard Loss</label>
                    <select id="editStandardLoss" name="standard_loss">
                        <option>none</option>
                        <option>Item Wise</option>
                        <option>Gross</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editProductionUnit">Production Unit</label>
                    <select id="editProductionUnit" name="production_unit">
                    <?php foreach ($Unit as $unit): ?>
                        <option value="<?php echo htmlspecialchars($unit['unit'] ?? ''); ?>"><?php echo htmlspecialchars($unit['unit'] ?? ''); ?></option>
                    <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editOutputSize">Output Size</label>
                    <select id="editOutputSize" name="output_size">
                        <option>None</option>
                        <option>Adjustment</option>
                        <option>Wastage</option>
                        <option>Scrap</option>
                        <option>Scrap Of Wastage</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editRemarks">Remarks</label>
                    <input type="text" id="editRemarks" name="remarks">
                </div>
                
                <div class="form-group">
                    <label for="editLabourCost">Labour Cost</label>
                    <input type="number" id="editLabourCost" name="labour_cost" step="0.01">
                </div>
                
                <div class="form-group">
                    <label for="editFactoryOverheads">Factory Overheads</label>
                    <input type="number" id="editFactoryOverheads" name="factory_overheads" step="0.01">
                </div>
                
                <div class="form-group">
                    <label for="editMachineCost">Machine Cost</label>
                    <input type="number" id="editMachineCost" name="machine_cost" step="0.01">
                </div>
                
                <div class="form-group">
                    <label for="editByProduct">By Product</label>
                    <input type="number" id="editByProduct" name="by_product" step="0.01">
                </div>
                
                <div class="form-group">
                    <label for="editTotalCost">Total Cost</label>
                    <input type="number" id="editTotalCost" name="total_cost" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label for="editTotalAmount">Total Amount</label>
                    <input type="number" id="editTotalAmount" name="total_amount" step="0.01">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="delete-btn" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="edit-btn">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id) {
            const row = document.querySelector(`tr:has(button[onclick="openEditModal(${id})"])`);
            if (!row) return;

            document.getElementById('editId').value = id;
            document.getElementById('editJobNo').value = row.cells[1].textContent;
            document.getElementById('editBomType').value = row.cells[2].textContent;
            document.getElementById('editBomConversion').value = row.cells[3].textContent;
            document.getElementById('editProductName').value = row.cells[4].textContent;
            document.getElementById('editProductCode').value = row.cells[5].textContent;
            document.getElementById('editProductionOf').value = row.cells[6].textContent;
            document.getElementById('editProductionType').value = row.cells[7].textContent;
            document.getElementById('editSfgConsumption').value = row.cells[8].textContent;
            document.getElementById('editStandardLoss').value = row.cells[9].textContent;
            document.getElementById('editProductionUnit').value = row.cells[10].textContent;
            document.getElementById('editOutputSize').value = row.cells[11].textContent;
            document.getElementById('editRemarks').value = row.cells[12].textContent;
            document.getElementById('editLabourCost').value = row.cells[13].textContent;
            document.getElementById('editFactoryOverheads').value = row.cells[14].textContent;
            document.getElementById('editMachineCost').value = row.cells[15].textContent;
            document.getElementById('editByProduct').value = row.cells[16].textContent;
            document.getElementById('editTotalCost').value = row.cells[17].textContent;
            document.getElementById('editTotalAmount').value = row.cells[18].textContent;

            document.getElementById('editModal').style.display = 'block';
        }

        function confirmDelete(id) {
            if (confirm('Are you sure you want to delete this Bill and all its related material items?')) {
                window.location.href = '?delete_id=' + id;
            }
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        window.addEventListener('click', function(event) {
            if (event.target === document.getElementById('editModal')) {
                closeModal();
            }
        });

        function printPage() {
            window.print();
        }

        function goToDashboard() {
            window.location.href = '../../dashboard/dashboard.php';
        }

        function goback() {
            window.location.href = "index.php";
        }
    </script>
</body>
</html>

