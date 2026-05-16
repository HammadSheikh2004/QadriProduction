<?php
include 'config.php';

if (isset($_POST['sub_account_id'])) {
    $sub_account_id = $_POST['sub_account_id'];

    $stmt = $conn->prepare("SELECT id, name FROM accounts WHERE sub_account_id = :sub_account_id");
    $stmt->bindParam(':sub_account_id', $sub_account_id);
    $stmt->execute();
    $account_names = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($account_names);
}
?>