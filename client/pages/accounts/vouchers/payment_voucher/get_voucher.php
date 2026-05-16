<?php
require_once '../../../../../server/config/config.php';

header('Content-Type: application/json');

try {
    if (!isset($_GET['id'])) {
        throw new Exception('Voucher ID is required');
    }

    $id = intval($_GET['id']);
    
    $query = "
        SELECT 
            id, 
            voucher_no,
            account_id,
            bank_account_id,
            mode_of_payment,
            amount,
            slip_check_no,
            date,
            description,
            bill_no
        FROM payment_voucher 
        WHERE id = ?
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$id]);
    $voucher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$voucher) {
        throw new Exception('Voucher not found');
    }
    
    echo json_encode($voucher);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
?>