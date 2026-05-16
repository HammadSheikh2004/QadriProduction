<?php
session_start();
require_once '../../../../../server/config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../../../server/auth/login.php');
    exit;
}

// Initialize arrays
$account_heads = [];
$bank_accounts = [];
$payment_modes = [];

// Fetch payment modes (sub accounts under Narration account head)
try {
    // Get accounts under "Assets" head and "Narration" sub-account for payment modes
    $payment_modes_query = "
        SELECT 
            a.id,
            a.name as account_name,
            sa.name as sub_account_name,
            ah.name as account_head_name
        FROM accounts a
        JOIN sub_accounts sa ON a.sub_account_id = sa.id
        JOIN accounts_head ah ON sa.account_head_id = ah.id
        WHERE ah.name = 'Assets' 
        AND sa.name = 'Narration'
        ORDER BY a.name
    ";
    $payment_modes_stmt = $pdo->query($payment_modes_query);
    $payment_modes = $payment_modes_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching payment modes: " . $e->getMessage());
    $payment_modes = [];
}

// Fetch account heads
try {
    $account_heads_stmt = $pdo->prepare("SELECT id, name FROM accounts_head ORDER BY name");
    if (!$account_heads_stmt->execute()) {
        throw new PDOException("Failed to fetch account heads");
    }
    $account_heads = $account_heads_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching account heads: " . $e->getMessage());
}

// Fetch bank accounts from bank_info table
try {
    $bank_accounts_stmt = $pdo->prepare("
        SELECT 
            id,
            bank_name,
            branch_name,
            account_number,
            account_title,
            branch_code,
            iban,
            swift_code
        FROM bank_info
        ORDER BY bank_name, branch_name
    ");
    
    if (!$bank_accounts_stmt->execute()) {
        throw new PDOException("Failed to fetch bank accounts");
    }
    $bank_accounts = $bank_accounts_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching bank accounts: " . $e->getMessage());
    $bank_accounts = [];
}

// Fix the malformed SQL query for fetching vouchers
try {
    $vouchers_stmt = $pdo->prepare("
        SELECT 
            jv.*,
            ah.name as account_head_name,
            sa.name as sub_account_name,
            a.name as account_name,
            bi.bank_name,
            bi.branch_name,
            bi.account_number,
            bi.account_title,
            ah.id as account_head_id,
            sa.id as sub_account_id,
            a.id as account_id,
            (
                SELECT COALESCE(
                    SUM(CASE 
                        WHEN v2.debit_amount IS NOT NULL THEN v2.debit_amount 
                        ELSE -v2.credit_amount 
                    END), 0
                )
                FROM journal_voucher v2
                WHERE v2.account_id IN (
                    SELECT a2.id 
                    FROM accounts a2 
                    WHERE a2.sub_account_id = sa.id
                )
                AND v2.id <= jv.id
            ) as running_balance
        FROM journal_voucher jv
        LEFT JOIN accounts a ON jv.account_id = a.id
        LEFT JOIN sub_accounts sa ON a.sub_account_id = sa.id
        LEFT JOIN accounts_head ah ON sa.account_head_id = ah.id
        LEFT JOIN bank_info bi ON jv.bank_account_id = bi.id
        ORDER BY sa.id, jv.date ASC, jv.id ASC
    ");
    
    if (!$vouchers_stmt->execute()) {
        throw new PDOException("Failed to fetch vouchers");
    }
    $vouchers = $vouchers_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching vouchers: " . $e->getMessage());
    $vouchers = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $response = array('success' => false);

    if (isset($_POST['delete_id'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM journal_voucher WHERE id = :id");
            $stmt->bindParam(':id', $_POST['delete_id']);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Voucher deleted successfully';
            } else {
                $response['error'] = 'Failed to delete voucher';
            }
        } catch (PDOException $e) {
            error_log("Error deleting voucher: " . $e->getMessage());
            $response['error'] = 'Database error occurred';
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    // Handle add/edit actions
    try {
        // Get the account name instead of ID for mode of payment
        $modeOfPaymentName = '';
        if (!empty($_POST['mode_of_payment'])) {
            $stmt = $pdo->prepare("SELECT name FROM accounts WHERE id = ?");
            $stmt->execute([$_POST['mode_of_payment']]);
            $modeOfPaymentName = $stmt->fetchColumn();
        }

        $data = array(
            'account_id' => $_POST['account_id'] ?? null,
            'bank_account_id' => !empty($_POST['bank_account_id']) ? $_POST['bank_account_id'] : null,
            'mode_of_payment' => $modeOfPaymentName, // Use the name instead of ID
            'debit_amount' => !empty($_POST['debit_amount']) ? floor($_POST['debit_amount']) : null,
            'credit_amount' => !empty($_POST['credit_amount']) ? floor($_POST['credit_amount']) : 0,
            'slip_check_no' => !empty($_POST['slip_check_no']) ? $_POST['slip_check_no'] : null,
            'description' => $_POST['description'] ?? null, // Allow NULL for description
            'date' => $_POST['date'] ?? null
        );

        // Validate required fields - remove debit_amount from required fields
        $required_fields = ['account_id', 'mode_of_payment', 'date'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        // Validate amounts are not negative
        if ($data['debit_amount'] < 0) {
            throw new Exception("Debit amount cannot be negative");
        }
        if ($data['credit_amount'] < 0) {
            throw new Exception("Credit amount cannot be negative");
        }

        if (isset($_POST['edit_id'])) {
            $stmt = $pdo->prepare("
                UPDATE journal_voucher SET 
                    account_id = :account_id,
                    bank_account_id = :bank_account_id,
                    mode_of_payment = :mode_of_payment,
                    debit_amount = :debit_amount,
                    credit_amount = :credit_amount,
                    slip_check_no = :slip_check_no,
                    description = :description,
                    date = :date
                WHERE id = :id
            ");
            $stmt->bindParam(':id', $_POST['edit_id']);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO journal_voucher 
                    (account_id, bank_account_id, mode_of_payment, 
                     debit_amount, credit_amount, slip_check_no, description, date)
                VALUES
                    (:account_id, :bank_account_id, :mode_of_payment, 
                     :debit_amount, :credit_amount, :slip_check_no, :description, :date)
            ");
        }

        // Bind all parameters
        foreach ($data as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }

        if (!$stmt->execute()) {
            throw new PDOException("Failed to save voucher");
        }

        if (isset($_POST['edit_id'])) {
            $response['success'] = true;
            $response['message'] = 'Voucher updated successfully';
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        } else {
            header('Location: journal_voucher.php?success=1');
            exit;
        }

    } catch (Exception $e) {
        error_log("Error saving voucher: " . $e->getMessage());
        if (isset($_POST['edit_id'])) {
            $response['error'] = $e->getMessage();
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        } else {
            header('Location: journal_voucher.php?error=' . urlencode($e->getMessage()));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal Voucher</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            color: #333;
        }
        .container { 
            padding: 20px; 
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 30px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 15px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .button-group {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .btn {
            padding: 8px 20px;
            border-radius: 5px;
            border: none;
            font-weight: 500;
            transition: all 0.3s ease;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .btn i {
            font-size: 0.9em;
        }
        .btn-submit {
            background-color: #28a745;
            color: white;
        }
        .btn-submit:hover {
            background-color: #218838;
            color: white;
        }
        
        .btn-corrections {
            background-color: #28a745;
            color: white;
        }
        
        .btn-corrections:hover {
            background-color: #218838;
            color: white;
        }
        
        .btn-save-correction {
            background-color: #007bff;
            color: white;
        }
        
        .btn-save-correction:hover {
            background-color: #0056b3;
            color: white;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            color: white;
        }
        
        .back-btn {
            background-color: #6c757d;
            color: white;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 8px 20px;
            border-radius: 5px;
            border: none;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .back-btn:hover {
            background-color: #5a6268;
            color: white;
            text-decoration: none;
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 1rem;
            border-top: 1px solid #dee2e6;
        }
        .form-group {
            margin-bottom: 15px; 
        }
        .form-group label {
            font-weight: 600;
            color: #34495e;
        }
        .form-control {
            border-radius: 4px;
            border: 1px solid #ddd;
        }
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52,152,219,0.25);
        }
        .table-container {
            margin-top: 30px;
            overflow-x: auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .table {
            margin-bottom: 0;
            background-color: white;
            min-width: 1800px;  /* Increased from 1200px */
        }
        
        /* Modify these column width styles */
        .table th:nth-child(1),  /* ID */
        .table td:nth-child(1) {
            width: 80px;
            min-width: 80px;
        }
        
        .table th:nth-child(2),  /* Account Head */
        .table td:nth-child(2) {
            width: 180px;
            min-width: 180px;
        }
        
        .table th:nth-child(3),  /* Sub Account */
        .table td:nth-child(3) {
            width: 180px;
            min-width: 180px;
        }
        
        .table th:nth-child(4),  /* Account Name */
        .table td:nth-child(4) {
            width: 180px;
            min-width: 180px;
        }
        
        .table th:nth-child(5),  /* Bank Account */
        .table td:nth-child(5) {
            width: 300px;
            min-width: 300px;
        }
        
        .table th:nth-child(6),  /* Mode of Payment */
        .table td:nth-child(6) {
            width: 150px;
            min-width: 150px;
        }
        
        .table th:nth-child(7),  /* Debit Amount */
        .table td:nth-child(7),
        .table th:nth-child(8),  /* Credit Amount */
        .table td:nth-child(8),
        .table th:nth-child(9),  /* Balance */
        .table td:nth-child(9) {
            width: 140px;
            min-width: 140px;
            text-align: right;
            padding-right: 20px;
        }
        
        .table th:nth-child(10),  /* Slip/Check No */
        .table td:nth-child(10) {
            width: 140px;
            min-width: 140px;
        }
        
        .table th:nth-child(11),  /* Description */
        .table td:nth-child(11) {
            width: 250px;
            min-width: 250px;
        }
        
        .table th:nth-child(12),  /* Date */
        .table td:nth-child(12) {
            width: 120px;
            min-width: 120px;
        }
        
        .table th:nth-child(13),  /* Actions */
        .table td:nth-child(13) {
            width: 200px;
            min-width: 200px;
        }
        
        /* Add padding and text wrapping */
        .table td {
            padding: 12px 15px;
            white-space: normal;
            word-wrap: break-word;
        }
        
        /* Right align numeric columns */
        .text-right {
            text-align: right;
        }
        .table thead th {
            background-color: #34495e;
            color: white;
            border-bottom: 2px solid #2c3e50;
            position: sticky;
            top: 0;
            z-index: 1;
            white-space: nowrap;
            padding: 12px 8px;
        }
        .table tbody td {
            vertical-align: middle;
            padding: 12px 8px;
        }
        .table tbody tr:hover {
            background-color: #f5f6fa;
        }
        .action-buttons {
            white-space: nowrap;
        }
        .action-buttons .btn {
            padding: 5px 10px;
            font-size: 0.875rem;
            margin: 0 2px;
        }
        .btn-edit {
            background-color: #2ecc71;
            border-color: #27ae60;
            color: white;
        }
        .btn-edit:hover {
            background-color: #27ae60;
            border-color: #219a52;
            color: white;
        }
        .btn-delete {
            background-color: #e74c3c;
            border-color: #c0392b;
            color: white;
        }
        .btn-delete:hover {
            background-color: #c0392b;
            border-color: #a93226;
            color: white;
        }
        .btn-receipt {
            background-color: #f1c40f;
            border-color: #f39c12;
            color: #34495e;
            margin-right: 5px;
        }
        .btn-receipt:hover {
            background-color: #f39c12;
            border-color: #e67e22;
            color: white;
        }
        .modal-content {
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.2);
        }
        .modal-header {
            background-color: #34495e;
            color: white;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        .modal-title {
            font-weight: 600;
        }
        .divider-line {
            border-right: 2px solid #dee2e6;
            margin: 0 15px;
            padding: 0;
        }
        .button-group {
            display: flex;
            gap: 10px;
        }
        #correctionsModal .modal-xl {
            max-width: 95%;
        }
        .original-entry, .corrected-entry {
            padding: 20px;
        }
        .divider-container {
            display: flex;
            align-items: center;
            margin: 30px 0;
        }
        .divider-line {
            flex-grow: 1;
            height: 1px;
            background-color: #dee2e6;
        }
        .divider-text {
            padding: 0 15px;
            color: #6c757d;
            background-color: white;
            font-weight: 500;
        }
        .original-entry, .corrected-entry {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
        }
        #correctionsModal .modal-dialog {
            max-width: 90%;
        }
        .modal-body {
            max-height: 80vh;
            overflow-y: auto;
        }

        /* Calculator Floating Button */
        .calculator-float {
            position: fixed;
            right: 30px;
            bottom: 30px;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background-color: #007bff;
            color: white;
            border: none;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .calculator-float:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.3);
        }

        /* Calculator Panel */
        .calculator-panel {
            position: fixed;
            right: -320px;
            top: 0;
            width: 300px;
            height: 100vh;
            background-color: #f8f9fa;
            box-shadow: -2px 0 8px rgba(0,0,0,0.1);
            transition: right 0.3s ease;
            z-index: 999;
            padding: 20px;
            display: flex;
            flex-direction: column;
        }

        .calculator-panel.open {
            right: 0;
        }

        .calculator-display {
            width: 100%;
            height: 60px;
            background-color: white;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 24px;
            text-align: right;
            padding: 10px;
            font-family: monospace;
        }

        .calculator-buttons {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        .calc-btn {
            height: 50px;
            border: none;
            border-radius: 5px;
            font-size: 18px;
            background-color: white;
            color: #212529;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .calc-btn:hover {
            background-color: #e9ecef;
        }

        .calc-btn.operator {
            background-color: #e9ecef;
        }

        .calc-btn.equals {
            background-color: #007bff;
            color: white;
            grid-column: span 2;
        }

        .calc-btn.equals:hover {
            background-color: #0056b3;
        }

        .calc-btn.clear {
            background-color: #dc3545;
            color: white;
        }

        .calc-btn.clear:hover {
            background-color: #c82333;
        }

        .calculator-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .calculator-close {
            background: none;
            border: none;
            font-size: 20px;
            color: #6c757d;
            cursor: pointer;
        }

        .calculator-close:hover {
            color: #343a40;
        }

        /* Delete Confirmation Modal Styles */
        .delete-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .delete-modal-content {
            background-color: #fefefe;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 400px;
            text-align: center;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                top: 45%;
                opacity: 0;
            }
            to {
                top: 50%;
                opacity: 1;
            }
        }

        .delete-modal-icon {
            font-size: 48px;
            color: #dc3545;
            margin-bottom: 20px;
        }

        .delete-modal-message {
            color: #333;
            font-size: 18px;
            margin-bottom: 25px;
            line-height: 1.4;
        }

        .delete-modal-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .delete-modal-cancel {
            padding: 8px 20px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .delete-modal-confirm {
            padding: 8px 20px;
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .delete-modal-cancel:hover {
            background-color: #5a6268;
        }

        .delete-modal-confirm:hover {
            background-color: #c82333;
        }

        /* Updated Search Bar Styles */
        .search-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            gap: 20px;
            width: 100%;
            background-color: #fff;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .search-group {
            display: flex;
            gap: 10px;
            align-items: center;
            flex: 1;
            max-width: 600px;
        }

        .search-input-group {
            position: relative;
            flex: 1;
        }

        .search-input {
            width: 100%;
            height: 36px;
            padding: 8px 15px 8px 35px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
        }

        .search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 14px;
        }

        .date-filter-group {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .date-input-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .date-input-container label {
            color: #495057;
            font-size: 14px;
            font-weight: 500;
            white-space: nowrap;
            margin-bottom: 0;
        }

        .date-input {
            height: 36px;
            padding: 6px 10px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
            width: 130px;
        }

        .btn-search, .btn-cancel-search {
            height: 36px;
            padding: 0 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-size: 14px;
            font-weight: 500;
            min-width: 80px;
        }

        .btn-search {
            background-color: #007bff;
            color: white;
        }

        .btn-cancel-search {
            background-color: #6c757d;
            color: white;
        }

        .btn-search:hover {
            background-color: #0056b3;
        }

        .btn-cancel-search:hover {
            background-color: #5a6268;
        }

        .text-success {
            color: #28a745 !important;
            font-weight: bold;
        }
        .text-danger {
            color: #dc3545 !important;
            font-weight: bold;
        }

        /* Search Results Styling */
        #searchResults {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 8px;
            padding-left: 10px;
        }

        /* Highlight search matches */
        .highlight {
            background-color: #fff3cd;
            padding: 2px;
            border-radius: 2px;
        }

        /* Enhanced search container styling */
        .search-container {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .search-group {
            position: relative;
            flex: 1;
        }

        .search-input {
            padding-right: 40px;
            border: 1px solid #ced4da;
            transition: border-color 0.15s ease-in-out;
        }

        .search-input:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-container">
            <h1>Journal Voucher</h1>
            <div class="button-group">
                <button type="button" class="btn btn-corrections" id="correctionsBtn">
                    <i class="fas fa-edit"></i> Corrections
                </button>
                <a href="../../../dashboard/dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                Voucher saved successfully!
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="journal_voucher.php" id="voucherForm">
            <div class="form-group">
                <label for="account_head_id">Account Head</label>
                <select id="account_head_id" name="account_head_id" class="form-control" required>
                    <option value="">Select Account Head</option>
                    <?php foreach ($account_heads as $head): ?>
                        <option value="<?= htmlspecialchars($head['id']) ?>">
                            <?= htmlspecialchars($head['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="sub_account_id">Sub Account</label>
                <select id="sub_account_id" name="sub_account_id" class="form-control" required>
                    <option value="">Select Sub Account</option>
                </select>
            </div>

            <div class="form-group">
                <label for="account_id">Account Name</label>
                <select id="account_id" name="account_id" class="form-control" required>
                    <option value="">Select Account Name</option>
                </select>
            </div>

            <div class="form-group">
                <label for="bank_account_id">Bank Account</label>
                <select id="bank_account_id" name="bank_account_id" class="form-control">
                    <option value="">Select Bank Account</option>
                    <?php foreach ($bank_accounts as $bank): ?>
                        <option value="<?= htmlspecialchars($bank['id']) ?>">
                            <?= htmlspecialchars($bank['bank_name'] . ' - ' . $bank['branch_name'] . 
                                ' (' . $bank['account_number'] . ' - ' . $bank['account_title'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="mode_of_payment">Mode of Payment</label>
                <select id="mode_of_payment" name="mode_of_payment" class="form-control" required>
                    <option value="">Select Mode of Payment</option>
                    <?php foreach ($payment_modes as $mode): ?>
                        <option value="<?= htmlspecialchars($mode['id']) ?>">
                            <?= htmlspecialchars($mode['account_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="debit_amount">Debit Amount</label>
                <input type="number" id="debit_amount" name="debit_amount" class="form-control" required min="0" step="1">
            </div>

            <div class="form-group">
                <label for="credit_amount">Credit Amount</label>
                <input type="number" id="credit_amount" name="credit_amount" class="form-control" min="0" step="1" value="0">
            </div>

            <div class="form-group">
                <label for="slip_check_no">Slip/Check Number</label>
                <input type="text" id="slip_check_no" name="slip_check_no" class="form-control">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="3"></textarea>
            </div>

            <div class="form-group">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" class="form-control" required 
                       value="<?= date('Y-m-d') ?>">
            </div>

            <button type="submit" class="btn btn-submit">
                <i class="fas fa-save"></i> Save Voucher
            </button>
        </form>
        <div id="accountingHint" class="mt-3"></div>

        <div class="table-container">
            <div class="card mt-4">
                <div class="card-header">
                    <div class="list-header">
                        <div class="list-header-content">
                            <h3 class="list-title">Journal Vouchers</h3>
                            <div class="search-container">
                                <div class="search-group">
                                    <div class="search-input-group">
                                        <i class="fas fa-search search-icon"></i>
                                        <input type="text" id="searchInput" class="search-input" placeholder="Search vouchers...">
                                    </div>
                                    <button type="button" class="btn-search" onclick="performSearch()">
                                        <i class="fas fa-search"></i> Search
                                    </button>
                                    <button type="button" class="btn-cancel-search" onclick="cancelSearch()">
                                        <i class="fas fa-times"></i> Clear
                                    </button>
                                </div>
                                <div class="date-filter-group">
                                    <div class="date-input-container">
                                        <label for="dateFrom">From:</label>
                                        <input type="date" id="dateFrom" class="date-input">
                                    </div>
                                    <div class="date-input-container">
                                        <label for="dateTo">To:</label>
                                        <input type="date" id="dateTo" class="date-input">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Account Head</th>
                            <th>Sub Account</th>
                            <th>Account Name</th>
                            <th>Bank Account</th>
                            <th>Mode of Payment</th>
                            <th>Debit Amount</th>
                            <th>Credit Amount</th>
                            <th>Balance</th>
                            <th>Slip/Check No</th>
                            <th>Description</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $current_sub_account = null;
                        
                        foreach ($vouchers as $voucher): 
                            // Reset balance when sub account changes
                            if ($current_sub_account !== $voucher['sub_account_id']) {
                                $current_sub_account = $voucher['sub_account_id'];
                            }
                            
                            // Get the running balance from the query
                            $balance = $voucher['running_balance'];
                            $balanceClass = $balance >= 0 ? 'text-success' : 'text-danger';
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($voucher['id']) ?></td>
                                <td><?= htmlspecialchars($voucher['account_head_name']) ?></td>
                                <td><?= htmlspecialchars($voucher['sub_account_name']) ?></td>
                                <td><?= htmlspecialchars($voucher['account_name']) ?></td>
                                <td>
                                    <?php if ($voucher['bank_name']): ?>
                                        <?= htmlspecialchars($voucher['bank_name'] . ' - ' . 
                                            $voucher['branch_name'] . ' (' . 
                                            $voucher['account_number'] . ' - ' . 
                                            $voucher['account_title'] . ')') ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($voucher['mode_of_payment']) ?></td>
                                <td class="text-success"><?= number_format($voucher['debit_amount'], 2) ?></td>
                                <td class="text-danger"><?= number_format($voucher['credit_amount'], 2) ?></td>
                                <td class="<?= $balanceClass ?>">
                                    <?= number_format($balance, 2) ?>
                                </td>
                                <td><?= htmlspecialchars($voucher['slip_check_no'] ?? '') ?></td>
                                <td><?= htmlspecialchars($voucher['description'] ?? '') ?></td>
                                <td><?= htmlspecialchars($voucher['date']) ?></td>
                                <td class="action-buttons">
                                    <a href="journal_voucher_receipt_new.php?id=<?= htmlspecialchars($voucher['id']) ?>" 
                                       class="btn btn-receipt" target="_blank">
                                        <i class="fas fa-file-invoice"></i> Receipt
                                    </a>
                                    <button class="btn btn-edit edit-btn" data-id="<?= htmlspecialchars($voucher['id']) ?>"
                                        data-account-head-id="<?= htmlspecialchars($voucher['account_head_id']) ?>"
                                        data-sub-account-id="<?= htmlspecialchars($voucher['sub_account_id']) ?>"
                                        data-account-id="<?= htmlspecialchars($voucher['account_id']) ?>"
                                        data-bank-account-id="<?= htmlspecialchars($voucher['bank_account_id'] ?? '') ?>"
                                        data-mode-of-payment-id="<?= htmlspecialchars($voucher['mode_of_payment']) ?>"
                                        data-debit-amount="<?= htmlspecialchars($voucher['debit_amount']) ?>"
                                        data-credit-amount="<?= htmlspecialchars($voucher['credit_amount']) ?>"
                                        data-slip-check-no="<?= htmlspecialchars($voucher['slip_check_no'] ?? '') ?>"
                                        data-description="<?= htmlspecialchars($voucher['description'] ?? '') ?>"
                                        data-date="<?= htmlspecialchars($voucher['date']) ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-delete delete-btn" data-id="<?= htmlspecialchars($voucher['id']) ?>">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Journal Voucher</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="editForm" method="POST">
                        <input type="hidden" id="edit_id" name="edit_id">
                        <div class="form-group">
                            <label for="edit_account_head_id">Account Head</label>
                            <select id="edit_account_head_id" name="account_head_id" class="form-control" required>
                                <option value="">Select Account Head</option>
                                <?php foreach ($account_heads as $head): ?>
                                    <option value="<?= htmlspecialchars($head['id']) ?>">
                                        <?= htmlspecialchars($head['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_sub_account_id">Sub Account</label>
                            <select id="edit_sub_account_id" name="sub_account_id" class="form-control" required>
                                <option value="">Select Sub Account</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_account_id">Account Name</label>
                            <select id="edit_account_id" name="account_id" class="form-control" required>
                                <option value="">Select Account Name</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_bank_account_id">Bank Account</label>
                            <select id="edit_bank_account_id" name="bank_account_id" class="form-control">
                                <option value="">Select Bank Account</option>
                                <?php foreach ($bank_accounts as $bank): ?>
                                    <option value="<?= htmlspecialchars($bank['id']) ?>">
                                        <?= htmlspecialchars($bank['bank_name'] . ' - ' . $bank['branch_name'] . 
                                            ' (' . $bank['account_number'] . ' - ' . $bank['account_title'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_mode_of_payment" class="form-label">Payment Mode</label>
                            <select id="edit_mode_of_payment" name="mode_of_payment" class="form-control" required>
                                <option value="">Select Mode of Payment</option>
                                <?php foreach ($payment_modes as $mode): ?>
                                    <option value="<?= htmlspecialchars($mode['id']) ?>">
                                        <?= htmlspecialchars($mode['account_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_debit_amount">Debit Amount</label>
                            <input type="number" id="edit_debit_amount" name="debit_amount" class="form-control" required step="0.01">
                        </div>
                        <div class="form-group">
                            <label for="edit_credit_amount">Credit Amount</label>
                            <input type="number" id="edit_credit_amount" name="credit_amount" class="form-control" step="0.01">
                        </div>
                        <div class="form-group">
                            <label for="edit_slip_check_no">Slip/Check Number</label>
                            <input type="text" id="edit_slip_check_no" name="slip_check_no" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="edit_description">Description</label>
                            <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="edit_date">Date</label>
                            <input type="date" id="edit_date" name="date" class="form-control" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveEditBtn">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Corrections Modal -->
    <div class="modal fade" id="correctionsModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Journal Entry Correction</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="correctionForm">
                        <!-- Original Entry Section -->
                        <div class="original-entry mb-4">
                            <h6 class="text-center mb-4">Original Entry</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="original_account_head">Account Head</label>
                                        <select id="original_account_head" name="original_account_head" class="form-control" required>
                                            <option value="">Select Account Head</option>
                                            <?php foreach ($account_heads as $head): ?>
                                                <option value="<?= htmlspecialchars($head['id']) ?>">
                                                    <?= htmlspecialchars($head['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="original_sub_account">Sub Account</label>
                                        <select id="original_sub_account" name="original_sub_account" class="form-control" required>
                                            <option value="">Select Sub Account</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="original_account">Account</label>
                                        <select id="original_account" name="original_account" class="form-control" required>
                                            <option value="">Select Account</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="original_mode_payment">Mode of Payment</label>
                                        <select id="original_mode_payment" name="original_mode_payment" class="form-control" required>
                                            <option value="">Select Mode of Payment</option>
                                            <?php foreach ($payment_modes as $mode): ?>
                                                <option value="<?= htmlspecialchars($mode['id']) ?>">
                                                    <?= htmlspecialchars($mode['account_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="original_debit">Debit Amount</label>
                                        <input type="number" id="original_debit" name="original_debit" class="form-control" required step="0.01">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="original_credit">Credit Amount</label>
                                        <input type="number" id="original_credit" name="original_credit" class="form-control" required step="0.01">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Horizontal Divider -->
                        <div class="divider-container">
                            <div class="divider-line"></div>
                            <span class="divider-text">Correction</span>
                            <div class="divider-line"></div>
                        </div>
                        <!-- Corrected Entry Section -->
                        <div class="corrected-entry mt-4">
                            <h6 class="text-center mb-4">Corrected Entry</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="corrected_account_head">Account Head</label>
                                        <select id="corrected_account_head" name="corrected_account_head" class="form-control" required>
                                            <option value="">Select Account Head</option>
                                            <?php foreach ($account_heads as $head): ?>
                                                <option value="<?= htmlspecialchars($head['id']) ?>">
                                                    <?= htmlspecialchars($head['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="corrected_sub_account">Sub Account</label>
                                        <select id="corrected_sub_account" name="corrected_sub_account" class="form-control" required>
                                            <option value="">Select Sub Account</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="corrected_account">Account</label>
                                        <select id="corrected_account" name="corrected_account" class="form-control" required>
                                            <option value="">Select Account</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="corrected_mode_payment">Mode of Payment</label>
                                        <select id="corrected_mode_payment" name="corrected_mode_payment" class="form-control" required>
                                            <option value="">Select Mode of Payment</option>
                                            <?php foreach ($payment_modes as $mode): ?>
                                                <option value="<?= htmlspecialchars($mode['id']) ?>">
                                                    <?= htmlspecialchars($mode['account_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="corrected_debit">Debit Amount</label>
                                        <input type="number" id="corrected_debit" name="corrected_debit" class="form-control" required step="0.01">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="corrected_credit">Credit Amount</label>
                                        <input type="number" id="corrected_credit" name="corrected_credit" class="form-control" required step="0.01">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mt-4">
                            <label for="correction_notes">Correction Notes</label>
                            <textarea id="correction_notes" name="correction_notes" class="form-control" rows="3" required 
                                placeholder="Please explain the reason for this correction"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-save-correction" id="saveCorrection">
                        <i class="fas fa-save"></i> Save Correction
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmationModal" class="delete-modal">
        <div class="delete-modal-content">
            <div class="delete-modal-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="delete-modal-message">
                Are you sure you want to delete this voucher?<br>
                This action cannot be undone.
            </div>
            <div class="delete-modal-buttons">
                <button class="delete-modal-cancel" onclick="closeDeleteModal()">Cancel</button>
                <button class="delete-modal-confirm" onclick="confirmDelete()">Delete</button>
            </div>
        </div>
    </div>

    <!-- Calculator Button and Panel -->
    <button class="calculator-float" id="calculatorBtn">
        <i class="fas fa-calculator"></i>
    </button>
    <div class="calculator-panel" id="calculatorPanel">
        <div class="calculator-header">
            <h5 class="m-0">Calculator</h5>
            <button class="calculator-close" id="calculatorClose">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <input type="text" class="calculator-display" id="calcDisplay" readonly>
        <div class="calculator-buttons">
            <button class="calc-btn clear" data-action="clear">C</button>
            <button class="calc-btn operator" data-action="backspace">⌫</button>
            <button class="calc-btn operator" data-action="operator">%</button>
            <button class="calc-btn operator" data-action="operator">/</button>
            <button class="calc-btn" data-value="7">7</button>
            <button class="calc-btn" data-value="8">8</button>
            <button class="calc-btn" data-value="9">9</button>
            <button class="calc-btn operator" data-action="operator">*</button>
            <button class="calc-btn" data-value="4">4</button>
            <button class="calc-btn" data-value="5">5</button>
            <button class="calc-btn" data-value="6">6</button>
            <button class="calc-btn operator" data-action="operator">-</button>
            <button class="calc-btn" data-value="1">1</button>
            <button class="calc-btn" data-value="2">2</button>
            <button class="calc-btn" data-value="3">3</button>
            <button class="calc-btn operator" data-action="operator">+</button>
            <button class="calc-btn" data-value="0">0</button>
            <button class="calc-btn" data-value=".">.</button>
            <button class="calc-btn equals" data-action="calculate">=</button>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Global variables and functions
        var deleteId = null;

        window.showDeleteConfirmation = function(id) {
            deleteId = id;
            document.getElementById('deleteConfirmationModal').style.display = 'block';
        };

        window.closeDeleteModal = function() {
            document.getElementById('deleteConfirmationModal').style.display = 'none';
        };

        window.confirmDelete = function() {
            if (!deleteId) return;
            
            // Use FormData to properly format the data
            const formData = new FormData();
            formData.append('delete_id', deleteId);
            
            fetch('journal_voucher.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.error || 'Failed to delete voucher');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while deleting');
            });
            
            closeDeleteModal();
        };

        $(document).ready(function() {
            // Close modal when clicking outside
            window.onclick = function(event) {
                if (event.target.className === 'delete-modal') {
                    closeDeleteModal();
                }
            };

            // Delete button click handler
            $('.delete-btn').on('click', function() {
                const id = $(this).data('id');
                showDeleteConfirmation(id);
            });

            // Generic function to load sub accounts
            function loadSubAccounts(accountHeadId, targetSelect) {
                if (!accountHeadId) return;
                
                $.ajax({
                    url: 'get_sub_accounts.php',
                    method: 'POST',
                    data: { account_head_id: accountHeadId },
                    dataType: 'json',
                    success: function(data) {
                        targetSelect.html('<option value="">Select Sub Account</option>');
                        if (Array.isArray(data)) {
                            data.forEach(function(item) {
                                targetSelect.append(`<option value="${item.id}">${item.name}</option>`);
                            });
                        } else if (data.error) {
                            console.error('Error loading sub accounts:', data.error);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Ajax error:', error);
                    }
                });
            }

            // Generic function to load accounts
            function loadAccounts(subAccountId, targetSelect) {
                if (!subAccountId) return;
                
                $.ajax({
                    url: 'get_accounts.php',
                    method: 'POST',
                    data: { sub_account_id: subAccountId },
                    dataType: 'json',
                    success: function(data) {
                        targetSelect.html('<option value="">Select Account</option>');
                        if (Array.isArray(data)) {
                            data.forEach(function(item) {
                                targetSelect.append(`<option value="${item.id}">${item.name}</option>`);
                            });
                        } else if (data.error) {
                            console.error('Error loading accounts:', data.error);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Ajax error:', error);
                    }
                });
            }

            // Function to setup dropdown handlers
            function setupDropdownHandlers(accountHeadSelector, subAccountSelector, accountSelector) {
                // Account head change handler
                $(accountHeadSelector).on('change', function() {
                    const accountHeadId = $(this).val();
                    const subAccountSelect = $(subAccountSelector);
                    const accountSelect = $(accountSelector);
                    
                    // Clear dependent dropdowns
                    subAccountSelect.html('<option value="">Select Sub Account</option>');
                    accountSelect.html('<option value="">Select Account</option>');
                    
                    loadSubAccounts(accountHeadId, subAccountSelect);
                });

                // Sub account change handler
                $(subAccountSelector).on('change', function() {
                    const subAccountId = $(this).val();
                    const accountSelect = $(accountSelector);
                    
                    accountSelect.html('<option value="">Select Account</option>');
                    
                    loadAccounts(subAccountId, accountSelect);
                });
            }

            // Setup handlers for all forms
            setupDropdownHandlers('#account_head_id', '#sub_account_id', '#account_id');
            setupDropdownHandlers('#original_account_head', '#original_sub_account', '#original_account');
            setupDropdownHandlers('#corrected_account_head', '#corrected_sub_account', '#corrected_account');
            setupDropdownHandlers('#edit_account_head_id', '#edit_sub_account_id', '#edit_account_id');

            // Edit button click handler
            $('.edit-btn').on('click', function() {
                const btn = $(this);
                const modal = $('#editModal');
                
                // Set form values
                modal.find('#edit_id').val(btn.data('id'));
                modal.find('#edit_account_head_id').val(btn.data('account-head-id'));
                modal.find('#edit_sub_account_id').val(btn.data('sub-account-id'));
                modal.find('#edit_account_id').val(btn.data('account-id'));
                modal.find('#edit_bank_account_id').val(btn.data('bank-account-id'));
                modal.find('#edit_mode_of_payment').val(btn.data('mode-of-payment-id'));
                modal.find('#edit_debit_amount').val(btn.data('debit-amount'));
                modal.find('#edit_credit_amount').val(btn.data('credit-amount'));
                modal.find('#edit_slip_check_no').val(btn.data('slip-check-no'));
                modal.find('#edit_description').val(btn.data('description'));
                modal.find('#edit_date').val(btn.data('date'));

                // Load sub accounts and set selected value
                const accountHeadId = btn.data('account-head-id');
                const subAccountId = btn.data('sub-account-id');
                const accountId = btn.data('account-id');

                if (accountHeadId) {
                    $.get('get_accounts_data.php', {
                        action: 'get_sub_accounts',
                        account_head_id: accountHeadId
                    })
                    .done(function(response) {
                        if (response.success && response.data) {
                            const select = modal.find('#edit_sub_account_id');
                            select.empty().append('<option value="">Select Sub Account</option>');
                            response.data.forEach(function(sub) {
                                select.append(`<option value="${sub.id}">${sub.name}</option>`);
                            });
                            select.val(subAccountId);

                            // Load account names after sub accounts are loaded
                            if (subAccountId) {
                                $.get('get_accounts_data.php', {
                                    action: 'get_accounts',
                                    sub_account_id: subAccountId
                                })
                                .done(function(response) {
                                    if (response.success && response.data) {
                                        const select = modal.find('#edit_account_id');
                                        select.empty().append('<option value="">Select Account Name</option>');
                                        response.data.forEach(function(account) {
                                            select.append(`<option value="${account.id}">${account.name}</option>`);
                                        });
                                        select.val(accountId);
                                    }
                                });
                            }
                        }
                    });
                }

                modal.modal('show');
            });

            // Save edit changes
            $('#saveEditBtn').on('click', function() {
                const form = $('#editForm');
                $.post('journal_voucher.php', form.serialize())
                    .done(function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Failed to save changes: ' + (response.error || 'Unknown error'));
                        }
                    })
                    .fail(function(xhr, status, error) {
                        alert('Failed to save changes: ' + error);
                    });
            });

            // Handle edit form dropdowns
            $('#edit_account_head_id').on('change', function() {
                const accountHeadId = $(this).val();
                const subAccountSelect = $('#edit_sub_account_id');
                const accountSelect = $('#edit_account_id');
                
                // Clear dependent dropdowns
                subAccountSelect.html('<option value="">Select Sub Account</option>');
                accountSelect.html('<option value="">Select Account Name</option>');
                
                if (accountHeadId) {
                    $.get('get_accounts_data.php', {
                        action: 'get_sub_accounts',
                        account_head_id: accountHeadId
                    })
                    .done(function(response) {
                        if (response.success && response.data) {
                            response.data.forEach(function(sub) {
                                subAccountSelect.append(
                                    `<option value="${sub.id}">${sub.name}</option>`
                                );
                            });
                        }
                    });
                }
            });

            $('#edit_sub_account_id').on('change', function() {
                const subAccountId = $(this).val();
                const accountSelect = $('#edit_account_id');
                
                accountSelect.html('<option value="">Select Account Name</option>');
                
                if (subAccountId) {
                    $.get('get_accounts_data.php', {
                        action: 'get_accounts',
                        sub_account_id: subAccountId
                    })
                    .done(function(response) {
                        if (response.success && response.data) {
                            response.data.forEach(function(account) {
                                accountSelect.append(
                                    `<option value="${account.id}">${account.name}</option>`
                                );
                            });
                        }
                    });
                }
            });

            // Handle delete button clicks
            $('.delete-btn').on('click', function() {
                const id = $(this).data('id');
                showDeleteConfirmation(id);
            });

            // Corrections button click handler
            $('#correctionsBtn').on('click', function() {
                $('#correctionsModal').modal('show');
            });

            // Handle account head changes for original entry
            $('#original_account_head').on('change', function() {
                const accountHeadId = $(this).val();
                const subAccountSelect = $('#original_sub_account');
                const accountSelect = $('#original_account');
                
                // Clear dependent dropdowns
                subAccountSelect.html('<option value="">Select Sub Account</option>');
                accountSelect.html('<option value="">Select Account</option>');
                
                if (accountHeadId) {
                    $.ajax({
                        url: 'get_sub_accounts.php',
                        method: 'POST',
                        data: { account_head_id: accountHeadId },
                        dataType: 'json',  // Add this line
                        success: function(data) {
                            if (Array.isArray(data)) {
                                data.forEach(function(item) {
                                    subAccountSelect.append(`<option value="${item.id}">${item.name}</option>`);
                                });
                            } else if (data.error) {
                                console.error('Error loading sub accounts:', data.error);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Ajax error:', error);
                        }
                    });
                }
            });

            // Handle sub account changes for original entry
            $('#original_sub_account').on('change', function() {
                const subAccountId = $(this).val();
                const accountSelect = $('#original_account');
                
                accountSelect.html('<option value="">Select Account</option>');
                
                if (subAccountId) {
                    $.ajax({
                        url: 'get_accounts.php',
                        method: 'POST',
                        data: { sub_account_id: subAccountId },
                        dataType: 'json',  // Add this line
                        success: function(data) {
                            if (Array.isArray(data)) {
                                data.forEach(function(item) {
                                    accountSelect.append(`<option value="${item.id}">${item.name}</option>`);
                                });
                            } else if (data.error) {
                                console.error('Error loading accounts:', data.error);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Ajax error:', error);
                        }
                    });
                }
            });

            // Handle account head changes for corrected entry
            $('#corrected_account_head').on('change', function() {
                const accountHeadId = $(this).val();
                const subAccountSelect = $('#corrected_sub_account');
                const accountSelect = $('#corrected_account');
                
                // Clear dependent dropdowns
                subAccountSelect.html('<option value="">Select Sub Account</option>');
                accountSelect.html('<option value="">Select Account</option>');
                
                if (accountHeadId) {
                    $.ajax({
                        url: 'get_sub_accounts.php',
                        method: 'POST',
                        data: { account_head_id: accountHeadId },
                        dataType: 'json',  // Add this line
                        success: function(data) {
                            if (Array.isArray(data)) {
                                data.forEach(function(item) {
                                    subAccountSelect.append(`<option value="${item.id}">${item.name}</option>`);
                                });
                            } else if (data.error) {
                                console.error('Error loading sub accounts:', data.error);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Ajax error:', error);
                        }
                    });
                }
            });

            // Handle sub account changes for corrected entry
            $('#corrected_sub_account').on('change', function() {
                const subAccountId = $(this).val();
                const accountSelect = $('#corrected_account');
                
                accountSelect.html('<option value="">Select Account</option>');
                
                if (subAccountId) {
                    $.ajax({
                        url: 'get_accounts.php',
                        method: 'POST',
                        data: { sub_account_id: subAccountId },
                        dataType: 'json',  // Add this line
                        success: function(data) {
                            if (Array.isArray(data)) {
                                data.forEach(function(item) {
                                    accountSelect.append(`<option value="${item.id}">${item.name}</option>`);
                                });
                            } else if (data.error) {
                                console.error('Error loading accounts:', data.error);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Ajax error:', error);
                        }
                    });
                }
            });

            // Handle save correction
            $('#saveCorrection').on('click', function() {
                const formData = {
                    original: {
                        account_head: $('#original_account_head').val(),
                        sub_account: $('#original_sub_account').val(),
                        account: $('#original_account').val(),
                        mode_payment: $('#original_mode_payment').val(),
                        debit: $('#original_debit').val(),
                        credit: $('#original_credit').val()
                    },
                    corrected: {
                        account_head: $('#corrected_account_head').val(),
                        sub_account: $('#corrected_sub_account').val(),
                        account: $('#corrected_account').val(),
                        mode_payment: $('#corrected_mode_payment').val(),
                        debit: $('#corrected_debit').val(),
                        credit: $('#corrected_credit').val()
                    },
                    correction_notes: $('#correction_notes').val()
                };

                $.ajax({
                    url: 'process_correction.php',
                    method: 'POST',
                    data: formData,
                    success: function(response) {
                        const result = JSON.parse(response);
                        if (result.success) {
                            alert('Correction processed successfully');
                            $('#correctionsModal').modal('hide');
                            location.reload();
                        } else {
                            alert('Error: ' + result.message);
                        }
                    },
                    error: function() {
                        alert('Error processing correction');
                    }
                });
            });

            // Function to validate accounting rule
            function validateAccountingRule(debitAccountHead, creditAccountHead) {
                return $.ajax({
                    url: 'validate_accounting_rule.php',
                    method: 'POST',
                    data: {
                        debit_head: debitAccountHead,
                        credit_head: creditAccountHead
                    }
                });
            }

            // Add accounting hint div after the form
            $('<div id="accountingHint" class="mt-3"></div>').insertAfter('#voucherForm');

            // Monitor account head changes
            $('#account_head_id, #sub_account_id, #account_id').on('change', function() {
                const debitHead = $('#account_head_id option:selected').text();
                const creditHead = 'Assets'; // For mode of payment
                showAccountingHint(debitHead, creditHead);
            });

            // Same for correction form
            $('<div id="correctionAccountingHint" class="mt-3"></div>').insertAfter('#correctionForm');
            $('#corrected_account_head, #corrected_sub_account, #corrected_account').on('change', function() {
                const debitHead = $('#corrected_account_head option:selected').text();
                const creditHead = 'Assets'; // For mode of payment
                showAccountingHint(debitHead, creditHead);
            });

            // Calculator Button and Panel
            const calculatorBtn = $('#calculatorBtn');
            const calculatorPanel = $('#calculatorPanel');
            const calculatorClose = $('#calculatorClose');
            const calcDisplay = $('#calcDisplay');
            const calcButtons = $('.calc-btn');
            
            let currentCalculation = '';

            // Toggle calculator panel
            calculatorBtn.click(function() {
                calculatorPanel.toggleClass('open');
            });

            calculatorClose.click(function() {
                calculatorPanel.removeClass('open');
            });

            // Handle calculator button clicks
            calcButtons.click(function() {
                const button = $(this);
                const action = button.data('action');
                const value = button.data('value');

                if (action === 'clear') {
                    currentCalculation = '';
                    calcDisplay.val('');
                } else if (action === 'backspace') {
                    currentCalculation = currentCalculation.slice(0, -1);
                    calcDisplay.val(currentCalculation);
                } else if (action === 'calculate') {
                    try {
                        currentCalculation = eval(currentCalculation).toString();
                        calcDisplay.val(currentCalculation);
                    } catch (e) {
                        calcDisplay.val('Error');
                        currentCalculation = '';
                    }
                } else if (action === 'operator') {
                    const operator = button.text();
                    currentCalculation += operator;
                    calcDisplay.val(currentCalculation);
                } else if (value !== undefined) {
                    currentCalculation += value;
                    calcDisplay.val(currentCalculation);
                }
            });
            
            // Handle keyboard input
            $(document).keydown(function(e) {
                if (!calculatorPanel.hasClass('open')) return;
                
                const key = e.key;
                if (/[\d\.\+\-\*\/\%]/.test(key)) {
                    e.preventDefault();
                    currentCalculation += key;
                    calcDisplay.val(currentCalculation);
                } else if (key === 'Enter') {
                    e.preventDefault();
                    $('.calc-btn[data-action="calculate"]').click();
                } else if (key === 'Backspace') {
                    e.preventDefault();
                    $('.calc-btn[data-action="backspace"]').click();
                } else if (key === 'Escape') {
                    e.preventDefault();
                    calculatorClose.click();
                }
            });

            let deleteId = '';

            // Move the modal outside click handler here
            window.onclick = function(event) {
                const modal = document.getElementById('deleteConfirmationModal');
                if (event.target == modal) {
                    closeDeleteModal();tionality
                }
            }

            function showDeleteConfirmation(id) {
                deleteId = id;
                document.getElementById('deleteConfirmationModal').style.display = 'block';
            }

            function closeDeleteModal() {
                document.getElementById('deleteConfirmationModal').style.display = 'none';
            }

            function confirmDelete() {
                if (!deleteId) return;
                closeDeleteModal();
                fetch('journal_voucher.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `delete_id=${deleteId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.error || 'Failed to delete voucher');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting');
                })
                .finally(() => {
                    closeDeleteModal();
                });
            }

            // Enhanced Search functionality
            function performSearch() {
                const searchValue = $("#searchInput").val().toLowerCase();
                const dateFrom = $("#dateFrom").val();
                const dateTo = $("#dateTo").val();

                $(".table tbody tr").each(function() {
                    const row = $(this);
                    const rowData = {
                        id: row.find("td:nth-child(1)").text().toLowerCase(),
                        accountHead: row.find("td:nth-child(2)").text().toLowerCase(),
                        subAccount: row.find("td:nth-child(3)").text().toLowerCase(),
                        accountName: row.find("td:nth-child(4)").text().toLowerCase(),
                        bankAccount: row.find("td:nth-child(5)").text().toLowerCase(),
                        modePayment: row.find("td:nth-child(6)").text().toLowerCase(),
                        debitAmount: row.find("td:nth-child(7)").text().toLowerCase(),
                        creditAmount: row.find("td:nth-child(8)").text().toLowerCase(),
                        balance: row.find("td:nth-child(9)").text().toLowerCase(),
                        slipNo: row.find("td:nth-child(10)").text().toLowerCase(),
                        description: row.find("td:nth-child(11)").text().toLowerCase(),
                        date: row.find("td:nth-child(12)").text()
                    };

                    // Check if any column contains the search text
                    const textMatches = searchValue === '' || Object.values(rowData).some(value => 
                        value && value.toString().toLowerCase().includes(searchValue)
                    );

                    // Date range check
                    let dateMatches = true;
                    if (dateFrom || dateTo) {
                        const rowDate = new Date(rowData.date);
                        const fromDate = dateFrom ? new Date(dateFrom) : null;
                        const toDate = dateTo ? new Date(dateTo) : null;

                        if (fromDate) fromDate.setHours(0, 0, 0, 0);
                        if (toDate) toDate.setHours(23, 59, 59, 999);
                        rowDate.setHours(0, 0, 0, 0);

                        if (fromDate && toDate) {
                            dateMatches = rowDate >= fromDate && rowDate <= toDate;
                        } else if (fromDate) {
                            dateMatches = rowDate >= fromDate;
                        } else if (toDate) {
                            dateMatches = rowDate <= toDate;
                        }
                    }

                    // Show/hide row based on both text and date matches
                    row.toggle(textMatches && dateMatches);
                });

                // Update results count
                const visibleRows = $(".table tbody tr:visible").length;
                updateSearchResults(visibleRows);
            }

            // Search event handlers and initialization
            $("#searchInput").on("keyup", performSearch);
            $("#dateFrom, #dateTo").on("change", performSearch);
            $(".btn-cancel-search").on("click", cancelSearch);
            $(".btn-search").on("click", performSearch);

            // Initial bank account field visibility check
            toggleBankAccountField();
        });

        // Function to toggle bank account field visibility
        function toggleBankAccountField() {
            const modeOfPayment = $('#mode_of_payment').val();
            const selectedText = $('#mode_of_payment option:selected').text().toLowerCase();
            const bankAccountGroup = $('#bank_account_id').closest('.form-group');
            
            if (selectedText.includes('bank') || selectedText.includes('cheque')) {
                bankAccountGroup.show();
                $('#bank_account_id').prop('required', true);
            } else {
                bankAccountGroup.hide();
                $('#bank_account_id').prop('required', false);
                $('#bank_account_id').val(''); // Clear selection
            }
        }

        // Function to toggle bank account field in edit modal
        function toggleEditBankAccountField() {
            const selectedText = $('#edit_mode_of_payment option:selected').text().toLowerCase();
            const bankAccountGroup = $('#edit_bank_account_id').closest('.form-group');
            
            if (selectedText.includes('bank') || selectedText.includes('cheque')) {
                bankAccountGroup.show();
                $('#edit_bank_account_id').prop('required', true);
            } else {
                bankAccountGroup.hide();
                $('#edit_bank_account_id').prop('required', false);
                $('#edit_bank_account_id').val(''); // Clear selection
            }
        }

        $(document).ready(function() {
            // ...existing code...

            // Add event listeners for mode of payment changes
            $('#mode_of_payment').on('change', toggleBankAccountField);
            $('#edit_mode_of_payment').on('change', toggleEditBankAccountField);

            // Initial check on page load
            toggleBankAccountField();
            toggleEditBankAccountField();
        });
    </script>
</body>
</html>