<?php
session_start();
require_once '../../../../server/config/config.php';

// Fetch Sales Officers
$query = "SELECT employee_id, first_name FROM employees WHERE position LIKE '%Sales Officer%'";
$result = $pdo->query($query);

// Fetch Zones
$zoneQuery = "SELECT DISTINCT zone FROM customers_details WHERE zone IS NOT NULL ORDER BY zone";
$zoneResult = $pdo->query($zoneQuery);

// Using similar query structure as Customer Ledger
$customerQuery = "
    SELECT 
        cd.customer_id,
        cd.business_name,
        cd.address,
        cd.primary_cell_no,
        cd.zone,
        (
            SELECT COALESCE(SUM(bie.opening), 0)
            FROM balance_invoice_entries bie 
            WHERE bie.customer_id = cd.customer_id
        ) AS opening,
        (
            SELECT COALESCE(SUM(si.net_amount), 0)
            FROM sale_invoice si 
            WHERE si.customer_id = cd.customer_id
        ) AS net_amount,
        (
            SELECT COALESCE(SUM(rv.debit_amount), 0)
            FROM receive_voucher rv 
            WHERE rv.customer_id = cd.customer_id
        ) +
        (
            SELECT COALESCE(SUM(sri.net_amount), 0)
            FROM salereturn_invoice sri 
            WHERE sri.customer_id = cd.customer_id
        ) AS total_credit
    FROM customers_details cd
    WHERE EXISTS (
        SELECT 1 FROM sale_invoice si 
        WHERE si.customer_id = cd.customer_id
    )
    ORDER BY cd.business_name
";

$stmt = $pdo->prepare($customerQuery);
$stmt->execute();
$customers = [];

// Process results similar to Customer Ledger
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $customerId = $row['customer_id'];
    $row['balance'] = $row['opening'] + $row['net_amount'] - $row['total_credit'];
    // Only include customers with balance greater than 0
    if ($row['balance'] > 0) {
        $customers[$customerId] = $row;
    }
}

// Calculate total balance and opening only for customers with positive balance
$totalBalance = 0;
$totalOpening = 0;
foreach ($customers as $customer) {
    $totalBalance += $customer['balance'];
    $totalOpening += $customer['opening'];
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Despatch Report</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="current-date" id="currentDate"></div>
            <div class="print-salesman">Salesman: <span id="printSalesmanName"></span></div>
            <div class="print-zone">Zone: <span id="printZoneName"></span></div>
            <h1>RECOVERY&nbsp;SHEET</h1>
            <div class="stylish-line"></div>
        </div>
     
        <form>
            <div class="form-group">
                <label for="salesman">Salesman:</label>
                <select name="salesman" id="salesman" class="salesman-select" onchange="updateSelectedSalesman()">
                    <option value="">Select Salesman</option>
                    <?php
                        while($row = $result->fetch(PDO::FETCH_ASSOC)) {
                            echo "<option value='" . $row['employee_id'] . "'>" . $row['first_name'] . "</option>";
                        }
                    ?>
                </select>
                
                <label for="zone" class="zone-filter">Zone:</label>
                <select name="zone" id="zone" class="zone-filter" onchange="filterByZone()">
                    <option value="">All Zones</option>
                    <?php
                        while($zoneRow = $zoneResult->fetch(PDO::FETCH_ASSOC)) {
                            echo "<option value='" . htmlspecialchars($zoneRow['zone']) . "'>" . htmlspecialchars($zoneRow['zone']) . "</option>";
                        }
                    ?>
                </select>
                <span id="selectedSalesman" style="display: none;"></span>
            </div>
        </form>
    
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th class="sno">S No</th>
                        <th class="name-column">Customer Name</th>
                        <th class="address-column">Address</th>
                        <th class="phone-column">Cell</th>
                        <th class="opening-column">Opening Balance</th>
                        <th class="balance-column">Balance</th>
                        <th class="received-column">Received Amount</th>
                        <th class="signature">Signature</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $index = 1;
                    foreach($customers as $customer): 
                    ?>
                    <tr data-zone="<?= htmlspecialchars($customer['zone'] ?? '') ?>">
                        <td><?= $index ?></td>
                        <td class="name-column"><?= htmlspecialchars($customer['business_name'] ?? '') ?></td>
                        <td class="address-column"><?= htmlspecialchars($customer['address'] ?? '') ?></td>
                        <td class="phone-column"><?= htmlspecialchars($customer['primary_cell_no'] ?? '') ?></td>
                        <td class="opening-column"><?= number_format($customer['opening'], 2) ?></td>
                        <td class="balance-column"><?= number_format($customer['balance'], 2) ?></td>
                        <td class="received-column"></td>
                        <td class="signature"></td>
                    </tr>
                    <?php 
                    $index++;
                    endforeach; 
                    ?>
                    <tr class="total-row">
                        <td colspan="4">Total</td>
                        <td id="total-opening"><?= number_format($totalOpening, 2) ?></td>
                        <td id="total-balance"><?= number_format($totalBalance, 2) ?></td>
                        <td id="total-received"></td>
                        <td colspan="2" id="sign"></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
    </div>
   
    <button class="print-btn" onclick="window.print()">Print Sheet</button>
    <a href="../../dashboard/dashboard.php" class="back-btn">Back to Dashboard</a>

    <script src="script.js"></script>
    <?php $pdo = null; ?>
</body>
</html>

