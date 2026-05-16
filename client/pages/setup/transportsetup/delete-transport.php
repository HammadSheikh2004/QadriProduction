<?php
// delete-transport.php

// Include the database connection file
require_once('../../../../server/config/config.php');

// Set header to return JSON
header('Content-Type: application/json');

// Fetch transport ID
$id = $_GET['id'];

try {
    // Delete transport record
    $stmt = $pdo->prepare("DELETE FROM transport WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();

    // Return success response
    echo json_encode(['status' => 'success', 'message' => 'Transport record deleted successfully!']);
} catch (PDOException $e) {
    // Return error response
    echo json_encode(['status' => 'error', 'message' => 'Failed to delete transport record: ' . $e->getMessage()]);
}
?>