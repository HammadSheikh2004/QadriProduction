<?php
require_once('../../config/config.php');
header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $pdo->beginTransaction();
    
    // Create sale invoice
    $sql = "INSERT INTO sale_invoice (
                bill_no, customer_id, business_name, sale_man_id, 
                total_bill, discount_amount, net_amount, cash_paid,
                created_at, date
            ) VALUES (
                :bill_no, :customer_id, :business_name, :sale_man_id,
                :total_bill, :discount_amount, :net_amount, :cash_paid,
                :created_at, NOW()
            )";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'bill_no' => $data['bill_no'],
        'customer_id' => $data['customer_id'],
        'business_name' => $data['business_name'],
        'sale_man_id' => $data['sale_man_id'],
        'total_bill' => $data['total_bill'],
        'discount_amount' => $data['discount_amount'],
        'net_amount' => $data['net_amount'],
        'cash_paid' => $data['cash_paid'],
        'created_at' => $data['invoice_date'] ?? date('Y-m-d') // Use provided date or current date
    ]);
    
    $invoiceId = $pdo->lastInsertId();
    
    // Insert invoice items
    $sql = "INSERT INTO invoice_items (
        invoice_id, product_id, product_name, unit, pcs, tp, 
        discount_rs, net_value
    ) VALUES (
        :invoice_id, :product_id, :product_name, :unit, :pcs, :tp, 
        :discount_rs, :net_value
    )";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($data['items'] as $item) {
        $stmt->execute([
            'invoice_id' => $invoiceId,
            'product_id' => $item['product_id'],
            'product_name' => $item['product_name'],
            'unit' => $item['unit'],
            'pcs' => $item['pcs'],
            'tp' => $item['tp'],
            'discount_rs' => $item['discount_rs'],
            'net_value' => $item['net_value']
        ]);
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Invoice created successfully']);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
