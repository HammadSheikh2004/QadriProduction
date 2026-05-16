<?php
require_once('../../../../server/config/config.php');

if (!isset($_GET['bill_no'])) {
    echo json_encode(['error' => 'Bill number is required']);
    exit;
}

try {
    $billNo = $_GET['bill_no'];
    
    // Fetch invoice details
    $query = "SELECT si.*, cd.business_name, cd.address, cd.primary_cell_no as cell_no,
                     t.transport_name, w.name as warehouse_name, e.first_name as sale_man_name
              FROM sale_invoice si
              LEFT JOIN customers_details cd ON si.customer_id = cd.customer_id
              LEFT JOIN transport t ON si.transport_id = t.id
              LEFT JOIN warehouse w ON si.warehouse_id = w.id
              LEFT JOIN employees e ON si.sale_man_id = e.id
              WHERE si.bill_no = ?";
              
    $stmt = $pdo->prepare($query);
    $stmt->execute([$billNo]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$invoice) {
        echo json_encode(['error' => 'Invoice not found']);
        exit;
    }

    // Fetch invoice items
    $itemsQuery = "SELECT ii.*, p.name as product_name, p.code as product_code
                   FROM invoice_items ii
                   LEFT JOIN products p ON ii.product_id = p.id
                   WHERE ii.invoice_id = ?";
                   
    $stmt = $pdo->prepare($itemsQuery);
    $stmt->execute([$invoice['id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Combine invoice and items
    $invoice['items'] = $items;

    echo json_encode($invoice);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
