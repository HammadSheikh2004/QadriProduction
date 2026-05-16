<?php
require_once('../../../../server/config/config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $unit = $_POST['unit'];

    try {
        $stmt = $pdo->prepare("INSERT INTO unit (unit_name) VALUES (:unit)");
        $stmt->bindParam(':unit', $unit);
        $stmt->execute();
        echo "Unit added successfully!";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>