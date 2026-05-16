<?php
header('Content-Type: application/json');
require_once '../../config/db_connection.php';

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST is allowed.');
    }

    $transporterId = $_POST['transporterId'] ?? '';
    if (empty($transporterId)) {
        throw new Exception('Transporter ID is required.');
    }

    $conn = getConnection();
    $conn->begin_transaction();

    try {
        // Get the visiting card path before deleting
        $stmt = $conn->prepare("SELECT visiting_card_path FROM transporters WHERE transporter_id = ?");
        $stmt->bind_param("s", $transporterId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $visitingCardPath = $row['visiting_card_path'] ?? null;
        $stmt->close();

        // Delete the transporter
        $stmt = $conn->prepare("DELETE FROM transporters WHERE transporter_id = ?");
        if (!$stmt) {
            throw new Exception('Failed to prepare DELETE statement: ' . $conn->error);
        }
        $stmt->bind_param("s", $transporterId);

        if (!$stmt->execute()) {
            throw new Exception('Failed to delete transporter: ' . $stmt->error);
        }

        // Delete the visiting card file if it exists
        if ($visitingCardPath && file_exists("../../../" . $visitingCardPath)) {
            unlink("../../../" . $visitingCardPath);
        }

        $conn->commit();
        $response['success'] = true;
        $response['message'] = 'Transporter deleted successfully';
        
        $stmt->close();
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    } finally {
        $conn->close();
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
