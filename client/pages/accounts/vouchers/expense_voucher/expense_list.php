<?php
include '../../../../../server/config/config.php';

$stmt = $pdo->prepare("SELECT 
    ev.*,
    a.name as account_name,
    CONCAT(e.first_name, ' ', e.last_name) as employee_name,
    b.bank_name
    FROM expense_vouchers ev
    LEFT JOIN accounts a ON ev.account_id = a.id
    LEFT JOIN employees e ON ev.employee_id = e.id
    LEFT JOIN bank_info b ON ev.bank_account_id = b.id
    ORDER BY ev.date DESC");
$stmt->execute();
$vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$accountStmt = $pdo->query("SELECT id, name FROM accounts ORDER BY name");
$accounts = $accountStmt->fetchAll(PDO::FETCH_ASSOC);

$employeeStmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) as name FROM employees ORDER BY first_name");
$employees = $employeeStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Voucher List</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #f8f9fa;
            padding: 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .back-button {
            padding: 0.5rem 1rem;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background: #2c3e50;
            color: white;
            font-weight: 500;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .status-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .pagination {
            margin-top: 2rem;
            display: flex;
            justify-content: center;
            gap: 0.5rem;
        }

        .pagination button {
            padding: 0.5rem 1rem;
            border: 1px solid #e5e7eb;
            background: white;
            cursor: pointer;
            border-radius: 4px;
        }

        .pagination button:hover {
            background: #f8f9fa;
        }

        .amount {
            font-family: monospace;
            text-align: right;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .edit-button, .delete-button {
            padding: 4px 8px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            color: white;
            text-decoration: none;
            font-size: 0.875rem;
        }

        .edit-button {
            background: #3b82f6;
        }

        .delete-button {
            background: #ef4444;
        }

        /* Add modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border-radius: 8px;
            width: 80%;
            max-width: 600px;
        }

        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .modal-footer {
            margin-top: 1rem;
            text-align: right;
        }

        .btn-save {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Expense Voucher List</h1>
            <a href="expns.php" class="back-button">Back to Expense Form</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Account/Employee</th>
                    <th>Description</th>
                    <th>Payment Mode</th>
                    <th>Bank</th>
                    <th>Slip/Check No</th>
                    <th>Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vouchers as $voucher): ?>
                    <tr>
                        <td><?= htmlspecialchars(date('Y-m-d', strtotime($voucher['date']))) ?></td>
                        <td><?= htmlspecialchars($voucher['account_name'] ?: $voucher['employee_name']) ?></td>
                        <td><?= htmlspecialchars($voucher['description']) ?></td>
                        <td><?= htmlspecialchars($voucher['mode_of_payment'] == '1' ? 'Cash' : 
                               ($voucher['mode_of_payment'] == '2' ? 'Cheque' : 'Online')) ?></td>
                        <td><?= htmlspecialchars($voucher['bank_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($voucher['slip_check_no'] ?? '-') ?></td>
                        <td class="amount"><?= number_format($voucher['amount'], 2) ?></td>
                        <td class="action-buttons">
                            <button onclick="openEditModal(<?= $voucher['id'] ?>)" class="edit-button">Edit</button>
                            <a href="delete_expense.php?id=<?= $voucher['id'] ?>" class="delete-button" onclick="return confirm('Are you sure you want to delete this voucher?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div id="editModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h2>Edit Expense Voucher</h2>
                <form id="editForm" method="POST" action="update_expense.php">
                    <input type="hidden" name="id" id="editId">
                    <div class="form-group">
                        <label for="editDate">Date</label>
                        <input type="date" id="editDate" name="date" required>
                    </div>
                    <div class="form-group">
                        <label>Select Type</label>
                        <div style="margin-bottom: 10px;">
                            <input type="radio" id="editAccountType" name="type" value="account" checked onchange="toggleEditSelection()">
                            <label for="editAccountType">Account</label>
                            <input type="radio" id="editEmployeeType" name="type" value="employee" onchange="toggleEditSelection()">
                            <label for="editEmployeeType">Employee</label>
                        </div>
                    </div>
                    <div class="form-group" id="editAccountGroup">
                        <label for="editAccount">Account</label>
                        <select id="editAccount" name="account_id">
                            <option value="">Select Account</option>
                            <?php foreach ($accounts as $account): ?>
                                <option value="<?= $account['id'] ?>"><?= htmlspecialchars($account['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="editEmployeeGroup" style="display: none;">
                        <label for="editEmployee">Employee</label>
                        <select id="editEmployee" name="employee_id">
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?= $employee['id'] ?>"><?= htmlspecialchars($employee['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="editDescription">Description</label>
                        <input type="text" id="editDescription" name="description" required>
                    </div>
                    <div class="form-group">
                        <label for="editAmount">Amount</label>
                        <input type="number" step="0.01" id="editAmount" name="amount" required>
                    </div>
                    <div class="form-group">
                        <label for="editPaymentMode">Payment Mode</label>
                        <select id="editPaymentMode" name="mode_of_payment" required>
                            <option value="1">Cash</option>
                            <option value="2">Cheque</option>
                            <option value="3">Online</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="editSlipNo">Slip/Check No</label>
                        <input type="text" id="editSlipNo" name="slip_check_no">
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn-save">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            const modal = document.getElementById("editModal");
            const closeBtn = document.getElementsByClassName("close")[0];

            function toggleEditSelection() {
                const accountType = document.getElementById('editAccountType').checked;
                document.getElementById('editAccountGroup').style.display = accountType ? 'block' : 'none';
                document.getElementById('editEmployeeGroup').style.display = accountType ? 'none' : 'block';
                document.getElementById('editAccount').required = accountType;
                document.getElementById('editEmployee').required = !accountType;
            }

            function openEditModal(voucherId) {
                console.log('Opening modal for voucher:', voucherId);
                fetch('get_voucher.php?id=' + voucherId)
                    .then(response => response.json())
                    .then(result => {
                        if (result.status === 'error') {
                            throw new Error(result.message);
                        }
                        const data = result.data;
                        document.getElementById('editId').value = data.id || '';
                        document.getElementById('editDate').value = data.date ? data.date.substring(0, 10) : '';
                        document.getElementById('editDescription').value = data.description || '';
                        document.getElementById('editAmount').value = data.amount || '';
                        document.getElementById('editPaymentMode').value = data.mode_of_payment || '1';
                        document.getElementById('editSlipNo').value = data.slip_check_no || '';
                        
                        // Set account/employee selection
                        if (data.account_id) {
                            document.getElementById('editAccountType').checked = true;
                            document.getElementById('editAccount').value = data.account_id;
                        } else if (data.employee_id) {
                            document.getElementById('editEmployeeType').checked = true;
                            document.getElementById('editEmployee').value = data.employee_id;
                        }
                        toggleEditSelection();
                        
                        modal.style.display = "block";
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error loading voucher data: ' + error.message);
                    });
            }

            closeBtn.onclick = function() {
                modal.style.display = "none";
            }

            window.onclick = function(event) {
                if (event.target == modal) {
                    modal.style.display = "none";
                }
            }
        </script>
    </div>
</body>
</html>