<?php
require_once '../../../../server/config/config.php'; // Include your database connection file

// Check connection
try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Initialize totals
$totalReceivedCash = 0;
$totalReceivedBank = 0;
$totalPaymentCash = 0;
$totalPaymentBank = 0;

// Process date filters
$dateCondition = "";
if (isset($_GET['dateFrom']) && $_GET['dateFrom'] != '' && isset($_GET['dateTo']) && $_GET['dateTo'] != '') {
    $dateFrom = $_GET['dateFrom'];
    $dateTo = $_GET['dateTo'];
    $dateCondition = " WHERE date BETWEEN :dateFrom AND :dateTo";
}

// Get all transactions
$transactions = array();

// 1. Sale Invoice (cash received)
$sql = "SELECT id, date, bill_no, cash_paid as amount, business_name, 'sale_invoice' as source 
        FROM sale_invoice" . 
        ($dateCondition ? $dateCondition . " AND cash_paid > 0" : " WHERE cash_paid > 0");
$result = $pdo->query($sql);
if ($result) {
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $row['type'] = 'received';
        $row['mode_of_payment'] = 'cash'; // Sale invoices are always cash
        $row['description'] = "SI"; // Sale Invoice
        if (!empty($row['business_name'])) {
            $row['description'] .= " - " . $row['business_name'];
        }
        if (!empty($row['bill_no'])) {
            $row['description'] .= " #".$row['bill_no'];
        }
        $transactions[] = $row;
        $totalReceivedCash += $row['amount'];
    }
}

// 2. Receive Voucher (cash/bank received)
$sql = "SELECT rv.id, rv.date, rv.slip_check_no, rv.debit_amount as amount, 
               rv.mode_of_payment, c.business_name, rv.customer_id, 'receive_voucher' as source
        FROM receive_voucher rv
        LEFT JOIN customers_details c ON rv.customer_id = c.customer_id" . 
        $dateCondition;
$result = $pdo->query($sql);
if ($result) {
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $row['type'] = 'received';
        $row['description'] = "RV"; // Receive Voucher
        if (!empty($row['business_name'])) {
            $row['description'] .= " - " . $row['business_name'];
        }
        if (!empty($row['slip_check_no'])) {
            $row['description'] .= " #".$row['slip_check_no'];
        }
        $transactions[] = $row;
        if (strtolower($row['mode_of_payment']) == 'cash') {
            $totalReceivedCash += $row['amount'];
        } else {
            $totalReceivedBank += $row['amount'];
        }
    }
}

// 3. Purchase Invoice (cash payment)
$sql = "SELECT id, date, bill_no, cash_paid as amount, vendor_name, 'purchase_invoice' as source 
        FROM purchase_invoice" . 
        ($dateCondition ? $dateCondition . " AND cash_paid > 0" : " WHERE cash_paid > 0");
$result = $pdo->query($sql);
if ($result) {
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $row['type'] = 'payment';
        $row['mode_of_payment'] = 'cash'; // Purchase invoices are always cash
        $row['description'] = "PI"; // Purchase Invoice
        if (!empty($row['vendor_name'])) {
            $row['description'] .= " - " . $row['vendor_name'];
        }
        if (!empty($row['bill_no'])) {
            $row['description'] .= " #".$row['bill_no'];
        }
        $transactions[] = $row;
        $totalPaymentCash += $row['amount'];
    }
}

// 4. Payment Voucher (cash/bank payment)
$sql = "SELECT id, date, slip_check_no, amount, mode_of_payment, voucher_no, 'payment_voucher' as source 
        FROM payment_voucher" . $dateCondition;
$result = $pdo->query($sql);
if ($result) {
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $row['type'] = 'payment';
        $row['description'] = "PV"; // Payment Voucher
        if (!empty($row['voucher_no'])) {
            $row['description'] .= " - " . $row['voucher_no'];
        }
        if (!empty($row['slip_check_no'])) {
            $row['description'] .= " #".$row['slip_check_no'];
        }
        $transactions[] = $row;
        if (strtolower($row['mode_of_payment']) == 'cash') {
            $totalPaymentCash += $row['amount'];
        } else {
            $totalPaymentBank += $row['amount'];
        }
    }
}

// 5. Expense Voucher (cash/bank payment)
$sql = "SELECT id, date, amount, mode_of_payment, slip_check_no, voucher_no, 'expense_voucher' as source 
        FROM expense_vouchers" . $dateCondition;
$result = $pdo->query($sql);
if ($result) {
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $row['type'] = 'payment';
        $row['description'] = "EV"; // Expense Voucher
        if (!empty($row['voucher_no'])) {
            $row['description'] .= " - " . $row['voucher_no'];
        }
        if (!empty($row['slip_check_no'])) {
            $row['description'] .= " #".$row['slip_check_no'];
        }
        $transactions[] = $row;
        if (strtolower($row['mode_of_payment']) == 'cash') {
            $totalPaymentCash += $row['amount'];
        } else {
            $totalPaymentBank += $row['amount'];
        }
    }
}

// 6. Journal Voucher (credit - cash/bank payment)
$sql = "SELECT id, date, slip_check_no, credit_amount as amount, mode_of_payment, 'journal_voucher' as source
        FROM journal_voucher" . 
        ($dateCondition ? $dateCondition : " WHERE credit_amount > 0");
$result = $pdo->query($sql);
if ($result) {
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        if ($row['amount'] > 0) {
            $row['type'] = 'payment';
            $row['description'] = "JV-C"; // Journal Voucher Credit
            if (!empty($row['slip_check_no'])) {
                $row['description'] .= " #" . $row['slip_check_no'];
            }
            $transactions[] = $row;
            if (strtolower($row['mode_of_payment']) == 'cash') {
                $totalPaymentCash += $row['amount'];
            } else {
                $totalPaymentBank += $row['amount'];
            }
        }
    }
}


// 3. Fetch debit amounts from journal_voucher (cash/bank received)
$sql = "SELECT id, date, slip_check_no, debit_amount as amount, mode_of_payment , 'journal_voucher' as source
        FROM journal_voucher" . 
        ($dateCondition ? $dateCondition : " WHERE debit_amount > 0");
$result = $pdo->query($sql);
if ($result) {
    while($row = $result->fetch(PDO::FETCH_ASSOC)) {
        if ($row['amount'] > 0) {
            $row['type'] = 'received';
            $row['description'] = "JV-D"; // Journal Voucher Debit
            if (!empty($row['slip_check_no'])) {
                $row['description'] .= " #" . $row['slip_check_no'];
            }
            $transactions[] = $row;
            if (strtolower($row['mode_of_payment']) == 'cash') {
                $totalReceivedCash += $row['amount'];
            } else {
                $totalReceivedBank += $row['amount'];
            }
        }
    }
}

// Sort transactions
if (isset($_GET['sort_by']) && $_GET['sort_by'] == 'sno') {
    usort($transactions, function($a, $b) {
        return $a['id'] <=> $b['id'];
    });
} else {
    // Default sort by date
    usort($transactions, function($a, $b) {
        return strtotime($a['date']) <=> strtotime($b['date']);
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cash Book</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 50px;
            background-color: #f4f4f4;
        }
        .btn-container {
            margin-top: 50px;
            display: flex;
            flex-direction: row;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            border-radius: 5px;
            transition: 0.3s;
        }
        .btn i {
            font-size: 18px;
        }
        .dashboard { background: #007BFF; color: white; }
        .whatsapp { background: #25D366; color: white; }
        .sms { background: #FF9800; color: white; }
        .print { background: #4CAF50; color: white; }
        .download { background: #DC3545; color: white; }
        
        .btn:hover {
            opacity: 0.8;
        }
                /* Info box styles */
                .info-box {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
            text-align: left;
        }
        .info-box h3 {
            margin-top: 0;
            color: #005F5F;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 5px;
        }
        .info-item {
            margin-bottom: 8px;
        }
        .abbreviation {
            font-weight: bold;
            color: #005F5F;
        }

    </style>
</head>
<body>
    <div class="container">
        <h2>Cash&nbsp;Book</h2>

     <!-- Information Box -->
<div class="info-box">
    <h3>Cash Book Transaction Reference</h3>
    <table style="width:100%; border-collapse: collapse; margin-top:10px;">
        <thead>
            <tr style="background-color: #005F5F; color: white;">
                <th style="padding:8px; text-align:left;">Code</th>
                <th style="padding:8px; text-align:left;">Name (Transaction Type)</th>
                <th style="padding:8px; text-align:left;">Description (Shown in Table)</th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-bottom:1px solid #dee2e6;">
                <td style="padding:8px;"><span class="abbreviation">SI</span></td>
                <td style="padding:8px;">Sale Invoice</td>
                <td style="padding:8px;">Cash received from customer sales<br>Format: "SI - [Business Name] #[Bill No]"</td>
            </tr>
            <tr style="border-bottom:1px solid #dee2e6;">
                <td style="padding:8px;"><span class="abbreviation">RV</span></td>
                <td style="padding:8px;">Receive Voucher</td>
                <td style="padding:8px;">Cash/bank received from customers<br>Format: "RV - [Business Name] #[Slip/Check No]"</td>
            </tr>
            <tr style="border-bottom:1px solid #dee2e6;">
                <td style="padding:8px;"><span class="abbreviation">PI</span></td>
                <td style="padding:8px;">Purchase Invoice</td>
                <td style="padding:8px;">Cash payments to vendors<br>Format: "PI - [Vendor Name] #[Bill No]"</td>
            </tr>
            <tr style="border-bottom:1px solid #dee2e6;">
                <td style="padding:8px;"><span class="abbreviation">PV</span></td>
                <td style="padding:8px;">Payment Voucher</td>
                <td style="padding:8px;">Cash/bank payments<br>Format: "PV - [Voucher No] #[Slip/Check No]"</td>
            </tr>
            <tr style="border-bottom:1px solid #dee2e6;">
                <td style="padding:8px;"><span class="abbreviation">EV</span></td>
                <td style="padding:8px;">Expense Voucher</td>
                <td style="padding:8px;">Cash/bank expense payments<br>Format: "EV - [Voucher No] #[Slip/Check No]"</td>
            </tr>
            <tr style="border-bottom:1px solid #dee2e6;">
                <td style="padding:8px;"><span class="abbreviation">JV-C</span></td>
                <td style="padding:8px;">Journal Voucher (Credit)</td>
                <td style="padding:8px;">Cash/bank payments via journal<br>Format: "JV-C #[Slip/Check No]"</td>
            </tr>
            <tr>
                <td style="padding:8px;"><span class="abbreviation">JV-D</span></td>
                <td style="padding:8px;">Journal Voucher (Debit)</td>
                <td style="padding:8px;">Cash/bank receipts via journal<br>Format: "JV-D #[Slip/Check No]"</td>
            </tr>
        </tbody>
    </table>
    <div style="margin-top:15px; font-style:italic; color:#6c757d;">
        Note: All amounts are automatically categorized as Cash or Bank based on payment mode.
    </div>
</div>
        <form method="GET" action="">
            <div class="filter-options">
                <select name="sort_by">
                    <option value="date">Sort by Date</option>
                    <option value="sno">Sort by S.No</option>
                </select>

                <label class="date-label" for="dateFrom">Date From:</label>
                <input type="date" id="dateFrom" name="dateFrom" value="<?php echo isset($_GET['dateFrom']) ? $_GET['dateFrom'] : ''; ?>">
                <label class="date-label" for="dateTo">Date To:</label>
                <input type="date" id="dateTo" name="dateTo" value="<?php echo isset($_GET['dateTo']) ? $_GET['dateTo'] : ''; ?>">
                <button type="submit" class="btn" style="background: #6c757d; color: white;">Filter</button>
            </div>
        </form>
        
        <div id="result" class="result">
        </div>
        
      
        
        <table>
            <thead style="">
                <tr style="">
                    <th style="width: 20px; ">S No</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th colspan="2">Received</th>
                    <th colspan="2">Payment</th>
                </tr>
                <tr>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th>Cash</th>
                    <th>Bank</th>
                    <th>Cash</th>
                    <th>Bank</th>
                </tr>
            </thead>
           

            <tbody id="stockTableBody">
            <?php
            $sno = 1;
            foreach ($transactions as $transaction) {
                echo "<tr>";
                echo "<td>".$sno++."</td>";
                echo "<td>".$transaction['date']."</td>";
                echo "<td>".$transaction['description']."</td>";
                
                if ($transaction['type'] == 'received') {
                    // For received transactions
                    if ($transaction['source'] == 'sale_invoice' || strtolower($transaction['mode_of_payment']) == 'cash') {
                        echo "<td>".$transaction['amount']."</td>";
                        echo "<td></td>";
                    } else {
                        echo "<td></td>";
                        echo "<td>".$transaction['amount']."</td>";
                    }
                    echo "<td></td><td></td>";
                } else {
                    // For payment transactions
                    echo "<td></td><td></td>";
                    if ($transaction['source'] == 'purchase_invoice' || strtolower($transaction['mode_of_payment']) == 'cash') {
                        echo "<td>".$transaction['amount']."</td>";
                        echo "<td></td>";
                    } else {
                        echo "<td></td>";
                        echo "<td>".$transaction['amount']."</td>";
                    }
                }
                
                echo "</tr>";
            }
            ?>
        </tbody>
        
        <tfoot>
            <tr>
                <td style="background-color: #005F5F; color: white; font-weight: bold;"></td>
                <td style="background-color: #005F5F; color: white; font-weight: bold;"></td>
                <td style="background-color: #005F5F; color: white; font-weight: bold;"></td>
                <td style="background-color: #005F5F; color: white; font-weight: bold;">Total Received Cash: <?php echo $totalReceivedCash; ?></td>
                <td style="background-color: #005F5F; color: white; font-weight: bold;">Total Received Bank: <?php echo $totalReceivedBank; ?></td>
                <td style="background-color: #005F5F; color: white; font-weight: bold;">Total Payment Cash: <?php echo $totalPaymentCash; ?></td>
                <td style="background-color: #005F5F; color: white; font-weight: bold;">Total Payment Bank: <?php echo $totalPaymentBank; ?></td>
            </tr>
        </tfoot>
        </table>
        
        <div class="btn-container">
            <a class="btn dashboard" href="../../dashboard/dashboard.php">
                <i class="fas fa-arrow-left"></i> Go to Dashboard
            </a>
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

    <script src="script.js"></script>

</body>
</html>