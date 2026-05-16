<?php
session_start(); // Add this at the top
require_once('../../../../server/config/config.php');

// Function to check user permissions
function checkUserPermission($category, $form_name, $sub_permission = null) {
    global $pdo;
    
    // Force session validation
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_id'])) {
        return false;
    }
    
    try {
        $sql = "SELECT rp.allowed 
                FROM role_permissions rp
                JOIN roles r ON r.id = rp.role_id
                WHERE rp.role_id = ? 
                AND rp.category = ? 
                AND rp.form_name = ? 
                AND (rp.sub_permission = ? OR rp.sub_permission IS NULL)";
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_SESSION['role_id'], $category, $form_name, $sub_permission]);
        $result = $stmt->fetch(PDO::FETCH_COLUMN);
        
        return $result ? true : false;
    } catch (PDOException $e) {
        error_log("Permission check error: " . $e->getMessage());
        return false;
    }
}

// Check add permission for POST requests
if ($_SERVER["REQUEST_METHOD"] == "POST" && !checkUserPermission('Setup', 'item_setup', 'add_record')) {
    die("<script>alert('You do not have permission to add items.'); window.location.href='index.php';</script>");
}

// Check delete permission
if (isset($_GET['action']) && $_GET['action'] == 'delete' && !checkUserPermission('Setup', 'item_setup', 'delete')) {
    die("<script>alert('You do not have permission to delete items.'); window.location.href='index.php';</script>");
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];

    try {
        // Prepare and execute the delete query
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        // Show success message
        echo "<script>alert('Product deleted successfully!'); window.location.href = 'index.php';</script>";
    } catch (PDOException $e) {
        // Show error message
        echo "<script>alert('Error deleting product: " . $e->getMessage() . "');</script>";
    }
}

// Function to increment the ID
function increment_number($numberString)
{
    $number = intval($numberString) + 1;
    $new_number = str_pad($number, 3, '0', STR_PAD_LEFT);
    return $new_number;
}

// Fetch the maximum ID and increment it
$stmt = $pdo->query("SELECT MAX(CAST(id AS UNSIGNED)) as max_id FROM products");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$nextId = str_pad(($result['max_id'] ?? 0) + 1, 3, '0', STR_PAD_LEFT);

// Fetch categories
$subcategories = $pdo->query("SELECT * FROM subcategories")->fetchAll(PDO::FETCH_ASSOC);

// Convert the data to JSON for use in JavaScript
$subcategories_json = json_encode($subcategories);

// Fetch companies from vendors table with address
$companies = $pdo->query("SELECT id, Firm, Address FROM vendors")->fetchAll(PDO::FETCH_ASSOC);

// Fetch units
$units = $pdo->query("SELECT * FROM unit")->fetchAll(PDO::FETCH_ASSOC);

// Fetch sales tax types
$sales_tax_types = $pdo->query("SELECT * FROM sales_tax_type")->fetchAll(PDO::FETCH_ASSOC);

// Fetch costing types
$costing_types = $pdo->query("SELECT * FROM costing_type")->fetchAll(PDO::FETCH_ASSOC);

// Update the query to format decimal values
$products = $pdo->query("SELECT id, name, category, packing, 
                        CAST(tp AS DECIMAL(10,2)) as tp, 
                        CAST(pprice AS DECIMAL(10,2)) as pprice, 
                        CAST(wholesaleprice AS DECIMAL(10,2)) as wholesaleprice,
                        barcode, qrcode 
                        FROM products 
                        ORDER BY CAST(id AS UNSIGNED)")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['status']) && $_GET['status'] === 'success') {
    echo '<script>
        Swal.fire({
            icon: "success",
            title: "Success",
            text: "Item successfully added!",
            timer: 3000,
            showConfirmButton: false
        });
    </script>';
}

if (isset($_GET['status']) && $_GET['status'] === 'error') {
    $errorMsg = isset($_GET['message']) ? $_GET['message'] : "An error occurred while processing your request.";
    echo '<script>
        Swal.fire({
            icon: "error",
            title: "Error",
            text: "' . $errorMsg . '",
            confirmButtonText: "OK"
        });
    </script>';
}

if (isset($_GET['status']) && $_GET['status'] === 'updated') {
    echo '<script>
        Swal.fire({
            icon: "success",
            title: "Success",
            text: "Product updated successfully!",
            timer: 3000,
            showConfirmButton: false
        });
    </script>';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Add Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="JsBarcode.code128.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Add Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- Include QR Code library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs/qrcode.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode/dist/JsBarcode.all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


    <script src="qrcode.min.js"></script>
    <script src="jquery.min.js"></script>
    <title>Items Setup</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* Modal Styles */
        .modal {
            display: none;
            /* Hidden by default */
            position: fixed;
            /* Stay in place */
            z-index: 1;
            /* Sit on top */
            left: 0;
            top: 0;
            width: 100%;
            /* Full width */
            height: 100%;
            /* Full height */
            overflow: auto;
            /* Enable scroll if needed */
            background-color: rgba(0, 0, 0, 0.5);
            /* Black with opacity */
        }

        .modal-content {
            background-color: #fff;
            /* White background */
            margin: 15% auto;
            /* 15% from the top and centered */
            padding: 20px;
            border: 1px solid #888;
            width: 50%;
            /* 50% width */
            border-radius: 8px;
            /* Rounded corners */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            /* Add shadow */
        }

        .close {
            color: #aaa;
            /* Light gray color */
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
            /* Black color on hover */
        }

        /* Button Styles */
        .button {
            background-color: #007bff;
            /* Blue background */
            color: white;
            /* White text */
            padding: 10px 20px;
            /* Padding */
            border: none;
            /* No border */
            border-radius: 5px;
            /* Rounded corners */
            cursor: pointer;
            /* Pointer cursor on hover */
            font-size: 16px;
            /* Font size */
            transition: background-color 0.3s ease;
            /* Smooth transition */
        }


        /* Custom Table Styles */
        .table {
            width: 100%;
            margin-top: 20px;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
        }

        .table th {
            background-color: #007bff;
            color: white;
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 123, 255, 0.05);
        }

        .table-striped tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.1);
        }

        /* Print styles for item list */
        @media print {

            /* Reset page breaks and margins */
            @page {
                size: landscape;
                margin: 0.5cm;
                margin-bottom: 0;
            }

            /* Clear any forced page breaks */
            div {
                break-inside: avoid;
            }

            /* Base print styles */
            body * {
                visibility: hidden;
            }

            .print-section,
            .print-section * {
                visibility: visible !important;
            }

            .print-section {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                margin: 0;
                padding: 0;
            }

            /* Ensure table stays on one page */
            .print-table {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            /* Hide URL and prevent extra blank pages */
            body:after {
                content: none !important;
            }

            body {
                margin: 0;
                padding: 0;
            }

            /* Remove any margins that might cause extra pages */
            .container {
                margin: 0 !important;
                padding: 0 !important;
            }

            /* Enhanced table styles for printing */
            .print-table {
                width: 100%;
                border-collapse: collapse;
                margin: 10px 0;
                font-size: 9pt;
                table-layout: fixed;
                border: 1px solid #000;
            }

            .print-table th,
            .print-table td {
                border: 0.5px solid #000;
                padding: 6px;
                text-align: left;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .print-table th {
                background-color: #f0f0f0 !important;
                font-weight: bold;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* Column widths */
            .print-table th:nth-child(1) {
                width: 7%;
            }

            /* ID */
            .print-table th:nth-child(2) {
                width: 18%;
            }

            /* Name */
            .print-table th:nth-child(3) {
                width: 12%;
            }

            /* Category */
            .print-table th:nth-child(4) {
                width: 12%;
            }

            /* Sub Category */
            .print-table th:nth-child(5) {
                width: 15%;
            }

            /* Company */
            .print-table th:nth-child(6) {
                width: 8%;
            }

            /* Packing */
            .print-table th:nth-child(7) {
                width: 9%;
            }

            /* TP */
            .print-table th:nth-child(8) {
                width: 9%;
            }

            /* Purchase Price */
            .print-table th:nth-child(9) {
                width: 10%;
            }

            /* Wholesale Price */

            /* Improved header styling */
            .print-header {
                text-align: center;
                margin-bottom: 15px;
                padding: 10px;
            }

            .print-header h2 {
                font-size: 14pt;
                font-weight: bold;
                margin-bottom: 5px;
                color: #000;
            }

            .print-header p {
                font-size: 9pt;
                color: #444;
                margin: 0;
            }

            /* Zebra striping for rows */
            .print-table tbody tr:nth-child(even) {
                background-color: #f9f9f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* Right-align numeric columns */
            .print-table td:nth-child(7),
            .print-table td:nth-child(8),
            .print-table td:nth-child(9) {
                text-align: right;
            }

            /* Center-align specific columns */
            .print-table td:nth-child(1),
            .print-table td:nth-child(6) {
                text-align: center;
            }
        }
    </style>

</head>

<body>
    <div class="container">
        <div class="d-flex align-items-center justify-content-end gap-3">
            <!-- Optional: Add buttons for navigation -->
            <a href="../../dashboard/dashboard.php" class="btn btn-primary btn-sm mb-3">Back to Dashboard</a>
        </div>

        <h2 class="form-title">Items Setup</h2>

        <!-- Navigation Tabs -->
        <ul class="nav-tabs">
            <li class="nav-item active" onclick="showTab('basic')">Basic Information</li>
            <li class="nav-item" onclick="showTab('financial')">Financial Details</li>
            <li class="nav-item" onclick="showTab('taxation')">Taxation Details</li>
        </ul>

        <!-- Tab Content -->
        <div class="form-content">
            <form action="post.php" method="post" enctype="multipart/form-data">
                <!-- Basic Information Tab -->
                <div id="basic" class="form-section">
                    <label>ID</label>
                    <input type="text" name="id" placeholder="Enter ID" value="<?php echo $nextId; ?>" readonly>

                    <label>Item Name</label>
                    <input type="text" placeholder="Enter Name" name="name" required>

                    <label>Unit</label>
                    <div class="d-flex align-items-center gap-3">
                        <select name="unit" id="unit" required onchange="console.log('Selected unit:', this.value)">
                            <option value="">Select Unit</option>
                            <?php 
                            if($units && count($units) > 0) {
                                foreach ($units as $unit): 
                                    $unitName = htmlspecialchars($unit['unit_name']);
                            ?>
                                    <option value="<?php echo $unitName; ?>"><?php echo $unitName; ?></option>
                            <?php 
                                endforeach;
                            }
                            ?>
                        </select>
                        <i class="bi bi-plus-square-fill fs-3"></i>
                    </div>

                    <label>Category</label>
                    <div class="d-flex align-items-center gap-3">
                        <select name="category" id="category">
                            <option value="">Select Category</option>
                            <?php
                            // Fetch distinct categories
                            $categories = $pdo->query("SELECT DISTINCT name FROM categories")->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($categories as $category) {
                                echo '<option value="' . $category['name'] . '">' . $category['name'] . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <label>Sub Category</label>
                    <div class="d-flex align-items-center gap-3">
                        <select name="subcategory" id="subcategory">
                            <option value="">Select Sub Category</option>
                        </select>
                    </div>

                    <label>Company</label>
                    <div class="d-flex align-items-center gap-3">
                        <select name="company">
                            <option>Select Company</option>
                            <?php foreach ($companies as $company): ?>
                                <?php 
                                    $displayText = htmlspecialchars($company['Firm']);
                                    if (!empty($company['Address'])) {
                                        $displayText .= " | " . htmlspecialchars($company['Address']);
                                    }
                                ?>
                                <option value="<?php echo htmlspecialchars($company['Firm']); ?>"><?php echo $displayText; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <label>Description</label>
                    <input type="text" placeholder="Enter description here" name="description">

                            <label>TP</label>
<div class="d-flex original-tp" style="display: flex; gap: 8px; align-items: center; max-width: 850px;">
    <input type="number" min="0" step="any" placeholder="0.00" name="tp" style="flex-grow: 1;">
    <button type="button" class="btn btn-success add-tp">Add</button>
    <button type="button" class="btn btn-danger remove-tp">Delete</button>
</div>



                    <!-- QR Code Section -->
                    <label>QR Code</label>
                    <div class="d-flex gap-2">
                        <input type="text" placeholder="Enter QR code" name="qrcode" id="qrcode" onkeydown="preventSubmit(event)" class="flex-grow-1">
                        <button type="button" class="btn btn-primary" onclick="generateQRCode()">Generate QR Code</button>
                        <button type="button" class="btn btn-success" onclick="autoGenerateQRCode()">Auto Generate</button>
                                                <button type="button" class="btn btn-success add-qr">Add</button>
                    <button type="button" class="btn btn-danger remove-qr">Delete</button>

                    </div>
                    <div id="qrcodesvg"></div> <!-- Container for QR Code -->

                    <!-- Barcode Section -->
                    <label>Barcode</label>
                    <div class="d-flex gap-2">
                        <input type="text" placeholder="Enter barcode" name="barcode" id="barcodetext" onkeydown="preventSubmit(event)" class="flex-grow-1">
                        <button type="button" class="btn btn-primary" onclick="generateBarcode()">Generate Barcode</button>
                        <button type="button" class="btn btn-success" onclick="autoGenerateBarcode()">Auto Generate</button>
                                                 <button type="button" class="btn btn-success add-qr">Add</button>
                    <button type="button" class="btn btn-danger remove-qr">Delete</button>

                    </div>
                    <svg id="barcode"></svg> <!-- Container for Barcode -->

                    <input class="check" type="checkbox" name="active">
                    <span>In Active</span>

                    <h6 class="mt-3 fw-bold">Item Photo</h6>
                    <input type="file" name="image">
                </div>

                <!-- Financial Details Tab -->
                <div id="financial" class="form-section" style="display: none;">
                    <label>Purchase Price</label>
                    <input type="number" min="0" step="any" placeholder="0.00" name="pprice">

                    <label>Opening Price</label>
                    <input type="number" min="0" step="any" placeholder="0.00" name="opprice">

                    <label>Packing</label>
                    <input type="text" placeholder="Enter packing" name="packing">

                    <label>TP</label>
                    <input type="number" min="0" step="any" placeholder="0.00" name="tp">

                    <label>Whole Sale Price</label>
                    <input type="number" min="0" step="any" placeholder="0.00" name="wholesaleprice">

                    <label>Opening Qty</label>
                    <input type="number" min="0" placeholder="0" name="openingqty">

                    <label>Required Qty</label>
                    <input type="number" min="0" placeholder="0" name="requiredqty">

                    <label>Discount</label>
                    <input type="number" placeholder="0" name="discount">
                </div>

                <!-- Taxation Details Tab -->
                <div id="taxation" class="form-section" style="display: none;">
                    <label>Sales Tax Type</label>
                    <div class="d-flex align-items-center gap-3">
                        <select name="tax">
                            <option>Select Type</option>
                            <?php foreach ($sales_tax_types as $tax_type): ?>
                                <option value="<?php echo $tax_type['id']; ?>"><?php echo $tax_type['tax_type']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="bi bi-plus-square-fill fs-3"></i>
                    </div>

                    <label>Sales Tax %</label>
                    <input type="number" placeholder="%" name="saletax">

                    <label>Further Tax %</label>
                    <input type="number" placeholder="%" name="furthertax">

                    <label>Ait %</label>
                    <input type="number" placeholder="%" name="ati">

                </div>

                <!-- Submit Button -->
                <?php if (checkUserPermission('Setup', 'item_setup', 'add_record')): ?>
                    <button type="submit"
                        class="submit-btn rounded-3 mt-2 p-2 w-25 border-0 mx-auto d-block bg-primary mb-3">Submit</button>
                <?php else: ?>
                    <button type="button" onclick="showUnauthorizedMessage('add_record')"
                        class="submit-btn rounded-3 mt-2 p-2 w-25 border-0 mx-auto d-block bg-secondary mb-3">Submit</button>
                <?php endif; ?>
            </form>
        </div>
    </div>


    <!-- Product List Table -->
    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Product List</h3>
            <button onclick="printItemList()" class="btn btn-primary no-print">
                <i class="bi bi-printer"></i> Print List
            </button>
        </div>

        <!-- Regular table for screen view -->
        <table class="table table-bordered table-striped no-print">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Packing</th>
                    <th>TP</th>
                    <th>Purchase Price</th>
                    <th>Wholesale Price</th>
                    <th>Actions</th>
                    <th>Print</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($product['id']); ?></td>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td><?php echo htmlspecialchars($product['category']); ?></td>
                        <td><?php echo htmlspecialchars($product['packing']); ?></td>
                        <td><?php echo number_format($product['tp'], 2); ?></td>
                        <td><?php echo number_format($product['pprice'], 2); ?></td>
                        <td><?php echo number_format($product['wholesaleprice'], 2); ?></td>
                        <td>
                            <!-- Action Buttons -->
                            <div class="btn-group" role="group">
                                <?php if (checkUserPermission('Setup', 'item_setup', 'edit')): ?>
                                    <a href="edit.php?id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm me-2">
                                        Edit
                                    </a>
                                <?php else: ?>
                                    <button type="button" onclick="showUnauthorizedMessage('edit')" class="btn btn-secondary btn-sm me-2">
                                        Edit
                                    </button>
                                <?php endif; ?>

                                <?php if (checkUserPermission('Setup', 'item_setup', 'delete')): ?>
                                    <a href="?action=delete&id=<?php echo $product['id']; ?>" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Are you sure you want to delete this product?');">
                                        Delete
                                    </a>
                                <?php else: ?>
                                    <button type="button" onclick="showUnauthorizedMessage('delete')" class="btn btn-secondary btn-sm">
                                        Delete
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <?php if (!empty($product['barcode'])): ?>
                                    <button type="button" class="btn btn-info btn-sm me-2" 
                                            onclick="printBarcode('<?php echo $product['barcode']; ?>', '<?php echo $product['name']; ?>')">
                                        <i class="bi bi-upc"></i> Barcode
                                    </button>
                                <?php endif; ?>
                                
                                <?php if (!empty($product['qrcode'])): ?>
                                    <button type="button" class="btn btn-success btn-sm"
                                            onclick="printQRCode('<?php echo $product['qrcode']; ?>', '<?php echo $product['name']; ?>')">
                                        <i class="bi bi-qr-code"></i> QR
                                    </button>
                                <?php endif; ?>
                                
                                <?php if (!empty($product['barcode']) && !empty($product['qrcode'])): ?>
                                    <button type="button" class="btn btn-primary btn-sm ms-2"
                                            onclick="printBoth('<?php echo $product['barcode']; ?>', '<?php echo $product['qrcode']; ?>', '<?php echo $product['name']; ?>')">
                                        <i class="bi bi-printer"></i> Print Both
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Print-optimized table -->
        <div class="print-section" style="display: none;">
            <div class="print-header">
                <h2>Items List</h2>
                <p>Generated on: <?= date('d M Y H:i:s') ?></p>
            </div>
            <table class="print-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Sub Category</th>
                        <th>Company</th>
                        <th>Packing</th>
                        <th>TP</th>
                        <th>Purchase Price</th>
                        <th>Wholesale Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Update the query to include sub_category and company
                    $print_products = $pdo->query("SELECT id, name, category, sub_category, company, packing, 
                                            CAST(tp AS DECIMAL(10,2)) as tp, 
                                            CAST(pprice AS DECIMAL(10,2)) as pprice, 
                                            CAST(wholesaleprice AS DECIMAL(10,2)) as wholesaleprice 
                                            FROM products 
                                            ORDER BY CAST(id AS UNSIGNED)")->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($print_products as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['id']) ?></td>
                            <td><?= htmlspecialchars($product['name']) ?></td>
                            <td><?= htmlspecialchars($product['category']) ?></td>
                            <td><?= htmlspecialchars($product['sub_category']) ?></td>
                            <td><?= htmlspecialchars($product['company']) ?></td>
                            <td><?= htmlspecialchars($product['packing']) ?></td>
                            <td><?= number_format($product['tp'], 2) ?></td>
                            <td><?= number_format($product['pprice'], 2) ?></td>
                            <td><?= number_format($product['wholesaleprice'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>


    </div>

    <!-- Modal for Adding New Data -->
    <div class="modal fade" id="addDataModal" tabindex="-1" aria-labelledby="addDataModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addDataModalLabel">Add New Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addDataForm">
                        <div class="mb-3">
                            <label for="dataType" class="form-label">Select Data Type</label>
                            <select class="form-select" id="dataType">
                                <option value="category">Category</option>
                                <option value="subcategory">Subcategory</option>
                                <option value="company">Company</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="newData" class="form-label">Enter New Data</label>
                            <input type="text" class="form-control" id="newData" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </form>





                </div>




            </div>
        </div>
    </div>

    <script src="script.js"></script>
    <script>


        function showTab(tabName) {
            // Hide all tab content
            document.querySelectorAll('.form-section').forEach(section => {
                section.style.display = 'none';
            });

            // Show the selected tab content
            document.getElementById(tabName).style.display = 'block';

            // Update the active tab
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            document.querySelector(`.nav-item[onclick="showTab('${tabName}')"]`).classList.add('active');
        }

        // Show the basic tab by default
        showTab('basic');


        $(document).ready(function () {
            // Open Modals for Unit, Category, Subcategory, Company, Sales Tax Type, and Costing Type
            $(".bi-plus-square-fill").click(function () {
                var index = $(".bi-plus-square-fill").index(this); // Get the index of the clicked icon
                console.log("Clicked plus icon index:", index); // Debugging
                switch (index) {
                    case 0:
                        $("#unitModal").show(); // Open Unit Modal
                        break;
                    case 1:
                        // Open item category page in new tab
                        window.open('../../Setup Forms/itemcategory/index.php', '_blank');
                        break;
                    case 2:
                        window.open('../../Setup Forms/itemsubcategory/index.php', '_blank');
                        break;
                    case 3: // Company plus button
                        $("#companyModal").show(); // Show company modal instead of opening vendor setup
                        break;
                    case 4:
                        $("#salesTaxModal").show(); // Open Sales Tax Type Modal
                        break;
                    case 5:
                        $("#costingTypeModal").show(); // Open Costing Type Modal
                        break;
                    default:
                        console.log("No modal found for index:", index); // Debugging
                }
            });

            // Enhanced category change handler with proper error handling
            $("#category").on('change', function () {
                var selectedCategory = $(this).val();
                var subcategoryDropdown = $("#subcategory");
                
                console.log("Category changed to:", selectedCategory);
                
                // Clear the subcategory dropdown
                subcategoryDropdown.empty();
                subcategoryDropdown.append('<option value="">Select Sub Category</option>');
                
                if (selectedCategory) {
                    // Show loading indicator
                    subcategoryDropdown.append('<option value="" disabled>Loading...</option>');
                    
                    // Fetch subcategories via AJAX
                    $.ajax({
                        url: 'fetch_subcategories.php',
                        type: 'POST',
                        data: { category: selectedCategory },
                        dataType: 'html',
                        success: function (response) {
                            console.log("AJAX Success. Response:", response);
                            subcategoryDropdown.empty(); // Clear loading
                            subcategoryDropdown.html(response);
                        },
                        error: function (xhr, status, error) {
                            console.error("AJAX Error:", error);
                            console.error("Status:", status);
                            console.error("Response:", xhr.responseText);
                            subcategoryDropdown.empty();
                            subcategoryDropdown.append('<option value="">Error loading subcategories</option>');
                        }
                    });
                }
            });
        });

        $(document).ready(function () {
            // Open Modals for Unit, Category, Subcategory, Company, Sales Tax Type, and Costing Type
            $(".bi-plus-square-fill").click(function () {
                console.log("Plus icon clicked!"); // Debugging
                var index = $(".bi-plus-square-fill").index(this); // Get the index of the clicked icon
                console.log("Clicked plus icon index:", index); // Debugging
                switch (index) {
                    case 0:
                        $("#unitModal").show(); // Open Unit Modal
                        break;
                    case 1:
                        $("#categoryModal").show(); // Open Category Modal
                        break;
                    case 2:
                        $("#subcategoryModal").show(); // Open Subcategory Modal
                        break;
                    case 4:
                        $("#salesTaxModal").show(); // Open Sales Tax Type Modal
                        break;
                    case 5:
                        $("#costingTypeModal").show(); // Open Costing Type Modal
                        break;
                    default:
                        console.log("No modal found for index:", index); // Debugging
                }
            });

            // Close Modals
            $(".close").click(function () {
                $(this).closest(".modal").hide();
            });

            // Submit Forms via AJAX
            $("#addUnitForm").submit(function (e) {
                e.preventDefault();
                var newUnit = $("input[name='newUnit']").val();

                $.ajax({
                    url: "add_unit.php",
                    method: "POST",
                    data: { unit: newUnit },
                    success: function (response) {
                        alert("Unit added successfully!");
                        $("#unitModal").hide();
                        location.reload(); // Reload to reflect changes
                    }
                });
            });

            $("#addCategoryForm").submit(function (e) {
                e.preventDefault();
                var newCategory = $("input[name='newCategory']").val();

                $.ajax({
                    url: "add_category.php",
                    method: "POST",
                    data: { category: newCategory },
                    success: function (response) {
                        alert("Category added successfully!");
                        $("#categoryModal").hide();
                        location.reload(); // Reload to reflect changes
                    }
                });
            });

            $("#addSubcategoryForm").submit(function (e) {
                e.preventDefault();
                var category = $("select[name='categoryForSubcategory']").val();
                var newSubcategory = $("input[name='newSubcategory']").val();

                $.ajax({
                    url: "add_subcategory.php",
                    method: "POST",
                    data: { category: category, subcategory: newSubcategory },
                    success: function (response) {
                        alert("Subcategory added successfully!");
                        $("#subcategoryModal").hide();
                        location.reload(); // Reload to reflect changes
                    }
                });
            });

            $("#addCompanyForm").submit(function(e) {
                e.preventDefault();
                var newCompany = $("input[name='newCompany']").val();

                $.ajax({
                    url: "add_company.php",
                    method: "POST",
                    data: { newCompany: newCompany },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Add the new company to the companies dropdown
                            var companySelect = $("select[name='company']");
                            companySelect.append(new Option(response.company.name, response.company.name));
                            
                            // Add the new company to the modal's company list table
                            var newRow = `<tr data-id="${response.company.id}">
                                <td>${response.company.name}</td>
                                <td>
                                    <button class="btn btn-danger btn-sm" 
                                        onclick="deleteCompany('${response.company.id}')">
                                        Delete
                                    </button>
                                </td>
                            </tr>`;
                            $('#companyList').append(newRow);

                            // Clear just the company modal input
                            $("input[name='newCompany']").val('');

                            // Show success message
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: 'Company added successfully!',
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 3000
                            });
                        }
                    },
                    error: function(xhr, status, error) {
                        let errorMessage = 'An error occurred while adding the company';
                        try {
                            const response = JSON.parse(xhr.responseText);
                            errorMessage = response.message || errorMessage;
                        } catch (e) {
                            console.error('Error parsing response:', e);
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: errorMessage,
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000
                        });
                    }
                });
            });

            // Submit Forms via AJAX for Sales Tax Type and Costing Type
            $("#addSalesTaxForm").submit(function (e) {
                e.preventDefault();
                var newSalesTax = $("input[name='newSalesTax']").val();

                $.ajax({
                    url: "add_sales_tax.php",
                    method: "POST",
                    data: { sales_tax: newSalesTax },
                    success: function (response) {
                        alert("Sales Tax Type added successfully!");
                        $("#salesTaxModal").hide();
                        location.reload(); // Reload to reflect changes
                    }
                });
            });

            $("#addCostingTypeForm").submit(function (e) {
                e.preventDefault();
                var newCostingType = $("input[name='newCostingType']").val();

                $.ajax({
                    url: "add_costing_type.php",
                    method: "POST",
                    data: { costing_type: newCostingType },
                    success: function (response) {
                        alert("Costing Type added successfully!");
                        $("#costingTypeModal").hide();
                        location.reload(); // Reload to reflect changes
                    }
                });
            });

            // Initialize Select2 for company dropdown with proper selector
            $('select[name="company"]').select2({
                placeholder: "Search and select company",
                allowClear: true,
                width: '100%'
            });
        });

        // Generate QR Code
        function generateQRCode() {
            var code = document.querySelector('#qrcode').value; // Get the input value
            var svg = document.querySelector('#qrcodesvg'); // Get the SVG container

            // Clear previous QR code
            svg.innerHTML = '';

            if (code) {
                // Generate new QR code
                new QRCode(svg, {
                    text: code,
                    width: 100,
                    height: 100
                });

                // Show success message in SweetAlert2 popup
                Swal.fire({
                    icon: 'success',
                    title: 'QR Code Generated',
                    text: 'QR Code generated successfully!',
                    confirmButtonText: 'OK'
                });
                console.log("QR Code generated for: " + code); // Debugging
            } else {
                // Show error message in SweetAlert2 popup
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'QR Code input is empty. Please enter a value.',
                    confirmButtonText: 'OK'
                });
                console.log("QR Code input is empty."); // Debugging
            }
        }

        // Generate Barcode
        function generateBarcode() {
            var barcodeText = document.querySelector('#barcodetext').value; // Get the input value
            var element = document.querySelector('#barcode'); // Get the SVG container

            // Clear previous barcode
            element.innerHTML = '';

            if (barcodeText) {
                // Generate new barcode
                JsBarcode(element, barcodeText, {
                    format: "CODE128",
                    displayValue: true,
                    fontSize: 16
                });

                // Show success message in SweetAlert2 popup
                Swal.fire({
                    icon: 'success',
                    title: 'Barcode Generated',
                    text: 'Barcode generated successfully!',
                    confirmButtonText: 'OK'
                });
                console.log("Barcode generated for: " + barcodeText); // Debugging
            } else {
                // Show error message in SweetAlert2 popup
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Barcode input is empty. Please enter a value.',
                    confirmButtonText: 'OK'
                });
                console.log("Barcode input is empty."); // Debugging
            }
        }

        // Auto generate unique QR code
        function autoGenerateQRCode() {
            // Generate a UUID-like unique identifier
            const uniqueId = 'QR' + Date.now().toString(36) + Math.random().toString(36).substring(2, 5).toUpperCase();
            
            // Set the value in the input field
            document.getElementById('qrcode').value = uniqueId;
            
            // Generate the QR code with the unique ID
            var svg = document.querySelector('#qrcodesvg');
            svg.innerHTML = '';
            
            new QRCode(svg, {
                text: uniqueId,
                width: 100,
                height: 100
            });
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'QR Code Auto-Generated',
                text: 'Unique QR code has been generated successfully!',
                confirmButtonText: 'OK'
            });
        }
        
        // Auto generate unique barcode
        function autoGenerateBarcode() {
            // Generate a unique numeric barcode (13 digits, EAN-13 format)
            const prefix = '299'; // Custom prefix for your system
            const middle = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
            const timestamp = Date.now().toString().substring(5); // Fix: Changed substr to substring
            
            // Combine to create unique barcode (without check digit)
            let barcodeValue = prefix + middle + timestamp;
            
            // Calculate check digit for EAN-13
            let sum = 0;
            for(let i = 0; i < 12; i++) {
                sum += parseInt(barcodeValue.charAt(i)) * (i % 2 === 0 ? 1 : 3);
            }
            const checkDigit = (10 - (sum % 10)) % 10;
            
            // Add check digit to complete the barcode
            barcodeValue += checkDigit;
            
            // Set the value in the input field
            document.getElementById('barcodetext').value = barcodeValue;
            
            // Generate the barcode
            var element = document.querySelector('#barcode');
            element.innerHTML = '';
            
            JsBarcode(element, barcodeValue, {
                format: "EAN13",
                displayValue: true,
                fontSize: 16
            });
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Barcode Auto-Generated',
                text: 'Unique barcode has been generated successfully!',
                confirmButtonText: 'OK'
            });
        }

        function printItemList() {
            // Show print section before printing
            document.querySelector('.print-section').style.display = 'block';
            window.print();
            // Hide print section after printing
            setTimeout(() => {
                document.querySelector('.print-section').style.display = 'none';
            }, 1000);
        }

        // Prevent form submission when pressing Enter in barcode field
        function preventSubmit(event) {
            if (event.key === "Enter") {
                event.preventDefault();
                // Check which input triggered the event
                if (event.target.id === 'barcodetext') {
                    generateBarcode();
                } else if (event.target.id === 'qrcode') {
                    generateQRCode();
                }
                return false;
            }
        }

        function printBarcode(barcode, name) {
            const printArea = document.getElementById('printArea');
            printArea.innerHTML = '';
            
            // Create print container
            const container = document.createElement('div');
            container.style.position = 'fixed';
            container.style.top = '0';
            container.style.left = '0';
            container.style.width = '100%';
            container.style.height = '100%';
            container.style.display = 'flex';
            container.style.justifyContent = 'center';
            container.style.alignItems = 'center';
            container.style.backgroundColor = '#fff';
            
            // Create content wrapper
            const wrapper = document.createElement('div');
            wrapper.style.textAlign = 'center';
            
            // Create barcode SVG
            const barcodeContainer = document.createElement('div');
            const svgElement = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svgElement.setAttribute('id', 'barcodeprint');
            barcodeContainer.appendChild(svgElement);
            
            try {
                JsBarcode(svgElement, barcode, {
                    format: "CODE128",
                    width: 2,
                    height: 80,
                    displayValue: true,
                    fontSize: 14,
                    margin: 10
                });
                
                // Assemble elements
                wrapper.appendChild(barcodeContainer);
                container.appendChild(wrapper);
                printArea.appendChild(container);
                
                // Add print styles
                const style = document.createElement('style');
                style.textContent = `
                    @page {
                        size: A4;
                        margin: 0;
                    }
                    @media print {
                        html, body {
                            width: 210mm;
                            height: 297mm;
                            margin: 0 !important;
                            padding: 0 !important;
                        }
                        body * {
                            visibility: hidden !important;
                        }
                        #printArea, #printArea * {
                            visibility: visible !important;
                        }
                        #printArea {
                            position: absolute !important;
                            left: 0 !important;
                            top: 0 !important;
                            width: 100% !important;
                            height: 100% !important;
                        }
                        #barcodeprint {
                            width: 90% !important;
                            max-width: 300px !important;
                            height: auto !important;
                        }
                    }
                `;
                document.head.appendChild(style);
                
                // Show print area and print
                printArea.style.display = 'block';
                setTimeout(() => {
                    window.print();
                    document.head.removeChild(style);
                    printArea.style.display = 'none';
                }, 200);
                
            } catch (error) {
                console.error('Error generating barcode:', error);
                alert('Error generating barcode. Please check if the barcode value is valid.');
                printArea.style.display = 'none';
            }
        }

        function printQRCode(id, name) {
            // Create a container for printing
            const printArea = document.getElementById('printArea');
            printArea.innerHTML = '';
            
            // Create container for QR code
            const qrContainer = document.createElement('div');
            
            // Generate QR code
            new QRCode(qrContainer, {
                text: id,
                width: 100,
                height: 100
            });
            
            // Add product name
            const nameElement = document.createElement('div');
            nameElement.style.textAlign = 'center';
            nameElement.style.marginTop = '5px';
            nameElement.style.fontSize = '12px';
            nameElement.textContent = name;
            
            // Add elements to print area
            printArea.appendChild(qrContainer);
            printArea.appendChild(nameElement);
            
            // Style the print area
            printArea.style.display = 'flex';
            printArea.style.flexDirection = 'column';
            printArea.style.alignItems = 'center';
            printArea.style.padding = '10mm';
            
            // Print
            window.print();
            
            // Reset display
            printArea.style.display = 'none';
        }

        function printBoth(barcode, qrcode, name) {
            // Create a container for printing
            const printArea = document.getElementById('printArea');
            printArea.innerHTML = '';
            
            // Create a flex container for both codes
            const codesContainer = document.createElement('div');
            codesContainer.style.display = 'flex';
            codesContainer.style.justifyContent = 'space-around';
            codesContainer.style.width = '100%';
            codesContainer.style.marginBottom = '10px';
            
            // Create barcode container
            const barcodeContainer = document.createElement('div');
            const barcodeElement = document.createElement('svg');
            JsBarcode(barcodeElement, barcode, {
                format: "CODE128",
                width: 2,
                height: 100,
                displayValue: true,
                fontSize: 12
            });
            barcodeContainer.appendChild(barcodeElement);
            
            // Create QR code container
            const qrContainer = document.createElement('div');
            new QRCode(qrContainer, {
                text: qrcode,
                width: 100,
                height: 100
            });
            
            // Add both codes to the codes container
            codesContainer.appendChild(barcodeContainer);
            codesContainer.appendChild(qrContainer);
            
            // Add product name
            const nameElement = document.createElement('div');
            nameElement.style.textAlign = 'center';
            nameElement.style.marginTop = '10px';
            nameElement.style.fontSize = '14px';
            nameElement.style.fontWeight = 'bold';
            nameElement.textContent = name;
            
            // Add elements to print area
            printArea.appendChild(codesContainer);
            printArea.appendChild(nameElement);
            
            // Style the print area
            printArea.style.display = 'flex';
            printArea.style.flexDirection = 'column';
            printArea.style.alignItems = 'center';
            printArea.style.padding = '10mm';
            
            // Print
            window.print();
            
            // Reset display
            printArea.style.display = 'none';
        }

        // Add print styles
        const style = document.createElement('style');
        style.textContent = `
            @media print {
                body * {
                    visibility: hidden;
                }
                #printArea, #printArea * {
                    visibility: visible;
                }
                #printArea {
                    position: absolute;
                    left: 0;
                    top: 0;
                    width: 100%;
                }
            }
        `;
        document.head.appendChild(style);

        // Replace the existing form validation script with this:
        $(document).ready(function() {
            // Only validate unit selection for the main product form
            $('form[action="post.php"]').on('submit', function(e) {
                var unitValue = $('#unit').val();
                if (!unitValue) {
                    e.preventDefault();
                    alert('Please select a unit');
                    return false;
                }
                console.log('Form submitted with unit:', unitValue);
            });

            // Company form submission
            $("#addCompanyForm").submit(function(e) {
                e.preventDefault();
                var newCompany = $("input[name='newCompany']").val();

                $.ajax({
                    url: "add_company.php",
                    method: "POST",
                    data: { newCompany: newCompany },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Add the new company to the companies dropdown
                            var companySelect = $("select[name='company']");
                            companySelect.append(new Option(response.company.name, response.company.name));
                            
                            // Add the new company to the companies list in modal
                            $('#companyList').append(`
                                <tr>
                                    <td>${response.company.name}</td>
                                    <td>
                                        <button class="btn btn-danger btn-sm" 
                                            onclick="deleteCompany('${response.company.id}')">
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            `);

                            // Clear just the company modal input
                            $("input[name='newCompany']").val('');

                            // Show success message
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: 'Company added successfully!',
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 3000
                            });
                        }
                    },
                    error: function(xhr, status, error) {
                        let errorMessage = 'An error occurred while adding the company';
                        try {
                            const response = JSON.parse(xhr.responseText);
                            errorMessage = response.message || errorMessage;
                        } catch (e) {
                            console.error('Error parsing response:', e);
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: errorMessage,
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000
                        });
                    }
                });
            });
        });

        // Add this function after your other JavaScript functions
        function deleteCompany(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: 'delete_company.php',
                        method: 'POST',
                        data: { id: id },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                // Remove company from dropdown
                                $(`select[name='company'] option[value='${response.companyName}']`).remove();
                                
                                // Remove company from modal list
                                $(`#companyList tr[data-id='${id}']`).remove();

                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted!',
                                    text: response.message,
                                    toast: true,
                                    position: 'top-end',
                                    showConfirmButton: false,
                                    timer: 3000
                                });
                            }
                        },
                        error: function(xhr, status, error) {
                            let errorMessage = 'Failed to delete company';
                            try {
                                const response = JSON.parse(xhr.responseText);
                                errorMessage = response.message || errorMessage;
                            } catch (e) {
                                console.error('Error parsing response:', error);
                            }
                            
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: errorMessage,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 3000
                            });
                        }
                    });
                }
            });
        }

        function showUnauthorizedMessage(action) {
            if (action === "edit") {
                alert('You are not authorized to edit item records. Please contact your administrator for access.');
            } else if (action === "delete") {
                alert('You are not authorized to delete item records. Please contact your administrator for access.');
            } else if (action === "add_record") {
                alert('You are not authorized to add new item records. Please contact your administrator for access.');
            } else {
                alert('You are not authorized to perform this action. Please contact your administrator for access.');
            }
        }

    </script>

    <!-- Modal for Adding New Unit -->
    <div id="unitModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Add New Unit</h3>
            <form id="addUnitForm">
                <input type="text" name="newUnit" placeholder="Enter Unit Name" required>
                <button class="button" type="submit">Add</button>
            </form>
        </div>
    </div>

    <!-- Modal for Adding New Sales Tax Type -->
    <div id="salesTaxModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Add New Sales Tax Type</h3>
            <form id="addSalesTaxForm">
                <input type="text" name="newSalesTax" placeholder="Enter Sales Tax Type" required>
                <button class="button" type="submit">Add</button>
            </form>
        </div>
    </div>

    <!-- Modal for Adding New Costing Type -->
    <div id="costingTypeModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Add New Costing Type</h3>
            <form id="addCostingTypeForm">
                <input type="text" name="newCostingType" placeholder="Enter Costing Type" required>
                <button class="button" type="submit">Add</button>
            </form>
        </div>
    </div>

    <!-- Modal for Managing Companies -->
    <div id="companyModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Manage Companies</h3>
            <form id="addCompanyForm">
                <input type="text" name="newCompany" placeholder="Enter Company Name" required>
                <button class="button" type="submit">Add Company</button>
            </form>
            <div class="mt-4">
                <h4>Existing Companies</h4>
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Company Name</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="companyList">
                        <?php foreach ($companies as $company): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($company['Firm']); ?></td>
                            <td>
                                <button class="btn btn-danger btn-sm" 
                                    onclick="deleteCompany('<?php echo htmlspecialchars($company['id']); ?>')">
                                    Delete
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Print Area -->
    <div id="printArea" style="display: none;"></div>


<script>
document.addEventListener('DOMContentLoaded', () => {
  // Add buttons ke liye event delegation
  document.body.addEventListener('click', (e) => {
    if (
      e.target.classList.contains('add-tp') ||
      e.target.classList.contains('add-qr')
    ) {
      const original = e.target.closest('.d-flex');
      const clone = original.cloneNode(true);

      // Input field clear karen
      const input = clone.querySelector('input');
      input.value = '';

      // Remove add button from clone
      const addBtn = clone.querySelector('.add-tp, .add-qr');
      if (addBtn) addBtn.remove();

      // Keep delete button in clone so user can delete cloned field

      // Add margin for spacing
      clone.style.marginTop = '10px';

      // Insert cloned field after original
      original.parentNode.insertBefore(clone, original.nextSibling);
    }
  });

  // Delete buttons ke liye event delegation
  document.body.addEventListener('click', (e) => {
    if (
      e.target.classList.contains('remove-tp') ||
      e.target.classList.contains('remove-qr')
    ) {
      const group = e.target.closest('.d-flex');

      // Prevent deleting original field (which has add button)
      const hasAddButton = group.querySelector('.add-tp, .add-qr') !== null;

      if (!hasAddButton) {
        // This is cloned field, delete it
        group.remove();
      }
      // Original field delete button pe click par kuch nahi kare
    }
  });
});

</script>


</body>



</html>