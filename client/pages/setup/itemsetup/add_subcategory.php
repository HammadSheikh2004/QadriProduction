<?php
require_once('../../../../server/config/config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'];
    $subcategory = $_POST['subcategory'];

    try {
        $stmt = $pdo->prepare("INSERT INTO subcategories (category, subcategory) VALUES (:category, :subcategory)");
        $stmt->bindParam(':category', $category);
        $stmt->bindParam(':subcategory', $subcategory);
        $stmt->execute();
        echo "Subcategory added successfully!";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>