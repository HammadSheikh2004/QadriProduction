<?php
include '../../../../../server/config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    if (!$id) {
        header('Location: expense_list.php');
        exit;
    }

    $date = $_POST['date'];
    $description = $_POST['description'];
    $amount = $_POST['amount'];
    $mode_of_payment = $_POST['mode_of_payment'];
    $slip_check_no = $_POST['slip_check_no'];
    $account_id = $_POST['type'] === 'account' ? ($_POST['account_id'] ?: null) : null;
    $employee_id = $_POST['type'] === 'employee' ? ($_POST['employee_id'] ?: null) : null;

    try {
        $stmt = $pdo->prepare("UPDATE expense_vouchers SET 
            date = ?, 
            description = ?, 
            amount = ?, 
            mode_of_payment = ?, 
            slip_check_no = ?,
            account_id = ?,
            employee_id = ?
            WHERE id = ?");
            
        $stmt->execute([
            $date, 
            $description, 
            $amount, 
            $mode_of_payment, 
            $slip_check_no,
            $account_id,
            $employee_id,
            $id
        ]);

        header('Location: expense_list.php');
        exit;
    } catch (PDOException $e) {
        die("Error updating voucher: " . $e->getMessage());
    }
}