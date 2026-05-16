<?php
require_once('../server/config/config.php');

$barcode = $_POST['barcode'] ?? '';
$name = $_POST['name'] ?? '';
$price = $_POST['price'] ?? 0;
$qty = $_POST['qty'] ?? 0;
$unit = $_POST['unit'] ?? '';
$amount = $_POST['amount'] ?? 0;
$net_amount = $_POST['net_amount'] ?? 0;

if ($name === '') {
    echo "No product name provided";
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO held_items (barcode, name, price, qty, unit, amount, net_amount, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$barcode, $name, $price, $qty, $unit, $amount, $net_amount]);
    echo "success";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
