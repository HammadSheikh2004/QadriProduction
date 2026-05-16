<?php
header('Content-Type: application/json');
require_once '../../config/db_connection.php';

$response = ['success' => false, 'zone' => null, 'message' => ''];

try {
    if (isset($_GET['zoneId'])) {
        $zoneId = $_GET['zoneId'];
        
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT zone_id, zone_name FROM zones WHERE zone_id = ?");
        $stmt->bind_param("s", $zoneId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $response['success'] = true;
            $response['zone'] = $row;
        } else {
            throw new Exception('Zone not found.');
        }

        $stmt->close();
        $conn->close();
    } else {
        throw new Exception('Zone ID is required.');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
