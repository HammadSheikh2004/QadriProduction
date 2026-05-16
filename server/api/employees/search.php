<?php
require_once('../../config/config.php');
header('Content-Type: application/json');

try {
    $sql = "SELECT id, employee_id, CONCAT(first_name, ' ', last_name) as name 
            FROM employees 
            WHERE position = 'Sales Officer' 
            AND status = 'Active' 
            ORDER BY first_name, last_name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $salesOfficers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $salesOfficers]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
