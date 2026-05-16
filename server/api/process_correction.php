<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

// Validate input
if (!isset($_POST['original']) || !isset($_POST['corrected']) || !isset($_POST['correction_notes'])) {
    die(json_encode(['success' => false, 'message' => 'Missing required data']));
}

$original = $_POST['original'];
$corrected = $_POST['corrected'];
$correction_notes = $_POST['correction_notes'];

try {
    // Start transaction
    $conn->beginTransaction();

    // 1. Create a new journal voucher entry for the correction
    $correction_stmt = $conn->prepare("
        INSERT INTO journal_voucher (
            account_head_id, sub_account_id, account_id, 
            mode_of_payment, debit_amount, credit_amount,
            correction_notes, is_correction, date
        ) VALUES (
            :account_head, :sub_account, :account,
            :mode_payment, :debit, :credit,
            :correction_notes, 1, NOW()
        )
    ");

    // Insert the corrected entry
    $correction_stmt->execute([
        ':account_head' => $corrected['account_head'],
        ':sub_account' => $corrected['sub_account'],
        ':account' => $corrected['account'],
        ':mode_payment' => $corrected['mode_payment'],
        ':debit' => $corrected['debit'],
        ':credit' => $corrected['credit'],
        ':correction_notes' => $correction_notes
    ]);

    // Get the ID of the correction entry
    $correction_id = $conn->lastInsertId();

    // 2. Update the general ledger
    // First, reverse the original entry
    $reverse_stmt = $conn->prepare("
        INSERT INTO general_ledger (
            account_id, transaction_date, debit_amount, credit_amount,
            voucher_id, transaction_type, notes
        ) VALUES (
            :account_id, NOW(), :credit, :debit,
            :voucher_id, 'CORRECTION_REVERSE', :notes
        )
    ");

    $reverse_stmt->execute([
        ':account_id' => $original['account'],
        ':credit' => $original['credit'],
        ':debit' => $original['debit'],
        ':voucher_id' => $correction_id,
        ':notes' => "Reversal of original entry - " . $correction_notes
    ]);

    // Then, add the corrected entry
    $ledger_stmt = $conn->prepare("
        INSERT INTO general_ledger (
            account_id, transaction_date, debit_amount, credit_amount,
            voucher_id, transaction_type, notes
        ) VALUES (
            :account_id, NOW(), :debit, :credit,
            :voucher_id, 'CORRECTION', :notes
        )
    ");

    $ledger_stmt->execute([
        ':account_id' => $corrected['account'],
        ':debit' => $corrected['debit'],
        ':credit' => $corrected['credit'],
        ':voucher_id' => $correction_id,
        ':notes' => "Corrected entry - " . $correction_notes
    ]);

    // 3. Add reference to the original entry in the correction table
    $ref_stmt = $conn->prepare("
        INSERT INTO correction_references (
            original_voucher_id, correction_voucher_id, correction_date, correction_notes
        ) VALUES (
            :original_id, :correction_id, NOW(), :notes
        )
    ");

    $ref_stmt->execute([
        ':original_id' => $original['voucher_id'],
        ':correction_id' => $correction_id,
        ':notes' => $correction_notes
    ]);

    // Commit the transaction
    $conn->commit();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    // Rollback on error
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
