<?php
require_once('../../../../server/config/config.php');

// Delete functionality
if (isset($_POST['delete_return'])) {
    $return_id = $_POST['return_id'];
    try {
        $pdo->beginTransaction();
        
        // Delete return items first - using the correct table name
        $stmt = $pdo->prepare("DELETE FROM salereturn_invoice_items WHERE invoice_id = ?");
        $stmt->execute([$return_id]);
        
        // Then delete the return record - using the correct table name
        $stmt = $pdo->prepare("DELETE FROM salereturn_invoice WHERE id = ?");
        $stmt->execute([$return_id]);
        
        $pdo->commit();
        $success_message = "Return record deleted successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Error deleting return record: " . $e->getMessage();
    }
}

// Fetch all returns with customer details using correct table name
$query = "SELECT sr.*, COALESCE(sr.business_name, cd.business_name) as customer_name 
          FROM salereturn_invoice sr 
          LEFT JOIN customers_details cd ON sr.customer_id = cd.customer_id 
          ORDER BY sr.date DESC";
$returns = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sale Return List</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Header with navigation -->
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Sale Return List</h1>
            <div class="space-x-4">
                <a href="../../dashboard/dashboard.php" 
                   class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    Back to Dashboard
                </a>
                <a href="index.php" 
                   class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                    Create New Return
                </a>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white shadow-md rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Return No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Net Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($returns as $return): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo $return['bill_no']; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('d-m-Y', strtotime($return['date'])); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo $return['business_name']; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">Rs. <?php echo number_format($return['total_bill'], 2); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">Rs. <?php echo number_format($return['net_amount'], 2); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap space-x-2">
                            <a href="bill.php?bill_no=<?php echo $return['bill_no']; ?>" 
                               class="inline-block bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600">
                                View
                            </a>
                            <a href="edit.php?id=<?php echo $return['id']; ?>" 
                               class="inline-block bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600">
                                Edit
                            </a>
                            <button type="button" 
                                    onclick="confirmDelete(<?php echo $return['id']; ?>)" 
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

    <script>
        // Updated delete confirmation function
        function confirmDelete(returnId) {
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
                    // Create a form and submit it
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = ''; // Submit to same page
                    form.innerHTML = `
                        <input type="hidden" name="delete_return" value="1">
                        <input type="hidden" name="return_id" value="${returnId}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        // Success/Error messages
        <?php if (isset($success_message)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: <?php echo json_encode($success_message); ?>
            });
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: <?php echo json_encode($error_message); ?>
            });
        <?php endif; ?>
    </script>
</body>
</html>
