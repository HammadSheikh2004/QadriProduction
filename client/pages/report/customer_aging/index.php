<?php include '../../../../server/config/config.php' ; ?>

    <!DOCTYPE html>
    <html>
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.0/css/dataTables.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.0/js/dataTables.min.js"></script>

    <head>
        <style>
            .aging-table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
                font-family: Arial, sans-serif;
            }

            .aging-table th {
                background-color: #2c3e50;
                color: white;
                padding: 12px;
                text-align: left;
                border: 1px solid #ddd;
            }

            .aging-table td {
                padding: 12px;
                border: 1px solid #ddd;
            }

            .aging-table tr:nth-child(even) {
                background-color: #f8f9fa;
            }

            .aging-table tr:hover {
                background-color: #f1f1f1;
            }

            .aging-period {
                background-color: #3498db;
            }

            .aging-period-15 {
                background-color: #3498db;
            }

            .aging-period-25 {
                background-color: #2980b9;
            }

            .aging-period-35 {
                background-color: #2471a3;
            }

            .aging-period-45 {
                background-color: #1f618d;
            }

            .container {
                padding: 20px;
                box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
                margin: 20px auto;
                max-width: 1200px;
            }

            h2 {
                color: #2c3e50;
                font-family: Arial, sans-serif;
            }

            /* // */
            .header-buttons {
                display: flex;
                gap: 15px;
                padding: 20px;
                background-color: #f8f9fa;
                border-bottom: 1px solid #dee2e6;
                margin-bottom: 20px;
            }

            .back-button {
                margin-left: 100px;
                padding: 10px 20px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 14px;
                font-weight: 500;
                transition: all 0.3s ease;
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .back-button {
                background-color: #e9ecef;
                color: #2c3e50;
            }

            .back-button:hover {
                background-color: #dee2e6;
                transform: translateY(-1px);
            }


            .back-button::before {
                content: "←";
                font-weight: bold;
                font-size: 16px;
            }

            /* print utton */
            .print-button {
                padding: 10px 20px;
                background-color: #007bff;
                color: white;
                font-size: 16px;
                font-weight: bold;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                transition: all 0.3s ease;
                box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            }

            .print-button:hover {
                background-color: #0056b3;
                transform: translateY(-1px);
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            }
        </style>
    </head>

    <body>
        <div class="header-buttons">
            <button class="back-button" onclick="window.location.href='../../dashboard/pos_dashboard.php'">Back to Dashboard</button>
        </div>
        <div class="container">
            <h2>Aging Report</h2>

            <table class="aging-table">
                <thead>
                    <tr>
                        <th>Customer Name</th>
                        <th>Bill Number</th>
                        <th>Address</th>
                        <th>15+ Days</th>
                        <th>25+ Days</th>
                        <th>35+ Days</th>
                        <th>45+ Days</th>
                    </tr>
                </thead>
                <tbody>

                    <?php
                    $sql = "
                SELECT
                    si.customer_id,
                    si.business_name,
                    si.bill_no,
                    si.address,
                    si.date,
                    si.net_amount AS total_bill,
                    IFNULL(rv.total_received, 0) AS received_amount,
                    IFNULL(sr.total_returned, 0) AS returned_amount,
                    (si.net_amount - IFNULL(rv.total_received, 0) - IFNULL(sr.total_returned, 0)) AS balance_due,
                    DATEDIFF(CURDATE(), si.date) AS days_outstanding
                FROM sale_invoice si
                LEFT JOIN (
                    SELECT bill_no, SUM(debit_amount) AS total_received
                    FROM receive_voucher
                    GROUP BY bill_no
                ) rv ON si.bill_no = rv.bill_no
                LEFT JOIN (
                    SELECT selected_bill_no, SUM(net_amount) AS total_returned
                    FROM salereturn_invoice
                    GROUP BY selected_bill_no
                ) sr ON si.bill_no = sr.selected_bill_no
                HAVING balance_due > 0
                ORDER BY si.customer_id, si.date
                ";



                    $stmt = $pdo->prepare($sql);
                    $stmt->execute();
                    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if ($results) {
                        foreach ($results as $row) {
                            $days = (int)$row['days_outstanding'];
                            $due = number_format($row['balance_due'], 2);

                            $col15 = $col25 = $col35 = $col45 = "";

                            // Only proceed if invoice is at least 15 days old
                            if ($days >= 15) {
                                if ($days >= 45) {
                                    $col45 = $due;
                                } elseif ($days >= 35) {
                                    $col35 = $due;
                                } elseif ($days >= 25) {
                                    $col25 = $due;
                                } else { // Between 15-24 days
                                    $col15 = $due;
                                }
                                
                                // Only display records with balance due > 0
                                if ($row['balance_due'] > 0) {
                                    echo "<tr>
                                        <td>{$row['business_name']}</td>
                                        <td>{$row['bill_no']}</td>
                                        <td>{$row['address']}</td>
                                        <td>$col15</td>
                                        <td>$col25</td>
                                        <td>$col35</td>
                                        <td>$col45</td>
                                    </tr>";
                                }
                            }
                        }
                    } else {
                        echo "<tr><td colspan='7'>No pending invoices found.</td></tr>";
                    }
                    ?>

                </tbody>
            </table>

            <button class="print-button">Print</button>
        </div>

        <script>
            $(document).ready(function () {
                $('.aging-table').DataTable();
            });

            $('.print-button').on('click', function () {
                window.print();
            });
        </script>


    </body>

    </html>