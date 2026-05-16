<?php
require_once("../../../server/config/config.php");
header('Content-Type: application/json');
$data = json_decode(file_get_contents("php://input"), true);

$clientName = $data['clientName'] ?? '';
$invoice_dics = $data['invoice_dics'] ?? '';
$net_invoice_dics = $data['net_invoice_dics'] ?? '';
$invoice_date = $data['invoice_date'] ?? '';

$product_price = $data['pro_amount'];

$discountAmount = 0;

if (strpos($invoice_dics, '%') !== false) {
    $percent = floatval(str_replace('%', '', $invoice_dics));
    $discountAmount = ($product_price * $percent) / 100;
} else {
    $discountAmount = floatval($invoice_dics);
}

$net_amount = $product_price - $discountAmount;

$net_amount = round($net_amount, 2);

if ($clientName && $invoice_dics && $net_invoice_dics && $invoice_date && $product_price) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO invoice_hold 
            (client_name, invoice_disc, net_item_disc, pro_amount ,net_amount, invoice_date) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $clientName,
            $invoice_dics,
            $net_invoice_dics,
            $product_price,
            $net_amount,
            $invoice_date
        ]);

        echo json_encode(["success" => true, "net_amount" => $net_amount]);
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Missing fields"]);
}
