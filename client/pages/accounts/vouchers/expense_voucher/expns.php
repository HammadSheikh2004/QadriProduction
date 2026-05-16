<?php
include '../../../../../server/config/config.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Voucher - InnovaTech</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Include Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Include Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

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
            min-height: 100vh;
        }

        /* back to dashdboard button */
        .button-container {
            max-width: 1200px;
        }

        .back-button {
            width: 250px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 500;
            color: #ffffff;
            background-color: #3b82f6;
            border: none;
            border-radius: 0.375rem;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }

        .back-button:hover {
            background-color: #2563eb;
            transform: translateY(-1px);
        }

        .back-button:active {
            transform: translateY(0);
        }

        /* Arrow icon using pseudo-element */
        .back-button::before {
            content: "←";
            display: inline-block;
            transition: transform 0.2s ease;
        }

        .back-button:hover::before {
            transform: translateX(-3px);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .back-button {
                padding: 0.6rem 1.2rem;
                font-size: 0.875rem;
            }
        }

        @media (max-width: 480px) {
            .button-container {
                text-align: center;
            }

            .back-button {
                width: 100%;
                justify-content: center;
                padding: 0.75rem;
            }
        }

        /* end btn */
        .table-container {
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 2px 16px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            overflow-x: auto;
            border: 1px solid #dee2e6;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            min-width: 1200px;
            border: 1px solid #dee2e6;
        }

        th,
        td {
            padding: 1rem;
            text-align: left;
            font-size: 0.9rem;
            transition: background 0.2s ease;
            border: 1px solid #dee2e6;
        }

        th {
            background: #2c3e50;
            color: white;
            font-weight: 600;
            font-size: 0.95rem;
            position: sticky;
            top: 0;
            border-bottom: 2px solid #1a252f;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        tr:hover td {
            background: #f1f3f5;
        }

        select,
        input {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            font-size: 0.9rem;
            background: white;
            transition: border-color 0.2s ease;
        }

        select:focus,
        input:focus {
            outline: none;
            border-color: #4dabf7;
            box-shadow: 0 0 0 3px rgba(77, 171, 247, 0.15);
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: nowrap;
        }

        button {
            padding: 0.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
        }

        .add-btn {
            background: #40c057;
            color: white;
        }

        .del-btn {
            background: #fa5252;
            color: white;
        }

        .print-btn {
            background: #4dabf7;
            color: white;
        }

        .whatsapp-btn {
            background: #25D366;
            color: white;
        }

        button:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .total-row td {
            background: #e7f5ff;
            font-weight: 600;
            color: #1864ab;
            border-top: 2px solid #4dabf7;
        }

        .whatsapp-icon {
            width: 20px;
            height: 20px;
            fill: currentColor;
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            th,
            td {
                padding: 0.75rem;
            }
        }

        /* heading style with search bar */


        .container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            padding: 1.5rem;
            background: #f8f9fa;
            max-width: 1480px;
            margin: 20px auto;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
        }

        .brand-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .company-name {
            font-size: 1.5rem;
            color: #2c3e50;
            font-weight: 600;
        }

        .inputs-section {
            display: flex;
            justify-content: flex-end;
            gap: 1.5rem;
            align-items: center;
        }

        .input-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .date-input {
            padding: 0.8rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.9rem;
            width: 180px;
            background: white;
        }

        .search-input {
            padding: 0.8rem 1rem 0.8rem 40px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.9rem;
            width: 220px;
            transition: all 0.3s ease;
        }

        .search-icon {
            position: absolute;
            left: 190px;
            color: #7f8c8d;
            pointer-events: none;
        }

        /* Hover Effects */
        .date-input:hover,
        .search-input:hover {
            border-color: #3498db;
        }

        .date-input:focus,
        .search-input:focus {
            outline: none;
            border-color: #2980b9;
            box-shadow: 0 0 8px rgba(52, 152, 219, 0.3);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
                gap: 1.5rem;
                padding: 1rem;
            }

            .brand-section {
                justify-content: center;
                text-align: center;
            }

            .inputs-section {
                flex-direction: column;
                width: 100%;
                justify-content: center;
            }

            .date-input,
            .search-input {
                width: 100%;
                max-width: 400px;
            }
        }

        /* butt3 last */
        .button-container {
            display: flex;
            gap: 10px;
            padding: 20px;
        }

        .btn {

            width: 185px;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .submit-btn {
            background-color: #4CAF50;
            color: white;
        }

        .download-btn {
            background-color: #008CBA;
            color: white;
        }

        .sms-btn {
            background-color: #f44336;
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
    </style>
</head>

<body>
<div class="button-container">
    <button class="back-button" onclick="window.location.href='../../../dashboard/dashboard.php'">
        Back to Dashboard
    </button>
</div>
    <!-- heading -->
    <div class="container">
        <div class="brand-section">
            <h1 class="company-name">Expense Voucher</h1>
        </div>

        <div class="inputs-section">
            <div class="input-container">
                <input type="date" class="date-input dateInput">
            </div>
            <div class="input-container">
                <input type="text" class="search-input" placeholder="Search ...">
                <i class="fas fa-search search-icon"></i>

            </div>
        </div>
    </div>

    <!--  -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Account Name</th>
                    <th>Employee</th>
                    <th>Type</th>
                    <th>Payment Mode</th>
                    <th>Bank</th>
                    <th>Slip/Check No</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr class="data-row">
                    <td><input type="date" name="date[]" class="date-input dateInput"></td>

                    <td>
                        <select name="account_name[]" class="form-select select2">
                            <?php
                            $sql = "
                                SELECT a.id, a.name
                                FROM accounts a
                                JOIN sub_accounts sa ON a.sub_account_id = sa.id
                                WHERE sa.name != 'Narration'
                            ";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute();
                            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <option>Select Account</option>
                            <?php foreach ($accounts as $account): ?>
                                <option value="<?php echo $account['id']; ?>"><?php echo $account['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select name="employee[]" class="form-select select2">
                            <?php
                            $sql = "SELECT CONCAT(first_name, ' ', last_name) as full_name from employees";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute();
                            $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <option>Select Employee</option>

                            <?php foreach ($employees as $employee): ?>
                                <option>
                                    <?php echo $employee['full_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>

                    <td>
                        <select name="type[]">
                            <option>Type</option>
                            <option>Salary</option>
                            <option>Advance</option>
                            <option>Advance Return</option>
                        </select>
                    </td>
                    <td>
                        <select name="payment_mode[]">
                            <option>Payment Mode</option>
                            <?php
                            $sql = "SELECT 
                                        accounts.id AS account_id,
                                        accounts.name AS account_name,
                                        sub_accounts.name AS sub_account_name,
                                        accounts_head.name AS account_head_name
                                    FROM 
                                        accounts
                                    INNER JOIN 
                                        sub_accounts ON accounts.sub_account_id = sub_accounts.id
                                    INNER JOIN 
                                        accounts_head ON sub_accounts.account_head_id = accounts_head.id
                                    WHERE 
                                        sub_accounts.name = 'Narration'
                                        AND accounts_head.name = 'Assets';
                                    ";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute();
                            $payment_modes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <?php foreach ($payment_modes as $mode): ?>
                                <option><?php echo htmlspecialchars($mode['account_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td width="150px">
                        <select name="bank[]">
                            <option>SelectBank</option>
                            <?php
                            $sql = "SELECT bank_name FROM bank_info";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute();
                            $banks = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <?php foreach ($banks as $bank): ?>
                                <option><?php echo htmlspecialchars($bank['bank_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="text" name="slip_check_no[]"></td>
                    <td><input type="text" name="des[]"></td>
                    <td><input type="number" class="amount-input" name="amount[]"></td>
                    <td>
                        <div class="action-buttons">

                            <button class="del-btn">×</button>
                            <button class="print-btn">
                                <svg class="whatsapp-icon" viewBox="0 0 24 24" style="width: 18px; height: 18px;">
                                    <path d="M19 8H5c-1.66 0-3 1.34-3 3v6h4v4h12v-4h4v-6c0-1.66-1.34-3-3-3zm-3 11H8v-5h8v5zm3-7c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1zm-1-9H6v4h12V3z" />
                                </svg>
                            </button>
                            <button class="add-btn">+</button>
                        </div>
                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="8">Total Amount</td>
                    <td id="total-amount">0.00</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <!-- button -->
    <div class="button-container">
        <button class="btn submit-btn" id="submit">Submit</button>
        <button class="btn download-btn">Download as PDF</button>
        <button class="btn sms-btn">Send SMS</button>
        <button class="btn list-btn" onclick="window.location.href='expense_list.php'" style="background-color: #6c757d; color: white;">Expense List</button>
    </div>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%',
                placeholder: "Search...",
                allowClear: true
            });
        });

        window.onload = function() {
            const dateInputs = document.querySelectorAll('.dateInput');
            dateInputs.forEach(function(input) {
                input.valueAsDate = new Date();
            });
        };

        function setupLocking(row) {
            const $account = $(row).find("select[name='account_name[]']");
            const $employee = $(row).find("select[name='employee[]']");

            $account.on("change", function() {
                if ($(this).val()) {
                    $employee.prop('disabled', true).val(null).trigger('change');
                } else {
                    $employee.prop('disabled', false);
                }
            });

            $employee.on("change", function() {
                if ($(this).val()) {
                    $account.prop('disabled', true).val(null).trigger('change');
                } else {
                    $account.prop('disabled', false);
                }
            });
        }
        setupLocking(document.querySelector('.data-row'));

        var submitButton = document.getElementById('submit');
        submitButton.addEventListener('click', function() {
            var formData = new FormData();
            var rows = document.querySelectorAll('.data-row');
            let total = 0; // 👈 Declare here

            rows.forEach(function(row, index) {
                var dateInput = row.querySelector('input[name="date[]"]').value;
                var accountName = row.querySelector('select[name="account_name[]"]').value;
                var employee = row.querySelector('select[name="employee[]"]').value;
                var type = row.querySelector('select[name="type[]"]').value;
                var paymentMode = row.querySelector('select[name="payment_mode[]"]').value;
                var bank = row.querySelector('select[name="bank[]"]').value;
                var slipCheckNo = row.querySelector('input[name="slip_check_no[]"]').value;
                var description = row.querySelector('input[name="des[]"]').value;
                var amount = parseFloat(row.querySelector('input[name="amount[]"]').value) || 0;

                total += amount;

                formData.append(`data[${index}][date]`, dateInput);
                formData.append(`data[${index}][account_name]`, accountName);
                formData.append(`data[${index}][employee]`, employee);
                formData.append(`data[${index}][type]`, type);
                formData.append(`data[${index}][payment_mode]`, paymentMode);
                formData.append(`data[${index}][bank]`, bank);
                formData.append(`data[${index}][slip_check_no]`, slipCheckNo);
                formData.append(`data[${index}][description]`, description);
                formData.append(`data[${index}][amount]`, amount);
            });

            formData.append('totalAmount', total.toFixed(2)); // 👈 append after loop

            fetch('expense_voucher.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Form submitted successfully!');
                        window.location.href = 'expense_list.php';
                    } else {
                        alert('Error submitting the form.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error submitting the form.');
                });
        });



        // Same JavaScript functionality as previous version
        document.addEventListener('DOMContentLoaded', () => {
            const tableBody = document.querySelector('tbody');
            const totalAmount = document.getElementById('total-amount');

            function addNewRow() {
                const clone = tableBody.lastElementChild.cloneNode(true);

                // Reset date input to current date
                clone.querySelector('input[type="date"]').valueAsDate = new Date();

                // Clear and reset all other inputs
                clone.querySelectorAll('input:not([type="date"])').forEach(input => {
                    input.value = '';
                });

                // Reset all selects
                clone.querySelectorAll('select').forEach(select => {
                    const $select = $(select);
                    if ($select.hasClass("select2-hidden-accessible")) {
                        $select.select2('destroy');
                    }
                    select.selectedIndex = 0;
                    select.disabled = false;
                });

                // Remove any select2 artifacts
                clone.querySelectorAll('.select2-container').forEach(el => el.remove());

                tableBody.appendChild(clone);

                // Reinitialize select2
                $(clone).find('.select2').select2({
                    width: '100%',
                    placeholder: "Search...",
                    allowClear: true
                });

                // Setup locking for the new row
                setupLocking(clone);
                
                addRowListeners(clone);
                calculateTotal();
            }



            function deleteRow(btn) {
                if (tableBody.childElementCount > 1) {
                    btn.closest('tr').remove();
                } else {
                    alert('At least one row must remain');
                }
                calculateTotal();
            }

            function calculateTotal() {
                let total = 0;
                document.querySelectorAll('.amount-input').forEach(input => {
                    total += parseFloat(input.value) || 0;
                });
                totalAmount.textContent = total.toFixed(2);
            }

            function addRowListeners(row) {
                row.querySelector('.add-btn').addEventListener('click', addNewRow);
                row.querySelector('.del-btn').addEventListener('click', (e) => deleteRow(e.target));
                row.querySelectorAll('input').forEach(input => {
                    input.addEventListener('input', calculateTotal);
                });
            }

            addRowListeners(document.querySelector('.data-row'));
            calculateTotal();

            document.addEventListener('input', (e) => {
                if (e.target.classList.contains('amount-input')) {
                    e.target.value = e.target.value.replace(/[^0-9.]/g, '');
                }
            });
        });
    </script>
</body>

</html>