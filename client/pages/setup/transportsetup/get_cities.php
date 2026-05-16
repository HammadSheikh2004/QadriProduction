<?php
header('Content-Type: application/json');

// Include the database connection file
require_once('../../../../server/config/config.php');

try {
    $stmt = $pdo->query("SELECT id, name FROM city");
    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($cities);
} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}

// Close the connection
$pdo = null;
?>