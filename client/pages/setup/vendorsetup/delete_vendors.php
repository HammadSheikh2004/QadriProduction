<?php
require_once('../../../../server/config/config.php');

$id = $_GET['id'] ?? null;

if ($id === null) {
    die("Invalid vendor ID");
}

try {
    // Prepare and execute the DELETE query
    $sql = "DELETE FROM vendors WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    // Redirect to the main page
    header('Location: index.php');
    exit();
} catch (PDOException $e) {
    echo "Error deleting vendor: " . $e->getMessage();
}
?>