<?php
require_once('../../../../server/config/config.php');

// Delete functionality
if (isset($_POST['delete_invoice'])) {
    $invoice_id = $_POST['invoice_id'];
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Delete invoice items first
        $stmt = $pdo->prepare("DELETE FROM purchase_item_invoice WHERE invoice_id = ?");
        $stmt->execute([$invoice_id]);
        
        // Then delete the invoice
        $stmt = $pdo->prepare("DELETE FROM purchase_invoice WHERE id = ?");
        $stmt->execute([$invoice_id]);
        
        $pdo->commit();
        $success_message = "Invoice deleted successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Error deleting invoice: " . $e->getMessage();
    }
}

// Fetch all invoices with vendor details
$query = "SELECT pi.*, v.Firm as vendor_name 
          FROM purchase_invoice pi 
          LEFT JOIN vendors v ON pi.vendor_id = v.id 
          ORDER BY pi.date DESC";
$invoices = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Fetch company settings
$companySettings = $pdo->query("SELECT * FROM company_settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$logoPath = "../../../../server/company_files/logo/" . ($companySettings['company_logo'] ?? 'default_logo.png');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Invoice List</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Header with navigation -->
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Purchase Invoice List</h1>
            <div class="space-x-4">
                <a href="../../dashboard/dashboard.php" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    Back to Dashboard
                </a>
                <a href="index.php" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                    Create New Invoice
                </a>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white shadow-md rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bill No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vendor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Bill</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Net Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($invoices as $invoice): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo $invoice['bill_no']; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('d-m-Y', strtotime($invoice['date'])); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo $invoice['vendor_name']; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">Rs. <?php echo number_format($invoice['total_bill'], 2); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">Rs. <?php echo number_format($invoice['net_amount'], 2); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap space-x-2">
                            <a href="bill.php?bill_no=<?php echo $invoice['bill_no']; ?>" 
                               class="inline-block bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600">
                                View
                            </a>
                            <a href="edit.php?id=<?php echo $invoice['id']; ?>" 
                               class="inline-block bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600">
                                Edit
                            </a>
                            <button onclick="printInvoice(<?php echo $invoice['bill_no']; ?>)" 
                                    class="bg-purple-500 text-white px-3 py-1 rounded hover:bg-purple-600">
                                Print
                            </button>
                            <button onclick="deleteInvoice(<?php echo $invoice['id']; ?>)" 
                                    class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600">
                                Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- JavaScript for delete confirmation and messages -->
    <script>
        function deleteInvoice(invoiceId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="delete_invoice" value="1">
                        <input type="hidden" name="invoice_id" value="${invoiceId}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        function printInvoice(billNo) {
            const win = window.open(`print_view.php?bill_no=${billNo}`, '_blank');
            if (win) {
                win.focus();
            } else {
                alert('Please allow popups to print invoices');
            }
        }

        // Show success/error messages using SweetAlert
        <?php if (isset($success_message)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: '<?php echo $success_message; ?>'
            });
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?php echo $error_message; ?>'
            });
        <?php endif; ?>
    </script>
</body>
</html>
