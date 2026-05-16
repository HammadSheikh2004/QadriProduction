<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Get parameters with proper sanitization
$customer_id = isset($_GET['customer_id']) ? filter_var($_GET['customer_id'], FILTER_SANITIZE_SPECIAL_CHARS) : '';
$from_date = isset($_GET['from-date']) && !empty($_GET['from-date']) ? date('Y-m-d', strtotime($_GET['from-date'])) : null;
$to_date = isset($_GET['to-date']) && !empty($_GET['to-date']) ? date('Y-m-d', strtotime($_GET['to-date'])) : null;
$view_type = isset($_GET['view_type']) ? filter_var($_GET['view_type'], FILTER_SANITIZE_SPECIAL_CHARS) : 'detailed';
$soft_opening = 0;
$customer_name = '';
$result = null;

try {
    require_once('../../../../server/config/config.php');
    
    // Get customer details if customer_id is provided
    if ($customer_id) {
        $customer_query = "SELECT CONCAT(business_name, ' | ', Address) as customer_name 
                          FROM customers_details 
                          WHERE customer_id = ?";
        $stmt = $pdo->prepare($customer_query);
        $stmt->execute([$customer_id]);
        $customer_row = $stmt->fetch(PDO::FETCH_ASSOC);
        $customer_name = $customer_row ? $customer_row['customer_name'] : '';

        // Calculate soft opening balance
        if ($from_date) {
            $previous_date = date('Y-m-d', strtotime($from_date . ' -1 day'));
            
            $soft_opening_sql = "
                SELECT 
                    COALESCE(cd.opening, 0) 
                    + COALESCE((SELECT SUM(si.net_amount) FROM sale_invoice si WHERE si.customer_id = ? AND DATE(si.date) <= ?), 0)
                    - COALESCE((SELECT SUM(rv.debit_amount) FROM receive_voucher rv WHERE rv.customer_id = ? AND DATE(rv.date) <= ?), 0)
                    - COALESCE((SELECT SUM(sri.net_amount) FROM salereturn_invoice sri WHERE sri.customer_id = ? AND DATE(sri.date) <= ?), 0)
                    + COALESCE((SELECT SUM(bie.opening) FROM balance_invoice_entries bie WHERE bie.customer_id = ? AND DATE(bie.invoice_date) <= ?), 0)
                FROM customers_details cd
                WHERE cd.customer_id = ?";
            
            $stmt = $pdo->prepare($soft_opening_sql);
            $stmt->execute([
                $customer_id, $previous_date,
                $customer_id, $previous_date,
                $customer_id, $previous_date,
                $customer_id, $previous_date,
                $customer_id
            ]);
            $soft_opening = $stmt->fetch(PDO::FETCH_COLUMN) ?: 0;
        }

        // Main transaction query with prepared statements
        $sql = "
            SELECT 
                t.*,
                GROUP_CONCAT(
                    DISTINCT CONCAT(
                        ii.product_name, 
                        CASE 
                            WHEN ii.ctn > 0 OR ii.doz > 0 OR ii.pcs > 0 
                            THEN CONCAT(' (', 
                                NULLIF(CONCAT(NULLIF(CONCAT(ii.ctn, ' CTN'), '0 CTN'), ', '), ''), 
                                NULLIF(CONCAT(NULLIF(CONCAT(ii.doz, ' DOZ'), '0 DOZ'), ', '), ''),
                                NULLIF(CONCAT(ii.pcs, ' PCS'), '0 PCS'),
                            ')')
                            ELSE ''
                        END
                    ) SEPARATOR ', '
                ) as item_details
            FROM (
                SELECT 
                    si.customer_id, 
                    si.date as transaction_date, 
                    'sale' as transaction_type, 
                    si.bill_no,
                    si.id as source_id,
                    si.net_amount as amount,
                    NULL as payment_mode_name
                FROM sale_invoice si 
                WHERE si.customer_id = :customer_id
                " . ($from_date ? "AND DATE(si.date) >= :from_date" : "") . "
                " . ($to_date ? "AND DATE(si.date) <= :to_date" : "") . "
                
                UNION ALL
                
                SELECT 
                    rv.customer_id, 
                    rv.date as transaction_date,
                    'payment' as transaction_type, 
                    rv.bill_no,
                    rv.id as source_id,
                    rv.debit_amount as amount,
                    a.name as payment_mode_name
                FROM receive_voucher rv
                LEFT JOIN accounts a ON rv.mode_of_payment = a.id
                WHERE rv.customer_id = :customer_id
                " . ($from_date ? "AND DATE(rv.date) >= :from_date" : "") . "
                " . ($to_date ? "AND DATE(rv.date) <= :to_date" : "") . "
                
                UNION ALL
                
                SELECT 
                    sri.customer_id, 
                    sri.date as transaction_date,
                    'return' as transaction_type, 
                    sri.bill_no,
                    sri.id as source_id,
                    sri.net_amount as amount,
                    NULL as payment_mode_name
                FROM salereturn_invoice sri 
                WHERE sri.customer_id = :customer_id
                " . ($from_date ? "AND DATE(sri.date) >= :from_date" : "") . "
                " . ($to_date ? "AND DATE(sri.date) <= :to_date" : "") . "
            ) t
            LEFT JOIN invoice_items ii ON t.transaction_type = 'sale' AND t.source_id = ii.invoice_id
            GROUP BY t.source_id, t.transaction_date, t.transaction_type, t.bill_no, t.amount, t.payment_mode_name
            ORDER BY t.transaction_date ASC, t.transaction_type DESC";

        $params = [':customer_id' => $customer_id];
        if ($from_date) $params[':from_date'] = $from_date;
        if ($to_date) $params[':to_date'] = $to_date;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt;
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    die("An error occurred while processing your request. Please try again later.");
}

// Get customer_id from URL parameter
$customer_id = isset($_GET['customer_id']) ? $_GET['customer_id'] : '';

// Get customer details
$customer_query = "SELECT CONCAT(business_name, ' | ', Address) as customer_name 
                  FROM customers_details 
                  WHERE customer_id = '$customer_id'";
$customer_result = $pdo->query($customer_query);
$customer_name = '';

if ($customer_result) {
    $customer_row = $customer_result->fetch(PDO::FETCH_ASSOC);
    $customer_name = $customer_row ? $customer_row['customer_name'] : '';
}

// Get date range and format them properly
$from_date = isset($_GET['from-date']) && !empty($_GET['from-date']) ? date('Y-m-d', strtotime($_GET['from-date'])) : null;
$to_date = isset($_GET['to-date']) && !empty($_GET['to-date']) ? date('Y-m-d', strtotime($_GET['to-date'])) : null;

// Add debug mode
$debug = true;

// Calculate soft opening balance (previous date balance)
$soft_opening = 0;
if ($customer_id) {
    $previous_date = $from_date ? date('Y-m-d', strtotime($from_date . ' -1 day')) : date('Y-m-d');

    // Debug display for previous date
    if ($debug) {
        echo "<!-- Previous Date for Soft Opening: $previous_date -->";
    }

    // Prepare parameters for soft opening query
    $params = [':customer_id' => $customer_id];
    if ($from_date) {
        $params[':previous_date'] = $previous_date;
    }
    if ($to_date) {
        $params[':to_date'] = $to_date;
    }

    // Modify soft opening SQL to only use parameters that are set
    $soft_opening_sql = "
        SELECT 
            IFNULL(cd.opening, 0) 
            + COALESCE((
                SELECT SUM(si.net_amount)
                FROM sale_invoice si 
                WHERE si.customer_id = :customer_id 
                " . ($from_date ? "AND DATE(si.date) <= :previous_date" : "") . "
            ), 0)
            - COALESCE((
                SELECT SUM(rv.debit_amount)
                FROM receive_voucher rv 
                WHERE rv.customer_id = :customer_id 
                " . ($from_date ? "AND DATE(rv.date) <= :previous_date" : "") . "
            ), 0)
            - COALESCE((
                SELECT SUM(sri.net_amount)
                FROM salereturn_invoice sri 
                WHERE sri.customer_id = :customer_id 
                " . ($from_date ? "AND DATE(sri.date) <= :previous_date" : "") . "
            ), 0)
            + COALESCE((
                SELECT SUM(bie.opening)
                FROM balance_invoice_entries bie
                WHERE bie.customer_id = :customer_id
                " . ($to_date ? "AND DATE(bie.invoice_date) <= :to_date" : "") . "
            ), 0) as opening_balance
        FROM customers_details cd
        WHERE cd.customer_id = :customer_id";

    // Add debug output for the soft opening query
    if ($debug) {
        echo "<!-- Soft Opening Query:\n" . str_replace(
            ':customer_id',
            "'$customer_id'",
            str_replace(
                ':previous_date',
                "'$previous_date'",
                str_replace(':to_date', $to_date ? "'$to_date'" : "NULL", $soft_opening_sql)
            )
        ) . "\n-->";

        // Add debug for balance_invoice_entries
        $debug_bie_query = "SELECT id, customer_id, inv_no, opening, invoice_date 
                           FROM balance_invoice_entries 
                           WHERE customer_id = '$customer_id' 
                           ORDER BY invoice_date";
        $debug_bie_result = $pdo->query($debug_bie_query);

        echo "<!-- Balance Invoice Entries for this customer:\n";
        while ($row = $debug_bie_result->fetch(PDO::FETCH_ASSOC)) {
            echo print_r($row, true) . "\n";
        }
        echo "-->";
    }

    $stmt = $pdo->prepare($soft_opening_sql);
    $stmt->execute($params);
    $soft_opening = $stmt->fetch(PDO::FETCH_COLUMN) ?: 0;

    // Add debug output for the soft opening value
    if ($debug) {
        echo "<!-- Soft Opening Value: $soft_opening -->";
    }
}

// Execute the main transaction query
$view_type = isset($_GET['view_type']) ? $_GET['view_type'] : 'detailed';

// Modify the main transaction query to include items
$sql = "
    SELECT 
        t.*,
        GROUP_CONCAT(DISTINCT CONCAT(ii.product_name, ' (', COALESCE(ii.ctn, 0), ' CTN, ', COALESCE(ii.doz, 0), ' DOZ, ', COALESCE(ii.pcs, 0), ' PCS)') SEPARATOR ', ') as item_details
    FROM (
        SELECT 
            si.customer_id, 
            si.date as transaction_date, 
            'sale' as transaction_type, 
            si.bill_no,
            si.id as source_id,
            si.net_amount as amount,
            NULL as payment_mode_name
        FROM sale_invoice si 
        WHERE si.customer_id = :customer_id
        " . ($from_date ? "AND DATE(si.date) >= :from_date" : "") . "
        " . ($to_date ? "AND DATE(si.date) <= :to_date" : "") . "
        
        UNION ALL
        
        SELECT 
            rv.customer_id, 
            rv.date as transaction_date,
            'payment' as transaction_type, 
            rv.bill_no,
            rv.id as source_id,
            rv.debit_amount as amount,
            a.name as payment_mode_name
        FROM receive_voucher rv
        LEFT JOIN accounts a ON rv.mode_of_payment = a.id
        WHERE rv.customer_id = :customer_id
        " . ($from_date ? "AND DATE(rv.date) >= :from_date" : "") . "
        " . ($to_date ? "AND DATE(rv.date) <= :to_date" : "") . "
        
        UNION ALL
        
        SELECT 
            sri.customer_id, 
            sri.date as transaction_date,
            'return' as transaction_type, 
            sri.bill_no,
            sri.id as source_id,
            sri.net_amount as amount,
            NULL as payment_mode_name
        FROM salereturn_invoice sri 
        WHERE sri.customer_id = :customer_id
        " . ($from_date ? "AND DATE(sri.date) >= :from_date" : "") . "
        " . ($to_date ? "AND DATE(sri.date) <= :to_date" : "") . "
    ) t
    LEFT JOIN invoice_items ii ON t.transaction_type = 'sale' AND t.source_id = ii.invoice_id
    GROUP BY t.source_id, t.transaction_date, t.transaction_type, t.bill_no, t.amount, t.payment_mode_name
    ORDER BY t.transaction_date ASC, t.transaction_type DESC";

// Add debug output before executing query
if ($debug) {
    echo "<!-- Query:\n" . str_replace(
        ':customer_id',
        "'$customer_id'",
        str_replace(
            ':from_date',
            $from_date ? "'$from_date'" : 'NULL',
            str_replace(':to_date', $to_date ? "'$to_date'" : 'NULL', $sql)
        )
    ) . "\n-->";
}

$stmt = $pdo->prepare($sql);
$params = [':customer_id' => $customer_id];
if ($from_date) {
    $params[':from_date'] = $from_date;
}
if ($to_date) {
    $params[':to_date'] = $to_date;
}
$stmt->execute($params);

// Debug output
if ($debug) {
    echo "<!-- Debug Info:\n";
    echo "Customer ID: " . $customer_id . "\n";
    echo "From Date: " . ($from_date ?? 'null') . "\n";
    echo "To Date: " . ($to_date ?? 'null') . "\n";
    echo "Params: " . print_r($params, true) . "\n";
    if ($stmt->rowCount() === 0) {
        echo "No records found\n";
        // Check if customer exists
        $check = $pdo->query("SELECT COUNT(*) FROM customers_details WHERE customer_id = '$customer_id'")->fetchColumn();
        echo "Customer exists: " . ($check > 0 ? 'Yes' : 'No') . "\n";
        // Check if transactions exist
        $check = $pdo->query("SELECT COUNT(*) FROM sale_invoice WHERE customer_id = '$customer_id'")->fetchColumn();
        echo "Sales exist: " . ($check > 0 ? 'Yes' : 'No') . "\n";
    }
    echo "-->";
}

$result = $stmt;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Qadri Embroidery Material - General Ledger</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 50px;
            background-color: #f4f4f4;
        }

        .btn-container {
            display: flex;
            flex-direction: row;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 20px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            border-radius: 30px;
            /* Rounded shape */
            transition: 0.3s;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            /* Soft shadow */
        }

        .btn i {
            font-size: 18px;
        }

        .back {
            background: #3498DB;
            color: white;
        }

        .whatsapp {
            background: #25D366;
            color: white;
        }

        .sms {
            background: #FF9800;
            color: white;
        }

        .print {
            background: #4CAF50;
            color: white;
        }

        .download {
            background: #DC3545;
            color: white;
        }

        .btn:hover {
            transform: translateY(-3px);
            /* Lift on hover */
            opacity: 0.9;
        }

        /* General Ledger Style */
        body {
            font-family: 'Poppins', sans-serif;
            margin: 20px;
            background: #f3f4f6;
            color: #2c3e50;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
            border-radius: 16px;
            overflow: hidden;
            background: #ffffff;
            padding: 30px;

        }

        h1 {
            font-size: 40px;
            color: #1B4F72;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 3px;
            background: linear-gradient(to right, #1B4F72, #2980B9);
            -webkit-background-clip: text;
            color: transparent;
            margin-bottom: 40px;
        }

        h2 {
            font-size: 28px;
            margin-left: 20px;
            color: #5D6D7E;
            text-transform: uppercase;
            letter-spacing: 2px;
            border-left: 6px solid #2980B9;
            padding-left: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            margin-bottom: 80px;
        }

        th,
        td {
            border: 3px solid #5D6D7E;
            padding: 14px 12px;
            text-align: center;
        }

        th {
            background: linear-gradient(to right, #34495E, #5D6D7E);
            color: white;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .section-title {
            font-weight: bold;
            margin-top: 20px;
            text-align: left;
            color: #1A5276;
            background: #D6EAF8;
            padding: 5px 10px;
            border-radius: 8px;
        }

        .account-number {
            font-weight: bold;
            color: #229954;
        }

        .total {
            font-weight: bold;
        }

        .right-align {
            text-align: right;
        }

        .left-align {
            text-align: left;
        }

        .center-align {
            text-align: center;
        }

        .asif-total {
            color: #1E8449;
        }

        .accounts-receivable-total {
            color: #1B2631;
        }

        .select2-container .select2-selection--single {
            height: 38px;
            border: 2px solid #5D6D7E;
            border-radius: 8px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 34px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        /* Search Form Styles */
        .date-filter {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: center;
            justify-content: center;
        }

        .date-filter label {
            font-weight: 600;
            color: #34495E;
            margin-right: 8px;
            white-space: nowrap;
        }

        .date-filter select,
        .date-filter input[type="date"] {
            padding: 10px 15px;
            border: 1px solid #ced4da;
            border-radius: 8px;
            font-size: 14px;
            color: #495057;
            background-color: #fff;
            transition: all 0.3s ease;
            min-width: 200px;
        }

        .date-filter select {
            min-width: 300px;
        }

        .date-filter input[type="date"] {
            min-width: 150px;
        }

        .date-filter select:focus,
        .date-filter input[type="date"]:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
            outline: none;
        }

        .date-filter button.btn.filter {
            background: linear-gradient(135deg, #0d6efd, #0099ff);
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .date-filter button.btn.filter:hover {
            background: linear-gradient(135deg, #0099ff, #0d6efd);
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .date-filter {
                flex-direction: column;
                align-items: stretch;
                padding: 15px;
            }

            .date-filter select,
            .date-filter input[type="date"] {
                width: 100%;
                min-width: unset;
            }

            .date-filter button.btn.filter {
                width: 100%;
            }
        }

        /* Print Styles */
        @media print {
            body {
                margin: 0;
                padding: 15px;
                background: white;
            }

            .container {
                box-shadow: none;
                padding: 0;
                margin: 0;
            }

            .btn-container,
            .date-filter button,
            .date-filter select,
            .select2-container {
                display: none !important;
            }

            table {
                page-break-inside: avoid;
                box-shadow: none;
                margin-bottom: 20px;
            }

            th {
                background: white !important;
                color: black !important;
                border: 2px solid #000;
            }

            td {
                border: 1px solid #000;
            }

            h1 {
                font-size: 24px;
                margin-bottom: 20px;
                color: black !important;
                background: none;
                -webkit-background-clip: unset;
            }

            h2 {
                font-size: 20px;
                color: black;
                margin-bottom: 15px;
            }

            .section-title {
                background: none;
                color: black;
                padding: 5px 0;
            }

            .date-filter {
                box-shadow: none;
                padding: 0;
                margin-bottom: 15px;
            }

            /* Hide filter inputs but keep date display */
            .date-filter .filter-group {
                display: none !important;
            }

            /* Show the date range display */
            p.right-align {
                display: block !important;
                margin: 20px 0;
                font-size: 14px;
            }

            /* Adjust spacing after date display */
            table {
                margin-top: 10px;
            }

            /* Add page header */
            @page {
                margin: 0.5cm;
            }

            /* Remove URL and date from the footer */
            @page {
                margin-bottom: 2cm;

                @bottom-center {
                    content: "";
                }
            }

            /* Ensure the table fits on the page */
            table {
                font-size: 11px;
                width: 98%;
                margin: 10px auto;
            }

            /* Adjust column widths for better print layout */
            th,
            td {
                padding: 4px;
                line-height: 1.2;
            }

            td:nth-child(1) {
                width: 4%;
            }

            /* S# */
            td:nth-child(2) {
                width: 10%;
            }

            /* Date */
            td:nth-child(3) {
                width: 13%;
            }

            /* Reference */
            td:nth-child(4) {
                width: 25%;
            }

            /* Description */
            td:nth-child(5) {
                width: 12%;
            }

            /* Debit */
            td:nth-child(6) {
                width: 12%;
            }

            /* Credit */
            td:nth-child(7) {
                width: 12%;
            }

            /* Balance */

            /* Reduce spacing between rows */
            tbody tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>
            <?php 
            if (!empty($customer_name)) {
                echo htmlspecialchars($customer_name);
            } else {
                echo "Select a Customer";
            }
            ?>
        </h1>
        <h2 style="text-align: left;">General Ledger</h2>

        <!-- Add Date Filter Form -->
        <form method="GET" action="">
            <div class="date-filter">
                <div class="filter-group">
                    <label for="customer_id">Customer: </label>
                    <select id="customer_id" name="customer_id">
                        <option value="">Select Customer</option>
                        <?php
                        $customer_query = "SELECT customer_id, business_name, address FROM customers_details ORDER BY business_name";
                        $customer_stmt = $pdo->query($customer_query);
                        while ($customer = $customer_stmt->fetch(PDO::FETCH_ASSOC)) {
                            $selected = ($customer['customer_id'] == $customer_id) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($customer['customer_id']) . "' $selected>" . 
                                 htmlspecialchars($customer['business_name'] . ' | ' . $customer['address']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="from-date">From: </label>
                    <input type="date" id="from-date" name="from-date" value="<?php echo htmlspecialchars($from_date); ?>">
                </div>
                <div class="filter-group">
                    <label for="to-date">To: </label>
                    <input type="date" id="to-date" name="to-date" value="<?php echo htmlspecialchars($to_date); ?>">
                </div>
                <div class="filter-group">
                    <label for="view_type">View Type: </label>
                    <select name="view_type" id="view_type">
                        <option value="detailed" <?php echo $view_type == 'detailed' ? 'selected' : ''; ?>>Detailed</option>
                        <option value="summary" <?php echo $view_type == 'summary' ? 'selected' : ''; ?>>Summary</option>
                    </select>
                </div>
                <button type="submit" class="btn filter">
                    <i class="fas fa-filter"></i>
                    Filter
                </button>
            </div>
        </form>

        <?php if ($customer_id): ?>
            <div class="results-container">
                <p class="right-align">
                    <strong>FROM</strong> &nbsp;&nbsp;
                    <?php echo $from_date ? htmlspecialchars(date('d-m-Y', strtotime($from_date))) : ''; ?>
                    &nbsp;&nbsp;&nbsp; - &nbsp;&nbsp;&nbsp;
                    <?php echo $to_date ? htmlspecialchars(date('d-m-Y', strtotime($to_date))) : ''; ?>
                </p>

                <table>
                    <thead>
                        <tr>
                            <th>S#</th>
                            <th>Date</th>
                            <th>Reference</th>
                            <?php if ($view_type == 'detailed'): ?>
                            <th>Items</th>
                            <?php endif; ?>
                            <th>Description</th>
                            <th>Debit</th>
                            <th>Credit</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->rowCount() > 0): ?>
                            <?php
                            $sno = 1;
                            $total_debit = 0;
                            $total_credit = 0;
                            $balance = $soft_opening;

                            // Opening Balance Row
                            if ($soft_opening != 0): ?>
                                <tr>
                                    <td><?php echo $sno++; ?></td>
                                    <td colspan="<?php echo $view_type == 'detailed' ? '3' : '2'; ?>">Opening Balance</td>
                                    <td>Opening Balance</td>
                                    <td><?php echo $soft_opening > 0 ? number_format($soft_opening, 0) : '0'; ?></td>
                                    <td><?php echo $soft_opening < 0 ? number_format(abs($soft_opening), 0) : '0'; ?></td>
                                    <td><?php echo 'DR ' . number_format(abs($soft_opening), 0); ?></td>
                                </tr>
                            <?php endif;

                            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                                $debit = 0;
                                $credit = 0;
                                
                                if ($row['transaction_type'] == 'sale') {
                                    $credit = $row['amount'];
                                } elseif ($row['transaction_type'] == 'payment') {
                                    $debit = $row['amount'];
                                } elseif ($row['transaction_type'] == 'return') {
                                    $debit = $row['amount'];
                                }
                                
                                $balance = $balance + $debit - $credit;
                                $total_debit += $debit;
                                $total_credit += $credit;
                                ?>
                                <tr>
                                    <td><?php echo $sno++; ?></td>
                                    <td><?php echo date('d-m-y', strtotime($row['transaction_date'])); ?></td>
                                    <td><?php 
                                        $prefix = '';
                                        switch($row['transaction_type']) {
                                            case 'sale': $prefix = 'SL-'; break;
                                            case 'return': $prefix = 'SR-'; break;
                                            case 'payment': $prefix = 'RV-'; break;
                                        }
                                        echo $prefix . htmlspecialchars($row['bill_no']); 
                                    ?></td>
                                    <?php if ($view_type == 'detailed'): ?>
                                    <td class="left-align"><?php echo htmlspecialchars($row['item_details'] ?? ''); ?></td>
                                    <?php endif; ?>
                                    <td class="left-align">
                                        <?php 
                                        if ($row['transaction_type'] == 'payment') {
                                            echo htmlspecialchars($row['payment_mode_name'] ?? '');
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo number_format($debit, 0); ?></td>
                                    <td><?php echo number_format($credit, 0); ?></td>
                                    <td>DR <?php echo number_format(abs($balance), 0); ?></td>
                                </tr>
                            <?php } ?>
                            <tr class="total">
                                <td colspan="<?php echo $view_type == 'detailed' ? '5' : '4'; ?>" class="right-align">Total:</td>
                                <td><?php echo number_format($total_debit, 0); ?></td>
                                <td><?php echo number_format($total_credit, 0); ?></td>
                                <td>DR <?php echo number_format(abs($balance), 0); ?></td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo $view_type == 'detailed' ? '8' : '7'; ?>" class="center-align">No records found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="btn-container">
            <button class="btn back" onclick="goBack()">
                <i class="fas fa-arrow-left"></i> Go Back
            </button>
            <button class="btn whatsapp" onclick="sendWhatsApp()">
                <i class="fab fa-whatsapp"></i> Send WhatsApp
            </button>
            <button class="btn sms" onclick="sendSMS()">
                <i class="fas fa-sms"></i> Send SMS
            </button>
            <button class="btn print" onclick="printPage()">
                <i class="fas fa-print"></i> Print Page
            </button>
            <button class="btn download" onclick="downloadPDF()">
                <i class="fas fa-file-pdf"></i> Download as PDF
            </button>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#customer_id').select2({
                placeholder: 'Select Customer',
                allowClear: true,
                width: 'resolve'
            });
        });

        function goBack() {
            location.href = '../../dashboard/dashboard.php';
        }

        function sendWhatsApp() {
            let phoneNumber = "+923001234567"; 
            let message = "Hello! How are you?";
            let url = `https://wa.me/${phoneNumber}?text=${encodeURIComponent(message)}`;
            window.open(url, "_blank");
        }

        function sendSMS() {
            let phoneNumber = "+923001234567"; 
            let message = "Hello, this is a test message!";
            window.location.href = `sms:${phoneNumber}?body=${encodeURIComponent(message)}`;
        }

        function printPage() {
            window.print();
        }

        function downloadPDF() {
            window.print();
        }
    </script>
</body>
</html>