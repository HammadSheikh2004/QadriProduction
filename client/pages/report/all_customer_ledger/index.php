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
function getBalanceAsOfDate($customer_id, $date, $pdo) {
    $sql = "
        SELECT 
            IFNULL((SELECT opening FROM customers_details WHERE customer_id = :customer_id), 0) AS soft_opening,
            IFNULL((SELECT SUM(si.net_amount) FROM sale_invoice si WHERE si.customer_id = :customer_id AND DATE(si.date) < :date), 0) AS debit,
            IFNULL((SELECT SUM(rv.debit_amount) FROM receive_voucher rv WHERE rv.customer_id = :customer_id AND DATE(rv.date) < :date), 0) +
            IFNULL((SELECT SUM(sri.net_amount) FROM salereturn_invoice sri WHERE sri.customer_id = :customer_id AND DATE(sri.date) < :date), 0) AS credit,
            IFNULL((SELECT SUM(bie.opening) FROM balance_invoice_entries bie WHERE bie.customer_id = :customer_id AND DATE(bie.invoice_date) < :date), 0) AS balance_invoice
        FROM customers_details c
        WHERE c.customer_id = :customer_id
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':customer_id' => $customer_id,
        ':date' => $date
    ]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return $row['soft_opening'] + $row['debit'] - $row['credit'] + $row['balance_invoice'];
    }
    return 0;
}

// Function to get the end date of the previous period
function getPreviousPeriodEndDate($from_date) {
    // Subtract 1 day from the from_date to get the end date of the previous period
    return date('Y-m-d', strtotime($from_date . ' -1 day'));
}

// Base SQL query to fetch all customers
$sql = "
    SELECT 
        c.customer_id,
        CONCAT(c.business_name, ' | ', c.address) AS business_name,
        c.opening AS customer_opening,
        (
            SELECT COALESCE(SUM(si.net_amount), 0)
            FROM sale_invoice si 
            WHERE si.customer_id = c.customer_id 
            AND (
                CASE 
                    WHEN DATE(si.date) = '0000-00-00' THEN DATE(si.created_at)
                    ELSE DATE(si.date)
                END
            ) BETWEEN COALESCE(:from_date, '1900-01-01') AND COALESCE(:to_date, '9999-12-31')
        ) AS net_amount,
        (
            SELECT COALESCE(SUM(rv.debit_amount), 0)
            FROM receive_voucher rv 
            WHERE rv.customer_id = c.customer_id 
            AND DATE(rv.date) BETWEEN COALESCE(:from_date, '1900-01-01') AND COALESCE(:to_date, '9999-12-31')
        ) AS receive_amount,
        (
            SELECT COALESCE(SUM(sri.net_amount), 0)
            FROM salereturn_invoice sri 
            WHERE sri.customer_id = c.customer_id 
            AND DATE(sri.date) BETWEEN COALESCE(:from_date, '1900-01-01') AND COALESCE(:to_date, '9999-12-31')
        ) AS return_amount
    FROM 
        customers_details c
    WHERE 
        c.customer_id IS NOT NULL
    ORDER BY 
        c.customer_id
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
        $row['soft_opening'] = getBalanceAsOfDate($row['customer_id'], $previous_date, $pdo);

        // Rest of the calculations remain the same
        $row['debit'] = $row['net_amount'];
        $row['credit'] = $row['receive_amount'] + $row['return_amount'];
        $row['balance'] = $row['soft_opening'] + $row['debit'] - $row['credit'];

        $data[] = $row;
        $total_opening += $row['soft_opening'];
        $total_debit += $row['debit'];
        $total_credit += $row['credit'];
        $total_balance += $row['balance'];
    }
}

// Fetch customers for the dropdown
$customer_query = "SELECT customer_id, business_name, address FROM customers_details ORDER BY business_name";
$customer_stmt = $pdo->query($customer_query);

// Only close the connection after all database operations are complete, move this to the end of the file
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Customer - General Ledger</title>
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
        <h1>Customer General Ledger </h1>
        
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
                    <th>Debit</th>
                    <th>Credit</th>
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
                                <td>{$row['soft_opening']}</td>
                                <td>{$row['debit']}</td>
                                <td>{$row['credit']}</td>
                                <td>{$row['balance']}</td>
                              </tr>";
                        $sno++;
                    }

                    echo "<tr class='total-row'>
                            <td colspan='2'>Total</td>
                            <td><b>{$total_opening}</b></td>
                            <td><b>{$total_debit}</b></td>
                            <td><b>{$total_credit}</b></td>
                            <td><b>{$total_balance}</b></td>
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
        $(document).ready(function() {
            $('#customer_id').select2({
                placeholder: 'Select Customer',
                allowClear: true,
                width: 'resolve'
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>