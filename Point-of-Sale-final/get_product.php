<?php
require_once('../server/config/config.php');// Make sure this file connects to your DB

$barcode = $_GET['barcode'] ?? '';
$name = $_GET['name'] ?? '';

if ($barcode !== '') {
    $stmt = $pdo->prepare("SELECT name, tp, unit FROM products WHERE barcode = ?");
    $stmt->execute([$barcode]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($product);
    exit;
}

if ($name !== '') {
    $stmt = $pdo->prepare("SELECT barcode, tp, unit FROM products WHERE name = ?");
    $stmt->execute([$name]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($product);
    exit;
}
?>
