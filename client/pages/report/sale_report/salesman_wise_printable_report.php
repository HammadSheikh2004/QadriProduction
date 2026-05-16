<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printable Salesman Wise Report</title>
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
            text-align: center;
        }
        th {
            background-color: #007bff;
            color: #fff;
        }
        .summary-row {
            background-color: #e9ecef;
            font-weight: bold;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <h2 class="text-center">Salesman Wise Report</h2>
    <table>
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
        <tbody id="reportBody">
            <!-- Rows will be populated by JavaScript -->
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

    <div class="no-print text-center mt-3">
        <button onclick="window.print()" class="btn btn-success">Print</button>
        <button onclick="window.close()" class="btn btn-danger">Close</button>
    </div>

    <script>
        // Fetch data from localStorage
        const reportData = JSON.parse(localStorage.getItem("salesmanReportData"));

        if (reportData) {
            // Populate table rows
            document.getElementById("reportBody").innerHTML = reportData.rows;

            // Populate totals
            document.getElementById("totalCtn").innerText = reportData.totals.ctn;
            document.getElementById("totalDzn").innerText = reportData.totals.dzn;
            document.getElementById("totalPcs").innerText = reportData.totals.pcs;
            document.getElementById("totalAmount").innerText = reportData.totals.amount;
        } else {
            document.getElementById("reportBody").innerHTML = "<tr><td colspan='8'>No data available</td></tr>";
        }
    </script>
</body>
</html>