<?php
header('Content-Type: application/json');

// DB connection (adjust credentials)
$conn = new mysqli("localhost", "root", "", "qadri_updated");

if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

// Collect inputs (allow partial inputs)
$barcode = $_POST['barcode'] ?? '';
$product_name = $_POST['product_name'] ?? '';
$total_price = floatval($_POST['total_price'] ?? 0);
$qty = intval($_POST['qty'] ?? 0);
$unit = $_POST['unit'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$net_amount = floatval($_POST['net_amount'] ?? 0);

// Skip completely empty rows
if (empty($barcode) && empty($product_name)) {
    echo json_encode(['status' => 'skipped', 'message' => 'Empty row']);
    exit;
}

// Prepare insert
$stmt = $conn->prepare("
    INSERT INTO pos_item (barcode, product_name, total_price, qty, unit, amount, net_amount)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

// Bind params (barcode, name, price, qty, unit, amount, net_amount)
$stmt->bind_param("ssdisdd", $barcode, $product_name, $total_price, $qty, $unit, $amount, $net_amount);

// Execute
if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error]);
}

$stmt->close();
$conn->close();
?>
