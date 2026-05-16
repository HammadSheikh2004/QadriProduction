<?php
include '../../../../server/config/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit & Loss</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background-color: #F7F7F7;
            font-family: Arial, sans-serif;
            color: #2C3E50;
        }

        .dashboard {
            background: #007BFF;
            color: white;
        }

        .print {
            background: linear-gradient(135deg, #007777, #004747);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: bold;
            transition: background 0.3s ease, transform 0.2s;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .print-btn {
            background: linear-gradient(135deg, #007777, #004747);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: bold;
            transition: background 0.3s ease, transform 0.2s;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .print-btn:hover {
            background: linear-gradient(135deg, #004747, #002F2F);
            transform: scale(1.05);
        }

        @media print {
            body * {
                visibility: hidden;
            }

            .report,
            .report * {
                visibility: visible;
            }

            .report {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                padding: 20px;
            }
            
            .report h2 {
                font-size: 24px;
                margin-bottom: 15px;
            }
            
            .report .company-info {
                margin-bottom: 20px;
                font-size: 14px;
            }
            
            .report table {
                width: 100%;
                border-collapse: collapse;
                margin: 25px 0;
                font-size: 14px;
            }
            
            .report table th {
                background-color: #f2f2f2 !important;
                color: #333 !important;
                font-weight: bold;
                border: 1px solid #ddd;
                padding: 10px;
                text-align: center;
            }
            
            .report table td {
                border: 1px solid #ddd;
                padding: 10px;
                text-align: center;
            }
            
            .report table tr:nth-child(even) {
                background-color: #f9f9f9 !important;
            }
            
            .print-btn {
                display: none !important;
            }
            
            .report-footer {
                margin-top: 30px;
                text-align: center;
                font-size: 12px;
                color: #666;
            }
            
            .report table .total-row {
                background-color: #f2f2f2 !important;
                font-weight: bold;
                border-top: 2px solid #333;
            }
            
            .report table .total-row td {
                color: #333 !important;
            }
        }

        .container {
            width: 90%;
            margin: 40px auto;
            text-align: center;
            background: linear-gradient(135deg, #F0F8FF, #D1F2EB);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 128, 128, 0.6);
        }

        .filter-options {
            font-size: 20px;
            font-weight: bold;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 40px;
            align-items: center;
        }

        select,
        input[type="date"] {
            padding: 12px;
            margin: 15px;
            border: 1px solid #008080;
            background-color: #ffffff;
            color: #2C3E50;
            border-radius: 5px;
            min-width: 170px;
            font-size: 14px;
            text-align: center;
        }

        .date-label,
        .company-label,
        .report-label {
            font-weight: bold;
            color: #005F5F;
        }

        button {
            padding: 12px 24px;
            margin: 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s ease, transform 0.2s ease;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        button:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }

        .generate-report-btn {
            background: linear-gradient(135deg, #007777, #004747);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: bold;
            transition: background 0.3s ease, transform 0.2s;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .generate-report-btn:hover {
            background: linear-gradient(135deg, #004747, #002F2F);
            transform: scale(1.05);
        }

        .clear-btn {
            background: linear-gradient(135deg, #ff6f61, #e63946);
            color: white;
        }

        .report {
            margin-top: 30px;
            padding: 30px;
            background-color: #ffffff;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            text-align: left;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .report h2 {
            font-size: 27px;
            font-weight: bold;
            background: linear-gradient(135deg, #008080, #004747);
            -webkit-background-clip: text;
            color: transparent;
            margin-bottom: 10px;
            text-align: center;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.2);
            padding: 5px;
            margin-top: -15px;
        }

        .report p {
            font-size: 16px;
            margin: 10px 0;
            color: #555;
        }

        .report .company-info {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            color: #2C8C7C;
            text-align: left;
            margin-top: 20px;
            border-bottom: 2px solid #D1F2EB;
            padding-bottom: 10px;
        }

        .report .company-info span {
            color: #2C8C7C;
        }

        .report table {
            width: 90%;
            border-collapse: collapse;
            margin-top: 20px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            margin-left: auto;
            margin-right: auto;
        }

        .report table th,
        .report table td {
            padding: 12px 15px;
            text-align: center;
            border: 1px solid #ddd;
            font-size: 16px;
        }

        .report table th {
            background-color: #006666;
            color: white;
            border-top: 3px solid #004747;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
        }

        .report table tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .report table tr:hover {
            background-color: #f1f1f1;
        }

        .report table td {
            color: #333;
        }

        .report table .total-row {
            background-color: #e6f7f5;
            font-weight: bold;
            border-top: 2px solid #008080;
        }

        .report table .total-row td {
            color: #006666;
        }
    </style>
</head>

<body>
    <div class="container">
        <form action="generate_profit_loss.php" method="post">
            <div class="filter-options">
                <label class="company-label" for="companyName">Company Name:</label>
                <select id="companyName" name="companyName">
                    <option value="CompanyABC">CompanyABC</option>
                    <option value="CompanyABC">CompanyABC</option>
                    <option value="CompanyABC">CompanyABC</option>
                </select>

                <label class="date-label" for="dateFrom">Date From:</label>
                <input type="date" name="startDate" id="dateFrom">

                <label class="date-label" for="dateTo">Date To:</label>
                <input type="date" name="endDate" id="dateTo">

                <label class="report-label" for="reportType">Report Type:</label>
                <select id="reportType">
                    <option value="profit-loss">Profit/Loss</option>
                    <option value="summary">Item Wise</option>
                </select>
            </div>

            <div class="btn-container">
                <button class="btn dashboard" type="button" onclick="goToDashboard()">
                    <i class="fas fa-arrow-left"></i> Go to Dashboard
                </button>
                <button type="button" class="generate-report-btn" onclick="generateReport()">Generate Report</button>
                <button type="button" class="clear-btn" onclick="clearResult()">Clear Report</button>
            </div>

            <div id="reportContainer"></div>
            <div id="reportResult"></div>
        </form>
    </div>

    <script>
        function generateReport() {
            const companySelect = document.getElementById("companyName").value;
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo = document.getElementById('dateTo').value;
            const reportType = document.getElementById('reportType').value;

            if (!dateFrom || !dateTo) {
                alert("Please select both start and end dates");
                return;
            }

            let reportContent = '';

            if (reportType === 'profit-loss') {
                fetch('generate_profit_loss.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            dateFrom: dateFrom,
                            dateTo: dateTo
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        console.log(data)
                        reportContent = ` 
                <h2>Profit / Loss Summary</h2>
                <div class="company-info">
                    <span><strong>Company:</strong> Company ABC</span> 
                    <span><strong>From:</strong> ${data.dateFrom} <strong>To:</strong> ${data.dateTo}</span>
                </div>
                <table>
                    <tr><th>Particulars</th><th>Total</th></tr>
                    <tr><td>Sales/Income</td><td> ${data.sales}</td></tr>
                    <tr><td>Cost of Sales</td><td>${data.cost}</td></tr>
                    <tr><td>Gross Profit/Loss</td><td>${data.grossProfit}</td></tr>
                    <tr><td>Expenses</td><td> ${data.expenses}</td></tr>
                    <tr><td>Net Profit/Loss</td><td>${data.netProfit}</td></tr>
                </table>
                <button type="button" class="btn print-btn" onclick="printPage(); return false;">
                    <i class="fas fa-print"></i> Print Page
                </button>
            `;
                        document.getElementById('reportContainer').innerHTML = `
                <div class="report">${reportContent}</div>
            `;
                    })
            } else if (reportType === 'summary') {
                fetch('item_wise_pro.php', {
                        method: "POST",
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            dateFrom: dateFrom,
                            dateTo: dateTo
                        })
                    })
                    .then((res) => res.json())
                    .then(data => {
                        console.log(data);
                        let rows = '';
                        data.items.forEach((item, index) => {
                            rows += `<tr>
                                <td>${index + 1}</td>
                                <td>${item.product_name}</td>
                                <td>${item.total_qty}</td>
                                <td>${item.total_sales_formatted}</td>
                                <td>${item.cost_price_formatted}</td>
                                <td>${item.profit_formatted}</td>
                                <td>${item.profit_margin}%</td>
                            </tr>`;
                        });

                        reportContent = ` 
                            <h2>Item Wise Profit & Loss Report</h2>
                            <div class="company-info">
                                <span><strong>Company:</strong> ${companySelect}</span> 
                                <span><strong>From:</strong> ${data.dateFrom} <strong>&nbsp;&nbsp;&nbsp;To:</strong> ${data.dateTo}</span>
                            </div>
                            <table>
                                <tr>
                                    <th>S.No</th>
                                    <th>Item Name</th>
                                    <th>Qty</th>
                                    <th>Sales</th>
                                    <th>Unit Cost</th>
                                    <th>Profit</th>
                                    <th>Margin %</th>
                                </tr>
                                ${rows}
                                <tr class="total-row">
                                    <td colspan="2"><strong>Totals</strong></td>
                                    <td><strong>${data.totals.total_qty}</strong></td>
                                    <td><strong>${data.totals.total_sales}</strong></td>
                                    <td></td>
                                    <td><strong>${data.totals.total_profit}</strong></td>
                                    <td><strong>${data.totals.overall_margin}%</strong></td>
                                </tr>
                            </table>
                            <button type="button" class="btn print-btn" onclick="printPage(); return false;">
                                <i class="fas fa-print"></i> Print Page
                            </button>
                        `;

                        document.getElementById('reportContainer').innerHTML = `
                            <div class="report">${reportContent}</div>
                        `;
                    });
            }
        }

        function clearResult() {
            document.getElementById('reportContainer').innerHTML = '';
        }

        function goToDashboard() {
            window.location.href = "../../dashboard/dashboard.php";
        }

        function printPage() {
            try {
                // Prevent any form submission
                event.preventDefault();
                
                const reportContainer = document.querySelector('.report');
                
                if (!reportContainer) {
                    console.error("Report container not found");
                    return;
                }
                
                // Add footer with timestamp if it doesn't exist
                if (!document.querySelector('.report-footer')) {
                    const footer = document.createElement('div');
                    footer.className = 'report-footer';
                    const now = new Date();
                    footer.innerHTML = `<p>Generated on: ${now.toLocaleDateString()} at ${now.toLocaleTimeString()}</p>`;
                    reportContainer.appendChild(footer);
                }

                // Print the page without any form submission
                window.print();
            } catch (error) {
                console.error("Error in print function:", error);
            }
            
            // Important: return false to prevent any form submission
            return false;
        }
    </script>
</body>

</html>