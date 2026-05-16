<?php
// transport-list.php

// Include the database connection file
require_once('../../../../server/config/config.php');

// Function to format ID
function formatTransportId($id) {
    $year = date("Y"); // Current year
    return "T-" . $year . "-" . str_pad($id, 4, "0", STR_PAD_LEFT); // Format: T-YYYY-XXXX
}

// Fetch all transport records
$stmt = $pdo->query("SELECT t.*, c.name AS city_name 
                      FROM transport t 
                      LEFT JOIN city c ON t.city_id = c.id");
$transports = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transport List</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body class="p-4 md:p-6">
    <div class="max-w-6xl mx-auto bg-gray-100 rounded-xl shadow-lg p-6 md:p-8">
        <!-- Dashboard Button -->
        <div class="mb-6">
    <a href="index.php" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-200 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
        <i class="fas fa-bus mr-2"></i> Transport
    </a>
</div>


        <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-6 text-center">Transport List</h2>

        <!-- Transport List Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full bg-white rounded-lg overflow-hidden">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-left">ID</th>
                        <th class="px-4 py-3 text-left">Transport Name</th>
                        <th class="px-4 py-3 text-left">Transporter Name</th>
                        <th class="px-4 py-3 text-left">Primary Cell No</th>
                        <th class="px-4 py-3 text-left">Secondary Cell No</th>
                        <th class="px-4 py-3 text-left">City</th>
                        <th class="px-4 py-3 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (count($transports) > 0) : ?>
                        <?php foreach ($transports as $transport) : ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3"><?= formatTransportId($transport['id']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($transport['transport_name']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($transport['transporter_name']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($transport['primary_cell_no']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($transport['secondary_cell_no']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($transport['city_name']) ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <!-- View Icon -->
                                        <a href="view-transport.php?id=<?= $transport['id'] ?>" class="text-blue-500 hover:text-blue-700">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <!-- Edit Icon -->
                                        <a href="edit-transport.php?id=<?= $transport['id'] ?>" class="text-green-500 hover:text-green-700">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <!-- Delete Icon -->
                                        <a href="delete-transport.php?id=<?= $transport['id'] ?>" class="text-red-500 hover:text-red-700 delete-btn">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="7" class="px-4 py-3 text-center text-gray-500">No records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Handle delete button clicks
    document.querySelectorAll('.delete-btn').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault(); // Prevent the default link behavior

            const deleteUrl = this.getAttribute('href'); // Get the delete URL

            Swal.fire({
                title: 'Are you sure?',
                text: 'You are about to delete this transport record. This action cannot be undone!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Send a fetch request to delete the record
                    fetch(deleteUrl)
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                // Show success message
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: data.message,
                                    showConfirmButton: false,
                                    timer: 1500 // Auto-close after 1.5 seconds
                                }).then(() => {
                                    // Redirect to transport list page
                                    window.location.href = 'transport_list.php';
                                });
                            } else {
                                // Show error message
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: data.message,
                                    showConfirmButton: true
                                });
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'An error occurred while deleting the record.',
                                showConfirmButton: true
                            });
                        });
                }
            });
        });
    });
</script>
</body>

</html>