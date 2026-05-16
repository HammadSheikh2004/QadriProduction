<?php
$conn = new mysqli("localhost", "root", "", "u808919719_factory");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$barcode = $_POST['barcode'] ?? '';
$product_name = $_POST['product_name'] ?? '';
$total_price = $_POST['total_price'] ?? 0;
$qty = $_POST['qty'] ?? 1;
$amount = $_POST['amount'] ?? 0;

$stmt = $conn->prepare("INSERT INTO pos_items (barcode, product_name, total_price, qty, amount) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("ssdii", $barcode, $product_name, $total_price, $qty, $amount);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => $stmt->error]);
}

$stmt->close();
$conn->close();
?>
