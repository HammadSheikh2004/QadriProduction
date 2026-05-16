<?php
header('Content-Type: application/json');
require_once '../../config/db_connection.php';

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zoneId'])) {
        $zoneId = $_POST['zoneId'];
        
        $conn = getConnection();
        $stmt = $conn->prepare("DELETE FROM zones WHERE zone_id = ?");
        $stmt->bind_param("s", $zoneId);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Zone deleted successfully.';
        } else {
            throw new Exception('Failed to delete zone.');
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
