<?php
require_once('../../../../server/config/config.php');

// Get bill number from URL
$bill_no = $_GET['bill_no'] ?? 0;

// Fetch invoice details
$query = "SELECT pi.*, v.Firm as vendor_name, t.transport_name, w.name as warehouse_name,
          e.first_name as sale_man_name
          FROM purchase_invoice pi 
          LEFT JOIN vendors v ON pi.vendor_id = v.id 
          LEFT JOIN transport t ON pi.transport_id = t.id
          LEFT JOIN warehouse w ON pi.warehouse_id = w.id
          LEFT JOIN employees e ON pi.sale_man_id = e.id 
          WHERE pi.bill_no = ?";

$stmt = $pdo->prepare($query);
$stmt->execute([$bill_no]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch invoice items
$itemsQuery = "SELECT pii.*, p.id as product_code, p.name as product_name
              FROM purchase_item_invoice pii 
              LEFT JOIN products p ON pii.product_id = p.id
              WHERE pii.invoice_id = ?";

$stmt = $pdo->prepare($itemsQuery);
$stmt->execute([$invoice['id']]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch company settings
$companySettings = $pdo->query("SELECT * FROM company_settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$logoPath = "../../../../server/company_files/logo/" . ($companySettings['company_logo'] ?? 'default_logo.png');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Print Purchase Invoice #<?php echo $bill_no; ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f5f5f5; }
        .header { text-align: center; margin-bottom: 30px; }
        .details { margin-bottom: 20px; }
        .summary { margin-top: 20px; text-align: right; }
        @media print { 
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="<?php echo $logoPath; ?>" alt="Company Logo" style="max-width: 150px;">
        <h2><?php echo $companySettings['company_name']; ?></h2>
        <h3>Purchase Invoice #<?php echo $bill_no; ?></h3>
    </div>

    <div class="details" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <div>
            <p><strong>Date:</strong> <?php echo date('d-m-Y', strtotime($invoice['date'])); ?></p>
            <p><strong>Vendor:</strong> <?php echo $invoice['vendor_name']; ?></p>
            <p><strong>Transport:</strong> <?php echo $invoice['transport_name'] ?? '-'; ?></p>
            <p><strong>Warehouse:</strong> <?php echo $invoice['warehouse_name'] ?? '-'; ?></p>
        </div>
        <div>
            <p><strong>Bilty No:</strong> <?php echo $invoice['bilty_no'] ?? '-'; ?></p>
            <p><strong>Purchase Invoice:</strong> <?php echo $invoice['purchase_invoice_no'] ?? '-'; ?></p>
            <p><strong>Remarks:</strong> <?php echo $invoice['remarks'] ?? '-'; ?></p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Code</th>
                <th>Item Name</th>
                <th>Unit</th>
                <th>Packing</th>
                <th>Ctn</th>
                <th>Doz</th>
                <th>Pcs</th>
                <th>P.Price</th>
                <th>Amount</th>
                <th>Disc %</th>
                <th>Discount Rs</th>
                <th>Net Value</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $index => $item): ?>
            <tr>
                <td><?php echo $index + 1; ?></td>
                <td><?php echo $item['product_code']; ?></td>
                <td><?php echo $item['product_name']; ?></td>
                <td><?php echo $item['unit']; ?></td>
                <td><?php echo $item['packing']; ?></td>
                <td><?php echo $item['ctn'] ?: '0'; ?></td>
                <td><?php echo $item['doz'] ?: '0'; ?></td>
                <td><?php echo $item['pcs'] ?: '0'; ?></td>
                <td><?php echo number_format($item['pprice'], 2); ?></td>
                <td><?php echo number_format($item['ctn'] * $item['packing'] * $item['pprice'] + 
                                           $item['doz'] * $item['pprice'] * 12 + 
                                           $item['pcs'] * $item['pprice'], 2); ?></td>
                <td><?php echo $item['disc_percentage'] ?: '0'; ?></td>
                <td><?php echo number_format($item['discount_rs'], 2); ?></td>
                <td><?php echo number_format($item['net_value'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="summary">
        <p><strong>Total Bill:</strong> Rs. <?php echo number_format($invoice['total_bill'], 2); ?></p>
        <p><strong>Discount:</strong> Rs. <?php echo number_format($invoice['discount_amount'], 2); ?></p>
        <p><strong>Net Amount:</strong> Rs. <?php echo number_format($invoice['net_amount'], 2); ?></p>
    </div>

    <div style="margin-top: 50px; display: flex; justify-content: space-between;">
        <div style="border-top: 1px solid #000; width: 200px; text-align: center;">
            <p>Authorized Signature</p>
        </div>
        <div style="border-top: 1px solid #000; width: 200px; text-align: center;">
            <p>Customer Signature</p>
        </div>
    </div>

    <script>
        window.onload = () => window.print();
    </script>
</body>
</html>
