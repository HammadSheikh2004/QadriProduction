<?php
// Turn on error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include config
require_once('../../../../server/config/config.php');

// Start a session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Basic form validation
        if (empty($_POST['name'])) {
            throw new Exception("Item name is required");
        }

        // Handle form data
        $name = $_POST['name'];
        $unit = $_POST['unit'];
        $category = $_POST['category'];
        $sub_category = $_POST['subcategory'] ?? '';
        $company = $_POST['company'];
        $description = $_POST['description'] ?? '';
        $qrcode = $_POST['qrcode'] ?? '';
        $barcode = $_POST['barcode'] ?? '';
        $active = isset($_POST['active']) ? 1 : 0;

        // Financial details - preserve raw numeric values without forcing decimal format
        $pprice = $_POST['pprice'];
        $opprice = $_POST['opprice'] ?? '';
        $packing = $_POST['packing'] ?? '';
        $tp = $_POST['tp'];
        $wholesaleprice = $_POST['wholesaleprice'];
        $openingqty = $_POST['openingqty'] ?? '';
        $requiredqty = $_POST['requiredqty'] ?? '';
        $discount = $_POST['discount'] ?? '';

        // Taxation details
        $tax = $_POST['tax'] ?? '';
        $saletax = $_POST['saletax'] ?? '';
        $furthertax = $_POST['furthertax'] ?? '';
        $ati = $_POST['ati'] ?? '';
        $costingtype = $_POST['costingtype'] ?? '';

        // Get subcategory name if needed
        if ($sub_category) {
            $stmt = $pdo->prepare("SELECT subcategory FROM subcategories WHERE id = ?");
            $stmt->execute([$sub_category]);
            $subcategory_name = $stmt->fetchColumn();
        } else {
            $subcategory_name = null;
        }
        
        // Handle file upload
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = 'images/';
            
            // Create directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $filename = date('YmdHis') . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = $filename;
            }
        }
        
        // Insert data into database
        $stmt = $pdo->prepare("
            INSERT INTO products (
                id, name, unit, category, sub_category, company, 
                packing, barcode, qrcode, image, active, description,
                pprice, opprice, tp, wholesaleprice, openingqty, discount, 
                tax, saletax, furthertax, ati
            ) VALUES (
                ?, ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?
            )
        ");

        $stmt->execute([
            $id, $name, $unit, $category, $subcategory_name, $company,
            $packing, $barcode, $qrcode, $image, $active, $description,
            $pprice, $opprice, $tp, $wholesaleprice, $openingqty, $discount,
            $tax, $saletax, $furthertax, $ati
        ]);
        
        // Redirect back to index.php with success message
        header("Location: index.php?status=success");
        exit();
        
    } catch (PDOException $e) {
        // Database error
        header("Location: index.php?status=error&message=" . urlencode("Database error: " . $e->getMessage()));
        exit();
    } catch (Exception $e) {
        // General error
        header("Location: index.php?status=error&message=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    // Not a POST request
    header("Location: index.php");
    exit();
}
?>