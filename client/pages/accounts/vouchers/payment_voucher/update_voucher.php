<?php
require_once '../../../../../server/config/config.php';

header('Content-Type: application/json');
$response = array('success' => false);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Get POST data
        $id = $_POST['id'];
        $date = $_POST['date'];
        $account_id = $_POST['account_id'];
        $amount = $_POST['amount'];
        $mode_of_payment = $_POST['mode_of_payment'];
        $bank_account_id = isset($_POST['bank_account_id']) && !empty($_POST['bank_account_id']) ? $_POST['bank_account_id'] : null;

        // Update the voucher
        $update_stmt = $pdo->prepare("
            UPDATE payment_voucher 
            SET date = ?, 
                account_id = ?, 
                amount = ?,
                mode_of_payment = ?,
                bank_account_id = ?
            WHERE id = ?
        ");

        if ($update_stmt->execute([$date, $account_id, $amount, $mode_of_payment, $bank_account_id, $id])) {
            $response['success'] = true;
            $response['message'] = 'Payment voucher updated successfully';
        } else {
            $response['error'] = 'Failed to update payment voucher';
        }
    } catch (PDOException $e) {
        $response['error'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>