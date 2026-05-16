<?php
require_once('../../../../server/config/config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'];

    try {
        $stmt = $pdo->prepare("INSERT INTO subcategories (category) VALUES (:category)");
        $stmt->bindParam(':category', $category);
        $stmt->execute();
        echo "Category added successfully!";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>