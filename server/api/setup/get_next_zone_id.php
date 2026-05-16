<?php
header('Content-Type: application/json');
require_once '../../config/db_connection.php';

$response = ['success' => false, 'nextId' => '', 'message' => ''];

try {
    $conn = getConnection();
    
    // Get the highest zone number
    $query = "SELECT zone_id FROM zones WHERE zone_id LIKE 'Zone-%' ORDER BY CAST(SUBSTRING(zone_id, 6) AS UNSIGNED) DESC LIMIT 1";
    $result = $conn->query($query);
    
    if ($result && $row = $result->fetch_assoc()) {
        // Extract the number and increment
        $currentNumber = intval(substr($row['zone_id'], 5));
        $nextNumber = $currentNumber + 1;
    } else {
        // Start with 1 if no existing zones
        $nextNumber = 1;
    }
    
    // Format the next ID with leading zeros
    $nextId = sprintf("Zone-%04d", $nextNumber);
    
    $response['success'] = true;
    $response['nextId'] = $nextId;
    
    $conn->close();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
