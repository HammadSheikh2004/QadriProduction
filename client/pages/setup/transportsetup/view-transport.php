<?php
// view-transport.php

// Include the database connection file
require_once('../../../../server/config/config.php');

// Fetch transport details
$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT t.*, c.name AS city_name 
                        FROM transport t 
                        JOIN city c ON t.city_id = c.id 
                        WHERE t.id = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();
$transport = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transport) {
    die("Transport record not found.");
}
// Function to format ID
function formatTransportId($id) {
    $year = date("Y"); // Current year
    return "T-" . $year . "-" . str_pad($id, 4, "0", STR_PAD_LEFT); // Format: T-YYYY-XXXX
}

$transports = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Transport</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="p-4 md:p-6">
    <div class="max-w-4xl mx-auto bg-gray-100 rounded-xl shadow-lg p-6 md:p-8">
        <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-6 text-center">View Transport</h2>

        <form>
            <div class="space-y-6 ">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Transport ID</label>
                        <div class="relative">
                            <input type="text" value="<?= formatTransportId($transport['id']) ?>" readonly
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all bg-gray-100">
                        </div>
                    </div>

                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Transport Name</label>
                        <div class="relative">
                            <input type="text" value="<?= htmlspecialchars($transport['transport_name']) ?>" readonly
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all bg-gray-100">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Transporter Name</label>
                        <div class="relative">
                            <input type="text" value="<?= htmlspecialchars($transport['transporter_name']) ?>" readonly
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all bg-gray-100">
                        </div>
                    </div>

                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Primary Cell No</label>
                        <div class="relative">
                            <input type="text" value="<?= htmlspecialchars($transport['primary_cell_no']) ?>" readonly
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all bg-gray-100">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Secondary Cell No</label>
                        <div class="relative">
                            <input type="text" value="<?= htmlspecialchars($transport['secondary_cell_no']) ?>" readonly
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all bg-gray-100">
                        </div>
                    </div>

                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-1">City</label>
                        <div class="relative">
                            <input type="text" value="<?= htmlspecialchars($transport['city_name']) ?>" readonly
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all bg-gray-100">
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                    <div class="relative">
                        <textarea readonly
                            class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all bg-gray-100"><?= htmlspecialchars($transport['address']) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="pt-4 text-center">
                <a href="transport_list.php" class="px-8 py-3 bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium rounded-lg transition-colors duration-200 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 text-center">
                    Back to List
                </a>
            </div>
        </form>
    </div>
</body>

</html>



