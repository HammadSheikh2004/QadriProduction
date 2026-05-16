<?php
header('Content-Type: application/json');
require_once '../../config/db_connection.php';

$response = ['success' => false, 'transporter' => null, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception('Invalid request method. Only GET is allowed.');
    }

    $transporterId = $_GET['transporterId'] ?? '';
    if (empty($transporterId)) {
        throw new Exception('Transporter ID is required.');
    }

    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM transporters WHERE transporter_id = ?");
    if (!$stmt) {
        throw new Exception('Failed to prepare SELECT statement: ' . $conn->error);
    }

    $stmt->bind_param("s", $transporterId);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to execute query: ' . $stmt->error);
    }

    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $response['success'] = true;
        $response['transporter'] = $row;
    } else {
        throw new Exception('Transporter not found.');
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
