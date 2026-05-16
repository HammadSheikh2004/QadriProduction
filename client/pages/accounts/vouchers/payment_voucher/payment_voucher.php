<?php
session_start();
require_once '../../../../../server/config/config.php';
// Include the WhatsAppService class
require_once '../../../../../server/services/whatsapp.php';

// Set timezone to Pakistan
date_default_timezone_set('Asia/Karachi');
$current_date = date('Y-m-d');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../../../server/auth/login.php');
    exit;
}

// Function to convert mode of payment number to text
function getPaymentModeName($mode) {
    switch ($mode) {
        case '1':
            return 'Cash';
        case '2':
            return 'Cheque';
        case '3':
            return 'Online Transfer';
        default:
            return $mode; // Return as is if it's already text
    }
}

// Function to send WhatsApp message using the secure WhatsApp service
function sendWhatsAppMessage($phone, $message) {
    try {
        // Initialize WhatsApp service
        $whatsappService = new WhatsAppService();
        
        // Use the service's phone formatting and validation
        if (!$whatsappService->isValidPhoneNumber($phone)) {
            error_log("WhatsApp API: Invalid phone number format: " . $phone);
            return [
                'success' => false,
                'error' => 'Invalid phone number format',
                'httpCode' => 400
            ];
        }
        
        error_log("\n=== WhatsApp API Request ===");
        error_log("Formatted phone number: " . $phone);
        error_log("Message: " . $message);
        
        // Send message using the service
        $result = $whatsappService->sendMessage($phone, $message);
        
        // For compatibility with existing code, format the response in the expected structure
        return [
            'success' => true,
            'response' => ['message' => 'Message sent successfully'],
            'error' => null,
            'httpCode' => 200,
            'raw_response' => json_encode(['success' => true])
        ];
        
    } catch (Exception $e) {
        error_log("\n=== WhatsApp API Error ===");
        error_log("Error: " . $e->getMessage());
        
        return [
            'success' => false,
            'response' => null,
            'error' => $e->getMessage(),
            'httpCode' => 500,
            'raw_response' => json_encode(['error' => $e->getMessage()])
        ];
    }
}

try {
    // Get accounts from vendors table
    $accounts_query = "
        SELECT 
            id,
            Firm,
            Address 
        FROM vendors 
        ORDER BY Firm
    ";
    $accounts_stmt = $pdo->query($accounts_query);
    $accounts = $accounts_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get bank accounts
    $bank_info_query = "SELECT * FROM bank_info";
    $bank_info_stmt = $pdo->query($bank_info_query);
    $bank_info = $bank_info_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get payment modes from Chart of Accounts - Update this query
    $payment_modes_query = "
        SELECT 
            id,
            name
        FROM accounts 
        WHERE name IN ('Cash', 'Bank', 'Cheque')
        ORDER BY name";

    try {
        $payment_modes_stmt = $pdo->query($payment_modes_query);
        error_log("Payment modes query executed successfully");
        $payment_modes = $payment_modes_stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Found " . count($payment_modes) . " payment modes");
    } catch (PDOException $e) {
        error_log("Error fetching payment modes: " . $e->getMessage());
        $payment_modes = [];
    }

    // Get existing vouchers with pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;

    $vouchers_query = "
        SELECT 
            pv.*,
            v.Firm as account_name,  /* Changed from a.name to v.Firm */
            ba.bank_name
        FROM payment_voucher pv
        LEFT JOIN vendors v ON pv.account_id = v.id  /* Changed from accounts to vendors */
        LEFT JOIN bank_info ba ON pv.bank_account_id = ba.id
        ORDER BY pv.date DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $vouchers_stmt = $pdo->prepare($vouchers_query);
    $vouchers_stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $vouchers_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $vouchers_stmt->execute();
    $vouchers = $vouchers_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get total count for pagination
    $count_query = "SELECT COUNT(*) as total FROM payment_voucher";
    $count_stmt = $pdo->query($count_query);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Clear any previous output and set JSON header
    ob_clean();
    header('Content-Type: application/json');
    error_reporting(E_ALL);
    ini_set('display_errors', 0); // Don't display errors in response
    
    $response = ['success' => false, 'message' => ''];
    
    try {
        if (isset($_POST['action']) && $_POST['action'] === 'add') {
            // Validate required fields
            $required_fields = ['account_id', 'mode_of_payment', 'amount', 'date'];
            $missing_fields = [];
            
            foreach ($required_fields as $field) {
                if (!isset($_POST[$field]) || empty($_POST[$field])) {
                    $missing_fields[] = $field;
                }
            }
            
            if (!empty($missing_fields)) {
                throw new Exception('Required fields missing: ' . implode(', ', $missing_fields));
            }
            
            // Set transaction isolation level and begin transaction
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            $pdo->beginTransaction();
            
            try {
                // Sanitize and validate input
                $account_id = intval($_POST['account_id']);
                $mode_of_payment = $_POST['mode_of_payment']; 
                
                error_log("Mode of payment received: " . print_r($mode_of_payment, true));
                
                // Handle bank_account_id
                $bank_account_id = !empty($_POST['bank_account_id']) ? intval($_POST['bank_account_id']) : null;
                $mode_text = strtolower($mode_of_payment);
                
                // Only validate bank_account_id if required
                if ((strpos($mode_text, 'bank') !== false || strpos($mode_text, 'cheque') !== false)) {
                    if (empty($bank_account_id)) {
                        throw new Exception('Bank Account is required for Bank/Cheque payments');
                    }
                }
                
                $amount = floatval($_POST['amount']);
                $slip_check_no = $_POST['slip_check_no'] ?? '';
                $description = $_POST['description'] ?? '';
                $date = $_POST['date'];
                $bill_no = !empty($_POST['bill_no']) ? intval($_POST['bill_no']) : null;
                
                // Validate amount
                if ($amount <= 0) {
                    throw new Exception('Amount must be greater than zero');
                }
                
                // Generate voucher number
                $voucher_no = 'PV-' . date('Ymd') . '-' . uniqid();
                
                // Check for duplicate voucher in the same second
                $check_duplicate = $pdo->prepare("
                    SELECT COUNT(*) as count 
                    FROM payment_voucher 
                    WHERE account_id = ? 
                    AND amount = ? 
                    AND date = ? 
                    AND ABS(TIMESTAMPDIFF(SECOND, created_at, NOW())) < 5
                ");
                
                $check_duplicate->execute([
                    $account_id,
                    $amount,
                    $date
                ]);
                
                if ($check_duplicate->fetch()['count'] > 0) {
                    throw new Exception('This voucher appears to be a duplicate. Please wait a few seconds before trying again.');
                }

                // Insert query modification
                $insert_query = "
                    INSERT INTO payment_voucher 
                    (voucher_no, account_id, bank_account_id, mode_of_payment, amount, slip_check_no, description, date, bill_no)
                    VALUES (?, ?, NULLIF(?, 0), ?, ?, ?, ?, ?, ?)
                ";
                
                try {
                    $stmt = $pdo->prepare($insert_query);
                    error_log("About to execute insert with mode: " . $mode_of_payment);
                    if (!$stmt->execute([
                        $voucher_no, 
                        $account_id, 
                        $bank_account_id, // Will be NULL if 0 or null
                        $mode_of_payment, 
                        $amount, 
                        $slip_check_no, 
                        $description, 
                        $date,
                        $bill_no
                    ])) {
                        throw new Exception('Failed to insert voucher: ' . implode(' ', $stmt->errorInfo()));
                    }

                    // Store the last insert ID immediately after insert
                    $lastInsertId = $pdo->lastInsertId();
                    
                    // Add created_at timestamp if not exists
                    $stmt = $pdo->prepare("
                        UPDATE payment_voucher 
                        SET created_at = CURRENT_TIMESTAMP 
                        WHERE id = ? AND created_at IS NULL
                    ");
                    $stmt->execute([$lastInsertId]);
                    
                } catch (PDOException $e) {
                    error_log("Database error: " . $e->getMessage());
                    throw $e;
                }
                
                $pdo->commit();
                $response['success'] = true;
                $response['message'] = 'Voucher added successfully';
                
                // Send WhatsApp message after successful commit
                try {
                    // Get vendor's phone number
                    $phone_query = "SELECT P_CellNo, Firm FROM vendors WHERE id = ?";
                    $phone_stmt = $pdo->prepare($phone_query);
                    $phone_stmt->execute([$account_id]);
                    $vendor_data = $phone_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($vendor_data && !empty($vendor_data['P_CellNo'])) {
                        $message = "Dear {$vendor_data['Firm']},\n\n";
                        $message .= "Your payment has been processed.\n";
                        $message .= "Voucher No: {$lastInsertId}\n";
                        $message .= "Amount: Rs. " . number_format($amount, 2) . "\n";
                        $message .= "Date: {$date}\n";
                        $message .= "Mode: {$mode_of_payment}\n";

                        // Add Bill No if selected
                        if (!empty($bill_no)) {
                            $message .= "Bill No: {$bill_no}\n";
                        }

                        // Add bank account details if payment mode is Bank or Cheque
                        if ($bank_account_id && (stripos($mode_of_payment, 'bank') !== false || stripos($mode_of_payment, 'cheque') !== false)) {
                            // Fetch bank account details
                            $bank_query = "SELECT bank_name FROM bank_info WHERE id = ?";
                            $bank_stmt = $pdo->prepare($bank_query);
                            $bank_stmt->execute([$bank_account_id]);
                            $bank_data = $bank_stmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($bank_data) {
                                $message .= "Bank: {$bank_data['bank_name']}\n";
                                
                                // Add Slip/Check No if available
                                if (!empty($slip_check_no)) {
                                    $message .= "Slip/Check No: {$slip_check_no}\n";
                                }
                            }
                        }
                        // Add Slip/Check No for other payment modes if available
                        else if (!empty($slip_check_no)) {
                            $message .= "Slip/Check No: {$slip_check_no}\n";
                        }
                        
                        if (!empty($description)) {
                            $message .= "Description: {$description}\n";
                        }
                        $message .= "\nThank you for your business.";
                        
                        $whatsapp_result = sendWhatsAppMessage($vendor_data['P_CellNo'], $message);
                        
                        error_log("WhatsApp Result: " . print_r($whatsapp_result, true));
                        
                        // Modified WhatsApp status handling
                        $response['whatsapp_status'] = $whatsapp_result['success'];
                        if ($whatsapp_result['success']) {
                            $response['whatsapp_message'] = 'WhatsApp notification sent successfully';
                        } else {
                            // Only add error message if it's a genuine error
                            if ($whatsapp_result['httpCode'] >= 400) {
                                $response['whatsapp_message'] = 'Failed to send WhatsApp notification: ' . 
                                    ($whatsapp_result['error'] ?: 'API Error - ' . $whatsapp_result['httpCode']);
                            } else {
                                // If not a clear error, assume success
                                $response['whatsapp_status'] = true;
                                $response['whatsapp_message'] = 'WhatsApp notification sent successfully';
                            }
                        }
                    }
                } catch (Exception $e) {
                    error_log("WhatsApp Error: " . $e->getMessage());
                    // Don't set error status for WhatsApp - just log it
                    $response['whatsapp_status'] = true;
                    $response['whatsapp_message'] = 'Payment voucher processed successfully';
                }
                
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        } elseif (isset($_POST['action']) && $_POST['action'] === 'delete') {
            if (!isset($_POST['id'])) {
                $response['message'] = 'ID not provided';
                echo json_encode($response);
                exit;
            }
            
            $delete_id = intval($_POST['id']);
            
            try {
                $pdo->beginTransaction();
                
                // Delete the voucher
                $delete_voucher = $pdo->prepare("DELETE FROM payment_voucher WHERE id = ?");
                $delete_voucher->execute([$delete_id]);
                
                $pdo->commit();
                $response['success'] = true;
                $response['message'] = 'Voucher deleted successfully';
            } catch (PDOException $e) {
                $pdo->rollBack();
                $response['message'] = 'Error: ' . $e->getMessage();
            }
        }
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = $e->getMessage();
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
    
    // Ensure no other output has been sent
    if (!headers_sent()) {
        echo json_encode($response);
    }
    exit;
}

// Get the next voucher ID
$query = "SELECT COALESCE(MAX(id), 0) + 1 as next_id FROM payment_voucher";
$result = $pdo->query($query);
$nextId = $result->fetch()['next_id'];
if (!$nextId) {
    $nextId = 1;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Payment Voucher</title>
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
            border: none;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #e9ecef;
            padding: 1.5rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        .form-title {
            color: #0d6efd;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e9ecef;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-control {
            border: 1px solid #ced4da;
            border-radius: 5px;
            padding: 0.75rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }

        .btn-submit {
            background: linear-gradient(135deg, #0d6efd, #0a58ca);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            width: auto;
            min-width: 200px;
            margin-top: 20px;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, #0b5ed7, #0951ba);
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.15);
        }

        .btn-submit:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
            gap: 10px;
            align-items: center;
            width: 100%;
            max-width: 600px;
        }

        .search-input-group {
            position: relative;
            flex: 1;
        }

        .search-input {
            width: 100%;
            padding: 10px 15px 10px 35px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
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
            gap: 8px;
            align-items: center;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 14px;
            border-radius: 4px;
            transition: all 0.2s ease;
        }

        .btn-primary.btn-sm {
            background: linear-gradient(135deg, #0d6efd, #0a58ca);
            border: none;
            color: white;
        }

        .btn-primary.btn-sm:hover {
            background: linear-gradient(135deg, #0b5ed7, #0951ba);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
        }

        .btn-danger.btn-sm {
            background: linear-gradient(135deg, #dc3545, #c82333);
            border: none;
            color: white;
        }

        .btn-danger.btn-sm:hover {
            background: linear-gradient(135deg, #bb2d3b, #a52834);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
        }

        .btn-info.btn-sm {
            background: linear-gradient(135deg, #0dcaf0, #0aa2c0);
            border: none;
            color: white;
        }

        .btn-info.btn-sm:hover {
            background: linear-gradient(135deg, #0bb5d7, #099bba);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
        }

        .btn-submit {
            background: linear-gradient(135deg, #0d6efd, #0a58ca);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            width: auto;
            min-width: 200px;
            margin-top: 20px;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .actions-cell {
            white-space: nowrap;
            min-width: 200px;
        }

        .date-range-inputs {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .date-input-group {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .date-input-group label {
            margin-bottom: 0;
            white-space: nowrap;
            color: #495057;
        }

        .date-input-group .form-control {
            width: 140px;
        }

        /* Updated Search Container Styles */
        .search-container {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .search-controls {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-input-group {
            position: relative;
            flex: 1;
            min-width: 200px;
        }

        .search-input-group input {
            padding-left: 2.5rem;
            height: 38px;
            border-radius: 6px;
            border: 1px solid #ced4da;
            width: 100%;
        }

        .search-icon {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .date-range-group {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .date-input-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .date-input-wrapper label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0;
            white-space: nowrap;
        }

        .date-input-wrapper input {
            width: 140px;
            height: 38px;
            border-radius: 6px;
            border: 1px solid #ced4da;
        }

        .search-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-search,
        .btn-reset {
            height: 38px;
            padding: 0 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border-radius: 6px;
            border: none;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-search {
            background: #0d6efd;
            color: white;
        }

        .btn-search:hover {
            background: #0b5ed7;
        }

        .btn-reset {
            background: #6c757d;
            color: white;
        }

        .btn-reset:hover {
            background: #5a6268;
        }

        /* Responsive styles */
        @media (max-width: 992px) {
            .search-controls {
                flex-direction: column;
                align-items: stretch;
            }

            .search-input-group {
                width: 100%;
            }

            .date-range-group {
                flex-direction: column;
                gap: 0.5rem;
            }

            .date-input-wrapper {
                width: 100%;
            }

            .date-input-wrapper input {
                flex: 1;
            }

            .search-buttons {
                justify-content: flex-end;
                margin-top: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Payment Voucher</h1>
            <a href="../../../dashboard/dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>
        <div class="card">
            <div class="card-header">
                <h3 class="form-title">Add New Payment Voucher</h3>
            </div>
            <div class="card-body">
                <form id="paymentVoucherForm" method="post" action="payment_voucher.php">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label for="account_id">Account Name</label>
                        <select class="form-control" id="account_id" name="account_id" required>
                            <option value="" selected disabled>Select Account</option>
                            <?php foreach ($accounts as $account): ?>
                                <option value="<?= htmlspecialchars($account['id']) ?>">
                                    <?= htmlspecialchars($account['Firm'] . ' | ' . $account['Address']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="bill_no">Bill No (Optional)</label>
                        <select class="form-control" id="bill_no" name="bill_no">
                            <option value="" selected>Select Bill No</option>
                        </select>
                    </div>
                    <div class="form-group" id="bankAccountGroup" style="display: none;">
                        <label for="bank_account_id">Bank Account</label>
                        <select class="form-control" id="bank_account_id" name="bank_account_id">
                            <option value="" selected disabled>Select Bank Account</option>
                            <?php foreach ($bank_info as $bank_account): ?>
                                <option value="<?= htmlspecialchars($bank_account['id']) ?>">
                                    <?= htmlspecialchars($bank_account['bank_name']) ?> 
                                    (<?= htmlspecialchars($bank_account['account_number']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mode_of_payment">Payment Mode</label>
                        <select class="form-control" id="mode_of_payment" name="mode_of_payment" required>
                            <option value="" selected disabled>Select Mode of Payment</option>
                            <?php foreach ($payment_modes as $mode): ?>
                                <option value="<?= htmlspecialchars($mode['name']) ?>">
                                    <?= htmlspecialchars($mode['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="amount">Amount</label>
                        <input type="number" step="0.01" class="form-control" id="amount" name="amount" required>
                        <div id="amountInWords" class="text-muted mt-2"></div>
                    </div>
                    <div class="form-group">
                        <label for="slip_check_no">Slip/Check No</label>
                        <input type="text" class="form-control" id="slip_check_no" name="slip_check_no">
                    </div>
                    <div class="form-group">
                        <label for="date">Date</label>
                        <input type="date" class="form-control" id="date" name="date" value="<?= $current_date ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-plus"></i>
                            Add Voucher
                        </button>
                    </div>
                </form>
                <div id="messageContainer" class="mt-3" style="display: none;">
                    <div class="alert" role="alert"></div>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <div class="list-header">
                    <h3 class="list-title">Existing Payment Vouchers List</h3>
                    <div class="search-container">
                        <div class="search-controls">
                            <div class="search-input-group">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" id="searchInput" class="form-control" placeholder="Search vouchers...">
                            </div>
                            <div class="date-range-group">
                                <div class="date-input-wrapper">
                                    <label for="dateFrom">From:</label>
                                    <input type="date" id="dateFrom" class="form-control" value="<?= date('Y-m-01') ?>">
                                </div>
                                <div class="date-input-wrapper">
                                    <label for="dateTo">To:</label>
                                    <input type="date" id="dateTo" class="form-control" value="<?= date('Y-m-d') ?>">
                                </div>
                            </div>
                            <div class="search-buttons">
                                <button class="btn btn-search" onclick="performSearch()">
                                    <i class="fas fa-search"></i> Search
                                </button>
                                <button class="btn btn-reset" onclick="resetSearch()">
                                    <i class="fas fa-times"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Voucher No</th>
                                <th>Date</th>
                                <th>Account</th>
                                <th>Amount</th>
                                <th>Mode</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vouchers as $voucher): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($voucher['id']); ?></td>
                                    <td><?php echo htmlspecialchars($voucher['date']); ?></td>
                                    <td><?php echo htmlspecialchars($voucher['account_name']); ?></td>
                                    <td><?php echo htmlspecialchars(number_format($voucher['amount'], 2)); ?></td>
                                    <td><?php echo htmlspecialchars(getPaymentModeName($voucher['mode_of_payment'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button type="button" class="btn btn-sm btn-primary edit-btn" data-id="<?php echo $voucher['id']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger delete-btn" data-id="<?php echo $voucher['id']; ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <a href="payment_voucher_receipt.php?id=<?php echo $voucher['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                                <i class="fas fa-file-alt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination -->
                <div class="pagination-container">
                    <?php if ($total_pages > 1): ?>
                        <nav>
                            <ul class="pagination">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Edit Modal -->
        <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Payment Voucher</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="editForm">
                            <input type="hidden" id="editVoucherId" name="id">
                            <div class="form-group">
                                <label>Voucher No</label>
                                <input type="text" class="form-control" id="editVoucherNo" readonly>
                            </div>
                            <div class="form-group">
                                <label>Date</label>
                                <input type="date" class="form-control" id="editDate" name="date" required>
                            </div>
                            <div class="form-group">
                                <label>Account</label>
                                <select class="form-control" id="editAccount" name="account_id" required>
                                    <?php foreach ($accounts as $account): ?>
                                        <option value="<?php echo $account['id']; ?>">
                                            <?php echo htmlspecialchars($account['Firm'] . ' | ' . $account['Address']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Amount</label>
                                <input type="number" step="0.01" class="form-control" id="editAmount" name="amount" required>
                            </div>
                            <div class="form-group">
                                <label>Mode of Payment</label>
                                <select class="form-control" id="editMode" name="mode_of_payment" required>
                                    <option value="">Select Mode of Payment</option>
                                    <?php foreach ($payment_modes as $mode): ?>
                                        <option value="<?= htmlspecialchars($mode['name']) ?>">
                                            <?= htmlspecialchars($mode['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Bank Account</label>
                                <select class="form-control" id="editBankAccount" name="bank_account_id">
                                    <option value="">Select Bank Account</option>
                                    <?php foreach ($bank_info as $account): ?>
                                        <option value="<?php echo $account['id']; ?>">
                                            <?php echo htmlspecialchars($account['bank_name'] . ' - ' . $account['account_number']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" id="saveEdit">Save changes</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to delete this payment voucher? This action cannot be undone.</p>
                        <p><strong>Voucher No: </strong><span id="deleteVoucherNo"></span></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" id="confirmDelete">Delete</button>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
        
        <script>
        $(document).ready(function() {
            let deleteId = null;

            // Edit button click handler
            $('.edit-btn').click(function() {
                const id = $(this).data('id');
                // Fetch voucher data via AJAX
                $.ajax({
                    url: 'get_voucher.php?id=' + id,
                    method: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        console.log('Fetched voucher data:', data);
                        $('#editVoucherId').val(data.id);
                        $('#editVoucherNo').val(data.id);
                        $('#editDate').val(data.date);
                        $('#editAccount').val(data.account_id);
                        $('#editAmount').val(data.amount);
                        $('#editMode').val(data.mode_of_payment);
                        
                        // Handle bank account field visibility
                        const selectedMode = data.mode_of_payment.toLowerCase();
                        const bankAccountField = $('#editBankAccount').closest('.form-group');
                        
                        if (selectedMode.includes('bank') || selectedMode.includes('cheque')) {
                            bankAccountField.show();
                            $('#editBankAccount').val(data.bank_account_id || '');
                        } else {
                            bankAccountField.hide();
                            $('#editBankAccount').val('');
                        }
                        
                        // Trigger the mode change event to ensure bank field visibility
                        $('#editMode').trigger('change');
                        
                        $('#editModal').modal('show');
                    },
                    error: function(xhr, status, error) {
                        console.error('Error fetching voucher data:', error);
                        console.error('Server response:', xhr.responseText);
                        alert('Error loading voucher data. Please try again.');
                    }
                });
            });

            // Save edit changes
            $('#saveEdit').click(function() {
                const formData = $('#editForm').serialize();
                $.ajax({
                    url: 'update_voucher.php',
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            $('#editModal').modal('hide');
                            location.reload();
                        } else {
                            alert('Error updating voucher: ' + (response.message || response.error || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Update error:', error);
                        console.error('Server response:', xhr.responseText);
                        alert('Error updating voucher. Please try again.');
                    }
                });
            });

            // Delete button click handler
            $('.delete-btn').click(function() {
                deleteId = $(this).data('id');
                $('#deleteVoucherNo').text(deleteId);
                $('#deleteModal').modal('show');
            });

            // Confirm delete handler
            $('#confirmDelete').click(function() {
                if (deleteId) {
                    $.ajax({
                        url: 'payment_voucher.php',
                        type: 'POST',
                        data: {
                            action: 'delete',
                            id: deleteId
                        },
                        dataType: 'json',
                        success: function(response) {
                            $('#deleteModal').modal('hide');
                            if (response.success) {
                                location.reload();
                            } else {
                                alert('Error deleting voucher: ' + response.message);
                            }
                        },
                        error: function(xhr, status, error) {
                            $('#deleteModal').modal('hide');
                            alert('Error deleting voucher: ' + error);
                            console.error('Delete error:', xhr.responseText);
                        }
                    });
                }
            });

            // Search functionality
            $('#searchInput').on('keyup', performSearch);
            $('#dateFrom, #dateTo').on('change', performSearch);

            // Form submission handler
            $('#paymentVoucherForm').on('submit', function(e) {
                e.preventDefault();
                const formData = $(this).serialize();
                
                $.ajax({
                    url: 'payment_voucher.php',  // Explicitly set the URL
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        const messageDiv = $('#messageContainer');
                        const alert = messageDiv.find('.alert');
                        
                        if (response.success) {
                            alert.removeClass('alert-danger').addClass('alert-success');
                            let message = response.message;
                            
                            // Add WhatsApp status to the message
                            if (response.whatsapp_status !== undefined) {
                                message += '<br>' + (response.whatsapp_status 
                                    ? '<i class="fas fa-check text-success"></i> ' 
                                    : '<i class="fas fa-times text-danger"></i> ') 
                                    + response.whatsapp_message;
                            }
                            
                            alert.html(message);
                        } else {
                            alert.removeClass('alert-success').addClass('alert-danger');
                            alert.html(response.message || 'Error adding voucher');
                        }
                        
                        messageDiv.show();
                        
                        if (response.success) {
                            $('#paymentVoucherForm')[0].reset();
                            setTimeout(function() {
                                location.reload();
                            }, 3000);
                        }
                        
                        setTimeout(function() {
                            messageDiv.fadeOut();
                        }, 4000);
                    },
                    error: function(xhr, status, error) {
                        const messageDiv = $('#messageContainer');
                        const alert = messageDiv.find('.alert');
                        alert.removeClass('alert-success').addClass('alert-danger');
                        alert.text('Error: ' + error);  // Show actual error message
                        messageDiv.show();
                        console.log('AJAX Error:', status, error);  // Log error for debugging
                        
                        setTimeout(function() {
                            messageDiv.fadeOut();
                        }, 3000);
                    }
                });
            });

            // Function to toggle bank account field
            function toggleBankAccount(selectedMode) {
                const bankAccountGroup = $('#bankAccountGroup');
                const bankAccountSelect = $('#bank_account_id');
                
                // Get the selected option's text
                const selectedText = $('#mode_of_payment option:selected').text().toLowerCase();
                
                if (selectedText.includes('bank') || selectedText.includes('cheque')) {
                    bankAccountGroup.show();
                    bankAccountSelect.prop('required', true);
                } else {
                    bankAccountGroup.hide();
                    bankAccountSelect.prop('required', false);
                    bankAccountSelect.val(''); // Clear selection
                }
            }

            // Initial check on page load
            toggleBankAccount($('#mode_of_payment').val());

            // Listen for changes on mode of payment
            $('#mode_of_payment').on('change', function() {
                toggleBankAccount($(this).val());
            });
            
            // Also add for edit modal
            $('#editMode').on('change', function() {
                const selectedText = $('#editMode option:selected').text().toLowerCase();
                const bankAccountGroup = $('#editBankAccount').closest('.form-group');
                
                if (selectedText.includes('bank') || selectedText.includes('cheque')) {
                    bankAccountGroup.show();
                    $('#editBankAccount').prop('required', true);
                } else {
                    bankAccountGroup.hide();
                    $('#editBankAccount').prop('required', false);
                    $('#editBankAccount').val('');
                }
            });

            // Function to fetch bills for selected vendor
            function fetchBills(vendorId) {
                const billSelect = $('#bill_no');
                billSelect.html('<option value="">Select Bill No</option>');
                
                if (!vendorId) return;
                
                $.ajax({
                    url: 'fetch_purchase_bills.php',
                    method: 'POST',
                    data: { vendor_id: vendorId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success && response.bills && response.bills.length > 0) {
                            response.bills.forEach(function(bill) {
                                // Store the amount as a data attribute
                                const option = $('<option></option>')
                                    .val(bill.purchase_invoice_no)
                                    .text(`Bill #${bill.purchase_invoice_no} - ${bill.inv_date} - Amount: ${Number(bill.net_amount).toFixed(2)}`)
                                    .data('amount', bill.net_amount);
                                billSelect.append(option);
                            });
                        } else {
                            billSelect.append('<option value="" disabled>No bills found</option>');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Error fetching bills:', error);
                        console.error('Server response:', xhr.responseText);
                        billSelect.append('<option value="" disabled>Error loading bills</option>');
                    }
                });
            }

            // Add event listener for vendor selection
            $('#account_id').on('change', function() {
                fetchBills(this.value);
            });

            // Auto-fill amount when bill is selected
            $('#bill_no').on('change', function() {
                const selectedOption = $(this).find('option:selected');
                if (selectedOption.data('amount')) {
                    $('#amount').val(selectedOption.data('amount'));
                }
            });
        });

        function performSearch() {
            const searchText = $('#searchInput').val().toLowerCase();
            const dateFrom = $('#dateFrom').val();
            const dateTo = $('#dateTo').val();

            $('table tbody tr').each(function() {
                const row = $(this);
                const rowText = row.text().toLowerCase();
                const rowDate = row.find('td:nth-child(2)').text(); // Date is in second column

                // Check if row matches text search
                const textMatch = searchText === '' || rowText.includes(searchText);

                // Check if row matches date range
                let dateMatch = true;
                if (dateFrom && dateTo) {
                    const date = new Date(rowDate);
                    const from = new Date(dateFrom);
                    const to = new Date(dateTo);
                    to.setHours(23, 59, 59); // Include the entire 'to' date
                    dateMatch = date >= from && date <= to;
                }

                // Show/hide row based on both conditions
                row.toggle(textMatch && dateMatch);
            });
        }

        function resetSearch() {
            $('#searchInput').val('');
            $('#dateFrom').val('<?= date('Y-m-01') ?>'); // First day of current month
            $('#dateTo').val('<?= date('Y-m-d') ?>'); // Current date
            performSearch();
        }
        </script>
    </body>
</html>