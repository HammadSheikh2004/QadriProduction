<?php
require_once('../../../../server/config/config.php');

if (!isset($_GET['id'])) {
    header('Location: list.php');
    exit;
}

$invoice_id = $_GET['id'];

// Fetch invoice data with vendor details
$stmt = $pdo->prepare("
    SELECT pir.*, v.Firm as vendor_name, v.Address as vendor_address, v.P_CellNo as vendor_cell,
           w.name as warehouse_name, t.transport_name,
           e.first_name as sale_man_name
    FROM purchase_invoice_return pir 
    LEFT JOIN vendors v ON pir.vendor_id = v.id 
    LEFT JOIN warehouse w ON pir.warehouse_id = w.id
    LEFT JOIN transport t ON pir.transport_id = t.id
    LEFT JOIN employees e ON pir.sale_man_id = e.id
    WHERE pir.id = ?
");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    header('Location: list.php');
    exit;
}

// Fetch invoice items with product details
$stmt = $pdo->prepare("
    SELECT piri.*, p.name as product_name, p.code as product_code
    FROM purchase_invoice_return_items piri
    LEFT JOIN products p ON piri.product_id = p.id
    WHERE piri.invoice_id = ?
");
$stmt->execute([$invoice_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Return Invoice #<?php echo $invoice['bill_no']; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Header with navigation -->
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Purchase Return Invoice #<?php echo $invoice['bill_no']; ?></h1>
            <div class="space-x-4">
                <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    Back to List
                </a>
                <button onclick="window.print()" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                    Print
                </button>
            </div>
        </div>

        <!-- Invoice Details -->
        <div class="bg-white shadow-md rounded-lg p-6 mb-6">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <h2 class="font-bold mb-2">Vendor Details</h2>
                    <p><span class="font-semibold">Name:</span> <?php echo htmlspecialchars($invoice['vendor_name']); ?></p>
                    <p><span class="font-semibold">Address:</span> <?php echo htmlspecialchars($invoice['vendor_address']); ?></p>
                    <p><span class="font-semibold">Contact:</span> <?php echo htmlspecialchars($invoice['vendor_cell']); ?></p>
                </div>
                <div>
                    <h2 class="font-bold mb-2">Invoice Details</h2>
                    <p><span class="font-semibold">Date:</span> <?php echo date('d-m-Y', strtotime($invoice['date'])); ?></p>
                    <p><span class="font-semibold">Bill No:</span> <?php echo $invoice['bill_no']; ?></p>
                    <p><span class="font-semibold">Warehouse:</span> <?php echo htmlspecialchars($invoice['warehouse_name']); ?></p>
                    <p><span class="font-semibold">Transport:</span> <?php echo htmlspecialchars($invoice['transport_name']); ?></p>
                    <p><span class="font-semibold">Sale Man:</span> <?php echo htmlspecialchars($invoice['sale_man_name']); ?></p>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <div class="bg-white shadow-md rounded-lg overflow-hidden mb-6">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left">Product</th>
                        <th class="px-4 py-2 text-center">Unit</th>
                        <th class="px-4 py-2 text-center">Ctn</th>
                        <th class="px-4 py-2 text-center">Doz</th>
                        <th class="px-4 py-2 text-center">Pcs</th>
                        <th class="px-4 py-2 text-right">Price</th>
                        <th class="px-4 py-2 text-right">Amount</th>
                        <th class="px-4 py-2 text-right">Discount</th>
                        <th class="px-4 py-2 text-right">Net Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="px-4 py-2">
                            <div class="font-semibold"><?php echo htmlspecialchars($item['product_name']); ?></div>
                            <div class="text-sm text-gray-600"><?php echo htmlspecialchars($item['product_code']); ?></div>
                        </td>
                        <td class="px-4 py-2 text-center"><?php echo htmlspecialchars($item['unit']); ?></td>
                        <td class="px-4 py-2 text-center"><?php echo $item['ctn']; ?></td>
                        <td class="px-4 py-2 text-center"><?php echo $item['doz']; ?></td>
                        <td class="px-4 py-2 text-center"><?php echo $item['pcs']; ?></td>
                        <td class="px-4 py-2 text-right"><?php echo number_format($item['pprice'], 2); ?></td>
                        <td class="px-4 py-2 text-right">
                            <?php 
                            // Calculate amount
                            $amount = (($item['ctn'] * ($item['packing'] ?? 1)) + 
                                     ($item['doz'] * 12) + 
                                     $item['pcs']) * $item['pprice'];
                            echo number_format($amount, 2); 
                            ?>
                        </td>
                        <td class="px-4 py-2 text-right"><?php echo number_format($item['discount_rs'], 2); ?></td>
                        <td class="px-4 py-2 text-right"><?php echo number_format($item['net_value'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="6" class="px-4 py-2 text-right font-semibold">Total:</td>
                        <td class="px-4 py-2 text-right"><?php echo number_format($invoice['total_bill'], 2); ?></td>
                        <td class="px-4 py-2 text-right"><?php echo number_format($invoice['discount_amount'], 2); ?></td>
                        <td class="px-4 py-2 text-right"><?php echo number_format($invoice['net_amount'], 2); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Payment Details -->
        <div class="bg-white shadow-md rounded-lg p-6">
            <h2 class="font-bold mb-4">Payment Details</h2>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p><span class="font-semibold">Total Bill:</span> Rs. <?php echo number_format($invoice['total_bill'], 2); ?></p>
                    <p><span class="font-semibold">Discount:</span> Rs. <?php echo number_format($invoice['discount_amount'], 2); ?></p>
                    <p><span class="font-semibold">Cash Paid:</span> Rs. <?php echo number_format($invoice['cash_paid'], 2); ?></p>
                    <p><span class="font-semibold">Net Amount:</span> Rs. <?php echo number_format($invoice['net_amount'], 2); ?></p>
                </div>
                <div>
                    <?php if ($invoice['remarks']): ?>
                    <p><span class="font-semibold">Remarks:</span> <?php echo htmlspecialchars($invoice['remarks']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            .container, .container * {
                visibility: visible;
            }
            .container {
                position: absolute;
                left: 0;
                top: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</body>
</html>
