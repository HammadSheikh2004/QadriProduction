<?php
header('Content-Type: application/json');
error_reporting(0);

try {
    require_once '../../../../server/config/config.php';
    
    $query = "
    SELECT 
        p.name,
        COALESCE(
            p.openingqty + 
            COALESCE((
                SELECT SUM(
                    (pi.ctn * p.packing) + 
                    (pi.doz * 12) + 
                    pi.pcs
                )
                FROM purchase_item_invoice pi 
                WHERE pi.product_name = p.name
            ), 0) -
            COALESCE((
                SELECT SUM(
                    (pir.ctn * p.packing) + 
                    (pir.doz * 12) + 
                    pir.pcs
                )
                FROM purchase_invoice_return_items pir 
                WHERE pir.product_name = p.name
            ), 0) -
            COALESCE((
                SELECT SUM(
                    (ii.ctn * p.packing) + 
                    (ii.doz * 12) + 
                    ii.pcs
                )
                FROM invoice_items ii 
                WHERE ii.product_name = p.name
            ), 0) +
            COALESCE((
                SELECT SUM(
                    (sri.ctn * p.packing) + 
                    (sri.doz * 12) + 
                    sri.pcs
                )
                FROM salereturn_invoice_items sri 
                WHERE sri.product_name = p.name
            ), 0)
        , 0) as stock_qty,
        COALESCE(p.required_qty, 0) as required_qty
    FROM products p";
    
    $products = $pdo->query($query)->fetchAll();
    echo json_encode($products);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
?>