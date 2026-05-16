<?php
// Include the database connection
require_once '../../../../server/config/config.php';

// Check if account_head_id is set
if (isset($_POST['account_head_id'])) {
    $account_head_id = $_POST['account_head_id'];

    // Fetch sub-accounts for the given account_head_id
    $stmt = $pdo->prepare("SELECT id, name FROM sub_accounts WHERE account_head_id = :account_head_id");
    $stmt->bindParam(':account_head_id', $account_head_id);
    $stmt->execute();
    $sub_accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Return sub-accounts as JSON
    echo json_encode($sub_accounts);
} else {
    echo json_encode(['error' => 'account_head_id not provided']);
}
?>