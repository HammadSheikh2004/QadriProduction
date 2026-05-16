<?php
include '../config/config.php';

try {
    $stmt = $pdo->prepare("
        DELETE FROM connections 
        WHERE connected_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $result = $stmt->execute();
    
    $deleted = $stmt->rowCount();
    error_log("Cleaned up $deleted old connection records");
} catch (Exception $e) {
    error_log("Error cleaning up connections: " . $e->getMessage());
}
