<?php
require_once('../../../../server/config/config.php');
date_default_timezone_set('Asia/Karachi'); // Set timezone to Pakistan


// Function to get stock details
function getStockReport($pdo, $filters)
{
    $from_date = $filters['from_date'] ?? null;
    $to_date = $filters['to_date'] ?? null;
    $previous_date = date('Y-m-d', strtotime($from_date . ' -1 day'));

    // Initialize stock report
    $stock_report = [];
    $products = [];
    // Fetch products with packing
    $sql = "SELECT id, name, openingqty, pprice, opprice, packing FROM products";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $products = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $products[$row['id']] = $row;
    }

    foreach ($products as $product_id => $product) {
        // Calculate soft opening (balance as of previous date)
        $sql = "SELECT 
                (
                    ? + -- opening quantity
                    COALESCE((
                        SELECT SUM(pii.ctn * pii.packing + pii.doz * 12 + pii.pcs)
                        FROM purchase_item_invoice pii
                        INNER JOIN purchase_invoice pi ON pii.invoice_id = pi.id
                        WHERE pii.product_id = ? AND pi.date <= ?
                    ), 0) - 
                    COALESCE((
                        SELECT SUM(ii.ctn * ii.packing + ii.doz * 12 + ii.pcs)
                        FROM invoice_items ii
                        INNER JOIN sale_invoice si ON ii.invoice_id = si.id
                        WHERE ii.product_id = ? AND si.date <= ?
                    ), 0) +
                    COALESCE((
                        SELECT SUM(sri.ctn * sri.packing + sri.doz * 12 + sri.pcs)
                        FROM salereturn_invoice_items sri
                        INNER JOIN salereturn_invoice sr ON sri.invoice_id = sr.id
                        WHERE sri.product_id = ? AND sr.date <= ?
                    ), 0) -
                    COALESCE((
                        SELECT SUM(piri.ctn * piri.packing + piri.doz * 12 + piri.pcs)
                        FROM purchase_invoice_return_items piri
                        INNER JOIN purchase_invoice_return pir ON piri.invoice_id = pir.id
                        WHERE piri.product_id = ? AND pir.date <= ?
                    ), 0)
                ) as soft_opening";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $product['openingqty'],
            $product_id,
            $previous_date,
            $product_id,
            $previous_date,
            $product_id,
            $previous_date,
            $product_id,
            $previous_date
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $soft_opening = (int) $row['soft_opening'];

        // Fetch sales with proper join
        $sql = "SELECT SUM(ii.ctn * ii.packing + ii.doz * 12 + ii.pcs) as total 
                FROM invoice_items ii
                INNER JOIN sale_invoice si ON ii.invoice_id = si.id
                WHERE ii.product_id = ? AND si.date BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id, $from_date, $to_date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $sale = (int) $row['total'] ?? 0;

        // Fetch purchases with proper join
        $sql = "SELECT SUM(pii.ctn * pii.packing + pii.doz * 12 + pii.pcs) as total 
                FROM purchase_item_invoice pii
                INNER JOIN purchase_invoice pi ON pii.invoice_id = pi.id
                WHERE pii.product_id = ? AND pi.date BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id, $from_date, $to_date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $purchase = (int) $row['total'] ?? 0;

        // Fetch sale returns with proper join
        $sql = "SELECT SUM(sri.ctn * sri.packing + sri.doz * 12 + sri.pcs) as total 
                FROM salereturn_invoice_items sri
                INNER JOIN salereturn_invoice sr ON sri.invoice_id = sr.id
                WHERE sri.product_id = ? AND sr.date BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id, $from_date, $to_date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $sale_return = (int) $row['total'] ?? 0;

        // Fetch purchase returns with proper join
        $sql = "SELECT SUM(piri.ctn * piri.packing + piri.doz * 12 + piri.pcs) as total 
                FROM purchase_invoice_return_items piri
                INNER JOIN purchase_invoice_return pir ON piri.invoice_id = pir.id
                WHERE piri.product_id = ? AND pir.date BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id, $from_date, $to_date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $purchase_return = (int) $row['total'] ?? 0;

        // Calculate balance using soft opening instead of opening quantity
        $balance = $soft_opening + $purchase - $sale + $sale_return - $purchase_return;

        // Calculate average rate
        $average_rate = ($product['pprice'] + $product['opprice']) / 2;

        // Calculate amount
        $amount = $average_rate * $balance;

        // Calculate total pieces for all transactions
        $sql = "SELECT (
            COALESCE((
                SELECT SUM(pcs)
                FROM purchase_item_invoice pii
                INNER JOIN purchase_invoice pi ON pii.invoice_id = pi.id
                WHERE pii.product_id = ? AND pi.date <= ?
            ), 0) - 
            COALESCE((
                SELECT SUM(pcs)
                FROM invoice_items ii
                INNER JOIN sale_invoice si ON ii.invoice_id = si.id
                WHERE ii.product_id = ? AND si.date <= ?
            ), 0) +
            COALESCE((
                SELECT SUM(pcs)
                FROM salereturn_invoice_items sri
                INNER JOIN salereturn_invoice sr ON sri.invoice_id = sr.id
                WHERE sri.product_id = ? AND sr.date <= ?
            ), 0) -
            COALESCE((
                SELECT SUM(pcs)
                FROM purchase_invoice_return_items piri
                INNER JOIN purchase_invoice_return pir ON piri.invoice_id = pir.id
                WHERE piri.product_id = ? AND pir.date <= ?
            ), 0)
        ) as total_pieces";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $product_id, $to_date,
            $product_id, $to_date,
            $product_id, $to_date,
            $product_id, $to_date
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $total_pieces = (int) $row['total_pieces'];

        // Calculate CTN by dividing balance by product's packing
        $packing = $product['packing'] > 0 ? $product['packing'] : 1; // Default to 1 if packing is 0 or null
        $ctn = round($balance / $packing); // Round to nearest whole number

        $stock_report[] = [
            'item' => $product['name'],
            'soft_opening' => $soft_opening,
            'purchase' => $purchase,
            'sale' => $sale,
            'sale_return' => $sale_return,
            'purchase_return' => $purchase_return,
            'amount' => $amount,
            'ctn' => $ctn, // No number_format needed since it's now a whole number
            'balance' => $balance
        ];
    }

    return $stock_report;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate dates
    if (empty($_POST['from_date']) || empty($_POST['to_date'])) {
        echo "<script>alert('Both From Date and To Date are required!')</script>";
    } else {
        $from_date = date('Y-m-d', strtotime($_POST['from_date']));
        $to_date = date('Y-m-d', strtotime($_POST['to_date']));

        // Validate date range
        if ($from_date > $to_date) {
            echo "<script>alert('From Date cannot be greater than To Date!')</script>";
        } else {
            // Store filters in an array
            $filters = [
                'from_date' => $from_date,
                'to_date' => $to_date
            ];

            // Generate stock report
            $stock_report = getStockReport($pdo, $filters);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Hide unnecessary elements when printing */
        @media print {
            body * {
                visibility: hidden;
            }

            .print-only,
            .print-only * {
                visibility: visible;
            }

            .print-only {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }

            /* Remove URL from bottom of printed page */
            @page {
                margin-bottom: 0;
            }

            @page :first {
                margin-bottom: 0;
            }
        }
    </style>
</head>

<body class="bg-gray-100 min-h-screen flex flex-col items-center px-4">

    <div class="w-full max-w-6xl bg-white shadow-lg rounded-lg p-6 mt-6">
        <h1 class="font-semibold text-center text-2xl bg-blue-500 text-white py-3 rounded-lg mb-6">
            Item Wise Stock Report
        </h1>
        <div class="flex justify-between items-center mb-6 no-print">
            <a href="../../dashboard/dashboard.php"
                class="bg-gray-500 text-white px-6 py-2 rounded-md hover:bg-gray-600 transition-all">
                Back to Dashboard
            </a>
            <button onclick="printReport()"
                class="bg-blue-500 text-white px-6 py-2 rounded-md hover:bg-blue-600 transition-all">
                Print Report
            </button>
        </div>


        <form method="POST" class="flex flex-wrap justify-center gap-4 md:gap-6 no-print">
            <div class="w-full sm:w-[300px]">
                <label class="font-medium">From Date:</label>
                <input type="date" name="from_date"
                    value="<?= isset($_POST['from_date']) ? htmlspecialchars($_POST['from_date']) : '' ?>"
                    class="border border-gray-400 px-4 py-2 rounded-md w-full mt-1" required>
            </div>
            <div class="w-full sm:w-[300px]">
                <label class="font-medium">To Date:</label>
                <input type="date" name="to_date"
                    value="<?= isset($_POST['to_date']) ? htmlspecialchars($_POST['to_date']) : '' ?>"
                    class="border border-gray-400 px-4 py-2 rounded-md w-full mt-1" required>
            </div>
            <button type="submit"
                class="bg-blue-500 text-white px-6 py-2 rounded-md hover:bg-blue-600 transition-all self-end">
                Generate Report
            </button>
        </form>

        <?php if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($stock_report)): ?>
            <div class="mt-8 print-only">
                <div class="text-center mb-4">
                    <h2 class="text-lg font-semibold">Stock Item Report</h2>
                    <p class="text-sm text-gray-600">
                        Period: <?= date('d M Y', strtotime($from_date)) ?> to <?= date('d M Y', strtotime($to_date)) ?>
                    </p>
                    <p class="text-sm text-gray-500 mt-1">
                        Report Generated On: <?= date('d M Y H:i') ?> PKT
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse border border-gray-400 shadow-md rounded-lg">
                        <thead class="bg-gray-200">
                            <tr>
                                <th class="border border-gray-400 p-2 text-sm w-[20%]">Item</th>
                                <th class="border border-gray-400 p-2 text-sm w-[12%]">Soft Opening</th>
                                <th class="border border-gray-400 p-2 text-sm w-[12%]">Purchase</th>
                                <th class="border border-gray-400 p-2 text-sm w-[16%]">Sale</th>
                                <th class="border border-gray-400 p-2 text-sm w-[10%]">Sale Return</th>
                                <th class="border border-gray-400 p-2 text-sm w-[10%]">Purchase Return</th>
                                <th class="border border-gray-400 p-3 text-sm">Amount</th>
                                <th class="border border-gray-400 p-2 text-sm">Ctn</th>
                                <th class="border border-gray-400 p-2 text-sm w-[20%]">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stock_report as $item): ?>
                                <tr>
                                    <td class="border border-gray-400 p-2 text-sm"><?= htmlspecialchars($item['item']) ?></td>
                                    <td class="border border-gray-400 p-2 text-sm"><?= $item['soft_opening'] ?></td>
                                    <td class="border border-gray-400 p-2 text-sm"><?= $item['purchase'] ?></td>
                                    <td class="border border-gray-400 p-2 text-sm"><?= $item['sale'] ?></td>
                                    <td class="border border-gray-400 p-2 text-sm"><?= $item['sale_return'] ?></td>
                                    <td class="border border-gray-400 p-2 text-sm"><?= $item['purchase_return'] ?></td>
                                    <td class="border border-gray-400 p-3 text-sm"><?= $item['amount'] ?></td>
                                    <td class="border border-gray-400 p-2 text-sm"><?= $item['ctn'] ?></td>
                                    <td class="border border-gray-400 p-2 text-sm"><?= $item['balance'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php
                            // Calculate totals including CTN
                            $total_soft_opening = array_sum(array_column($stock_report, 'soft_opening'));
                            $total_purchase = array_sum(array_column($stock_report, 'purchase'));
                            $total_sale = array_sum(array_column($stock_report, 'sale'));
                            $total_sale_return = array_sum(array_column($stock_report, 'sale_return'));
                            $total_purchase_return = array_sum(array_column($stock_report, 'purchase_return'));
                            $total_amount = array_sum(array_column($stock_report, 'amount'));
                            $total_ctn = array_sum(array_column($stock_report, 'ctn')); // No need for special handling since values are already integers
                            $total_balance = array_sum(array_column($stock_report, 'balance'));
                            ?>
                            <tr class="bg-gray-100 font-bold">
                                <td class="border border-gray-400 p-2 text-sm">Grand Total</td>
                                <td class="border border-gray-400 p-2 text-sm"><?= $total_soft_opening ?></td>
                                <td class="border border-gray-400 p-2 text-sm"><?= $total_purchase ?></td>
                                <td class="border border-gray-400 p-2 text-sm"><?= $total_sale ?></td>
                                <td class="border border-gray-400 p-2 text-sm"><?= $total_sale_return ?></td>
                                <td class="border border-gray-400 p-2 text-sm"><?= $total_purchase_return ?></td>
                                <td class="border border-gray-400 p-3 text-sm"><?= $total_amount ?></td>
                                <td class="border border-gray-400 p-2 text-sm"><?= $total_ctn ?></td>
                                <td class="border border-gray-400 p-2 text-sm"><?= $total_balance ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <script>
        // Function to print the report
        function printReport() {
            window.print();
        }
    </script>
</body>

</html>