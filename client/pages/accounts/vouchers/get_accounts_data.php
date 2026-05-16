<?php
header('Content-Type: application/json');
require_once '../../../../server/config/config.php';

$response = array('success' => false);

try {
    if (!isset($_GET['action'])) {
        throw new Exception('Action not specified');
    }

    $action = filter_var($_GET['action'], FILTER_SANITIZE_STRING);

    switch ($action) {
        case 'get_sub_accounts':
            if (!isset($_GET['account_head_id']) || !is_numeric($_GET['account_head_id'])) {
                throw new Exception('Account head ID not provided or invalid');
            }

            $account_head_id = (int) $_GET['account_head_id'];

            $stmt = $pdo->prepare("
                SELECT id, name 
                FROM sub_accounts 
                WHERE account_head_id = :account_head_id 
                ORDER BY name
            ");
            $stmt->bindParam(':account_head_id', $account_head_id, PDO::PARAM_INT);
            
            if (!$stmt->execute()) {
                throw new PDOException('Failed to fetch sub accounts');
            }

            $sub_accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['data'] = $sub_accounts;
            break;

        case 'get_accounts':
            if (!isset($_GET['sub_account_id']) || !is_numeric($_GET['sub_account_id'])) {
                throw new Exception('Sub account ID not provided or invalid');
            }

            $sub_account_id = (int) $_GET['sub_account_id'];

            $stmt = $pdo->prepare("
                SELECT id, name 
                FROM accounts 
                WHERE sub_account_id = :sub_account_id 
                ORDER BY name
            ");
            $stmt->bindParam(':sub_account_id', $sub_account_id, PDO::PARAM_INT);
            
            if (!$stmt->execute()) {
                throw new PDOException('Failed to fetch accounts');
            }

            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['data'] = $accounts;
            break;

        default:
            throw new Exception('Invalid action');
    }

} catch (Exception $e) {
    error_log("Error in get_accounts_data.php: " . $e->getMessage());
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
