<?php
include 'config.php';

// Validate and sanitize input
$account_head_id = filter_input(INPUT_GET, 'account_head_id', FILTER_SANITIZE_NUMBER_INT);

if (!$account_head_id) {
    die("Invalid account head ID.");
}

try {
    // Fetch account head details
    $stmt = $conn->prepare("SELECT * FROM accountheads WHERE id = :id");
    $stmt->bindParam(':id', $account_head_id, PDO::PARAM_INT);
    $stmt->execute();
    $accountHead = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$accountHead) {
        die("Account head not found.");
    }

    // Fetch transactions for this account head
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE account_head_id = :account_head_id");
    $stmt->bindParam(':account_head_id', $account_head_id, PDO::PARAM_INT);
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Transactions</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: left;
        }
        th {
            background-color: #f4f4f4;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        a {
            text-decoration: none;
            color: #007BFF;
        }
        a:hover {
            text-decoration: underline;
        }
        .add-button, .back-button {
            display: inline-block;
            margin: 20px 0;
            padding: 10px 20px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .back-button {
            background-color: #007BFF;
        }
        .add-button:hover {
            background-color: #218838;
        }
        .back-button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <h1>Transactions for <?= htmlspecialchars($accountHead['name']) ?></h1>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Amount</th>
                <th>Type</th>
                <th>Description</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!empty($transactions)): ?>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><?= htmlspecialchars($transaction['id']) ?></td>
                        <td><?= htmlspecialchars($transaction['amount']) ?></td>
                        <td><?= htmlspecialchars($transaction['transaction_type']) ?></td>
                        <td><?= htmlspecialchars($transaction['description']) ?></td>
                        <td><?= htmlspecialchars($transaction['transaction_date']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No transactions found for this account head.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <a href="add_transaction.php?account_head_id=<?= $account_head_id ?>" class="add-button">Add Transaction</a>
    <a href="index.php" class="back-button">Back</a>
</body>
</html>