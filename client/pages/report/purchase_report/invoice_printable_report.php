<?php
// invoice_printable_report.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printable Invoice Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table, th, td {
            border: 1px solid #000;
        }
        th, td {
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #007bff;
            color: #fff;
        }
        .summary-row {
            background-color: #e9ecef;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h2 class="text-center">Purchase Invoice Report</h2>
    <table>
        <thead>
            <tr>
                <th>Invoice ID</th>
                <th>Date</th>
                <th>Product Name</th>
                <th>Ctn</th>
                <th>DOZ</th>
                <th>Pcs</th>
                <th>Net Amount</th>
            </tr>
        </thead>
        <tbody id="reportBody">
            <!-- Rows will be populated by JavaScript -->
        </tbody>
        <tfoot>
            <tr class="summary-row">
                <td colspan="3" class="text-end">Total</td>
                <td id="totalCtn">0</td>
                <td id="totalDzn">0</td>
                <td id="totalPcs">0</td>
                <td id="totalAmount">0</td>
            </tr>
        </tfoot>
    </table>

    <script>
        // Fetch data from localStorage
        const reportData = JSON.parse(localStorage.getItem("invoiceReportData"));

        if (reportData) {
            // Populate table rows
            document.getElementById("reportBody").innerHTML = reportData.rows;

            // Populate totals
            document.getElementById("totalCtn").innerText = reportData.totals.ctn;
            document.getElementById("totalDzn").innerText = reportData.totals.dzn;
            document.getElementById("totalPcs").innerText = reportData.totals.pcs;
            document.getElementById("totalAmount").innerText = reportData.totals.amount;
        } else {
            document.getElementById("reportBody").innerHTML = "<tr><td colspan='7'>No data available</td></tr>";
        }

        // Automatically print the page
        window.print();
    </script>
</body>
</html>