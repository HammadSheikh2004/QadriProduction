<?php
require_once('../../config/config.php');
header('Content-Type: application/json');

try {
    $searchTerm = $_GET['term'] ?? '';
    $isExact = isset($_GET['exact']) && $_GET['exact'] === 'true';
    
    if ($isExact) {
        // Exact match for barcode/QR code scanning
        $sql = "SELECT id, name, unit, tp, wholesaleprice, barcode, qrcode, discount 
                FROM products 
                WHERE barcode = :term 
                OR qrcode = :term 
                OR code = :term 
                LIMIT 1";
    } else {
        // Partial match for text search
        $sql = "SELECT id, name, unit, tp, wholesaleprice, barcode, qrcode, discount 
                FROM products 
                WHERE name LIKE :term 
                OR barcode LIKE :term 
                OR qrcode LIKE :term 
                OR code LIKE :term 
                LIMIT 10";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['term' => $isExact ? $searchTerm : "%$searchTerm%"]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'data' => $products,
        'exact_match' => $isExact && !empty($products)
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
