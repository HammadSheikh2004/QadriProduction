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

// Check edit permission
if (!checkUserPermission('Setup', 'item_setup', 'edit')) {
    die("<script>alert('You do not have permission to edit items.'); window.location.href='index.php';</script>");
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Fetch product data
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        // Process form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                // Don't format values before saving - preserve exact input values
                
                $stmt = $pdo->prepare("UPDATE products SET 
                    name = :name,
                    unit = :unit,
                    category = :category,
                    sub_category = :sub_category,
                    company = :company,
                    description = :description,
                    qrcode = :qrcode,
                    barcode = :barcode,
                    active = :active,
                    pprice = :pprice,
                    opprice = :opprice,
                    packing = :packing,
                    tp = :tp,
                    wholesaleprice = :wholesaleprice,
                    openingqty = :openingqty,
                    required_qty = :required_qty,
                    discount = :discount,
                    tax = :tax,
                    saletax = :saletax,
                    furthertax = :furthertax,
                    ati = :ati
                    WHERE id = :id");

                // Execute with all parameters at once
                $stmt->execute([
                    'name' => $_POST['name'],
                    'unit' => $_POST['unit'],
                    'category' => $_POST['category'],
                    'sub_category' => $_POST['subcategory'],
                    'company' => $_POST['company'],
                    'description' => $_POST['description'],
                    'qrcode' => $_POST['qrcode'] ?? null,
                    'barcode' => $_POST['barcode'] ?? null,
                    'active' => isset($_POST['active']) ? 1 : 0,
                    'pprice' => $_POST['pprice'],
                    'opprice' => $_POST['opprice'] ?? null,
                    'packing' => $_POST['packing'],
                    'tp' => $_POST['tp'],
                    'wholesaleprice' => $_POST['wholesaleprice'],
                    'openingqty' => $_POST['openingqty'] ?? null,
                    'required_qty' => $_POST['required_qty'] ?? null,
                    'discount' => $_POST['discount'] ?? null,
                    'tax' => $_POST['tax'] ?? null,
                    'saletax' => $_POST['saletax'] ?? null,
                    'furthertax' => $_POST['furthertax'] ?? null,
                    'ati' => $_POST['ati'] ?? null,
                    'id' => $id
                ]);

                header("Location: index.php?status=updated");
                exit;
            } catch (PDOException $e) {
                echo "Error: " . $e->getMessage();
            }
        }
    } else {
        header("Location: index.php");
        exit;
    }
}

// Fetch required data for dropdowns
$units = $pdo->query("SELECT * FROM unit")->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query("SELECT DISTINCT name FROM categories")->fetchAll(PDO::FETCH_ASSOC);

// Fetch subcategories for the product's category using the correct column name
$stmt = $pdo->prepare("SELECT * FROM subcategories WHERE category = :category");
$stmt->bindParam(':category', $product['category']);
$stmt->execute();
$subcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$companies = $pdo->query("SELECT DISTINCT Firm FROM vendors")->fetchAll(PDO::FETCH_ASSOC);
$sales_tax_types = $pdo->query("SELECT * FROM sales_tax_type")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Edit Product</h2>
        <form method="POST" class="row g-3">
            <!-- Basic Information -->
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($product['name']); ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label">Unit</label>
                <select name="unit" class="form-select">
                    <?php foreach ($units as $unit): ?>
                        <option value="<?php echo $unit['id']; ?>" <?php echo ($product['unit'] == $unit['id']) ? 'selected' : ''; ?>>
                            <?php echo $unit['unit_name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="category" class="form-select" id="category">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['name']; ?>" <?php echo ($product['category'] == $category['name']) ? 'selected' : ''; ?>>
                            <?php echo $category['name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Sub-Category</label>
                <select name="subcategory" class="form-select" id="subcategory">
                    <option value="">Select Sub-Category</option>
                    <?php foreach ($subcategories as $subcategory): ?>
                        <option value="<?php echo $subcategory['name']; ?>" <?php echo ($product['category'] == $subcategory['name']) ? 'selected' : ''; ?>>
                            <?php echo $subcategory['name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Company</label>
                <select name="company" class="form-select">
                    <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['Firm']; ?>" <?php echo ($product['company'] == $company['Firm']) ? 'selected' : ''; ?>>
                            <?php echo $company['Firm']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12">
                <label class="form-label">Description</label>
                <input type="text" class="form-control" name="description" value="<?php echo htmlspecialchars($product['description']); ?>">
            </div>

            <!-- Add these fields before the Financial Details section -->
            <div class="col-md-4">
                <label class="form-label">CTN</label>
                <input type="number" class="form-control" name="ctn" value="<?php echo htmlspecialchars($product['ctn'] ?? ''); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Opening Qty</label>
                <input type="number" class="form-control" name="openingqty" value="<?php echo htmlspecialchars($product['openingqty'] ?? ''); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Opening Price</label>
                <input type="number" class="form-control" name="opprice" value="<?php echo htmlspecialchars($product['opprice'] ?? ''); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Discount</label>
                <input type="number" class="form-control" name="discount" value="<?php echo htmlspecialchars($product['discount'] ?? ''); ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label">Barcode</label>
                <input type="text" class="form-control" name="barcode" value="<?php echo htmlspecialchars($product['barcode'] ?? ''); ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label">QR Code</label>
                <input type="text" class="form-control" name="qrcode" value="<?php echo htmlspecialchars($product['qrcode'] ?? ''); ?>">
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" name="active" <?php echo ($product['active'] ?? 0) ? 'checked' : ''; ?>>
                    <label class="form-check-label">Active</label>
                </div>
            </div>

            <!-- Financial Details -->
            <div class="col-md-4">
                <label class="form-label">Purchase Price</label>
                <input type="number" class="form-control" name="pprice" step="any" value="<?php echo htmlspecialchars($product['pprice']); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">TP</label>
                <input type="number" class="form-control" name="tp" step="any" value="<?php echo htmlspecialchars($product['tp']); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Wholesale Price</label>
                <input type="number" class="form-control" name="wholesaleprice" step="any" value="<?php echo htmlspecialchars($product['wholesaleprice']); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Packing</label>
                <input type="text" class="form-control" name="packing" value="<?php echo htmlspecialchars($product['packing']); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Required Quantity</label>
                <input type="number" class="form-control" name="required_qty" value="<?php echo htmlspecialchars($product['required_qty'] ?? ''); ?>">
            </div>

            <!-- Taxation Details -->
            <div class="col-md-6">
                <label class="form-label">Sales Tax Type</label>
                <select name="tax" class="form-select">
                    <?php foreach ($sales_tax_types as $tax_type): ?>
                        <option value="<?php echo $tax_type['id']; ?>" <?php echo ($product['tax'] == $tax_type['id']) ? 'selected' : ''; ?>>
                            <?php echo $tax_type['tax_type']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Sales Tax %</label>
                <input type="number" class="form-control" name="saletax" value="<?php echo htmlspecialchars($product['saletax']); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Further Tax %</label>
                <input type="number" class="form-control" name="furthertax" value="<?php echo htmlspecialchars($product['furthertax']); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Ait %</label>
                <input type="number" class="form-control" name="ati" value="<?php echo htmlspecialchars($product['ati']); ?>">
            </div>

            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary">Update Product</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Function to load subcategories
            function loadSubcategories(selectedCategory, selectedSubcategory = '') {
                var subcategoryDropdown = $("#subcategory");
                
                // Show loading indicator
                subcategoryDropdown.html('<option value="">Loading...</option>');
                
                // Fetch subcategories via AJAX
                $.ajax({
                    url: 'fetch_subcategories.php',
                    type: 'POST',
                    data: { category: selectedCategory },
                    dataType: 'html',
                    success: function(response) {
                        subcategoryDropdown.html(response);
                        
                        // If there's a selected subcategory value, set it
                        if(selectedSubcategory) {
                            subcategoryDropdown.val(selectedSubcategory);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX Error:", error);
                        subcategoryDropdown.html('<option value="">Error loading subcategories</option>');
                    }
                });
            }
            
            // Load subcategories when page loads if category is selected
            var initialCategory = $("#category").val();
            var initialSubcategory = "<?php echo htmlspecialchars($product['sub_category']); ?>";
            
            if(initialCategory) {
                loadSubcategories(initialCategory, initialSubcategory);
            }
            
            // Handle category change
            $("#category").change(function() {
                var selectedCategory = $(this).val();
                if(selectedCategory) {
                    loadSubcategories(selectedCategory);
                } else {
                    $("#subcategory").html('<option value="">Select Sub Category</option>');
                }
            });
        });
    </script>
</body>
</html>
