<?php
include '../../../../../server/config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        header('Location: expense_list.php');
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM expense_vouchers WHERE id = ?");
    $stmt->execute([$id]);
    $voucher = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$voucher) {
        header('Location: expense_list.php');
        exit;
    }

    header('Location: expns.php?edit=' . $id);
    exit;
}