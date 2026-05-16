<?php
require_once('../../../../server/config/config.php');

// Get bill number from URL
$bill_no = $_GET['bill_no'] ?? null;
if (!$bill_no) {
    header('Location: list.php');
    exit;
}

// Fetch invoice data with corrected field names
$stmt = $pdo->prepare("
    SELECT pi.*, 
           v.Firm as vendor_firm,
           v.P_CellNo as vendor_phone,
           t.transport_name,
           w.name as warehouse_name,
           e.first_name as sale_man_name
    FROM purchase_invoice pi
    LEFT JOIN vendors v ON pi.vendor_id = v.id
    LEFT JOIN transport t ON pi.transport_id = t.id
    LEFT JOIN warehouse w ON pi.warehouse_id = w.id
    LEFT JOIN employees e ON pi.sale_man_id = e.id
    WHERE pi.bill_no = ?
");
$stmt->execute([$bill_no]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    header('Location: list.php');
    exit;
}

// Fetch invoice items
$stmt = $pdo->prepare("
    SELECT 
        pii.*,
        p.name as product_name, 
        p.code as product_code,
        (pii.pprice * (
            COALESCE(pii.ctn * COALESCE(pii.packing, 1), 0) + 
            COALESCE(pii.doz * 12, 0) + 
            COALESCE(pii.pcs, 0)
        )) as calculated_amount
    FROM purchase_item_invoice pii
    LEFT JOIN products p ON pii.product_id = p.id
    WHERE pii.invoice_id = ?
");
$stmt->execute([$invoice['id']]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Invoice #<?php echo $bill_no; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print {
                display: none;
            }
            .print-only {
                display: block;
            }
        }
    </style>
</head>
<body class="bg-gray-100 p-6">
    <!-- Navigation Buttons -->
    <div class="max-w-4xl mx-auto mb-6 flex justify-between no-print">
        <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
            Back to List
        </a>
        <button onclick="window.print()" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
            Print Invoice
        </button>
    </div>

    <!-- Invoice Content -->
    <div class="max-w-4xl mx-auto bg-white rounded-lg shadow-md p-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold">Purchase Invoice</h1>
            <p class="text-gray-600">Invoice #<?php echo $invoice['bill_no']; ?></p>
        </div>

        <!-- Vendor and Invoice Details -->
        <div class="grid grid-cols-2 gap-8 mb-8">
            <div>
                <h2 class="text-lg font-semibold mb-2">Vendor Details:</h2>
                <p class="text-gray-700"><?php echo $invoice['vendor_firm']; ?></p>
                <p class="text-gray-600"><?php echo $invoice['address']; ?></p>
                <p class="text-gray-600">Phone: <?php echo $invoice['vendor_phone']; ?></p>
            </div>
            <div class="text-right">
                <h2 class="text-lg font-semibold mb-2">Invoice Details:</h2>
                <p class="text-gray-600">Date: <?php echo date('d-m-Y', strtotime($invoice['date'])); ?></p>
                <p class="text-gray-600">Invoice Date: <?php echo date('d-m-Y', strtotime($invoice['inv_date'])); ?></p>
                <p class="text-gray-600">Purchase Invoice #: <?php echo $invoice['purchase_invoice_no']; ?></p>
            </div>
        </div>

        <!-- Additional Details -->
        <div class="grid grid-cols-2 gap-8 mb-8">
            <div>
                <p class="text-gray-600">Transport: <?php echo $invoice['transport_name']; ?></p>
                <p class="text-gray-600">Bilty No: <?php echo $invoice['bilty_no']; ?></p>
                <p class="text-gray-600">Warehouse: <?php echo $invoice['warehouse_name']; ?></p>
            </div>
            <div class="text-right">
                <p class="text-gray-600">Sale Man: <?php echo $invoice['sale_man_name']; ?></p>
            </div>
        </div>

        <!-- Items Table -->
        <table class="min-w-full mb-8">
            <thead>
                <tr class="bg-gray-50">
                    <th class="px-4 py-2 text-left">Item</th>
                    <th class="px-4 py-2 text-center">Unit</th>
                    <th class="px-4 py-2 text-center">Ctn</th>
                    <th class="px-4 py-2 text-center">Doz</th>
                    <th class="px-4 py-2 text-center">Pcs</th>
                    <th class="px-4 py-2 text-right">Price</th>
                    <th class="px-4 py-2 text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr class="border-b">
                    <td class="px-4 py-2">
                        <div class="font-semibold"><?php echo htmlspecialchars($item['product_name'] ?? ''); ?></div>
                        <div class="text-sm text-gray-600"><?php echo htmlspecialchars($item['product_code'] ?? ''); ?></div>
                    </td>
                    <td class="px-4 py-2 text-center"><?php echo htmlspecialchars($item['unit'] ?? ''); ?></td>
                    <td class="px-4 py-2 text-center"><?php echo htmlspecialchars($item['ctn'] ?? '0'); ?></td>
                    <td class="px-4 py-2 text-center"><?php echo htmlspecialchars($item['doz'] ?? '0'); ?></td>
                    <td class="px-4 py-2 text-center"><?php echo htmlspecialchars($item['pcs'] ?? '0'); ?></td>
                    <td class="px-4 py-2 text-right"><?php echo number_format($item['pprice'] ?? 0, 2); ?></td>
                    <td class="px-4 py-2 text-right"><?php echo number_format($item['calculated_amount'] ?? 0, 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Payment Summary -->
        <div class="border-t pt-4">
            <div class="flex justify-between mb-2">
                <span class="font-semibold">Total Bill:</span>
                <span>Rs. <?php echo number_format($invoice['total_bill'], 2); ?></span>
            </div>
            <div class="flex justify-between mb-2">
                <span class="font-semibold">Discount (<?php echo $invoice['discount_percentage']; ?>%):</span>
                <span>Rs. <?php echo number_format($invoice['discount_amount'], 2); ?></span>
            </div>
            <div class="flex justify-between mb-2">
                <span class="font-semibold">Cash Paid:</span>
                <span>Rs. <?php echo number_format($invoice['cash_paid'], 2); ?></span>
            </div>
            <div class="flex justify-between font-bold">
                <span>Net Amount:</span>
                <span>Rs. <?php echo number_format($invoice['net_amount'], 2); ?></span>
            </div>
        </div>

        <!-- Remarks -->
        <?php if (!empty($invoice['remarks'])): ?>
        <div class="mt-8 border-t pt-4">
            <h3 class="font-semibold mb-2">Remarks:</h3>
            <p class="text-gray-700"><?php echo $invoice['remarks']; ?></p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
