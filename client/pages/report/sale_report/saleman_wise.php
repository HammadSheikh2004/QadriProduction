<?php
// Include the connection file
require_once('../../../../server/config/config.php');

// Fetch data based on the selected date range
if (isset($_GET['date_from']) && isset($_GET['date_to'])) {
    $dateFrom = $_GET['date_from'];
    $dateTo = $_GET['date_to'];

    // Fetch salesman-wise sales data
    $query = "SELECT 
                  COALESCE(e.first_name, 'N/A') AS salesman_name,
                  si.date,
                  si.business_name AS customer_name,
                  si.bill_no,
                  ii.ctn,
                  ii.doz,
                  ii.pcs,
                  si.net_amount
              FROM sale_invoice si
              JOIN invoice_items ii ON si.id = ii.invoice_id
              LEFT JOIN employees e ON si.sale_man_id = e.id AND e.position = 'Sales Officer'
              WHERE si.date BETWEEN :date_from AND :date_to
              ORDER BY e.first_name, si.date";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':date_from', $dateFrom);
        $stmt->bindParam(':date_to', $dateTo);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Query failed: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salesman Wise Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 1200px;
        }
        .table th {
            background: #007bff;
            color: #ffffff;
        }
        .summary-row {
            background: #e9ecef;
            font-weight: bold;
        }
        .btn-container {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2 class="text-center mb-4">Salesman Wise Report</h2>
        
        <form method="GET" action="">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">From</label>
                    <input type="date" name="date_from" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">To</label>
                    <input type="date" name="date_to" class="form-control" required>
                </div>
            </div>
            <div class="text-center mb-3">
                <button type="submit" class="btn btn-primary">Generate Report</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered" id="reportTable">
                <thead>
                    <tr>
                        <th>Salesman</th>
                        <th>Date</th>
                        <th>Customer Name</th>
                        <th>Bill #</th>
                        <th>CTN</th>
                        <th>DZN</th>
                        <th>Pcs</th>
                        <th>Net Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (isset($results) && !empty($results)): ?>
                        <?php foreach ($results as $row): ?>
                            <tr>
                                <td><?php echo $row['salesman_name']; ?></td>
                                <td><?php echo $row['date']; ?></td>
                                <td><?php echo $row['customer_name']; ?></td>
                                <td><?php echo $row['bill_no']; ?></td>
                                <td><?php echo $row['ctn']; ?></td>
                                <td><?php echo $row['doz']; ?></td>
                                <td><?php echo $row['pcs']; ?></td>
                                <td><?php echo $row['net_amount']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">No data found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="summary-row">
                        <td colspan="4" class="text-end">Total</td>
                        <td id="totalCtn">0</td>
                        <td id="totalDzn">0</td>
                        <td id="totalPcs">0</td>
                        <td id="totalAmount">0</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <div class="btn-container mt-3">
            <a class="btn btn-secondary" href="../../dashboard/dashboard.php">Back to Dashboard</a>
            <button class="btn btn-success" onclick="downloadPrint()">Print</button>
            <button class="btn btn-success">WhatsApp</button>
            <button class="btn btn-danger" onclick="downloadPrint()">Download Pdf</button>
            <button class="btn btn-warning">Send SMS</button>
        </div>
    </div>

    <script>
        // Function to calculate totals
        function calculateTotals() {
            let totalCtn = 0, totalDzn = 0, totalPcs = 0, totalAmount = 0;
            document.querySelectorAll("#reportTable tbody tr").forEach(row => {
                totalCtn += parseInt(row.children[4].innerText) || 0; // CTN
                totalDzn += parseInt(row.children[5].innerText) || 0; // DZN
                totalPcs += parseInt(row.children[6].innerText) || 0; // Pcs
                totalAmount += parseFloat(row.children[7].innerText) || 0; // Net Amount
            });
            document.getElementById("totalCtn").innerText = totalCtn;
            document.getElementById("totalDzn").innerText = totalDzn;
            document.getElementById("totalPcs").innerText = totalPcs;
            document.getElementById("totalAmount").innerText = totalAmount.toFixed(2);
        }

        // Function to prepare data for printing
        function downloadPrint() {
            let tableRows = "";
            document.querySelectorAll("#reportTable tbody tr").forEach(row => {
                tableRows += `<tr>${row.innerHTML}</tr>`;
            });

            const totals = {
                ctn: document.getElementById("totalCtn").innerText,
                dzn: document.getElementById("totalDzn").innerText,
                pcs: document.getElementById("totalPcs").innerText,
                amount: document.getElementById("totalAmount").innerText
            };

            localStorage.setItem("salesmanReportData", JSON.stringify({ rows: tableRows, totals }));
            window.open('salesman_wise_printable_report.php', '_blank');
        }

        // Calculate totals when the page loads
        document.addEventListener("DOMContentLoaded", calculateTotals);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>