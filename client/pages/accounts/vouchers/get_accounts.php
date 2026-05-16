<?php
// Include the database connection
require_once '../../../../server/config/config.php';

// Check if sub_account_id is set
if (isset($_POST['sub_account_id'])) {
    $sub_account_id = $_POST['sub_account_id'];

    // Fetch accounts for the given sub_account_id
    $stmt = $pdo->prepare("
        SELECT id, name 
        FROM accounts 
        WHERE sub_account_id = :sub_account_id
        ORDER BY name
    ");
    $stmt->bindParam(':sub_account_id', $sub_account_id);
    
    try {
        $stmt->execute();
        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($accounts);
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['error' => 'sub_account_id not provided']);
}
?>
