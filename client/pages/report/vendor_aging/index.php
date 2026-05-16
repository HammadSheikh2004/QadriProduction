<?php
include '../../../../server/config/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Aging Report</title>
    <link rel="stylesheet" href="../../../../client/pages/report/vendor_aging/style.css">
</head>

<body>
    <div class="container">
        <button class="back-button" onclick="window.location.href='../../dashboard/dashboard.php'">← Back to Dashboard</button>

        <div class="report-box">
            <h2>Aging Report</h2>
            <table>
                <thead>
                    <tr>
                        <th>Vendor Name</th>
                        <th>Bill Number</th>
                        <th>Address</th>
                        <th>15+ Days</th>
                        <th>25+ Days</th>
                        <th>35+ Days</th>
                        <th>45+ Days</th>
                    </tr>
                </thead>
                <tbody id="report-body">
                    <?php
                    $sql = "
                    SELECT 
                        pi.vendor_id,
                        v.Firm AS vendor_name,
                        pi.bill_no,
                        pi.inv_date,
                        pi.address,
                        pi.net_amount AS invoice_amount,
                        COALESCE(pr.total_return, 0) AS return_amount,
                        COALESCE(pv.paid_amount, 0) AS payment_amount,
                        (pi.net_amount - COALESCE(pr.total_return, 0) - COALESCE(pv.paid_amount, 0)) AS balance_due,
                        DATEDIFF(CURDATE(), pi.inv_date) AS days_outstanding
                    FROM purchase_invoice pi
                    LEFT JOIN vendors v ON pi.vendor_id = v.id
                    LEFT JOIN (
                        SELECT selected_bill_no, SUM(total_bill) AS total_return
                        FROM purchase_invoice_return
                        WHERE selected_bill_no IS NOT NULL
                        GROUP BY selected_bill_no
                    ) pr ON pi.bill_no = pr.selected_bill_no
                    LEFT JOIN (
                        SELECT bill_no, SUM(amount) AS paid_amount
                        FROM payment_voucher
                        WHERE bill_no IS NOT NULL
                        GROUP BY bill_no
                    ) pv ON pi.bill_no = pv.bill_no
                    WHERE (pi.net_amount - COALESCE(pr.total_return, 0) - COALESCE(pv.paid_amount, 0)) > 0
                    ORDER BY pi.vendor_id, pi.inv_date
                    ";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute();
                    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if ($result) {
                        foreach ($result as $row) {
                            $dueValue = (float)$row['balance_due'];
                            if ($dueValue <= 0) continue; // Skip rows with zero or negative balance

                            $days = (int)$row['days_outstanding'];
                            $due = number_format($dueValue, 2);
                            $col15 = $col25 = $col35 = $col45 = "";

                            // Correct aging distribution
                            if ($days > 45) {
                                $col45 = $due;
                            } elseif ($days > 35) {
                                $col35 = $due;
                            } elseif ($days > 25) {
                                $col25 = $due;
                            } elseif ($days > 15) {
                                $col15 = $due;
                            } else {
                                continue; // Less than 15 days, skip this
                            }

                            echo "<tr>
                                <td>{$row['vendor_name']}</td>
                                <td>{$row['bill_no']}</td>
                                <td>{$row['address']}</td>
                                <td>$col15</td>
                                <td>$col25</td>
                                <td>$col35</td>
                                <td>$col45</td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='7'>No pending invoices found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
            <button class="print-button" onclick="window.print()">Print</button>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>
<?php
include '../../../../server/config/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Aging Report</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="container">
        <button class="back-button" onclick="goBack()">← Back to Dashboard</button>

        <div class="report-box">
            <h2>Aging Report</h2>
            <table>
                <thead>
                    <tr>
                        <th>Vendor Name</th>
                        <th>Bill Number</th>
                        <th>Address</th>
                        <th>15+ Days</th>
                        <th>25+ Days</th>
                        <th>35+ Days</th>
                        <th>45+ Days</th>
                    </tr>
                </thead>
                <tbody id="report-body">
                    <?php
                    $sql = "
                    SELECT 
                        pi.vendor_id,
                        v.Firm AS vendor_name,
                        pi.bill_no,
                        pi.inv_date,
                        pi.address,
                        pi.net_amount AS invoice_amount,
                        COALESCE(pr.total_return, 0) AS return_amount,
                        COALESCE(pv.paid_amount, 0) AS payment_amount,
                        (pi.net_amount - COALESCE(pr.total_return, 0) - COALESCE(pv.paid_amount, 0)) AS balance_due,
                        DATEDIFF(CURDATE(), pi.inv_date) AS days_outstanding
                    FROM purchase_invoice pi
                    JOIN vendors v ON pi.vendor_id = v.id
                    LEFT JOIN (
                        SELECT selected_bill_no, SUM(total_bill) AS total_return
                        FROM purchase_invoice_return
                        GROUP BY selected_bill_no
                    ) pr ON pi.bill_no = pr.selected_bill_no
                    LEFT JOIN (
                        SELECT bill_no, SUM(amount) AS paid_amount
                        FROM payment_voucher
                        GROUP BY bill_no
                    ) pv ON pi.bill_no = pv.bill_no
                    WHERE (pi.net_amount - COALESCE(pr.total_return, 0) - COALESCE(pv.paid_amount, 0)) > 0
                    ORDER BY pi.vendor_id, pi.inv_date
                    ";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute();
                    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if ($result) {
                        foreach ($result as $row) {
                            $dueValue = (float)$row['balance_due'];
                            if ($dueValue <= 0) continue; // Don't show fully paid rows

                            $days = (int)$row['days_outstanding'];
                            $due = number_format($dueValue, 2);
                            $col15 = $col25 = $col35 = $col45 = "";

                            // Correct aging distribution
                            if ($days > 45) {
                                $col45 = $due;
                            } elseif ($days > 35) {
                                $col35 = $due;
                            } elseif ($days > 25) {
                                $col25 = $due;
                            } elseif ($days > 15) {
                                $col15 = $due;
                            } else {
                                continue; // Less than 15 days, skip this
                            }

                            echo "<tr>
                                <td>{$row['vendor_name']}</td>
                                <td>{$row['bill_no']}</td>
                                <td>{$row['address']}</td>
                                <td>$col15</td>
                                <td>$col25</td>
                                <td>$col35</td>
                                <td>$col45</td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='7'>No pending invoices found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
            <button class="print-button" onclick="window.print()">Print</button>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>