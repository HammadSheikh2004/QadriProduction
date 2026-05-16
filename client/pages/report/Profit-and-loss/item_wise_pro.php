<?php
include '../../../../server/config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON input']);
        exit;
    }

    $startDate = $data['dateFrom'] . ' 00:00:00';
    $endDate = $data['dateTo'] . ' 23:59:59';

    // Enhanced query to get comprehensive item-wise profit data
    $sql = "SELECT 
            i.product_name,
            SUM(
                CASE
                    WHEN i.unit = 'pcs' THEN i.pcs
                    WHEN i.unit = 'ctn' THEN i.pcs * p.packing
                    WHEN i.unit = 'doz' THEN i.pcs * 12
                    ELSE i.pcs
                END + (i.ctn * p.packing) + (i.doz * 12)
            ) AS total_qty,
            SUM(i.net_value) AS total_sales,
            p.pprice AS cost_price,
            SUM(i.net_value) - (SUM(
                CASE
                    WHEN i.unit = 'pcs' THEN i.pcs
                    WHEN i.unit = 'ctn' THEN i.pcs * p.packing
                    WHEN i.unit = 'doz' THEN i.pcs * 12
                    ELSE i.pcs
                END + (i.ctn * p.packing) + (i.doz * 12)
            ) * p.pprice) AS profit
        FROM invoice_items i
        LEFT JOIN products p ON i.product_name = p.name
        WHERE i.created_at BETWEEN :start AND :end
        GROUP BY i.product_name, p.pprice
        ORDER BY profit DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':start' => $startDate,
        ':end' => $endDate
    ]);

    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    $totalSales = 0;
    $totalCost = 0;
    $totalProfit = 0;
    $totalQty = 0;
    
    foreach ($items as &$item) {
        // Format numbers for display
        $item['total_sales_formatted'] = number_format($item['total_sales'], 2);
        $item['cost_price_formatted'] = number_format($item['cost_price'], 2);
        $item['profit_formatted'] = number_format($item['profit'], 2);
        
        // Calculate profit margin percentage
        $item['profit_margin'] = ($item['total_sales'] > 0) 
            ? number_format(($item['profit'] / $item['total_sales']) * 100, 2) 
            : 0;
            
        // Add to totals
        $totalSales += $item['total_sales'];
        $totalCost += ($item['total_qty'] * $item['cost_price']);
        $totalProfit += $item['profit'];
        $totalQty += $item['total_qty'];
    }

    // Return data as JSON
    echo json_encode([
        'status' => 'success',
        'dateFrom' => $data['dateFrom'],
        'dateTo' => $data['dateTo'],
        'items' => $items,
        'totals' => [
            'total_qty' => $totalQty,
            'total_sales' => number_format($totalSales, 2),
            'total_cost' => number_format($totalCost, 2),
            'total_profit' => number_format($totalProfit, 2),
            'overall_margin' => ($totalSales > 0) 
                ? number_format(($totalProfit / $totalSales) * 100, 2) 
                : 0
        ]
    ]);
    exit;
}
