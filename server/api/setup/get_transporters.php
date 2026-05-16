<?php
header('Content-Type: application/json');
require_once '../../config/db_connection.php';

$response = ['success' => false, 'transporters' => [], 'message' => ''];

try {
    $conn = getConnection();
    $query = "SELECT transporter_id, transporter_name, transport_name, address, cell_no, visiting_card_path FROM transporters ORDER BY transporter_id";
    $result = $conn->query($query);

    if ($result) {
        $transporters = [];
        while ($row = $result->fetch_assoc()) {
            $transporters[] = $row;
        }
        $response['success'] = true;
        $response['transporters'] = $transporters;
    } else {
        throw new Exception('Failed to fetch transporters.');
    }

    $conn->close();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
