<?php
require_once("../../../server/config/config.php");
header('Content-Type: application/json');

try {
    // Step 1: Fetch all records from invoice_hold
    $stmt = $pdo->query("SELECT * FROM invoice_hold");
    $invoiceHoldData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($invoiceHoldData)) {
        echo json_encode(["success" => false, "message" => "No records found in invoice_hold."]);
        exit;
    }

    // Step 2: Begin Transaction
    $pdo->beginTransaction();

    // Step 3: Prepare INSERT into invoice table
    $insertStmt = $pdo->prepare("
        INSERT INTO invoice 
        (client_name, invoice_disc, net_item_disc, pro_amount, net_amount, invoice_date) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    // Step 4: Insert each row from invoice_hold into invoice
    foreach ($invoiceHoldData as $row) {
        $insertStmt->execute([
            $row['client_name'],
            $row['invoice_disc'],
            $row['net_item_disc'],
            $row['pro_amount'],
            $row['net_amount'],
            $row['invoice_date']
        ]);
    }

    // Step 5: Clear invoice_hold
    $pdo->exec("DELETE FROM invoice_hold");

    // Step 6: Commit
    $pdo->commit();

    echo json_encode(["success" => true, "message" => "Data moved successfully."]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
