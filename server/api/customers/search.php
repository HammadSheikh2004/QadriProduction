<?php
require_once('../../config/config.php');
header('Content-Type: application/json');

try {
    $searchTerm = $_GET['term'] ?? '';
    
    $sql = "SELECT id, customer_id, business_name, address 
            FROM customers_details 
            WHERE business_name LIKE :term 
            OR customer_id LIKE :term 
            OR address LIKE :term 
            LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['term' => "%$searchTerm%"]);
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $customers]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
