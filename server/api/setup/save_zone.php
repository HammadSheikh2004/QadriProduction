<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
require_once '../../config/db_connection.php';

// Initialize response array
$response = ['success' => false, 'message' => '', 'debug' => []];

try {
    // Log incoming data
    $response['debug']['post_data'] = $_POST;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST is allowed.');
    }

    // Validate input data
    $zoneId = trim($_POST['zoneId'] ?? '');
    $zoneName = trim($_POST['zoneName'] ?? '');
    $areaName = trim($_POST['areaName'] ?? '');

    // Log cleaned data
    $response['debug']['cleaned_data'] = [
        'zoneId' => $zoneId,
        'zoneName' => $zoneName,
        'areaName' => $areaName
    ];

    if (empty($zoneId) || empty($zoneName) || empty($areaName)) {
        throw new Exception('Zone ID, Zone Name, and Area Name are required.');
    }

    // Validate Zone ID format
    if (!preg_match('/^Zone-\d{4}$/', $zoneId)) {
        throw new Exception('Invalid Zone ID format. Expected format: Zone-XXXX');
    }

    $conn = getConnection();

    // Start transaction
    $conn->begin_transaction();

    try {
        // Check if zone ID already exists
        $stmt = $conn->prepare("SELECT zone_id FROM zones WHERE zone_id = ?");
        if (!$stmt) {
            throw new Exception('Failed to prepare SELECT statement: ' . $conn->error);
        }
        $stmt->bind_param("s", $zoneId);
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to execute SELECT query: ' . $stmt->error);
        }
        
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();

        // Prepare the appropriate statement
        if ($exists) {
            $stmt = $conn->prepare("UPDATE zones SET zone_name = ?, area_name = ? WHERE zone_id = ?");
            if (!$stmt) {
                throw new Exception('Failed to prepare UPDATE statement: ' . $conn->error);
            }
            $stmt->bind_param("sss", $zoneName, $areaName, $zoneId);
            $response['debug']['operation'] = 'update';
        } else {
            $stmt = $conn->prepare("INSERT INTO zones (zone_id, zone_name, area_name) VALUES (?, ?, ?)");
            if (!$stmt) {
                throw new Exception('Failed to prepare INSERT statement: ' . $conn->error);
            }
            $stmt->bind_param("sss", $zoneId, $zoneName, $areaName);
            $response['debug']['operation'] = 'insert';
        }

        // Execute the statement
        if (!$stmt->execute()) {
            throw new Exception('Failed to execute ' . ($exists ? 'UPDATE' : 'INSERT') . ' query: ' . $stmt->error);
        }

        // Commit transaction
        $conn->commit();
        
        $response['success'] = true;
        $response['message'] = 'Zone saved successfully';
        $response['debug']['affected_rows'] = $stmt->affected_rows;
        
        $stmt->close();
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        throw $e;
    } finally {
        $conn->close();
    }
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    $response['debug']['error'] = $e->getMessage();
    $response['debug']['trace'] = $e->getTraceAsString();
}

// Send response
echo json_encode($response, JSON_PRETTY_PRINT);
