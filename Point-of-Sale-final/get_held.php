<?php
require_once('../server/config/config.php');

try {
    $stmt = $pdo->query("SELECT barcode, name, price, qty, unit, amount, net_amount FROM held_items ORDER BY created_at DESC");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($items);
} catch (PDOException $e) {
    echo json_encode([]);
}
