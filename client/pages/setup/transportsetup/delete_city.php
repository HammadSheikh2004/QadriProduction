<?php
require_once('../../../../server/config/config.php');

// Ensure proper content type
header('Content-Type: application/json; charset=utf-8');

try {
    // Validate request method and parameters
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (!isset($_POST['cityId']) || empty($_POST['cityId'])) {
        throw new Exception('City ID is required');
    }

    $cityId = filter_var($_POST['cityId'], FILTER_VALIDATE_INT);
    if ($cityId === false) {
        throw new Exception('Invalid city ID format');
    }

    // Check if city is being used in transport table
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM transport WHERE city_id = ?");
    $checkStmt->execute([$cityId]);
    $count = $checkStmt->fetchColumn();

    if ($count > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cannot delete city as it is being used by one or more transport records.'
        ]);
        exit;
    }

    // Delete the city
    $stmt = $pdo->prepare("DELETE FROM city WHERE id = ?");
    $stmt->execute([$cityId]);

    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'City deleted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'City not found or already deleted'
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
