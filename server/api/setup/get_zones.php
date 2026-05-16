<?php
header('Content-Type: application/json');
require_once '../../config/db_connection.php';

$response = ['success' => false, 'zones' => [], 'message' => ''];

try {
    $conn = getConnection();
    $query = "SELECT zone_id, zone_name, area_name FROM zones ORDER BY zone_id";
    $result = $conn->query($query);

    if ($result) {
        $zones = [];
        while ($row = $result->fetch_assoc()) {
            $zones[] = $row;
        }
        $response['success'] = true;
        $response['zones'] = $zones;
    } else {
        throw new Exception('Failed to fetch zones.');
    }

    $conn->close();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
