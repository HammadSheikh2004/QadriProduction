<?php
require_once('../../../../server/config/config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $salesTax = $_POST['sales_tax'];

    try {
        $stmt = $pdo->prepare("INSERT INTO sales_tax_type (tax_type) VALUES (:sales_tax)");
        $stmt->bindParam(':sales_tax', $salesTax);
        $stmt->execute();
        echo "Sales Tax Type added successfully!";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>