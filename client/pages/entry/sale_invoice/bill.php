<?php
include '../../../../server/config/config.php';

if (isset($_GET['bill_no'])) {
    $billNo = $_GET['bill_no'];

    // Fetch bill details from sale_invoice
    $billQuery = $pdo->prepare("SELECT * FROM sale_invoice WHERE bill_no = :bill_no");
    $billQuery->bindParam(':bill_no', $billNo, PDO::PARAM_INT);
    $billQuery->execute();
    $bill = $billQuery->fetch(PDO::FETCH_ASSOC);

    // Fetch bill items from invoice_items
    $billItemsQuery = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = (SELECT id FROM sale_invoice WHERE bill_no = :bill_no)");
    $billItemsQuery->bindParam(':bill_no', $billNo, PDO::PARAM_INT);
    $billItemsQuery->execute();
    $billItems = $billItemsQuery->fetchAll(PDO::FETCH_ASSOC);

    if (!$bill) {
        die("<div style='text-align:center; font-size:18px; color:red;'>No bill found for Bill No: $billNo</div>");
    }
} else {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supermarket Bill</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            font-size: 14px;
            background: #f9f9f9;
            margin: 0;
            padding: 10px;
            text-align: center;
        }
        .receipt {
            max-width: 300px;
            margin: auto;
            padding: 10px;
            border: 2px solid #87CEFA; /* Light Sky Blue Border */
            border-radius: 5px;
            text-align: left;
            background: #fff;
            box-shadow: 2px 2px 8px rgba(135, 206, 250, 0.3);
        }
        .center {
            text-align: center;
        }
        .header {
            font-size: 18px;
            font-weight: bold;
            border-bottom: 2px solid #87CEFA;
            padding-bottom: 5px;
            margin-bottom: 10px;
            color: #333;
        }
        .info {
            margin-bottom: 10px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            border-bottom: 1px dashed #87CEFA;
            padding: 5px;
        }
        .total {
            font-weight: bold;
        }
        .print-button {
            margin-top: 15px;
            text-align: center;
            font-size: 14px;
            font-weight: bold;
        }
        @media print {
            .print-button {
                display: none; /* Hides print button when printing */
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header center">Supermarket Bill</div>
        <div class="info">
            <p><strong>Bill No:</strong> <?php echo $bill['bill_no']; ?></p>
            <p><strong>Date:</strong> <?php echo $bill['date']; ?></p>
            <p><strong>Customer:</strong> <?php echo $bill['business_name']; ?></p>
            <p><strong>Address:</strong> <?php echo $bill['address']; ?></p>
            <p><strong>Cell No:</strong> <?php echo $bill['cell_no']; ?></p>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($billItems as $index => $item): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo $item['product_name']; ?></td>
                        <td><?php echo $item['ctn'] . 'C ' . $item['doz'] . 'D ' . $item['pcs'] . 'P'; ?></td>
                        <td><?php echo $item['tp']; ?></td>
                        <td><?php echo $item['amount']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="info">
            <p class="total"><strong>Total:</strong> <?php echo $bill['total_bill']; ?></p>
            <p class="total"><strong>Discount:</strong> <?php echo $bill['discount_amount']; ?></p>
            <p class="total"><strong>Cash Paid:</strong> <?php echo $bill['cash_paid']; ?></p>
            <p class="total"><strong>Net Amount:</strong> <?php echo $bill['net_amount']; ?></p>
        </div>
    </div>
    <div class="print-button">
        <button onclick="window.print()">Print Bill</button>
    </div>
</body>
</html>
