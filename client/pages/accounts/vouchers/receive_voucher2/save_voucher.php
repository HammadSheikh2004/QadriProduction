<?php
require_once('../../../../../server/config/config.php');

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!is_array($data) || empty($data['rows'])) {
        throw new Exception('Invalid data format');
    }

    $pdo->beginTransaction();

    $sql = "INSERT INTO receive_voucher (
        customer_id, bank_account_id, mode_of_payment, debit_amount, 
        discount, slip_check_no, description, date, bill_no, sales_man_id
    ) VALUES (
        :customer_id, :bank_account_id, 
        (SELECT name FROM accounts WHERE id = :payment_method_id), 
        :debit_amount, :discount, :slip_check_no, :description, :date, 
        :bill_no, :sales_man_id
    )";

    $stmt = $pdo->prepare($sql);

    foreach ($data['rows'] as $row) {
        $params = [
            ':customer_id' => $row['customer_id'],
            ':bank_account_id' => $row['bank_id'],
            ':payment_method_id' => $row['payment_method'],
            ':debit_amount' => $row['receipt'],
            ':discount' => $row['discount'],
            ':slip_check_no' => $row['slip_no'],
            ':description' => $data['remarks'],
            ':date' => $data['voucher_date'],
            ':bill_no' => $row['bill_no'],
            ':sales_man_id' => $data['sales_man_id']
        ];
        
        $stmt->execute($params);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Voucher saved successfully']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
