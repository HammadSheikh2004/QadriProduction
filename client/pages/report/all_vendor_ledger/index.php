<?php
require_once('../../../../server/config/config.php');

// Check connection
try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get date range and format them properly
$from_date = isset($_GET['from-date']) && !empty($_GET['from-date']) ? date('Y-m-d', strtotime($_GET['from-date'])) : null;
$to_date = isset($_GET['to-date']) && !empty($_GET['to-date']) ? date('Y-m-d', strtotime($_GET['to-date'])) : null;

// Function to calculate the balance as of a specific date
function getBalanceAsOfDate($vendor_id, $date, $pdo) {
    $sql = "
        SELECT 
            IFNULL((SELECT Debit FROM vendors WHERE id = :vendor_id), 0) AS soft_opening,
            IFNULL((SELECT Credit FROM vendors WHERE id = :vendor_id), 0) AS vendor_credit,
            IFNULL((SELECT SUM(pi.net_amount) FROM purchase_invoice pi WHERE pi.vendor_id = :vendor_id AND DATE(pi.date) < :date), 0) AS debit,
            IFNULL((SELECT SUM(pv.amount) FROM payment_voucher pv WHERE pv.account_id = :vendor_id AND DATE(pv.date) < :date), 0) +
            IFNULL((SELECT SUM(pir.net_amount) FROM purchase_invoice_return pir WHERE pir.vendor_id = :vendor_id AND DATE(pir.date) < :date), 0) AS credit
        FROM vendors v
        WHERE v.id = :vendor_id
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':vendor_id' => $vendor_id,
        ':date' => $date
    ]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return $row['soft_opening'] + $row['debit'] - ($row['credit'] + $row['vendor_credit']);
    }
    return 0;
}

// Function to get the end date of the previous period
function getPreviousPeriodEndDate($from_date) {
    // Subtract 1 day from the from_date to get the end date of the previous period
    return date('Y-m-d', strtotime($from_date . ' -1 day'));
}

// Base SQL query to fetch all vendors with summed values
$sql = "
    SELECT 
        v.id as vendor_id,
        CONCAT(COALESCE(NULLIF(v.Firm, ''), 'Unknown'), ' | ', COALESCE(NULLIF(v.Address, ''), 'No Address')) AS business_name,
        SUM(v.Debit) AS vendor_opening,
        SUM(v.Credit) AS vendor_credit,
        (
            SELECT COALESCE(SUM(pi.net_amount), 0)
            FROM purchase_invoice pi 
            WHERE pi.vendor_id = v.id 
            AND (
                CASE 
                    WHEN DATE(pi.date) = '0000-00-00' THEN DATE(pi.created_at)
                    ELSE DATE(pi.date)
                END
            ) BETWEEN COALESCE(:from_date, '1900-01-01') AND COALESCE(:to_date, '9999-12-31')
        ) AS net_amount,
        (
            SELECT COALESCE(SUM(pv.amount), 0)
            FROM payment_voucher pv 
            WHERE pv.account_id = v.id 
            AND DATE(pv.date) BETWEEN COALESCE(:from_date, '1900-01-01') AND COALESCE(:to_date, '9999-12-31')
        ) AS payment_amount,
        (
            SELECT COALESCE(SUM(pir.net_amount), 0)
            FROM purchase_invoice_return pir 
            WHERE pir.vendor_id = v.id 
            AND DATE(pir.date) BETWEEN COALESCE(:from_date, '1900-01-01') AND COALESCE(:to_date, '9999-12-31')
        ) AS return_amount
    FROM 
        vendors v
    WHERE 
        v.Firm IS NOT NULL 
        AND v.Firm != ''
    GROUP BY 
        v.id, v.Firm, v.Address
    ORDER BY 
        v.Firm
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':from_date' => $from_date,
    ':to_date' => $to_date
]);

$data = [];
$total_opening = 0;
$total_debit = 0;
$total_credit = 0;
$total_balance = 0;

if ($stmt && $stmt->rowCount() > 0) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Always calculate previous balance for soft opening
        $previous_date = $from_date ? date('Y-m-d', strtotime($from_date)) : date('Y-m-d');
        $row['soft_opening'] = getBalanceAsOfDate($row['vendor_id'], $previous_date, $pdo);

        // Rest of the calculations including vendor credit
        $row['debit'] = $row['net_amount'];
        $row['credit'] = $row['payment_amount'] + $row['return_amount'] + $row['vendor_credit'];
        $row['balance'] = $row['soft_opening'] + $row['debit'] - $row['credit'];

        $data[] = $row;
        $total_opening += $row['soft_opening'];
        $total_debit += $row['debit'];
        $total_credit += $row['credit'];
        $total_balance += $row['balance'];
    }
}

// Only close the connection after all database operations are complete, move this to the end of the file
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Vendor - General Ledger</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        /* Your existing CSS styles */

        body {
            font-family: 'Poppins', sans-serif;
            text-align: center;
            margin: 0;
            padding: 0;
            background: #f0f2f5;
        }
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 50px auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
        }
        h1 {
            font-size: 36px;
            color: #1B4F72;
            text-transform: uppercase;
            letter-spacing: 2px;
            background: linear-gradient(to right, #1B4F72, #2980B9);
            -webkit-background-clip: text;
            color: transparent;
            margin-bottom: 10px;
        }
        h2 {
            text-align: left;
            color: #34495E;
            margin-bottom: 20px;
        }
        .date-filter {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            margin: 20px;
        }
        .date-filter label {
            font-weight: bold;
            color: #34495E;
        }
        .date-filter input {
            padding: 10px;
            font-size: 16px;
            border: 2px solid #5D6D7E;
            border-radius: 8px;
            width: 180px;
            outline: none;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            background: white;
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            border: 2px solid #5D6D7E;
            padding: 12px;
            text-align: center;
        }
        th {
            background: linear-gradient(to right, #34495E, #5D6D7E);
            color: white;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .total-row {
            background-color: #566573;
            color: white;
            font-weight: bold;
        }
        .btn-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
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
            transition: 0.3s;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-transform: uppercase;
            font-weight: bold;
        }
        .btn i {
            font-size: 18px;
        }
        .btn:hover {
            transform: translateY(-3px);
            opacity: 0.9;
        }
        .back { background: #3498DB; color: white; }
        .whatsapp { background: #25D366; color: white; }
        .sms { background: #FF9800; color: white; }
        .print { background: #4CAF50; color: white; }
        .download { background: #DC3545; color: white; }


        @media print {

@media print {
body * {
    visibility: hidden;
}
.print-only, .print-only * {
    visibility: visible;
}
.print-only {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
}
}

}
    </style>
</head>
<body>
    <div class="container">
        <h1>Vendor General Ledger </h1>
        
        <!-- Date Filter Form -->
        <form method="GET" action="">
            <div class="date-filter">
                <label for="from-date">From: </label>
                <input type="date" id="from-date" name="from-date" value="<?php echo $from_date; ?>">
                <label for="to-date">To: </label>
                <input type="date" id="to-date" name="to-date" value="<?php echo $to_date; ?>">
                <button type="submit" class="btn filter">Filter</button>
            </div>
        </form>
        
        <table class="table-responsive print-only">
            <thead>
            <h1>General Ledger</h1>
                <tr>
                    <th>S no</th>
                    <th>Business Name</th>
                    <th>Soft Opening</th>
                    <th>Credit</th>
                    <th>Debit</th>
                    <th>Balance</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (!empty($data)) {
                    $sno = 1;
                    foreach ($data as $row) {
                        echo "<tr>
                                <td>{$sno}</td>
                                <td>{$row['business_name']}</td>
                                <td>" . number_format($row['soft_opening'], 2) . "</td>
                                <td>" . number_format($row['debit'], 2) . "</td>
                                <td>" . number_format($row['credit'], 2) . "</td>
                                <td>" . number_format($row['balance'], 2) . "</td>
                              </tr>";
                        $sno++;
                    }

                    echo "<tr class='total-row'>
                            <td colspan='2'>Total</td>
                            <td><b>" . number_format($total_opening, 2) . "</b></td>
                            <td><b>" . number_format($total_debit, 2) . "</b></td>
                            <td><b>" . number_format($total_credit, 2) . "</b></td>
                            <td><b>" . number_format($total_balance, 2) . "</b></td>
                          </tr>";
                } else {
                    echo "<tr><td colspan='6'>No data found</td></tr>";
                }
                ?>
            </tbody>
        </table>
        
        <div class="btn-container">
            <a class="btn back" href="../../dashboard/dashboard.php">
                <i class="fas fa-arrow-left"></i> Go Back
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
                <i class="fas fa-file-pdf"></i> Download PDF
            </button>
        </div>
    </div>

    <script>
        function goBack() {
            window.history.back();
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>