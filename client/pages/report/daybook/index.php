<?php
require_once('../../../../server/config/config.php');

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$today = date('Y-m-d');
$from_date = $today;
$to_date = $today;

$is_filtered = isset($_GET['from_date']) && isset($_GET['to_date']);
$section = $_GET['section'] ?? 'sale-item';

$sale_sql = "SELECT date, bill_no, business_name, net_amount 
             FROM sale_invoice 
             WHERE date = :date_param";

$sale_item_sql = "SELECT si.date, si.bill_no, si.business_name, cd.whole_sale,
                         ii.product_name, 
                         (ii.ctn * ii.packing) + (ii.doz * 12) + ii.pcs as pieces,
                         ii.tp,
                         ii.whole_sale_price,
                         ii.net_value as total_amount
                  FROM sale_invoice si
                  JOIN invoice_items ii ON si.id = ii.invoice_id
                  JOIN customers_details cd ON si.business_name = cd.business_name
                  WHERE si.date = :date_param";

// Prepare 
$sale_return_item_sql = "SELECT sri.date, sri.bill_no, sri.business_name,
                               srii.product_name,
                               (srii.ctn * srii.packing) + (srii.doz * 12) + srii.pcs as pieces,
                               srii.tp as rate,
                               srii.net_value as total_amount
                        FROM salereturn_invoice sri
                        JOIN salereturn_invoice_items srii ON sri.id = srii.invoice_id
                        WHERE sri.date = :date_param";

//  purchase transactions
$purchase_sql = "SELECT date, bill_no, vendor_name, net_amount 
                 FROM purchase_invoice 
                 WHERE date = :date_param";

// purchase item wise
$purchase_item_sql = "SELECT pi.date, pi.bill_no, pi.vendor_name,
                            pii.product_name,
                            (pii.ctn * pii.packing) + (pii.doz * 12) + pii.pcs as pieces,
                            pii.pprice,
                            pii.net_value as total_amount
                     FROM purchase_invoice pi
                     JOIN purchase_item_invoice pii ON pi.id = pii.invoice_id
                     WHERE pi.date = :date_param";

// purchase return item wise
$purchase_return_item_sql = "SELECT pi.date, pi.bill_no, pi.vendor_name,
                                   prii.product_name,
                                   (prii.ctn * prii.packing) + (prii.doz * 12) + prii.pcs as pieces,
                                   prii.pprice as rate,
                                   prii.net_value as total_amount
                            FROM purchase_invoice pi
                            JOIN purchase_invoice_return_items prii ON pi.id = prii.invoice_id
                            WHERE pi.date = :date_param";

if ($is_filtered) {
    $from_date = $_GET['from_date'];
    $to_date = $_GET['to_date'];
    
    $sale_sql = "SELECT date, bill_no, business_name, net_amount 
                 FROM sale_invoice 
                 WHERE date BETWEEN :from_date AND :to_date";
    
    $sale_item_sql = "SELECT si.date, si.bill_no, si.business_name, cd.whole_sale,
                             ii.product_name, 
                             (ii.ctn * ii.packing) + (ii.doz * 12) + ii.pcs as pieces,
                             ii.tp,
                             ii.whole_sale_price,
                             ii.net_value as total_amount
                      FROM sale_invoice si
                      JOIN invoice_items ii ON si.id = ii.invoice_id
                      JOIN customers_details cd ON si.business_name = cd.business_name
                      WHERE si.date BETWEEN :from_date AND :to_date";
    
    $sale_return_item_sql = "SELECT sri.date, sri.bill_no, sri.business_name,
                                   srii.product_name,
                                   (srii.ctn * srii.packing) + (srii.doz * 12) + srii.pcs as pieces,
                                   srii.tp as rate,
                                   srii.net_value as total_amount
                            FROM salereturn_invoice sri
                            JOIN salereturn_invoice_items srii ON sri.id = srii.invoice_id
                            WHERE sri.date BETWEEN :from_date AND :to_date";
    
    $purchase_sql = "SELECT date, bill_no, vendor_name, net_amount 
                     FROM purchase_invoice 
                     WHERE date BETWEEN :from_date AND :to_date";
    
    $purchase_item_sql = "SELECT pi.date, pi.bill_no, pi.vendor_name,
                               pii.product_name,
                               (pii.ctn * pii.packing) + (pii.doz * 12) + pii.pcs as pieces,
                               pii.pprice,
                               pii.net_value as total_amount
                        FROM purchase_invoice pi
                        JOIN purchase_item_invoice pii ON pi.id = pii.invoice_id
                        WHERE pi.date BETWEEN :from_date AND :to_date";
    
    $purchase_return_item_sql = "SELECT pi.date, pi.bill_no, pi.vendor_name,
                                       prii.product_name,
                                       (prii.ctn * prii.packing) + (prii.doz * 12) + prii.pcs as pieces,
                                       prii.pprice as rate,
                                       prii.net_value as total_amount
                                FROM purchase_invoice pi
                                JOIN purchase_invoice_return_items prii ON pi.id = prii.invoice_id
                                WHERE pi.date BETWEEN :from_date AND :to_date";
}


//  received payments
$received_payment_sql = "SELECT rv.date, rv.id as voucher_no, rv.bill_no, 
                               cd.business_name as customer_name, 
                               rv.mode_of_payment, 
                               COALESCE(bi.bank_name, 'N/A') as bank_name,
                               rv.slip_check_no,
                               rv.debit_amount as amount,
                               CONCAT(e.first_name, ' ', e.last_name) as sales_man_name,
                               e.id as sales_man_id
                        FROM receive_voucher rv
                        LEFT JOIN customers_details cd ON rv.customer_id = cd.customer_id
                        LEFT JOIN employees e ON rv.sales_man_id = e.id
                        LEFT JOIN bank_info bi ON rv.bank_account_id = bi.id
                        WHERE rv.date = :date_param";

if ($is_filtered) {
    $received_payment_sql = "SELECT rv.date, rv.id as voucher_no, rv.bill_no, 
                                   cd.business_name as customer_name, 
                                   rv.mode_of_payment, 
                                   COALESCE(bi.bank_name, 'N/A') as bank_name,
                                   rv.slip_check_no,
                                   rv.debit_amount as amount,
                                   CONCAT(e.first_name, ' ', e.last_name) as sales_man_name,
                                   e.id as sales_man_id
                            FROM receive_voucher rv
                            LEFT JOIN customers_details cd ON rv.customer_id = cd.customer_id
                            LEFT JOIN employees e ON rv.sales_man_id = e.id
                            LEFT JOIN bank_info bi ON rv.bank_account_id = bi.id
                            WHERE rv.date BETWEEN :from_date AND :to_date";
}


//  payment vouchers
$payment_sql = "SELECT pv.date, pv.id as voucher_no, pv.bill_no, 
                       pv.mode_of_payment, 
                       COALESCE(bi.bank_name, 'N/A') as bank_name,
                       pv.slip_check_no,
                       pv.amount
                FROM payment_voucher pv
                LEFT JOIN bank_info bi ON pv.bank_account_id = bi.id
                WHERE pv.date = :date_param";

if ($is_filtered) {
    $payment_sql = "SELECT pv.date, pv.id as voucher_no, pv.bill_no, 
                           pv.mode_of_payment, 
                           COALESCE(bi.bank_name, 'N/A') as bank_name,
                           pv.slip_check_no,
                           pv.amount
                    FROM payment_voucher pv
                    LEFT JOIN bank_info bi ON pv.bank_account_id = bi.id
                    WHERE pv.date BETWEEN :from_date AND :to_date";
}



//  expenses
$expense_sql = "SELECT ev.date, ev.voucher_no, 
                       ev.mode_of_payment, 
                       COALESCE(bi.account_number, 'N/A') as account_number,
                       COALESCE(bi.bank_name, 'N/A') as bank_name,
                       COALESCE(ev.slip_check_no, 'N/A') as slip_check_no,
                       COALESCE(ev.slip_check_no, 'N/A') as slip_no, 
                       ev.amount
                FROM expense_vouchers ev
                LEFT JOIN bank_info bi ON ev.bank_account_id = bi.id
                WHERE ev.date = :date_param";

if ($is_filtered) {
    $expense_sql = "SELECT ev.date, ev.voucher_no, 
                           ev.mode_of_payment, 
                           COALESCE(bi.account_number, 'N/A') as account_number,
                           COALESCE(bi.bank_name, 'N/A') as bank_name,
                           COALESCE(ev.slip_check_no, 'N/A') as slip_check_no,
                           COALESCE(ev.slip_check_no, 'N/A') as slip_no,
                           ev.amount
                    FROM expense_vouchers ev
                    LEFT JOIN bank_info bi ON ev.bank_account_id = bi.id
                    WHERE ev.date BETWEEN :from_date AND :to_date";
}


//  discounts
$discount_sql = "SELECT date, bill_no, business_name, discount_percentage, discount_amount 
                 FROM sale_invoice 
                 WHERE date = :date_param";

if ($is_filtered) {
    $discount_sql = "SELECT date, bill_no, business_name, discount_percentage, discount_amount 
                     FROM sale_invoice 
                     WHERE date BETWEEN :from_date AND :to_date";
}

try {
    $discount_stmt = $pdo->prepare($discount_sql);
    if ($is_filtered) {
        $discount_stmt->bindParam(':from_date', $from_date);
        $discount_stmt->bindParam(':to_date', $to_date);
    } else {
        $discount_stmt->bindParam(':date_param', $today);
    }
    $discount_stmt->execute();
    $discount_results = $discount_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Discount query failed: " . $e->getMessage());
}


try {
    $expense_stmt = $pdo->prepare($expense_sql);
    if ($is_filtered) {
        $expense_stmt->bindParam(':from_date', $from_date);
        $expense_stmt->bindParam(':to_date', $to_date);
    } else {
        $expense_stmt->bindParam(':date_param', $today);
    }
    $expense_stmt->execute();
    $expense_results = $expense_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Expenses query failed: " . $e->getMessage());
}


try {
    $payment_stmt = $pdo->prepare($payment_sql);
    if ($is_filtered) {
        $payment_stmt->bindParam(':from_date', $from_date);
        $payment_stmt->bindParam(':to_date', $to_date);
    } else {
        $payment_stmt->bindParam(':date_param', $today);
    }
    $payment_stmt->execute();
    $payment_results = $payment_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Payment query failed: " . $e->getMessage());
}

try {
    $salesman_stmt = $pdo->prepare("SELECT id, CONCAT(first_name, ' ', last_name) as sales_man_name 
                                    FROM employees 
                                    WHERE id IN (SELECT DISTINCT sales_man_id FROM receive_voucher) 
                                    ORDER BY sales_man_name");
    $salesman_stmt->execute();
    $salesman_list = $salesman_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Salesman query failed: " . $e->getMessage());
}

$selected_salesman = $_GET['salesman'] ?? 'all'; 
if ($selected_salesman !== 'all') {
    if ($is_filtered) {
        $received_payment_sql .= " AND rv.sales_man_id = :sales_man_id";
    } else {
        $received_payment_sql .= " AND rv.sales_man_id = :sales_man_id";
    }
}

try {
    $received_payment_stmt = $pdo->prepare($received_payment_sql);
    if ($is_filtered) {
        $received_payment_stmt->bindParam(':from_date', $from_date);
        $received_payment_stmt->bindParam(':to_date', $to_date);
        if ($selected_salesman !== 'all') {
            $received_payment_stmt->bindParam(':sales_man_id', $selected_salesman);
        }
    } else {
        $received_payment_stmt->bindParam(':date_param', $today);
        if ($selected_salesman !== 'all') {
            $received_payment_stmt->bindParam(':sales_man_id', $selected_salesman);
        }
    }
    $received_payment_stmt->execute();
    $received_payment_results = $received_payment_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $grouped_payments = [];
    if ($selected_salesman === 'all') {
        foreach ($received_payment_results as $payment) {
            $salesman = $payment['sales_man_name'] ?? 'Unknown';
            if (!isset($grouped_payments[$salesman])) {
                $grouped_payments[$salesman] = [
                    'payments' => []
                ];
            }
            $grouped_payments[$salesman]['payments'][] = $payment;
        }
    } else {
        if (!empty($received_payment_results)) {
            $salesman = $received_payment_results[0]['sales_man_name'] ?? 'Unknown';
            $grouped_payments[$salesman] = [
                'payments' => $received_payment_results
            ];
        }
    }
} catch (PDOException $e) {
    die("Received payment query failed: " . $e->getMessage());
}

try {
    $sale_stmt = $pdo->prepare($sale_sql);
    if ($is_filtered) {
        $sale_stmt->bindParam(':from_date', $from_date);
        $sale_stmt->bindParam(':to_date', $to_date);
    } else {
        $sale_stmt->bindParam(':date_param', $today);
    }
    $sale_stmt->execute();
    $sale_results = $sale_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Sale transactions query failed: " . $e->getMessage());
}

try {
    $sale_item_stmt = $pdo->prepare($sale_item_sql);
    if ($is_filtered) {
        $sale_item_stmt->bindParam(':from_date', $from_date);
        $sale_item_stmt->bindParam(':to_date', $to_date);
    } else {
        $sale_item_stmt->bindParam(':date_param', $today);
    }
    $sale_item_stmt->execute();
    $sale_item_results = $sale_item_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Sale item wise query failed: " . $e->getMessage());
}

try {
    $sale_return_item_stmt = $pdo->prepare($sale_return_item_sql);
    if ($is_filtered) {
        $sale_return_item_stmt->bindParam(':from_date', $from_date);
        $sale_return_item_stmt->bindParam(':to_date', $to_date);
    } else {
        $sale_return_item_stmt->bindParam(':date_param', $today);
    }
    $sale_return_item_stmt->execute();
    $sale_return_item_results = $sale_return_item_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Sale return item wise query failed: " . $e->getMessage());
}

try {
    $purchase_stmt = $pdo->prepare($purchase_sql);
    if ($is_filtered) {
        $purchase_stmt->bindParam(':from_date', $from_date);
        $purchase_stmt->bindParam(':to_date', $to_date);
    } else {
        $purchase_stmt->bindParam(':date_param', $today);
    }
    $purchase_stmt->execute();
    $purchase_results = $purchase_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Purchase transactions query failed: " . $e->getMessage());
}

try {
    $purchase_item_stmt = $pdo->prepare($purchase_item_sql);
    if ($is_filtered) {
        $purchase_item_stmt->bindParam(':from_date', $from_date);
        $purchase_item_stmt->bindParam(':to_date', $to_date);
    } else {
        $purchase_item_stmt->bindParam(':date_param', $today);
    }
    $purchase_item_stmt->execute();
    $purchase_item_results = $purchase_item_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Purchase item wise query failed: " . $e->getMessage());
}

try {
    $purchase_return_item_stmt = $pdo->prepare($purchase_return_item_sql);
    if ($is_filtered) {
        $purchase_return_item_stmt->bindParam(':from_date', $from_date);
        $purchase_return_item_stmt->bindParam(':to_date', $to_date);
    } else {
        $purchase_return_item_stmt->bindParam(':date_param', $today);
    }
    $purchase_return_item_stmt->execute();
    $purchase_return_item_results = $purchase_return_item_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Purchase return item wise query failed: " . $e->getMessage());
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Day Book</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: rgb(100, 140, 170);  
            --accent: #e74c3c;
            --bg: rgb(217, 237, 250); 
            /* --bg: #f8f9fa; */
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: var(--bg);
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            display: grid;
            grid-template-columns: 250px 1fr;
        }

        .sidebar {
            background: var(--primary);
            padding: 2rem;
        }

        .nav-item {
            color: white;
            padding: 1rem;
            margin: 0.5rem 0;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 1rem;
            text-decoration: none;
        }

        .wholesale-price {
            color: #27ae60;
            font-weight: bold;
        }

        .retail-price {
            color: #2980b9;
            font-weight: bold;
        }

        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }

        .nav-item.active {
            background: var(--secondary);
        }

        .form-section {
            padding: 2rem;
            display: none;
            opacity: 0;
            transform: translateY(20px);
            transition: var(--transition);
        }

        .form-section.active {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }

        .form-header {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--secondary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .input-group {
            position: relative;
            margin-bottom: 0;
        }

        .input-group input {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 0.3rem;
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .input-group label {
            position: absolute;
            left: 0.6rem;
            top: 50%;
            transform: translateY(-50%);
            background: white;
            padding: 0 0.3rem;
            color: #666;
            pointer-events: none;
            transition: var(--transition);
            font-size: 0.8rem;
        }

        .input-group input:focus,
        .input-group input:valid {
            border-color: var(--secondary);
            outline: none;
        }

        .input-group input:focus ~ label,
        .input-group input:valid ~ label {
            top: 0;
            font-size: 0.7rem;
            color: var(--secondary);
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.3rem;
            background: var(--secondary);
            color: white;
            cursor: pointer;
            transition: var(--transition);
            font-weight: bold;
            font-size: 0.9rem;
        }

        .btn:hover {
            background: var(--primary);
            transform: translateY(-1px);
        }

        .remove-btn {
            background: var(--accent);
        }

        .remove-btn:hover {
            background: #c0392b;
        }

        .table-container {
            margin-top: 2rem;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 0.5rem;
            overflow: hidden;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 0.9rem;
        }

        th {
            background: var(--primary);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
        }

        td {
            color: #333;
        }

        tr:hover {
            background: #f5f5f5;
        }

        .filter-form {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-form .input-group {
            flex: 0 0 150px;
        }

        .filter-form .btn {
            flex: 0 0 auto;
        }

        button {
            background-color: #4CAF50;
            color: #fff;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.3rem;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #3e8e41;
        }

        .heading {
            position: relative;
            color: #2c3e50;
            font-size: clamp(2rem, 8vw, 4rem);
            text-align: center;
            padding: 20px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .heading::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60%;
            height: 3px;
            background: var(--secondary);
            transition: all 0.3s ease;
        }

        .heading:hover::after {
            width: 80%;
            background: var(--accent);
        }

        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
            }

            .sidebar {
                padding: 1rem;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 0.5rem;
            }

            .nav-item {
                margin: 0;
                justify-content: center;
            }

            .form-section {
                padding: 1.5rem;
            }

            .heading {
                font-size: clamp(1.5rem, 6vw, 2.5rem);
                padding: 15px;
            }

            .filter-form .input-group {
                flex: 0 0 100%;
                margin-bottom: 0.5rem;
            }

            .filter-form .btn {
                margin-bottom: 0.5rem;
            }
        }
        .input-group select {
    width: 100%;
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 0.3rem;
    font-size: 0.9rem;
    transition: var(--transition);
}
.input-group select:focus {
    border-color: var(--secondary);
    outline: none;
}
    </style>
</head>
<body>
    <button onclick="window.location.href='report.php'">Back To Report</button>
    <h1 class="heading">DAY BOOK</h1>
    <br>
    <div class="container">  
        <nav class="sidebar">
            <a href="#sale" class="nav-item">Sale</a>
            <a href="#sale-item" class="nav-item">Sale Item Wise</a>
            <a href="#sale-return-item" class="nav-item">Sale Return Item Wise</a>
            <a href="#purchase" class="nav-item">Purchase</a>
            <a href="#purchase-item" class="nav-item">Purchase Item Wise</a>
            <a href="#purchase-return" class="nav-item">Purchase Return Item Wise</a>
            <a href="#received-payment" class="nav-item">Received Payment</a>
            <a href="#payment" class="nav-item">Payment</a>
            <a href="#expenses" class="nav-item">Expenses</a>
            <a href="#discount" class="nav-item">Discount</a>

        </nav>

        <section id="sale" class="form-section">
            <div class="form-header">
                <h2>New Sale Transaction</h2>
                <form class="filter-form" method="GET">
                    <input type="hidden" name="section" value="sale">
                    <div class="input-group">
                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                        <label>From Date</label>
                    </div>
                    <div class="input-group">
                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                        <label>To Date</label>
                    </div>
                    <button type="submit" class="btn">Filter</button>
                    <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#sale'">Remove</button>
                </form>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Bill No</th>
                            <th>Customer Name</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sale_results as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['date']); ?></td>
                                <td><?php echo htmlspecialchars($row['bill_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['business_name']); ?></td>
                                <td><?php echo number_format($row['net_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($sale_results)): ?>
                            <tr>
                                <td colspan="4">No records found for the selected date range.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="sale-item" class="form-section">
            <div class="form-header">
                <h2>Sale Item Wise</h2>
                <form class="filter-form" method="GET">
                    <input type="hidden" name="section" value="sale-item">
                    <div class="input-group">
                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                        <label>From Date</label>
                    </div>
                    <div class="input-group">
                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                        <label>To Date</label>
                    </div>
                    <button type="submit" class="btn">Filter</button>
                    <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#sale-item'">Remove</button>
                </form>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Bill No</th>
                            <th>Customer Name</th>
                            <th>Item Name</th>
                            <th>Pieces</th>
                            <th>TP</th>
                            <th>Whole Sale Price</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sale_item_results as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['date']); ?></td>
                                <td><?php echo htmlspecialchars($row['bill_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['business_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                <td><?php echo number_format($row['pieces'], 0); ?></td>
                                <td class="<?php echo $row['whole_sale'] == 'no' ? 'retail-price' : ''; ?>">
                                    <?php echo $row['whole_sale'] == 'no' ? number_format($row['tp'], 2) : ''; ?>
                                </td>
                                <td class="<?php echo $row['whole_sale'] == 'yes' ? 'wholesale-price' : ''; ?>">
                                    <?php echo $row['whole_sale'] == 'yes' ? number_format($row['whole_sale_price'], 2) : ''; ?>
                                </td>
                                <td><?php echo number_format($row['total_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($sale_item_results)): ?>
                            <tr>
                                <td colspan="8">No records found for the selected date range.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="sale-return-item" class="form-section">
            <div class="form-header">
                <h2>Sale Return Item Wise</h2>
                <form class="filter-form" method="GET">
                    <input type="hidden" name="section" value="sale-return-item">
                    <div class="input-group">
                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                        <label>From Date</label>
                    </div>
                    <div class="input-group">
                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                        <label>To Date</label>
                    </div>
                    <button type="submit" class="btn">Filter</button>
                    <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#sale-return-item'">Remove</button>
                </form>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Bill No</th>
                            <th>Customer Name</th>
                            <th>Item Name</th>
                            <th>Pieces</th>
                            <th>Rate</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sale_return_item_results as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['date']); ?></td>
                                <td><?php echo htmlspecialchars($row['bill_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['business_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                <td><?php echo number_format($row['pieces'], 0); ?></td>
                                <td><?php echo number_format($row['rate'], 2); ?></td>
                                <td><?php echo number_format($row['total_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($sale_return_item_results)): ?>
                            <tr>
                                <td colspan="7">No records found for the selected date range.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="purchase" class="form-section">
            <div class="form-header">
                <h2>Purchase </h2>
                <form class="filter-form" method="GET">
                    <input type="hidden" name="section" value="purchase">
                    <div class="input-group">
                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                        <label>From Date</label>
                    </div>
                    <div class="input-group">
                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                        <label>To Date</label>
                    </div>
                    <button type="submit" class="btn">Filter</button>
                    <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#purchase'">Remove</button>
                </form>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Bill No</th>
                            <th>Vendor Name</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchase_results as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['date']); ?></td>
                                <td><?php echo htmlspecialchars($row['bill_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['vendor_name']); ?></td>
                                <td><?php echo number_format($row['net_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($purchase_results)): ?>
                            <tr>
                                <td colspan="4">No records found for the selected date range.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="purchase-item" class="form-section">
            <div class="form-header">
                <h2>Purchase Item Wise</h2>
                <form class="filter-form" method="GET">
                    <input type="hidden" name="section" value="purchase-item">
                    <div class="input-group">
                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                        <label>From Date</label>
                    </div>
                    <div class="input-group">
                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                        <label>To Date</label>
                    </div>
                    <button type="submit" class="btn">Filter</button>
                    <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#purchase-item'">Remove</button>
                </form>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Bill No</th>
                            <th>Vendor Name</th>
                            <th>Item Name</th>
                            <th>Pieces</th>
                            <th>Purchase Price</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchase_item_results as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['date']); ?></td>
                                <td><?php echo htmlspecialchars($row['bill_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['vendor_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                <td><?php echo number_format($row['pieces'], 0); ?></td>
                                <td><?php echo number_format($row['pprice'], 2); ?></td>
                                <td><?php echo number_format($row['total_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($purchase_item_results)): ?>
                            <tr>
                                <td colspan="7">No records found for the selected date range.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="purchase-return" class="form-section">
            <div class="form-header">
                <h2>Purchase Return Item Wise</h2>
                <form class="filter-form" method="GET">
                    <input type="hidden" name="section" value="purchase-return">
                    <div class="input-group">
                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                        <label>From Date</label>
                    </div>
                    <div class="input-group">
                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                        <label>To Date</label>
                    </div>
                    <button type="submit" class="btn">Filter</button>
                    <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#purchase-return'">Remove</button>
                </form>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Bill No</th>
                            <th>Vendor Name</th>
                            <th>Item Name</th>
                            <th>Pieces</th>
                            <th>Rate</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchase_return_item_results as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['date']); ?></td>
                                <td><?php echo htmlspecialchars($row['bill_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['vendor_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                <td><?php echo number_format($row['pieces'], 0); ?></td>
                                <td><?php echo number_format($row['rate'], 2); ?></td>
                                <td><?php echo number_format($row['total_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($purchase_return_item_results)): ?>
                            <tr>
                                <td colspan="7">No records found for the selected date range.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="received-payment" class="form-section">
    <div class="form-header">
        <h2>Received Payment</h2>
        <form class="filter-form" method="GET">
            <input type="hidden" name="section" value="received-payment">
            <div class="input-group">
                <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                <label>From Date</label>
            </div>
            <div class="input-group">
                <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                <label>To Date</label>
            </div>
            <div class="input-group">
                <select name="salesman" onchange="this.form.submit()">
                    <option value="all" <?php echo $selected_salesman === 'all' ? 'selected' : ''; ?>>All Salesmen</option>
                    <?php foreach ($salesman_list as $salesman): ?>
                        <option value="<?php echo htmlspecialchars($salesman['id']); ?>" 
                                <?php echo $selected_salesman === $salesman['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($salesman['sales_man_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label>Salesman</label>
            </div>
            <button type="submit" class="btn">Filter</button>
            <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#received-payment'">Remove</button>
        </form>
    </div>
    <div class="table-container">
        <?php if (!empty($grouped_payments)): ?>
            <?php foreach ($grouped_payments as $salesman => $data): ?>
                <h3 style="background-color: #f0f0f0; padding: 10px; border-radius: 5px; margin-top: 20px;">
                    Salesman: <?php echo htmlspecialchars($salesman); ?>
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Voucher No</th>
                            <th>Bill No</th>
                            <th>Customer Name</th>
                            <th>Mode of Payment</th>
                            <th>Bank Name</th>
                            <th>Slip/Check No</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['payments'] as $payment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payment['date'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($payment['voucher_no'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($payment['bill_no'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($payment['customer_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($payment['mode_of_payment'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($payment['bank_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($payment['slip_check_no'] ?? 'N/A'); ?></td>
                                <td><?php echo number_format($payment['amount'] ?? 0, 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Voucher No</th>
                        <th>Bill No</th>
                        <th>Customer Name</th>
                        <th>Mode of Payment</th>
                        <th>Bank Name</th>
                        <th>Slip/Check No</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="8">No payment records found for the selected date range or salesman.</td>
                    </tr>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<section id="payment" class="form-section">
    <div class="form-header">
        <h2>Payment</h2>
        <form class="filter-form" method="GET">
            <input type="hidden" name="section" value="payment">
            <div class="input-group">
                <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                <label>From Date</label>
            </div>
            <div class="input-group">
                <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                <label>To Date</label>
            </div>
            <button type="submit" class="btn">Filter</button>
            <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#payment'">Remove</button>
        </form>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Voucher No</th>
                    <th>Bill No</th>
                    <th>Mode of Payment</th>
                    <th>Bank Name</th>
                    <th>Slip/Check No</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($payment_results)): ?>
                    <?php foreach ($payment_results as $payment): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($payment['date'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($payment['voucher_no'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($payment['bill_no'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($payment['mode_of_payment'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($payment['bank_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($payment['slip_check_no'] ?? 'N/A'); ?></td>
                            <td><?php echo number_format($payment['amount'] ?? 0, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">No payment records found for the selected date range.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="expenses" class="form-section">
    <div class="form-header">
        <h2>Expenses</h2>
        <form class="filter-form" method="GET">
            <input type="hidden" name="section" value="expenses">
            <div class="input-group">
                <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                <label>From Date</label>
            </div>
            <div class="input-group">
                <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                <label>To Date</label>
            </div>
            <button type="submit" class="btn">Filter</button>
            <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#expenses'">Remove</button>
        </form>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Voucher No</th>
                    <th>Mode of Payment</th>
                    <th>Account No</th>
                    <th>Bank Name</th>
                    <th>Slip/Check No</th>
                    <th>Slip No</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($expense_results)): ?>
                    <?php foreach ($expense_results as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['date'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['voucher_no'] ?? 'N/A'); ?></td>
                            <td>
                                <?php
                                $mode = $row['mode_of_payment'] ?? 0;
                                echo htmlspecialchars(
                                    $mode == 1 ? 'Cash' :
                                    ($mode == 2 ? 'Cheque' :
                                    ($mode == 3 ? 'Online Transfer' : 'Unknown'))
                                );
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['account_number'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['bank_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['slip_check_no'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['slip_no'] ?? 'N/A'); ?></td>
                            <td><?php echo number_format($row['amount'] ?? 0, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9">No expense records found for the selected date range.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<section id="discount" class="form-section">
    <div class="form-header">
        <h2>Discounts</h2>
        <form class="filter-form" method="GET">
            <input type="hidden" name="section" value="discount">
            <div class="input-group">
                <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" required>
                <label>From Date</label>
            </div>
            <div class="input-group">
                <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" required>
                <label>To Date</label>
            </div>
            <button type="submit" class="btn">Filter</button>
            <button type="button" class="btn remove-btn" onclick="window.location.href='book.php#discount'">Remove</button>
        </form>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Bill No</th>
                    <th>Customer Name</th>
                    <th>Discount %</th>
                    <th>Discount Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($discount_results)): ?>
                    <?php foreach ($discount_results as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['date'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['bill_no'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['business_name'] ?? 'N/A'); ?></td>
                            <td><?php echo number_format($row['discount_percentage'] ?? 0, 2); ?>%</td>
                            <td><?php echo number_format($row['discount_amount'] ?? 0, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5">No discount records found for the selected date range.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sections = document.querySelectorAll('.form-section');
            const navItems = document.querySelectorAll('.nav-item');

            function showSection(sectionId) {
                sections.forEach(section => {
                    section.classList.remove('active');
                });
                navItems.forEach(item => {
                    item.classList.remove('active');
                });

                const targetSection = document.getElementById(sectionId);
                const targetNavItem = document.querySelector(`.nav-item[href="#${sectionId}"]`);
                if (targetSection && targetNavItem) {
                    targetSection.classList.add('active');
                    targetNavItem.classList.add('active');
                }
            }

            const currentHash = window.location.hash.slice(1) || 'sale-item';
            showSection(currentHash);

            navItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const sectionId = this.getAttribute('href').slice(1);
                    showSection(sectionId);
                    window.history.replaceState(null, null, `#${sectionId}`);
                });
            });

            document.querySelectorAll('.filter-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    const section = this.querySelector('input[name="section"]').value;
                    showSection(section);
                });
            });

            window.addEventListener('hashchange', function() {
                const sectionId = window.location.hash.slice(1) || 'sale-item';
                showSection(sectionId);
            });
        });
    </script>
</body>
</html>