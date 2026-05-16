<?php
session_start();
require_once('../../../../server/config/config.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #ece9e6, #ffffff);
            margin: 0;
            padding: 0;
        }
        .header {
            background-color: #2c3e50;
            color: white;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
        }
        .header a {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        .header a:hover {
            background-color: #0056b3;
        }
        .card-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            padding: 20px;
            justify-content: center;
        }
        .report-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 20px;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            width: 200px;
        }
        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }
        .report-card i {
            font-size: 40px;
            margin-bottom: 15px;
            color: #2c3e50;
        }
        .report-card h2 {
            font-size: 18px;
            margin-bottom: 10px;
            font-weight: 800;
            color: #2c3e50;
        }
        .report-card p {
            margin: 0;
            font-size: 14px;
            color: #7f8c8d;
        }
        .report-card a {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border-radius: 5px;
            text-decoration: none;
            margin-top: 15px;
            transition: background-color 0.3s;
        }
        .report-card a:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="header">
        <h1>Purchase Report</h1>
        <a href="../../dashboard/dashboard.php">Back to Dashboard</a> <!-- Back to Dashboard Button -->
    </div>

    <!-- Main Content -->
    <div class="card-container">
        <!-- Item-wise Purchase Report -->
        <div class="report-card">
            <i class="fas fa-boxes"></i>
            <h2>Item-wise Report</h2>
            <p>View purchase data by individual items.</p>
            <a href="item_wise_report.php"  target="blank">View Report</a>
        </div>

        <!-- Invoice-wise Purchase Report -->
        <div class="report-card">
            <i class="fas fa-file-invoice"></i>
            <h2>Invoice-wise Report</h2>
            <p>View purchase data by invoice numbers.</p>
            <a href="invoice_wise_report.php"  target="blank">View Report</a>
        </div>

        <!-- Category-wise Purchase Report -->
        <div class="report-card">
            <i class="fas fa-layer-group"></i>
            <h2>Category-wise Report</h2>
            <p>View purchase data by product categories.</p>
            <a href="category_wise_report.php" target="blank">View Report</a>
        </div>

        <!-- Supplier-wise Purchase Report -->
       
    </div>
</body>
</html>