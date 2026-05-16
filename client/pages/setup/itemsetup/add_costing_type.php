<?php
require_once('../../../../server/config/config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $costingType = $_POST['costing_type'];

    try {
        $stmt = $pdo->prepare("INSERT INTO costing_type (costing_type) VALUES (:costing_type)");
        $stmt->bindParam(':costing_type', $costingType);
        $stmt->execute();
        echo "Costing Type added successfully!";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>