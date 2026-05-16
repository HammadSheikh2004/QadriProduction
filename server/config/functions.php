<?php
// Database connection
include 'config.php';
?>


<?php
// functions.php

function logActivity($admin_id, $activity, $conn) {
    $sql = "INSERT INTO activity_log (admin_id, activity, timestamp) VALUES (:admin_id, :activity, NOW())";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
        $stmt->bindParam(':activity', $activity, PDO::PARAM_STR);
        $stmt->execute();
        unset($stmt);
    }
}
?>
<?php
// Email Notifications
function sendEmail($to, $subject, $message) {
    $headers = 'From: innova.tech213@gmail.com' . "\r\n" .
               'Reply-To: noreply@example.com' . "\r\n" .
               'X-Mailer: PHP/' . phpversion();
    mail($to, $subject, $message, $headers);
}
?>

<?php
include 'config.php'; // Include database connection
// Function to update the last activity timestamp of a user
function updateLastActivity($userId, $conn) {
    $stmt = $conn->prepare("UPDATE users SET last_activity = NOW() WHERE id = :id");
    $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
    $stmt->execute();
}

// Function to check if a user is online based on their last activity timestamp
function isUserOnline($last_activity) {
    // Assuming the user is online if their last activity was within the last 5 minutes
    return (time() - strtotime($last_activity)) < 300;
}
?>

<script>
    function editVoucher(id) {
        // Fetch the voucher details using AJAX (you need to implement the get_voucher.php to return voucher details)
        $.ajax({
            url: 'get_voucher.php',
            type: 'GET',
            data: { id: id },
            success: function(response) {
                var voucher = JSON.parse(response);
                $('#editVoucherId').val(voucher.id);
                $('#editAccountId').val(voucher.account_id);
                $('#editSubAccountId').val(voucher.sub_account_id);
                $('#editAccountNameId').val(voucher.account_name_id);
                $('#editBankAccountId').val(voucher.bank_account_id);
                $('#editModeOfPayment').val(voucher.mode_of_payment);
                $('#editDebitAmount').val(voucher.debit_amount);
                $('#editCreditAmount').val(voucher.credit_amount);
                $('#editSlipCheckNo').val(voucher.slip_check_no);
                $('#editDescription').val(voucher.description);
                $('#editDate').val(voucher.date);
                $('#editModal').modal('show');
            }
        });
    }

    $(document).ready(function() {
        $('#editForm').submit(function(event) {
            event.preventDefault();
            var id = $('#editVoucherId').val();
            var account_id = $('#editAccountId').val();
            var sub_account_id = $('#editSubAccountId').val();
            var account_name_id = $('#editAccountNameId').val();
            var bank_account_id = $('#editBankAccountId').val();
            var mode_of_payment = $('#editModeOfPayment').val();
            var debit_amount = $('#editDebitAmount').val();
            var credit_amount = $('#editCreditAmount').val();
            var slip_check_no = $('#editSlipCheckNo').val();
            var description = $('#editDescription').val();
            var date = $('#editDate').val();

            // Update the voucher using AJAX
            $.ajax({
                url: 'update_voucher.php',
                type: 'POST',
                data: {
                    id: id,
                    account_id: account_id,
                    sub_account_id: sub_account_id,
                    account_name_id: account_name_id,
                    bank_account_id: bank_account_id,
                    mode_of_payment: mode_of_payment,
                    debit_amount: debit_amount,
                    credit_amount: credit_amount,
                    slip_check_no: slip_check_no,
                    description: description,
                    date: date
                },
                success: function(response) {
                    // Close the modal and refresh the page or update the table row
                    $('#editModal').modal('hide');
                    location.reload();
                }
            });
        });
    });
</script>