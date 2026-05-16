<?php
// Database connection
require_once('../../../../server/config/config.php');


// Function to get stock details
function getStockReport($pdo, $filters) {
    $from_date = $filters['from_date'] ?? null;
    $to_date = $filters['to_date'] ?? null;
    $category_search = $filters['category_search'] ?? '';
    $subcategory_search = $filters['subcategory_search'] ?? '';
    $previous_date = date('Y-m-d', strtotime($from_date . ' -1 day'));

    // Fetch products with category and subcategory filters
    $sql = "SELECT id, name, openingqty, pprice, opprice, category, sub_category FROM products";
    $where_conditions = [];
    $params = [];

    if (!empty($category_search)) {
        $where_conditions[] = "category LIKE ?";
        $params[] = "%$category_search%";
    }
    if (!empty($subcategory_search)) {
        $where_conditions[] = "sub_category LIKE ?";
        $params[] = "%$subcategory_search%";
    }

    if (!empty($where_conditions)) {
        $sql .= " WHERE " . implode(" AND ", $where_conditions);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $products[$row['id']] = [
            'name' => $row['name'],
            'openingqty' => $row['openingqty'],
            'pprice' => $row['pprice'], 
            'opprice' => $row['opprice'],
            'category' => $row['category'],
            'sub_category' => $row['sub_category']
        ];
    }

    // Initialize stock report grouped by category and subcategory
    $stock_report = [];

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
            $product_id, $previous_date,
            $product_id, $previous_date,
            $product_id, $previous_date,
            $product_id, $previous_date
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $soft_opening = (int)$row['soft_opening'];

        // Fetch sales with proper join
        $sql = "SELECT SUM(ii.ctn * ii.packing + ii.doz * 12 + ii.pcs) as total 
                FROM invoice_items ii
                INNER JOIN sale_invoice si ON ii.invoice_id = si.id
                WHERE ii.product_id = ? AND si.date BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id, $from_date, $to_date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $sale = (int)$row['total'] ?? 0;

        // Fetch purchases with proper join
        $sql = "SELECT SUM(pii.ctn * pii.packing + pii.doz * 12 + pii.pcs) as total 
                FROM purchase_item_invoice pii
                INNER JOIN purchase_invoice pi ON pii.invoice_id = pi.id
                WHERE pii.product_id = ? AND pi.date BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id, $from_date, $to_date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $purchase = (int)$row['total'] ?? 0;

        // Fetch sale returns with proper join
        $sql = "SELECT SUM(sri.ctn * sri.packing + sri.doz * 12 + sri.pcs) as total 
                FROM salereturn_invoice_items sri
                INNER JOIN salereturn_invoice sr ON sri.invoice_id = sr.id
                WHERE sri.product_id = ? AND sr.date BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id, $from_date, $to_date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $sale_return = (int)$row['total'] ?? 0;

        // Fetch purchase returns with proper join
        $sql = "SELECT SUM(piri.ctn * piri.packing + piri.doz * 12 + piri.pcs) as total 
                FROM purchase_invoice_return_items piri
                INNER JOIN purchase_invoice_return pir ON piri.invoice_id = pir.id
                WHERE piri.product_id = ? AND pir.date BETWEEN ? AND ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id, $from_date, $to_date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $purchase_return = (int)$row['total'] ?? 0;

        // Calculate balance using soft opening instead of opening quantity
        $balance = $soft_opening + $purchase - $sale + $sale_return - $purchase_return;

        // Calculate average rate and amount
        $average_rate = ($product['pprice'] + $product['opprice']) / 2;
        $amount = $average_rate * $balance;

        // Add to stock report grouped first by category then subcategory
        $category = $product['category'];
        $subcategory = $product['sub_category'];
        
        if (!isset($stock_report[$category])) {
            $stock_report[$category] = [];
        }
        if (!isset($stock_report[$category][$subcategory])) {
            $stock_report[$category][$subcategory] = [];
        }

        $stock_report[$category][$subcategory][] = [
            'item' => $product['name'],
            'soft_opening' => $soft_opening, // Changed from openingqty to calculated soft_opening
            'purchase' => $purchase,
            'sale' => $sale,
            'sale_return' => $sale_return,
            'purchase_return' => $purchase_return,
            'amount' => $amount,
            'balance' => $balance
        ];
    }

    return $stock_report;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $from_date = !empty($_POST['from_date']) ? date('Y-m-d', strtotime($_POST['from_date'])) : null;
    $to_date = !empty($_POST['to_date']) ? date('Y-m-d', strtotime($_POST['to_date'])) : null;
    $category_search = $_POST['category_search'] ?? '';
    $subcategory_search = $_POST['subcategory_search'] ?? '';

    $filters = [
        'from_date' => $from_date,
        'to_date' => $to_date,
        'category_search' => $category_search,
        'subcategory_search' => $subcategory_search
    ];

    $stock_report = getStockReport($pdo, $filters);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Stock Report</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        /* Hide unnecessary elements when printing */
        @media print {

            @media print {
            body * {
                visibility: hidden;
            }
            .print-only, .print-only * {
                visibility: visible;
            }
            .print-only {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
        }
            
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col items-center px-4 py-6">

    <div class="w-full max-w-6xl bg-white shadow-lg rounded-lg p-6">
        <h1 class="font-semibold text-center text-2xl bg-blue-500 text-white py-3 rounded-lg mb-6">
            Category Wise Stock Report
        </h1>
        <div class="flex justify-between items-center mb-6 no-print">
            <a href="../../dashboard/dashboard.php" class="bg-gray-500 text-white px-6 py-2 rounded-md hover:bg-gray-600 transition-all">
                Back to Dashboard
            </a>
            <button onclick="printReport()" class="bg-blue-500 text-white px-6 py-2 rounded-md hover:bg-blue-600 transition-all">
                Print Report
            </button>
        </div>
        <form method="POST" class="flex flex-wrap justify-center gap-4 md:gap-6 mb-6">
            <div class="w-full sm:w-[300px]">
                <label class="font-medium">Category:</label>
                <input type="text" name="category_search" 
                    value="<?= isset($_POST['category_search']) ? htmlspecialchars($_POST['category_search']) : '' ?>"
                    placeholder="Search by category" 
                    class="border border-gray-400 px-4 py-2 rounded-md w-full mt-1 focus:ring focus:ring-blue-300">
            </div>
            <div class="w-full sm:w-[300px]">
                <label class="font-medium">Sub Category:</label>
                <input type="text" name="subcategory_search" 
                    value="<?= isset($_POST['subcategory_search']) ? htmlspecialchars($_POST['subcategory_search']) : '' ?>"
                    placeholder="Search by sub category" 
                    class="border border-gray-400 px-4 py-2 rounded-md w-full mt-1 focus:ring focus:ring-blue-300">
            </div>
            <div class="w-full sm:w-[300px]">
                <label class="font-medium">From Date:</label>
                <input type="date" name="from_date" 
                    value="<?= isset($_POST['from_date']) ? htmlspecialchars($_POST['from_date']) : '' ?>"
                    class="border border-gray-400 px-4 py-2 rounded-md w-full mt-1 focus:ring focus:ring-blue-300" required>
            </div>
            <div class="w-full sm:w-[300px]">
                <label class="font-medium">To Date:</label>
                <input type="date" name="to_date" 
                    value="<?= isset($_POST['to_date']) ? htmlspecialchars($_POST['to_date']) : '' ?>"
                    class="border border-gray-400 px-4 py-2 rounded-md w-full mt-1 focus:ring focus:ring-blue-300" required>
            </div>
            <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-md hover:bg-blue-600 transition-all self-end">
                Generate Report
            </button>
        </form>

        <?php if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($stock_report)): ?>
            <div class="overflow-x-auto print-only">
                <?php if (!empty($_POST['category_search']) || !empty($_POST['subcategory_search'])): ?>
                    <div class="text-center mb-6">
                        <?php if (!empty($_POST['category_search'])): ?>
                            <h3 class="text-2xl font-bold text-[#1e3a8a] mb-2">
                                Category: <?= htmlspecialchars($_POST['category_search']) ?>
                            </h3>
                        <?php endif; ?>
                        <?php if (!empty($_POST['subcategory_search'])): ?>
                            <h3 class="text-xl font-bold text-blue-600">
                                Sub Category: <?= htmlspecialchars($_POST['subcategory_search']) ?>
                            </h3>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <table class="w-full border-collapse border border-gray-400 shadow-md rounded-lg">
                    <thead class="bg-gray-200">
                        <tr>
                            <?php if (empty($_POST['category_search'])): ?>
                                <th class="border border-gray-400 p-3 text-sm">Category</th>
                            <?php endif; ?>
                            <?php if (empty($_POST['subcategory_search'])): ?>
                                <th class="border border-gray-400 p-3 text-sm">Subcategory</th>
                            <?php endif; ?>
                            <th class="border border-gray-400 p-3 text-sm">Item</th>
                            <th class="border border-gray-400 p-3 text-sm">Soft Opening</th>
                            <th class="border border-gray-400 p-3 text-sm">Purchase</th>
                            <th class="border border-gray-400 p-3 text-sm">Sale</th>
                            <th class="border border-gray-400 p-3 text-sm">Sale Return</th>
                            <th class="border border-gray-400 p-3 text-sm">Purchase Return</th>
                            <th class="border border-gray-400 p-3 text-sm">Amount</th>
                            <th class="border border-gray-400 p-3 text-sm">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <?php foreach ($stock_report as $category => $subcategories): ?>
                            <?php 
                            $category_total_rows = 0;
                            foreach ($subcategories as $items) {
                                $category_total_rows += count($items);
                            }
                            $first_subcat = true;
                            ?>
                            
                            <?php foreach ($subcategories as $subcategory => $items): ?>
                                <?php foreach ($items as $index => $item): ?>
                                    <tr class="<?= $index % 2 == 0 ? 'bg-gray-100' : 'bg-white' ?> hover:bg-gray-200">
                                        <?php if (empty($_POST['category_search']) && $first_subcat && $index === 0): ?>
                                            <td class="border border-gray-400 p-3 text-sm font-bold text-[#1e3a8a]" rowspan="<?= $category_total_rows ?>">
                                                <?= $category ?>
                                            </td>
                                        <?php endif; ?>
                                        <?php if (empty($_POST['subcategory_search']) && $index === 0): ?>
                                            <td class="border border-gray-400 p-3 text-sm font-bold text-blue-600" rowspan="<?= count($items) ?>">
                                                <?= $subcategory ?>
                                            </td>
                                        <?php endif; ?>
                                        <td class="border border-gray-400 p-3 text-sm"><?= $item['item'] ?></td>
                                        <td class="border border-gray-400 p-3 text-sm"><?= $item['soft_opening'] ?></td>
                                        <td class="border border-gray-400 p-3 text-sm"><?= $item['purchase'] ?></td>
                                        <td class="border border-gray-400 p-3 text-sm"><?= $item['sale'] ?></td>
                                        <td class="border border-gray-400 p-3 text-sm"><?= $item['sale_return'] ?></td>
                                        <td class="border border-gray-400 p-3 text-sm"><?= $item['purchase_return'] ?></td>
                                        <td class="border border-gray-400 p-3 text-sm"><?= $item['amount'] ?></td>
                                        <td class="border border-gray-400 p-3 text-sm font-semibold"><?= $item['balance'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php $first_subcat = false; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
