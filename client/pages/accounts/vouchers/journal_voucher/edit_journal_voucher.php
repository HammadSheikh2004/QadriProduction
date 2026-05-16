<?php
require_once '../../../../server/config/config.php';

if (!isset($_GET['id'])) {
    echo "Error: No voucher ID provided.";
    exit;
}

$voucher_id = $_GET['id'];

// Fetch voucher details
$stmt = $pdo->prepare("SELECT * FROM journal_voucher WHERE id = ?");
$stmt->execute([$voucher_id]);
$voucher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$voucher) {
    echo "Error: Voucher not found.";
    exit;
}

// Handle form submission for updating voucher details
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $account_id = $_POST['account_id'];
    $sub_account_id = $_POST['sub_account_id'];
    $account_name_id = $_POST['account_name_id'];
    $bank_account_id = $_POST['bank_account_id'];
    $mode_of_payment = $_POST['mode_of_payment'];
    $debit_amount = $_POST['debit_amount'];
    $credit_amount = $_POST['credit_amount'];
    $slip_check_no = $_POST['slip_check_no'];
    $description = $_POST['description'];
    $date = $_POST['date'];

    $update_stmt = $pdo->prepare("UPDATE journal_voucher SET account_id = ?, sub_account_id = ?, account_name_id = ?, bank_account_id = ?, mode_of_payment = ?, debit_amount = ?, credit_amount = ?, slip_check_no = ?, description = ?, date = ? WHERE id = ?");
    $update_stmt->execute([$account_id, $sub_account_id, $account_name_id, $bank_account_id, $mode_of_payment, $debit_amount, $credit_amount, $slip_check_no, $description, $date, $voucher_id]);

    // Redirect after successful update
    header('Location: journal_voucher.php?success=2');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Journal Voucher</title>
    <link rel="stylesheet" href="styles.css">
    <!-- Bootstrap CSS -->
<link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<!-- jQuery and Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</head>
<body>
    <div class="container">
        <h1>Edit Journal Voucher</h1>
        <form method="POST" action="edit_journal_voucher.php?id=<?= htmlspecialchars($voucher_id) ?>">
            <label for="account_id">Account</label>
            <input type="text" name="account_id" id="account_id" value="<?= htmlspecialchars($voucher['account_id']) ?>" required>

            <label for="sub_account_id">Sub Account</label>
            <input type="text" name="sub_account_id" id="sub_account_id" value="<?= htmlspecialchars($voucher['sub_account_id']) ?>" required>

            <label for="account_name_id">Account Name</label>
            <input type="text" name="account_name_id" id="account_name_id" value="<?= htmlspecialchars($voucher['account_name_id']) ?>" required>

            <label for="bank_account_id">Bank Account</label>
            <input type="text" name="bank_account_id" id="bank_account_id" value="<?= htmlspecialchars($voucher['bank_account_id']) ?>">

            <label for="mode_of_payment">Mode of Payment</label>
            <input type="text" name="mode_of_payment" id="mode_of_payment" value="<?= htmlspecialchars($voucher['mode_of_payment']) ?>" required>

            <label for="debit_amount">Debit Amount</label>
            <input type="number" name="debit_amount" id="debit_amount" value="<?= htmlspecialchars($voucher['debit_amount']) ?>" required>

            <label for="credit_amount">Credit Amount</label>
            <input type="number" name="credit_amount" id="credit_amount" value="<?= htmlspecialchars($voucher['credit_amount']) ?>" required>

            <label for="slip_check_no">Slip/Check Number</label>
            <input type="text" name="slip_check_no" id="slip_check_no" value="<?= htmlspecialchars($voucher['slip_check_no']) ?>">

            <label for="description">Description</label>
            <textarea name="description" id="description" required><?= htmlspecialchars($voucher['description']) ?></textarea>

            <label for="date">Date</label>
            <input type="date" name="date" id="date" value="<?= htmlspecialchars($voucher['date']) ?>" required>

            <button type="submit" class="btn">Update</button>
            <a href="journal_voucher.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
    <!-- Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">Edit Journal Voucher</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <form id="editForm">
          <input type="hidden" id="editVoucherId">
          <div class="form-group">
            <label for="editAccountId">Account</label>
            <input type="text" class="form-control" id="editAccountId" required>
          </div>
          <div class="form-group">
            <label for="editSubAccountId">Sub Account</label>
            <input type="text" class="form-control" id="editSubAccountId" required>
          </div>
          <div class="form-group">
            <label for="editAccountNameId">Account Name</label>
            <input type="text" class="form-control" id="editAccountNameId" required>
          </div>
          <div class="form-group">
            <label for="editBankAccountId">Bank Account</label>
            <input type="text" class="form-control" id="editBankAccountId">
          </div>
          <div class="form-group">
            <label for="editModeOfPayment">Mode of Payment</label>
            <input type="text" class="form-control" id="editModeOfPayment" required>
          </div>
          <div class="form-group">
            <label for="editDebitAmount">Debit Amount</label>
            <input type="number" class="form-control" id="editDebitAmount" required>
          </div>
          <div class="form-group">
            <label for="editCreditAmount">Credit Amount</label>
            <input type="number" class="form-control" id="editCreditAmount" required>
          </div>
          <div class="form-group">
            <label for="editSlipCheckNo">Slip/Check Number</label>
            <input type="text" class="form-control" id="editSlipCheckNo">
          </div>
          <div class="form-group">
            <label for="editDescription">Description</label>
            <textarea class="form-control" id="editDescription" required></textarea>
          </div>
          <div class="form-group">
            <label for="editDate">Date</label>
            <input type="date" class="form-control" id="editDate" required>
          </div>
          <button type="submit" class="btn btn-primary">Update</button>
        </form>
      </div>
    </div>
  </div>
</div>
</body>
</html>