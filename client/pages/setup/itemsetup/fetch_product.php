<?php
require_once('../../../../server/config/config.php');

if (isset($_POST['id'])) {
    $productId = $_POST['id'];

    // Fetch product details
    $query = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $query->bindParam(':id', $productId);
    $query->execute();
    $product = $query->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        echo json_encode($product);
    } else {
        echo json_encode(['error' => 'Product not found']);
    }
} else {
    echo json_encode(['error' => 'Invalid request']);
}
?>