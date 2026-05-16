<?php
session_start();
date_default_timezone_set('Asia/Karachi');
error_reporting(E_ALL);
ini_set('display_errors', 0);
require_once '../../../../../server/config/config.php';

// For debugging purposes - log all POST requests
error_log('POST Data: ' . print_r($_POST, true));

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../../../server/auth/login.php');
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    
    // Fetch bills endpoint
    if (isset($_POST['fetch_bills']) && isset($_POST['customer_id'])) {
        try {
            $customer_id = $_POST['customer_id'];
            
            // Get total customer balance
            $balance_query = "SELECT SUM(opening) AS total_balance FROM balance_invoice_entries WHERE customer_id = ?";
            $stmt = $pdo->prepare($balance_query);
            $stmt->execute([$customer_id]);
            $balance_result = $stmt->fetch(PDO::FETCH_ASSOC);
            $total_balance = $balance_result['total_balance'] ?? 0;
            
            // Fetch from sale_invoice table
            $sale_bills_query = "SELECT bill_no, date AS date, net_amount AS amount, 'sale' AS source 
                              FROM sale_invoice 
                              WHERE customer_id = ? ORDER BY date DESC";
            $stmt = $pdo->prepare($sale_bills_query);
            $stmt->execute([$customer_id]);
            $sale_bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Fetch from balance_invoice_entries table
            $balance_bills_query = "SELECT inv_no, invoice_date AS date, opening AS amount, 'balance' AS source 
                                 FROM balance_invoice_entries 
                                 WHERE customer_id = ? ORDER BY invoice_date DESC";
            $stmt = $pdo->prepare($balance_bills_query);
            $stmt->execute([$customer_id]);
            $balance_bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Combine both results
            $bills = array_merge($sale_bills, $balance_bills);
            
            // Sort by date (newest first)
            usort($bills, function($a, $b) {
                return strtotime($b['date']) - strtotime($a['date']);
            });
            
            echo json_encode([
                'success' => true, 
                'bills' => $bills, 
                'total_balance' => $total_balance
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    // Add voucher
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        try {
            // Log the request for debugging
            error_log("Add Voucher Request: " . print_r($_POST, true));
            
            // Validate required fields
            $required_fields = ['customer_id', 'mode_of_payment', 'debit_amount', 'date'];
            $missing_fields = [];
            
            foreach ($required_fields as $field) {
                if (!isset($_POST[$field]) || empty($_POST[$field])) {
                    $missing_fields[] = $field;
                }
            }
            
            if (!empty($missing_fields)) {
                throw new Exception('Missing required fields: ' . implode(', ', $missing_fields));
            }

            // Sanitize and validate input
            $customer_id = filter_var($_POST['customer_id'], FILTER_SANITIZE_STRING);
            $bill_no = !empty($_POST['bill_no']) ? filter_var($_POST['bill_no'], FILTER_SANITIZE_STRING) : null;
            $bank_account_id = !empty($_POST['bank_account_id']) ? filter_var($_POST['bank_account_id'], FILTER_SANITIZE_NUMBER_INT) : null;
            $mode_of_payment = filter_var($_POST['mode_of_payment'], FILTER_SANITIZE_STRING);
            $debit_amount = filter_var($_POST['debit_amount'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            $slip_check_no = isset($_POST['slip_check_no']) ? filter_var($_POST['slip_check_no'], FILTER_SANITIZE_STRING) : '';
            $description = isset($_POST['description']) ? filter_var($_POST['description'], FILTER_SANITIZE_STRING) : '';
            $date = filter_var($_POST['date'], FILTER_SANITIZE_STRING);
            $sales_man_id = isset($_POST['sales_man_id']) && !empty($_POST['sales_man_id']) ? 
                filter_var($_POST['sales_man_id'], FILTER_SANITIZE_NUMBER_INT) : null;

            // Validate bank account for non-cash payments
            if (in_array($mode_of_payment, ['2', '3']) && empty($bank_account_id)) {
                throw new Exception('Bank account is required for cheque or online transfer payments');
            }

            // Validate the debit amount is a valid number
            if (!is_numeric($debit_amount) || $debit_amount <= 0) {
                throw new Exception('Invalid amount value. Please enter a positive number.');
            }

            $pdo->beginTransaction();

            // Insert receive voucher
            $insert_stmt = $pdo->prepare("
                INSERT INTO receive_voucher 
                (customer_id, bank_account_id, mode_of_payment, debit_amount, slip_check_no, description, date, bill_no, sales_man_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $insert_stmt->execute([
                $customer_id,
                $bank_account_id,
                $mode_of_payment,
                $debit_amount,
                $slip_check_no,
                $description,
                $date,
                $bill_no,
                $sales_man_id
            ]);
            
            if (!$result) {
                throw new Exception('Failed to insert voucher: ' . implode(', ', $insert_stmt->errorInfo()));
            }
            
            $voucher_id = $pdo->lastInsertId();

            // Check if journal table exists
            try {
                // Determine second account ID for journal entry
                $second_account_id = ($bank_account_id !== null) ? $bank_account_id : $customer_id;

                // Insert journal entries
                $journal_stmt = $pdo->prepare("
                    INSERT INTO receive_voucher_journal 
                    (receive_voucher_id, customer_id, debit_amount, credit_amount)
                    VALUES (?, ?, ?, 0), (?, ?, 0, ?)
                ");
                
                $journal_result = $journal_stmt->execute([
                    $voucher_id, $customer_id, $debit_amount,
                    $voucher_id, $second_account_id, $debit_amount
                ]);

                if (!$journal_result) {
                    throw new Exception('Failed to insert journal entries: ' . implode(', ', $journal_stmt->errorInfo()));
                }
            } catch (PDOException $journal_error) {
                // If the error is due to missing table, we'll just log it and continue
                if (strpos($journal_error->getMessage(), "doesn't exist") !== false) {
                    error_log("Journal table doesn't exist: " . $journal_error->getMessage());
                    // Create the table if it doesn't exist
                    $create_table_sql = "
                    CREATE TABLE IF NOT EXISTS `receive_voucher_journal` (
                      `id` int(11) NOT NULL AUTO_INCREMENT,
                      `receive_voucher_id` int(11) NOT NULL,
                      `customer_id` varchar(50) NOT NULL,
                      `debit_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                      `credit_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                      PRIMARY KEY (`id`),
                      KEY `receive_voucher_id` (`receive_voucher_id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
                    
                    $pdo->exec($create_table_sql);
                    error_log("Created journal table successfully");
                    
                    // Try inserting journal entries again
                    $journal_stmt = $pdo->prepare("
                        INSERT INTO receive_voucher_journal 
                        (receive_voucher_id, customer_id, debit_amount, credit_amount)
                        VALUES (?, ?, ?, 0), (?, ?, 0, ?)
                    ");
                    
                    $journal_stmt->execute([
                        $voucher_id, $customer_id, $debit_amount,
                        $voucher_id, $second_account_id, $debit_amount
                    ]);
                } else {
                    // For other errors, rethrow
                    throw $journal_error;
                }
            }

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Voucher added successfully', 'voucher_id' => $voucher_id]);
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(400);
            error_log('Error in add voucher: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    // Delete voucher
    if (isset($_POST['delete_id'])) {
        $delete_id = intval($_POST['delete_id']);
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete journal entries first
            $delete_journal_stmt = $pdo->prepare("DELETE FROM receive_voucher_journal WHERE receive_voucher_id = ?");
            $delete_journal_stmt->execute([$delete_id]);
            
            // Then delete the voucher
            $delete_voucher_stmt = $pdo->prepare("DELETE FROM receive_voucher WHERE id = ?");
            $delete_voucher_stmt->execute([$delete_id]);
            
            $pdo->commit();
            $response = ['success' => true, 'message' => 'Voucher deleted successfully'];
        } catch (PDOException $e) {
            $pdo->rollBack();
            $response = ['success' => false, 'error' => 'Failed to delete voucher: ' . $e->getMessage()];
        }
        echo json_encode($response);
        exit;
    }
    // Edit voucher
    elseif (isset($_POST['edit_id'])) {
        try {
            // Log the request for debugging
            error_log("Edit Voucher Request: " . print_r($_POST, true));
            
            // Validate required fields
            if (!isset($_POST['edit_customer_id'], $_POST['edit_mode_of_payment'], 
                      $_POST['edit_debit_amount'], $_POST['edit_date'])) {
                throw new Exception('Missing required fields for edit');
            }

            // Sanitize and validate input
            $edit_id = intval($_POST['edit_id']);
            $customer_id = filter_var($_POST['edit_customer_id'], FILTER_SANITIZE_NUMBER_INT);
            $bank_account_id = !empty($_POST['edit_bank_account_id']) ? 
                filter_var($_POST['edit_bank_account_id'], FILTER_SANITIZE_NUMBER_INT) : null;
            $mode_of_payment = filter_var($_POST['edit_mode_of_payment'], FILTER_SANITIZE_STRING);
            $debit_amount = filter_var($_POST['edit_debit_amount'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            $slip_check_no = isset($_POST['edit_slip_check_no']) ? filter_var($_POST['edit_slip_check_no'], FILTER_SANITIZE_STRING) : '';
            $description = isset($_POST['edit_description']) ? filter_var($_POST['edit_description'], FILTER_SANITIZE_STRING) : '';
            $date = filter_var($_POST['edit_date'], FILTER_SANITIZE_STRING);

            // Validate bank account for non-cash payments
            if (in_array($mode_of_payment, ['2', '3']) && empty($bank_account_id)) {
                throw new Exception('Bank account is required for cheque or online transfer payments');
            }

            // Start transaction
            $pdo->beginTransaction();

            // Update voucher
            $update_stmt = $pdo->prepare("
                UPDATE receive_voucher 
                SET customer_id = ?, 
                    bank_account_id = ?, 
                    mode_of_payment = ?, 
                    debit_amount = ?, 
                    slip_check_no = ?, 
                    description = ?, 
                    date = ?
                WHERE id = ?
            ");
            
            $result = $update_stmt->execute([
                $customer_id,
                $bank_account_id,
                $mode_of_payment,
                $debit_amount,
                $slip_check_no,
                $description,
                $date,
                $edit_id
            ]);
            
            if (!$result) {
                throw new Exception('Failed to update voucher: ' . implode(', ', $update_stmt->errorInfo()));
            }

            // Delete existing journal entries
            $delete_journal = $pdo->prepare("DELETE FROM receive_voucher_journal WHERE receive_voucher_id = ?");
            $delete_journal->execute([$edit_id]);

            // Determine second account ID for journal entry
            $second_account_id = ($bank_account_id !== null) ? $bank_account_id : $customer_id;

            // Insert updated journal entries
            $journal_stmt = $pdo->prepare("
                INSERT INTO receive_voucher_journal 
                (receive_voucher_id, customer_id, debit_amount, credit_amount)
                VALUES (?, ?, ?, 0), (?, ?, 0, ?)
            ");
            
            $journal_result = $journal_stmt->execute([
                $edit_id, $customer_id, $debit_amount,
                $edit_id, $second_account_id, $debit_amount
            ]);
            
            if (!$journal_result) {
                throw new Exception('Failed to update journal entries: ' . implode(', ', $journal_stmt->errorInfo()));
            }

            $pdo->commit();
            $response = ['success' => true, 'message' => 'Voucher updated successfully'];
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response = ['success' => false, 'error' => 'Failed to update voucher: ' . $e->getMessage()];
        }
        echo json_encode($response);
        exit;
    }
}

// Function to convert mode of payment number to text
function getPaymentModeName($mode_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT a.name 
            FROM accounts a
            WHERE a.id = ?");
        $stmt->execute([$mode_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['name'] : $mode_id;
    } catch (PDOException $e) {
        return $mode_id;
    }
}

// Get customer details instead of accounts
$customers_query = "SELECT customer_id, business_name, address FROM customers_details";
try {
    $customers_stmt = $pdo->query($customers_query);
    $customers = $customers_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Get bank accounts
$bank_accounts_query = "SELECT * FROM bank_info";
try {
    $bank_accounts_stmt = $pdo->query($bank_accounts_query);
    $bank_accounts = $bank_accounts_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Get sales officers - Update this query
$sales_officers_query = "SELECT id, first_name AS name FROM employees WHERE position = 'Sales Officer'";
try {
    $sales_officers_stmt = $pdo->query($sales_officers_query);
    $sales_officers = $sales_officers_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Get payment modes from accounts tables with specific filters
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
    ORDER BY a.name";

try {
    $payment_modes_stmt = $pdo->query($payment_modes_query);
    $payment_modes = $payment_modes_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Fetch all vouchers
$vouchers_query = "
    SELECT 
        rv.*,
        cd.business_name as customer_name,
        cd.address as customer_address,
        bi.bank_name
    FROM receive_voucher rv
    LEFT JOIN customers_details cd ON rv.customer_id = cd.customer_id
    LEFT JOIN bank_info bi ON rv.bank_account_id = bi.id
    ORDER BY rv.date DESC
";
try {
    $vouchers_stmt = $pdo->query($vouchers_query);
    $vouchers = $vouchers_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching vouchers: " . $e->getMessage());
    $error_message = "Database error: " . $e->getMessage();
    $vouchers = []; // Initialize empty array to prevent undefined variable error
}

// Get the next voucher ID
$query = "SELECT COALESCE(MAX(id), 0) + 1 as next_id FROM receive_voucher";
try {
    $next_id_stmt = $pdo->query($query);
    $next_id = $next_id_stmt->fetch(PDO::FETCH_ASSOC)['next_id'];
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}
if (!$next_id) {
    $next_id = 1; // If no records exist, start from 1
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Receive Voucher</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 1400px;
            padding: 20px;
        }

        .page-header {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title {
            font-size: 24px;
            color: #2c3e50;
            margin: 0;
            font-weight: 600;
        }

        .back-btn {
            background-color: #6c757d;
            color: white;
            padding: 8px 20px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
        }

        .back-btn:hover {
            background-color: #5a6268;
            color: white;
            transform: translateX(-3px);
        }

        .card {
            background: #ffffff;
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }

        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            padding: 1rem 1.25rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .card-body {
            padding: 20px;
        }

        .form-control {
            border: 1px solid #ced4da;
            border-radius: 5px;
            padding: 8px 12px;
            transition: border-color 0.15s ease-in-out;
        }

        .form-control:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
        }

        .btn {
            padding: 8px 20px;
            border-radius: 5px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: #007bff;
            border: none;
        }

        .btn-primary:hover {
            background-color: #0056b3;
            transform: translateY(-1px);
        }

        .btn-danger {
            background-color: #dc3545;
            border: none;
        }

        .btn-danger:hover {
            background-color: #c82333;
            transform: translateY(-1px);
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background-color: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
        }

        .table td {
            vertical-align: middle;
            color: #2c3e50;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            font-weight: 500;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        /* Animation for new entries */
        @keyframes highlightNew {
            from { background-color: #fff3cd; }
            to { background-color: transparent; }
        }

        .new-entry {
            animation: highlightNew 2s ease-out;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .table-responsive {
                margin: 0 -15px;
            }
        }

        /* Search Bar Styles */
        .search-container {
            position: relative;
            margin-bottom: 15px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            width: 100%;
        }

        .search-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .date-range-container {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .date-field-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .date-field-group label {
            font-weight: 500;
            color: #495057;
            margin: 0;
            white-space: nowrap;
        }

        .date-field-group .form-control {
            width: auto;
            min-width: 150px;
        }

        .search-input-container {
            position: relative;
            flex: 1;
        }

        .search-input {
            width: 100%;
            padding: 10px 15px 10px 35px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            background-color: #fff;
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
            outline: none;
        }

        .search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 14px;
        }

        .btn-search {
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-search:hover {
            background-color: #0056b3;
        }

        .btn-cancel-search {
            padding: 10px 20px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-cancel-search:hover {
            background-color: #5a6268;
        }

        /* Card Header Styles */
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            padding: 1rem 1.25rem;
        }

        .list-header {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .list-header-content {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .list-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
            padding: 0;
        }

        /* Form Title */
        .form-header {
            margin-bottom: 20px;
        }

        .form-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
            padding: 0;
        }

        /* Table Styles */
        .table-container {
            margin-top: 20px;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            justify-content: flex-start;
            margin-top: 20px;
        }

        .btn-add-voucher {
            background: linear-gradient(135deg, #0d6efd, #0099ff);
            color: white;
            border: none;
            padding: 12px 24px;
            font-size: 1rem;
            font-weight: 500;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-add-voucher:hover {
            background: linear-gradient(135deg, #0b5ed7, #0077cc);
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.15);
        }

        .btn-add-voucher i {
            font-size: 1.1em;
        }

        #message {
            margin-top: 15px;
            padding: 10px;
            border-radius: 4px;
            display: none;
        }

        #message.success {
            background-color: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
        }

        #message.error {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }

        /* Modal Styling */
        .modal-content {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .modal-header {
            background: linear-gradient(135deg, #0d6efd, #0099ff);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1rem 1.5rem;
        }
        .modal-header .modal-title {
            font-weight: 600;
            font-size: 1.25rem;
        }
        .modal-header .btn-close {
            color: white;
            opacity: 1;
            text-shadow: none;
            padding: 0.5rem;
            margin: -0.5rem -0.5rem -0.5rem auto;
            background: transparent url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23fff'%3e%3cpath d='M.293.293a1 1 0 011.414 0L8 6.586 14.293.293a1 1 0 111.414 1.414L9.414 8l6.293 6.293a1 1 0 01-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 01-1.414-1.414L6.586 8 .293 1.707a1 1 0 010-1.414z'/%3e%3c/svg%3e") center/1em auto no-repeat;
            width: 1.5em;
            height: 1.5em;
            border-radius: 50%;
            transition: background-color 0.2s;
        }
        .modal-header .btn-close:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .modal-header .btn-close:focus {
            box-shadow: 0 0 0 0.25rem rgba(255, 255, 255, 0.25);
            outline: none;
        }
        .modal-body {
            padding: 2rem;
        }
        .modal-footer {
            border-top: 1px solid #dee2e6;
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            border-radius: 0 0 15px 15px;
        }
        .form-label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0.5rem;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ced4da;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .form-control:focus, .form-select:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        .modal .btn {
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s ease-in-out;
        }
        .modal .btn-primary {
            background: linear-gradient(135deg, #0d6efd, #0099ff);
            border: none;
        }
        .modal .btn-primary:hover {
            background: linear-gradient(135deg, #0b5ed7, #0077cc);
            transform: translateY(-1px);
        }
        .modal .btn-secondary {
            background: #6c757d;
            border: none;
        }
        .modal .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .modal textarea.form-control {
            min-height: 120px;
        }
        .delete-modal .modal-header {
            background: linear-gradient(135deg, #dc3545, #ff4d4d);
        }
        .delete-modal .btn-danger {
            background: linear-gradient(135deg, #dc3545, #ff4d4d);
            border: none;
        }
        .delete-modal .btn-danger:hover {
            background: linear-gradient(135deg, #c82333, #ff3333);
            transform: translateY(-1px);
        }
        /* Table Styling */
        .table {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .table thead th {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            color: #495057;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.875rem;
            border: none;
            padding: 1rem;
        }
        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #dee2e6;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        .btn-group-action {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }
        .btn-group-action .btn {
            padding: 0.5rem 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border-radius: 6px;
            font-size: 0.875rem;
            transition: all 0.2s ease-in-out;
        }
        .btn-group-action .btn:hover {
            transform: translateY(-1px);
        }
        .btn-group-action .btn i {
            font-size: 1rem;
        }

        /* Form Styling */
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            font-weight: 500;
            color: #495057;
            display: block;
            margin-bottom: 0.5rem;
        }
        .form-control, .form-select {
            display: block;
            width: 100%;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            font-weight: 400;
            line-height: 1.5;
            color: #212529;
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid #ced4da;
            border-radius: 8px;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
            height: auto;
        }
        .form-select {
            padding-right: 2.5rem;
            background-position: right 0.75rem center;
            background-size: 16px 12px;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
        }
        .form-select option {
            padding: 0.5rem;
            font-size: 1rem;
            color: #212529;
            background-color: #fff;
        }
        .form-control:focus, .form-select:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
            outline: 0;
        }
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        .btn-submit {
            background: linear-gradient(135deg, #0d6efd, #0099ff);
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            font-size: 1rem;
            font-weight: 500;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
        }
        .btn-submit:hover {
            background: linear-gradient(135deg, #0b5ed7, #0077cc);
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.15);
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            align-items: center;
        }
        
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.875rem;
            line-height: 1.5;
            border-radius: 0.2rem;
            white-space: nowrap;
        }
        
        td .btn-sm {
            margin: 0 2px;
        }
        
        .actions-cell {
            white-space: nowrap;
            min-width: 200px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Receive Voucher</h1>
            <a href="../../../dashboard/dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>
        <div class="card">
            <div class="card-header">
                <h3 class="form-title">Add New Receive Voucher</h3>
            </div>
            <div class="card-body">
                <form id="receiveVoucherForm" method="POST">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" id="edit_id" name="edit_id">
                    <div class="form-group">
                        <label for="voucher_id">Voucher Number</label>
                        <input type="text" class="form-control" id="voucher_id" name="voucher_id" value="<?php echo isset($next_id) ? $next_id : ''; ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label for="customer_id">Customer Name</label>
                        <select class="form-control" id="customer_id" name="customer_id" required>
                            <option value="" selected disabled>Select Customer</option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?= htmlspecialchars($customer['customer_id']) ?>">
                                    <?= htmlspecialchars($customer['business_name']) ?> - <?= htmlspecialchars($customer['address']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sales_man_id">Sales Man</label>
                        <select class="form-control" id="sales_man_id" name="sales_man_id">
                            <option value="">Select Sales Man</option>
                            <?php foreach ($sales_officers as $officer): ?>
                                <option value="<?= htmlspecialchars($officer['id']) ?>"><?= htmlspecialchars($officer['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="bill_no">Bill No (Optional)</label>
                        <select class="form-control" id="bill_no" name="bill_no">
                            <option value="" selected>Select Bill No</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="date">Date</label>
                        <input type="date" class="form-control" id="date" name="date" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="debit_amount">Amount</label>
                        <input type="number" step="0.01" class="form-control" id="debit_amount" name="debit_amount" required>
                    </div>
                    <div class="form-group">
                        <label for="mode_of_payment">Payment Mode</label>
                        <select class="form-control" id="mode_of_payment" name="mode_of_payment" required onchange="toggleBankAccount()">
                            <option value="" selected disabled>Select Payment Mode</option>
                            <?php foreach ($payment_modes as $mode): ?>
                                <option value="<?= htmlspecialchars($mode['id']) ?>">
                                    <?= htmlspecialchars($mode['account_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" id="bankAccountGroup" style="display: none;">
                        <label for="bank_account_id">Bank Account</label>
                        <select class="form-control" id="bank_account_id" name="bank_account_id">
                            <option value="" selected disabled>Select Bank Account</option>
                            <?php foreach ($bank_accounts as $bank_account): ?>
                                <option value="<?= htmlspecialchars($bank_account['id']) ?>">
                                    <?= htmlspecialchars($bank_account['bank_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="slip_check_no">Slip/Check No</label>
                        <input type="text" class="form-control" id="slip_check_no" name="slip_check_no">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-add-voucher">
                            <i class="fas fa-plus"></i>
                            Add Voucher
                        </button>
                    </div>
                </form>
                <div id="message"></div>
            </div>
        </div>
        <div class="card mt-4">
            <div class="card-header">
                <div class="list-header">
                    <h3 class="list-title">Existing Receive Vouchers</h3>
                    <div class="search-container">
                        <div class="date-range-container">
                            <div class="date-field-group">
                                <label for="dateFrom">From:</label>
                                <input type="date" id="dateFrom" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                            </div>
                            <div class="date-field-group">
                                <label for="dateTo">To:</label>
                                <input type="date" id="dateTo" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        <div class="search-actions">
                            <div class="search-input-container">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" id="searchInput" class="search-input" placeholder="Search vouchers...">
                            </div>
                            <button type="button" class="btn btn-primary btn-search" onclick="performSearch()">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <button type="button" class="btn btn-secondary btn-cancel-search" onclick="cancelSearch()">
                                <i class="fas fa-times"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Customer Name</th>
                            <th>Customer Address</th>
                            <th>Bank Account</th>
                            <th>Mode of Payment</th>
                            <th>Amount</th>
                            <th>Slip/Check No</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vouchers as $voucher): ?>
                            <tr>
                                <td><?= htmlspecialchars($voucher['id']) ?></td>
                                <td><?= htmlspecialchars($voucher['date']) ?></td>
                                <td><?= htmlspecialchars($voucher['customer_name']) ?></td>
                                <td><?= htmlspecialchars($voucher['customer_address']) ?></td>
                                <td><?= htmlspecialchars($voucher['bank_name']) ?></td>
                                <td><?= htmlspecialchars(getPaymentModeName($voucher['mode_of_payment'])) ?></td>
                                <td><?= number_format($voucher['debit_amount'], 2) ?></td>
                                <td><?= htmlspecialchars($voucher['slip_check_no']) ?></td>
                                <td><?= htmlspecialchars($voucher['description']) ?></td>
                                <td class="actions-cell">
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-primary edit-btn" 
                                            data-id="<?= htmlspecialchars($voucher['id']) ?>"
                                            data-customer-id="<?= htmlspecialchars($voucher['customer_id']) ?>"
                                            data-bank-account-id="<?= htmlspecialchars($voucher['bank_account_id']) ?>"
                                            data-mode-of-payment="<?= htmlspecialchars($voucher['mode_of_payment']) ?>"
                                            data-debit-amount="<?= htmlspecialchars($voucher['debit_amount']) ?>"
                                            data-slip-check-no="<?= htmlspecialchars($voucher['slip_check_no']) ?>"
                                            data-description="<?= htmlspecialchars($voucher['description']) ?>"
                                            data-date="<?= htmlspecialchars($voucher['date']) ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-danger delete-btn" data-id="<?= htmlspecialchars($voucher['id']) ?>">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                        <a href="receive_voucher_receipt_new.php?id=<?= $voucher['id'] ?>" class="btn btn-sm btn-info" target="_blank">
                                            <i class="fas fa-print"></i> Receipt
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Modal HTML -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Voucher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editVoucherForm">
                        <input type="hidden" id="edit_id" name="edit_id">
                        
                        <div class="form-group">
                            <label for="edit_date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="edit_date" name="edit_date" required>
                        </div>

                        <div class="form-group">
                            <label for="edit_customer_id" class="form-label">Customer</label>
                            <select class="form-select" id="edit_customer_id" name="edit_customer_id" required>
                                <option value="" selected disabled>Select Customer</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?= htmlspecialchars($customer['customer_id']) ?>">
                                        <?= htmlspecialchars($customer['business_name']) ?> - <?= htmlspecialchars($customer['address']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_bill_no" class="form-label">Bill No (Optional)</label>
                            <select class="form-select" id="edit_bill_no" name="edit_bill_no">
                                <option value="" selected>Select Bill No</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_mode_of_payment" class="form-label">Payment Mode</label>
                            <select class="form-select" id="edit_mode_of_payment" name="edit_mode_of_payment" required onchange="toggleEditBankAccount()">
                                <option value="" selected disabled>Select Payment Mode</option>
                                <?php foreach ($payment_modes as $mode): ?>
                                    <option value="<?= htmlspecialchars($mode['id']) ?>">
                                        <?= htmlspecialchars($mode['account_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group" id="edit_bank_account_group">
                            <label for="edit_bank_account_id" class="form-label">Bank Account</label>
                            <select class="form-select" id="edit_bank_account_id" name="edit_bank_account_id">
                                <option value="" selected disabled>Select Bank Account</option>
                                <?php foreach ($bank_accounts as $bank): ?>
                                    <option value="<?= htmlspecialchars($bank['id']) ?>">
                                        <?= htmlspecialchars($bank['bank_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_debit_amount" class="form-label">Amount</label>
                            <input type="number" step="0.01" class="form-control" id="edit_debit_amount" name="edit_debit_amount" required>
                        </div>

                        <div class="form-group">
                            <label for="edit_slip_check_no" class="form-label">Slip/Check No</label>
                            <input type="text" class="form-control" id="edit_slip_check_no" name="edit_slip_check_no">
                        </div>

                        <div class="form-group">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea class="form-control" id="edit_description" name="edit_description" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveEditBtn">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this voucher? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Set default date for new voucher form using Pakistan timezone
        const today = new Date();
        const offset = today.getTimezoneOffset();
        const pakistanTime = new Date(today.getTime() - (offset*60*1000) + (5*60*60*1000)); // UTC+5 for Pakistan
        document.getElementById('date').value = pakistanTime.toISOString().split('T')[0];
        document.getElementById('edit_date').value = pakistanTime.toISOString().split('T')[0];

        // Function to convert mode of payment text to number
        function getPaymentModeNumber(mode) {
            switch (mode.toLowerCase()) {
                case 'cash':
                    return '1';
                case 'cheque':
                    return '2';
                case 'online transfer':
                    return '3';
                default:
                    return mode;
            }
        }

        // Function to convert mode of payment number to text
        function getPaymentModeText(mode) {
            switch (mode) {
                case '1':
                    return 'Cash';
                case '2':
                    return 'Cheque';
                case '3':
                    return 'Online Transfer';
                default:
                    return mode;
            }
        }

        // Initialize modals
        const editModal = new bootstrap.Modal(document.getElementById('editModal'));
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        let currentDeleteId = null;

        // Handle Edit button clicks
        document.querySelectorAll('.edit-btn').forEach(button => {
            button.addEventListener('click', function() {
                const id = this.dataset.id;
                const customerId = this.dataset.customerId;
                const bankAccountId = this.dataset.bankAccountId;
                const modeOfPayment = this.dataset.modeOfPayment;
                const debitAmount = this.dataset.debitAmount;
                const slipCheckNo = this.dataset.slipCheckNo;
                const description = this.dataset.description;
                const date = this.dataset.date;

                // Populate form
                document.getElementById('edit_id').value = id;
                document.getElementById('edit_customer_id').value = customerId;
                document.getElementById('edit_bank_account_id').value = bankAccountId;
                document.getElementById('edit_mode_of_payment').value = getPaymentModeNumber(modeOfPayment);
                document.getElementById('edit_debit_amount').value = debitAmount;
                document.getElementById('edit_slip_check_no').value = slipCheckNo;
                document.getElementById('edit_description').value = description;
                document.getElementById('edit_date').value = date;

                // Handle bank account visibility
                const bankAccountGroup = document.getElementById('edit_bank_account_group');
                const modeValue = getPaymentModeNumber(modeOfPayment);
                if (modeValue === '2' || modeValue === '3') {
                    bankAccountGroup.style.display = 'block';
                    document.getElementById('edit_bank_account_id').required = true;
                } else {
                    bankAccountGroup.style.display = 'none';
                    document.getElementById('edit_bank_account_id').required = false;
                }

                editModal.show();
            });
        });

        document.getElementById('saveEditBtn').addEventListener('click', function() {
            const form = document.getElementById('editVoucherForm');
            const formData = new FormData();
            
            // Manually append form data
            formData.append('edit_id', document.getElementById('edit_id').value);
            formData.append('edit_customer_id', document.getElementById('edit_customer_id').value);
            formData.append('edit_bank_account_id', document.getElementById('edit_bank_account_id').value);
            formData.append('edit_mode_of_payment', document.getElementById('edit_mode_of_payment').value);
            formData.append('edit_debit_amount', document.getElementById('edit_debit_amount').value);
            formData.append('edit_slip_check_no', document.getElementById('edit_slip_check_no').value);
            formData.append('edit_description', document.getElementById('edit_description').value);
            formData.append('edit_date', document.getElementById('edit_date').value);

            // Debug log
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }

            fetch('receive_voucher.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('Server response:', data);
                
                if (data.success) {
                    // Get the edited row
                    const editId = document.getElementById('edit_id').value;
                    const rows = document.querySelectorAll('table tbody tr');
                    let row = null;
                    
                    for (let r of rows) {
                        if (r.cells[0].textContent.trim() === editId) {
                            row = r;
                            break;
                        }
                    }

                    if (row) {
                        // Update row content
                        const cells = row.cells;
                        const customerSelect = document.getElementById('edit_customer_id');
                        const bankSelect = document.getElementById('edit_bank_account_id');
                        
                        cells[1].textContent = document.getElementById('edit_date').value;
                        cells[2].textContent = customerSelect.options[customerSelect.selectedIndex].text.split(' - ')[0];
                        cells[3].textContent = customerSelect.options[customerSelect.selectedIndex].text.split(' - ')[1];
                        cells[4].textContent = bankSelect.options[bankSelect.selectedIndex].text;
                        cells[5].textContent = getPaymentModeText(document.getElementById('edit_mode_of_payment').value);
                        cells[6].textContent = Number(document.getElementById('edit_debit_amount').value).toFixed(2);
                        cells[7].textContent = document.getElementById('edit_slip_check_no').value;
                        cells[8].textContent = document.getElementById('edit_description').value;

                        // Show success message
                        const messageDiv = document.getElementById('message');
                        messageDiv.style.display = 'block';
                        messageDiv.className = 'alert alert-success';
                        messageDiv.textContent = 'Voucher updated successfully';

                        // Highlight updated row
                        row.style.backgroundColor = '#fff3cd';
                        setTimeout(() => {
                            row.style.backgroundColor = '';
                            row.style.transition = 'background-color 1s ease-out';
                        }, 3000);

                        // Close modal
                        editModal.hide();
                    }
                } else {
                    const messageDiv = document.getElementById('message');
                    messageDiv.style.display = 'block';
                    messageDiv.className = 'alert alert-danger';
                    messageDiv.textContent = data.error || 'Failed to update voucher';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                const messageDiv = document.getElementById('message');
                messageDiv.style.display = 'block';
                messageDiv.className = 'alert alert-danger';
                messageDiv.textContent = 'Error updating voucher: ' + error.message;
            });
        });

        // Handle Delete button clicks
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.addEventListener('click', function() {
                currentDeleteId = this.dataset.id;
                deleteModal.show();
            });
        });

        // Handle Confirm Delete button click
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (currentDeleteId) {
                const formData = new FormData();
                formData.append('delete_id', currentDeleteId);
                
                fetch('receive_voucher.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    deleteModal.hide();
                    if (data.success) {
                        // Remove the row and show success message
                        document.querySelector(`button[data-id="${currentDeleteId}"]`).closest('tr').remove();
                        const messageDiv = document.getElementById('message');
                        messageDiv.textContent = data.message;
                        messageDiv.style.color = 'green';
                    } else {
                        alert(data.error || 'An error occurred');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting');
                });
            }
        });

        // Add form submission handler for new vouchers
        document.getElementById('receiveVoucherForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const messageDiv = document.getElementById('message');
            messageDiv.style.display = 'block';
            
            try {
                // Validate form - check for required fields
                const customer_id = this.querySelector('[name="customer_id"]').value;
                const mode_of_payment = this.querySelector('[name="mode_of_payment"]').value;
                const debit_amount = this.querySelector('[name="debit_amount"]').value;
                
                if (!customer_id) {
                    throw new Error('Please select a Customer');
                }
                
                if (!mode_of_payment) {
                    throw new Error('Please select a Payment Mode');
                }
                
                if (!debit_amount || isNaN(parseFloat(debit_amount)) || parseFloat(debit_amount) <= 0) {
                    throw new Error('Please enter a valid amount');
                }
                
                // Validate bank account for non-cash payments
                if ((mode_of_payment === '2' || mode_of_payment === '3') && 
                    !this.querySelector('[name="bank_account_id"]').value) {
                    throw new Error('Bank account is required for cheque or online transfer payments');
                }
                
                // Send form data
                const formData = new FormData(this);
                
                // Debug log the form data
                console.log("Submitting form data:");
                for (let pair of formData.entries()) {
                    console.log(pair[0] + ': ' + pair[1]);
                }
                
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });
                
                // Log the raw response
                console.log("Response status:", response.status);
                console.log("Response status text:", response.statusText);
                
                if (!response.ok) {
                    const errorText = await response.text();
                    console.error("Server error response:", errorText);
                    throw new Error(`Server returned ${response.status}: ${response.statusText}`);
                }
                
                const data = await response.json();
                console.log("Response data:", data);
                
                if (data.success) {
                    messageDiv.className = 'alert alert-success';
                    messageDiv.textContent = data.message;
                    this.reset();
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    throw new Error(data.error || 'Failed to add voucher');
                }
            } catch (error) {
                console.error("Form submission error:", error);
                messageDiv.className = 'alert alert-danger';
                messageDiv.textContent = error.message;
            }
        });
    });

    function toggleBankAccount() {
        const modeOfPayment = document.getElementById('mode_of_payment').value;
        const bankAccountGroup = document.getElementById('bankAccountGroup');
        const bankAccountSelect = document.getElementById('bank_account_id');
        
        if (modeOfPayment === '2' || modeOfPayment === '3') {
            bankAccountGroup.style.display = 'block';
            bankAccountSelect.required = true;
        } else {
            bankAccountGroup.style.display = 'none';
            bankAccountSelect.required = false;
            bankAccountSelect.value = '';
        }
    }

    function toggleEditBankAccount() {
        const modeOfPayment = document.getElementById('edit_mode_of_payment').value;
        const bankAccountGroup = document.getElementById('edit_bank_account_group');
        const bankAccountSelect = document.getElementById('edit_bank_account_id');
        
        if (modeOfPayment === '2' || modeOfPayment === '3') {
            bankAccountGroup.style.display = 'block';
            bankAccountSelect.required = true;
        } else {
            bankAccountGroup.style.display = 'none';
            bankAccountSelect.required = false;
            bankAccountSelect.value = '';
        }
    }

    // Initial checks and event listeners
    toggleBankAccount();
    toggleEditBankAccount();
    
    document.getElementById('mode_of_payment').addEventListener('change', toggleBankAccount);
    document.getElementById('edit_mode_of_payment').addEventListener('change', toggleEditBankAccount);

    // Add these functions at the end of your existing script
    function performSearch() {
        const searchText = document.getElementById('searchInput').value.toLowerCase();
        const dateFrom = document.getElementById('dateFrom').value;
        const dateTo = document.getElementById('dateTo').value;
        
        const rows = document.querySelectorAll('table tbody tr');
        
        rows.forEach(row => {
            const date = row.cells[1].textContent; // Date is in column index 1
            const rowText = Array.from(row.cells).map(cell => cell.textContent.toLowerCase()).join(' ');
            
            // Check if date is within range and text matches search
            const dateMatches = (!dateFrom || date >= dateFrom) && (!dateTo || date <= dateTo);
            const textMatches = searchText === '' || rowText.includes(searchText);
            
            row.style.display = (dateMatches && textMatches) ? '' : 'none';
        });
    }

    function cancelSearch() {
        document.getElementById('searchInput').value = '';
        document.getElementById('dateFrom').value = '<?php echo date('Y-m-01'); ?>'; // First day of current month
        document.getElementById('dateTo').value = '<?php echo date('Y-m-d'); ?>'; // Current date
        performSearch();
    }

    // Add this to your DOMContentLoaded event listener
    document.addEventListener('DOMContentLoaded', function() {
        // ...existing code...
        
        // Set up date range change listeners
        document.getElementById('dateFrom').addEventListener('change', performSearch);
        document.getElementById('dateTo').addEventListener('change', performSearch);
        
        // Initial search to show current month's records
        performSearch();
    });

    document.addEventListener('DOMContentLoaded', function() {
        function fetchBills(customerId, targetSelectId) {
            const billSelect = document.getElementById(targetSelectId);
            billSelect.innerHTML = '<option value="" selected>Select Bill No</option>';
            const amountField = targetSelectId === 'bill_no' ? 'debit_amount' : 'edit_debit_amount';
            
            if (!customerId) return;

            const formData = new FormData();
            formData.append('fetch_bills', '1');
            formData.append('customer_id', customerId);
            
            fetch('receive_voucher.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Add invoice options to dropdown
                    if (data.bills && data.bills.length > 0) {
                        data.bills.forEach(bill => {
                            const option = document.createElement('option');
                            const date = new Date(bill.date).toLocaleDateString();
                            option.value = bill.bill_no || bill.inv_no;
                            option.dataset.amount = bill.amount;
                            option.textContent = `Bill #${bill.bill_no || bill.inv_no} - ${date} - Amount: ${Number(bill.amount).toFixed(2)} (${bill.source})`;
                            billSelect.appendChild(option);
                        });
                    }
                    
                    // Set the default amount to the total balance
                    if (data.total_balance) {
                        document.getElementById(amountField).value = data.total_balance;
                    }
                }
            })
            .catch(error => console.error('Error fetching bills:', error));
        }

        // Add event listeners for both forms
        const customerSelect = document.getElementById('customer_id');
        const editCustomerSelect = document.getElementById('edit_customer_id');
        const billSelect = document.getElementById('bill_no');
        const editBillSelect = document.getElementById('edit_bill_no');

        if (customerSelect) {
            customerSelect.addEventListener('change', function() {
                fetchBills(this.value, 'bill_no');
            });
        }

        if (editCustomerSelect) {
            editCustomerSelect.addEventListener('change', function() {
                fetchBills(this.value, 'edit_bill_no');
            });
        }

        // Update amount when bill is selected
        if (billSelect) {
            billSelect.addEventListener('change', function() {
                if (this.value === '') {
                    // If no bill is selected, fetch customer data again to get total balance
                    fetchBills(customerSelect.value, 'bill_no');
                } else {
                    // If a bill is selected, use its amount
                    const selectedOption = this.options[this.selectedIndex];
                    if (selectedOption && selectedOption.dataset.amount) {
                        document.getElementById('debit_amount').value = selectedOption.dataset.amount;
                    }
                }
            });
        }

        if (editBillSelect) {
            editBillSelect.addEventListener('change', function() {
                if (this.value === '') {
                    // If no bill is selected, fetch customer data again to get total balance
                    fetchBills(editCustomerSelect.value, 'edit_bill_no');
                } else {
                    // If a bill is selected, use its amount
                    const selectedOption = this.options[this.selectedIndex];
                    if (selectedOption && selectedOption.dataset.amount) {
                        document.getElementById('edit_debit_amount').value = selectedOption.dataset.amount;
                    }
                }
            });
        }
    });
    </script>
</body>
</html>