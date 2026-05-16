<?php
$conn = new mysqli("localhost", "root", "", "u808919719_factory");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$barcode = $_GET['barcode'] ?? '';
$name = $_GET['name'] ?? '';

if ($barcode !== '') {
    $stmt = $conn->prepare("SELECT product_name, sale_price FROM product WHERE barcode = ?");
    $stmt->bind_param("s", $barcode);
} elseif ($name !== '') {
    $stmt = $conn->prepare("SELECT barcode, sale_price FROM product WHERE product_name = ?");
    $stmt->bind_param("s", $name);
} else {
    echo json_encode([]);
    exit;
}

$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode($row);
} else {
    echo json_encode([]);
}

$stmt->close();
$conn->close();
?>
