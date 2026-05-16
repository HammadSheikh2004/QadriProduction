<?php
require_once('../../../../server/config/config.php');

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $id = isset($_POST['id']) ? trim($_POST['id']) : '';
    
    if (empty($id)) {
        throw new Exception('Company ID is required');
    }
    
    // First check if company exists
    $stmt = $pdo->prepare("SELECT name FROM company WHERE id = ?");
    $stmt->execute([$id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$company) {
        throw new Exception('Company not found');
    }
    
    // Then check if company is used in products
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE company = ?");
    $stmt->execute([$company['name']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Cannot delete company because it is being used by products');
    }
    
    // If all checks pass, delete the company
    $stmt = $pdo->prepare("DELETE FROM company WHERE id = ?");
    $result = $stmt->execute([$id]);
    
    if (!$result) {
        throw new Exception('Failed to delete company');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Company deleted successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
