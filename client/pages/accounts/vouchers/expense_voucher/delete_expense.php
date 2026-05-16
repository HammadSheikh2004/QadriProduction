<?php
include '../../../../../server/config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        header('Location: expense_list.php');
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM expense_vouchers WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Location: expense_list.php');
        exit;
    } catch (PDOException $e) {
        die("Error deleting voucher: " . $e->getMessage());
    }
}