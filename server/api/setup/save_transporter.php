<?php
header('Content-Type: application/json');
require_once '../../config/db_connection.php';

$response = ['success' => false, 'message' => '', 'debug' => []];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST is allowed.');
    }

    // Validate input data
    $transporterId = trim($_POST['transporterId'] ?? '');
    $transporterName = trim($_POST['transporterName'] ?? '');
    $transportName = trim($_POST['transportName'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $cellNo = trim($_POST['cellNo'] ?? '');

    if (empty($transporterId) || empty($transporterName) || empty($transportName) || empty($address) || empty($cellNo)) {
        throw new Exception('All fields are required except visiting card.');
    }

    // Validate Transporter ID format
    if (!preg_match('/^T-\d{4}$/', $transporterId)) {
        throw new Exception('Invalid Transporter ID format. Expected format: T-XXXX');
    }

    // Handle file upload
    $visitingCardPath = null;
    if (isset($_FILES['visitingCard']) && $_FILES['visitingCard']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../../../uploads/visiting_cards/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileInfo = pathinfo($_FILES['visitingCard']['name']);
        $extension = strtolower($fileInfo['extension']);
        
        // Validate file type
        $allowedTypes = ['jpg', 'jpeg', 'png'];
        if (!in_array($extension, $allowedTypes)) {
            throw new Exception('Invalid file type. Only JPG, JPEG, and PNG files are allowed.');
        }

        // Generate unique filename
        $filename = $transporterId . '_' . time() . '.' . $extension;
        $targetPath = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['visitingCard']['tmp_name'], $targetPath)) {
            $visitingCardPath = 'uploads/visiting_cards/' . $filename;
        } else {
            throw new Exception('Failed to upload visiting card.');
        }
    }

    $conn = getConnection();
    $conn->begin_transaction();

    try {
        // Check if transporter ID already exists
        $stmt = $conn->prepare("SELECT transporter_id FROM transporters WHERE transporter_id = ?");
        if (!$stmt) {
            throw new Exception('Failed to prepare SELECT statement: ' . $conn->error);
        }
        $stmt->bind_param("s", $transporterId);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();

        if ($exists) {
            // Update existing transporter
            $sql = "UPDATE transporters SET transporter_name = ?, transport_name = ?, address = ?, cell_no = ?";
            if ($visitingCardPath) {
                $sql .= ", visiting_card_path = ?";
            }
            $sql .= " WHERE transporter_id = ?";

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception('Failed to prepare UPDATE statement: ' . $conn->error);
            }

            if ($visitingCardPath) {
                $stmt->bind_param("ssssss", $transporterName, $transportName, $address, $cellNo, $visitingCardPath, $transporterId);
            } else {
                $stmt->bind_param("sssss", $transporterName, $transportName, $address, $cellNo, $transporterId);
            }
        } else {
            // Insert new transporter
            $stmt = $conn->prepare("INSERT INTO transporters (transporter_id, transporter_name, transport_name, address, cell_no, visiting_card_path) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                throw new Exception('Failed to prepare INSERT statement: ' . $conn->error);
            }
            $stmt->bind_param("ssssss", $transporterId, $transporterName, $transportName, $address, $cellNo, $visitingCardPath);
        }

        if (!$stmt->execute()) {
            throw new Exception('Failed to execute query: ' . $stmt->error);
        }

        $conn->commit();
        $response['success'] = true;
        $response['message'] = 'Transporter saved successfully';
        
        $stmt->close();
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    } finally {
        $conn->close();
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    $response['debug']['error'] = $e->getMessage();
    $response['debug']['trace'] = $e->getTraceAsString();
}

echo json_encode($response, JSON_PRETTY_PRINT);
