<?php
header('Content-Type: application/json');
require_once '../../config/db_connection.php';

$response = ['success' => false, 'nextId' => '', 'message' => ''];

try {
    $conn = getConnection();
    
    // Get the highest transporter number
    $query = "SELECT transporter_id FROM transporters WHERE transporter_id LIKE 'T-%' ORDER BY CAST(SUBSTRING(transporter_id, 3) AS UNSIGNED) DESC LIMIT 1";
    $result = $conn->query($query);
    
    if ($result && $row = $result->fetch_assoc()) {
        // Extract the number and increment
        $currentNumber = intval(substr($row['transporter_id'], 2));
        $nextNumber = $currentNumber + 1;
    } else {
        // Start with 1 if no existing transporters
        $nextNumber = 1;
    }
    
    // Format the next ID with leading zeros
    $nextId = sprintf("T-%04d", $nextNumber);
    
    $response['success'] = true;
    $response['nextId'] = $nextId;
    
    $conn->close();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
