<?php
require_once("../../../../server/config/config.php");

$banks = $pdo->query("SELECT id, bank_name FROM bank_info")->fetchAll(PDO::FETCH_ASSOC);
$selected_bank = $_GET['bank'] ?? '';
$bank_name = '';
$opening_balance = 0;
$opening_type = 'DR';
$transactions = [];

if ($selected_bank) {
    // Get bank name
    $stmt = $pdo->prepare("SELECT bank_name FROM bank_info WHERE id = ?");
    $stmt->execute([$selected_bank]);
    $bank_name = $stmt->fetchColumn();

    // Get opening balance
    $stmt = $pdo->prepare("SELECT amount FROM payment_voucher WHERE bank_account_id = ? AND description = 'Opening Balance' LIMIT 1");
    $stmt->execute([$selected_bank]);
    $ob = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($ob) {
        $opening_balance = $ob['amount'];
        $opening_type = ($opening_balance >= 0) ? 'DR' : 'CR';
    }

    // Debit entries
    $stmt = $pdo->prepare("
        SELECT date, description, debit_amount AS amount, 'Debit' AS type
        FROM receive_voucher WHERE bank_account_id = ?
        UNION ALL
        SELECT date, description, debit_amount AS amount, 'Debit' AS type
        FROM journal_voucher WHERE bank_account_id = ? AND debit_amount > 0
    ");
    $stmt->execute([$selected_bank, $selected_bank]);
    $debits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Credit entries
    $stmt = $pdo->prepare("
        SELECT date, description, amount, 'Credit' AS type
        FROM payment_voucher WHERE bank_account_id = ? AND (description IS NULL OR description <> 'Opening Balance')
        UNION ALL
        SELECT date, description, credit_amount AS amount, 'Credit' AS type
        FROM journal_voucher WHERE bank_account_id = ? AND credit_amount > 0
    ");
    $stmt->execute([$selected_bank, $selected_bank]);
    $credits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $transactions = array_merge($debits, $credits);
    usort($transactions, fn($a, $b) => strtotime($a['date']) <=> strtotime($b['date']));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ledger Report</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f7f9fc;
            margin: 0;
            padding: 30px;
        }
    h1, h2, h3 {
            text-align: center;
            color: #2c3e50;
        }
        .form-container {
            text-align: center;
            margin-bottom: 30px;
        }
        select {
            padding: 8px 14px;
            font-size: 16px;
        }
        button {
            padding: 8px 16px;
            margin-left: 10px;
            font-size: 16px;
            cursor: pointer;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 0 6px rgba(0,0,0,0.1);
        }
        th {
            background: #007bff;
            color: white;
            padding: 12px;
        }
        td {
            padding: 10px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }
        .debit { color: green; }
        .credit { color: red; }
        .bold-row {
            background: #f0f3f5;
            font-weight: bold;
        }
        .balance {
            font-weight: bold;
        }
    </style>
</head>
<body>

<?php if (!$selected_bank): ?>
    <h2>Select a Bank</h2>
    <div class="form-container">
        <form method="get">
            <select name="bank" required>
                <option value="">-- Choose Bank --</option>
                <?php foreach ($banks as $b): ?>
                    <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['bank_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">View Ledger</button>
        </form>
    </div>
<?php else: ?>
    <h1><?= htmlspecialchars($bank_name) ?> - Ledger Report</h1>
    <table>
        <thead>
            <tr>
                <th>S#</th>
                <th>Date</th>
                <th>Description</th>
                <th>Debit</th>
                <th>Credit</th>
                <th>Balance</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sr = 1;
            $balance = $opening_balance;
            echo "<tr class='bold-row'>
                <td>{$sr}</td>
                <td>--</td>
                <td>Opening Balance</td>
                <td class='debit'>" . ($opening_type == 'DR' ? number_format($balance,2) : '0.00') . "</td>
                <td class='credit'>" . ($opening_type == 'CR' ? number_format($balance,2) : '0.00') . "</td>
                <td class='balance'>{$opening_type} " . number_format(abs($balance),2) . "</td>
            </tr>";
            $sr++;

            foreach ($transactions as $t) {
                $amt = $t['amount'];
                if ($t['type'] === 'Debit') {
                    $balance += $amt;
                    $dr = number_format($amt, 2);
                    $cr = '0.00';
                } else {
                    $balance -= $amt;
                    $dr = '0.00';
                    $cr = number_format($amt, 2);
                }
                $side = $balance >= 0 ? 'DR' : 'CR';
                echo "<tr>
                    <td>{$sr}</td>
                    <td>" . htmlspecialchars($t['date']) . "</td>
                    <td>" . htmlspecialchars($t['description'] ?? '-') . "</td>
                    <td class='debit'>{$dr}</td>
                    <td class='credit'>{$cr}</td>
                    <td class='balance'>{$side} " . number_format(abs($balance), 2) . "</td>
                </tr>";
                $sr++;
            }
            ?>
        </tbody>
    </table>
<?php endif; ?>

</body>
</html>