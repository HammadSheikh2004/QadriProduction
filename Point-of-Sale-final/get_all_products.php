<?php
// get_all_products.php
header('Content-Type: application/json');

// DB connection (adjust credentials)
$conn = new mysqli("localhost", "root", "", "qadri_updated");

if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

// Query products table
$sql = "SELECT name, barcode, tp AS price, unit FROM products";
$result = $conn->query($sql);

$items = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
}

echo json_encode($items);
$conn->close();
?>
