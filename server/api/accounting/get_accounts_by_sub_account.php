<?php
session_start();
require_once('../../config/config.php');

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

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $sub_account_id);
$stmt->execute();
$result = $stmt->get_result();

$accounts = [];
while ($row = $result->fetch_assoc()) {
    $accounts[] = $row;
}

header('Content-Type: application/json');
echo json_encode(['accounts' => $accounts]);
exit;
