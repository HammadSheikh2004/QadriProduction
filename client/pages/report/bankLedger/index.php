<?php
require_once("../../../../server/config/config.php");

$banks = $pdo->query("SELECT id, bank_name FROM bank_info")->fetchAll(PDO::FETCH_ASSOC);
$selected_bank = $_GET['bank'] ?? '';
$from_date = $_GET['from_date'] ?? date('Y-m-d');
$to_date = $_GET['to_date'] ?? $from_date;
$day_before = date('Y-m-d', strtotime($from_date . ' -1 day'));

$bank_name = '';
$soft_opening_balance = 0;
$soft_opening_type = 'DR';
$transactions = [];

if ($selected_bank) {
    // 1. Fetch Bank Name from bank_info
    $stmt = $pdo->prepare("SELECT bank_name FROM bank_info WHERE id = ?");
    $stmt->execute([$selected_bank]);
    $bank_name = $stmt->fetchColumn();

    // 2. Calculate Soft Opening Balance from vouchers up to day_before (excluding day_before's transactions)
    // We get total debits and credits till day_before (inclusive)
    $stmt = $pdo->prepare("
        SELECT 
            IFNULL(SUM(debit_amount),0) as total_debit, 
            IFNULL(SUM(credit_amount),0) as total_credit
        FROM (
            SELECT debit_amount, 0 as credit_amount, date 
            FROM receive_voucher 
            WHERE bank_account_id = ? AND mode_of_payment = '1' AND date <= ?

            UNION ALL

            SELECT debit_amount, 0 as credit_amount, date 
            FROM journal_voucher 
            WHERE bank_account_id = ? AND debit_amount > 0 AND mode_of_payment = '1' AND date <= ?

            UNION ALL

            SELECT 0 as debit_amount, amount as credit_amount, date 
            FROM payment_voucher 
            WHERE bank_account_id = ? AND mode_of_payment = '1' AND (description IS NULL OR description <> 'Opening Balance') AND date <= ?

            UNION ALL

            SELECT 0 as debit_amount, credit_amount, date 
            FROM journal_voucher 
            WHERE bank_account_id = ? AND credit_amount > 0 AND mode_of_payment = '1' AND date <= ?
        ) as all_txns
    ");
    $stmt->execute([
        $selected_bank,
        $day_before,
        $selected_bank,
        $day_before,
        $selected_bank,
        $day_before,
        $selected_bank,
        $day_before
    ]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    $soft_total_debit = $res['total_debit'] ?? 0;
    $soft_total_credit = $res['total_credit'] ?? 0;


    $net = $soft_total_debit - $soft_total_credit;
    $soft_opening_type = $net >= 0 ? 'DR' : 'CR';
    $soft_opening_balance = abs($net);


    // 3. Fetch all transactions from selected from_date onwards (including that day)
    $stmt = $pdo->prepare("
        SELECT date, description, debit_amount AS amount, 'Debit' AS type
        FROM receive_voucher WHERE bank_account_id = ? AND mode_of_payment = '1' AND date BETWEEN ? AND ?
        UNION ALL
        SELECT date, description, debit_amount AS amount, 'Debit' AS type
        FROM journal_voucher WHERE bank_account_id = ? AND debit_amount > 0 AND mode_of_payment = '1' AND date BETWEEN ? AND ?
        UNION ALL
        SELECT date, description, amount, 'Credit' AS type
        FROM payment_voucher WHERE bank_account_id = ? AND mode_of_payment = '1' AND (description IS NULL OR description <> 'Opening Balance') AND date BETWEEN ? AND ?
        UNION ALL
        SELECT date, description, credit_amount AS amount, 'Credit' AS type
        FROM journal_voucher WHERE bank_account_id = ? AND credit_amount > 0 AND mode_of_payment = '1' AND date BETWEEN ? AND ?
    ");
    $stmt->execute([
        $selected_bank,
        $from_date,
        $to_date,
        $selected_bank,
        $from_date,
        $to_date,
        $selected_bank,
        $from_date,
        $to_date,
        $selected_bank,
        $from_date,
        $to_date
    ]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

        h1,
        h2 {
            text-align: center;
            color: #2c3e50;
        }

        .form-container {
            text-align: center;
            margin-bottom: 30px;
        }

        select,
        input[type="date"],
        button {
            padding: 8px 14px;
            font-size: 16px;
            margin: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 0 6px rgba(0, 0, 0, 0.1);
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

        .debit {
            color: green;
        }

        .credit {
            color: red;
        }

        .bold-row {
            background: #f0f3f5;
            font-weight: bold;
        }

        .balance {
            font-weight: bold;
        }

        .soft-opening-box {
            float: left;
            background: linear-gradient(135deg, #eef2f7, #ffffff);
            border-left: 4px solid #007bff;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            text-align: right;
            width: fit-content;
            min-width: 150px;
        }

        .soft-opening-box .title {
            font-size: 18px;
            font-weight: bold;
            color: #007bff;
        }

        .soft-opening-box .date {
            font-size: 13px;
            color: #555;
        }

        .soft-opening-box .amount {
            font-size: 12px;
            font-weight: bold;
            margin-top: 4px;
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
                <label for="from_date">From:<input type="date" name="from_date" required value="<?= htmlspecialchars($from_date) ?>"></label>
                <label for="to_date">To:<input type="date" name="to_date" required value="<?= htmlspecialchars($to_date ?? $from_date) ?>"></label>
                <button type="submit">View Ledger</button>
            </form>
        </div>
    <?php else: ?>
        <h1><?= htmlspecialchars($bank_name) ?> - Ledger Report</h1>

        <div class="soft-opening-box">
            <div class="title">Soft Opening</div>
            <div class="date">Up to <?= date('d-M-Y', strtotime($day_before)) ?></div>
            <div class="amount">Debit: <?= number_format($soft_total_debit, 2) ?></div>
            <div class="amount">Credit: <?= number_format($soft_total_credit, 2) ?></div>
            <div class="amount"><?= $soft_opening_type ?> <?= number_format($soft_opening_balance, 2) ?></div>
        </div>


        <div style="clear: both;"></div>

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
                // Start balance based on soft opening
                $balance = $soft_opening_type === 'DR' ? $soft_opening_balance : -1 * $soft_opening_balance;
                echo "<tr class='bold-row'>
                <td>{$sr}</td>
                <td>--</td>
                <td>Soft Opening</td>
                <td class='debit'>" . ($balance >= 0 ? number_format($balance, 2) : '0.00') . "</td>
                <td class='credit'>" . ($balance < 0 ? number_format(abs($balance), 2) : '0.00') . "</td>
                <td class='balance'>" . ($balance >= 0 ? 'DR' : 'CR') . ' ' . number_format(abs($balance), 2) . "</td>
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