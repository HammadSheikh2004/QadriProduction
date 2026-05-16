<?php
include '../../../../../server/config/config.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    try {
        $stmt = $pdo->prepare("SELECT 
            ev.*,
            a.name as account_name,
            CONCAT(e.first_name, ' ', e.last_name) as employee_name,
            b.bank_name
            FROM expense_vouchers ev
            LEFT JOIN accounts a ON ev.account_id = a.id
            LEFT JOIN employees e ON ev.employee_id = e.id
            LEFT JOIN bank_info b ON ev.bank_account_id = b.id
            WHERE ev.id = ?");
        $stmt->execute([$id]);
        $voucher = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$voucher) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Voucher not found']);
            exit;
        }

        echo json_encode([
            'status' => 'success',
            'data' => $voucher
        ]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
} else {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}