<?php
session_start();
require_once '../../../../server/config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

// Check if sub_account_id is provided
if (!isset($_POST['sub_account_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Sub account ID not provided']);
    exit;
}

$sub_account_id = intval($_POST['sub_account_id']);

// Get accounts for the selected sub account
$query = "
    SELECT id, name
    FROM accounts
    WHERE sub_account_id = ?
    ORDER BY name ASC
";

$stmt = $pdo->prepare($query);
$stmt->bindValue(1, $sub_account_id, PDO::PARAM_INT);
$stmt->execute();
$accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode(['accounts' => $accounts]);
exit;
