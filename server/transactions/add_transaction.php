<?php
include 'config.php';

$account_head_id = filter_input(INPUT_GET, 'account_head_id', FILTER_SANITIZE_NUMBER_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = filter_input(INPUT_POST, 'amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $transaction_type = filter_input(INPUT_POST, 'transaction_type', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $transaction_date = filter_input(INPUT_POST, 'transaction_date', FILTER_SANITIZE_STRING);

    if ($amount && $transaction_type && $transaction_date) {
        try {
            $stmt = $conn->prepare("INSERT INTO transactions (account_head_id, amount, transaction_type, description, transaction_date) VALUES (:account_head_id, :amount, :transaction_type, :description, :transaction_date)");
            $stmt->bindParam(':account_head_id', $account_head_id, PDO::PARAM_INT);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':transaction_type', $transaction_type);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':transaction_date', $transaction_date);
            $stmt->execute();

            header('Location: view_transactions.php?account_head_id=' . $account_head_id);
            exit;
        } catch (PDOException $e) {
            file_put_contents('pdo_errors.log', $e->getMessage(), FILE_APPEND);
            echo "Error: Could not add the transaction.";
        }
    } else {
        echo "All fields are required.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Transaction</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h1>Add Transaction</h1>
    <form method="POST">
        <label for="amount">Amount:</label>
        <input type="number" id="amount" name="amount" step="0.01" required>
        <br>
        <label for="transaction_type">Type:</label>
        <input type="text" id="transaction_type" name="transaction_type" required>
        <br>
        <label for="description">Description:</label>
        <textarea id="description" name="description"></textarea>
        <br>
        <label for="transaction_date">Date:</label>
        <input type="date" id="transaction_date" name="transaction_date" required>
        <br>
        <button type="submit">Add</button>
    </form>
    <a href="view_transactions.php?account_head_id=<?= $account_head_id ?>">Back</a>
</body>
</html>