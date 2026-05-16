<?php
require_once('../../config/config.php');
header('Content-Type: application/json');

try {
    $sql = "SELECT DISTINCT unit FROM products WHERE unit IS NOT NULL AND unit != '' ORDER BY unit";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $units = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode(['success' => true, 'data' => $units]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
