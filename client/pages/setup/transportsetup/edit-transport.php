<?php
// Include the database connection file
require_once('../../../../server/config/config.php');

// Function to generate formatted ID
function generateFormattedId($id) {
    $year = date("Y"); // Current year
    return "T-" . $year . "-" . str_pad($id, 4, "0", STR_PAD_LEFT); // Format: T-YYYY-XXXX
}

// Fetch the transport record to edit
if (isset($_GET['id'])) {
    $transportId = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM transport WHERE id = :id");
    $stmt->bindParam(':id', $transportId);
    $stmt->execute();
    $transport = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transport) {
        die("Transport record not found.");
    }

    // Generate formatted ID
    $formattedId = generateFormattedId($transport['id']);
} else {
    die("Invalid request.");
}

// Handle form submission for updating the record
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $transportName = $_POST["transportName"];
    $transporterName = $_POST["transporterName"];
    $primaryCellNo = $_POST["primaryCellNo"];
    $secondaryCellNo = $_POST["secondaryCellNo"];
    $address = $_POST["address"];
    $cityId = !empty($_POST["cityId"]) ? $_POST["cityId"] : null;

    try {
        // Check if primary and secondary cell numbers are the same in the same record
        if ($primaryCellNo === $secondaryCellNo) {
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning!',
                        text: 'Primary and Secondary cell numbers cannot be the same.',
                        showConfirmButton: true
                    });
                });
            </script>";
        } else {
            // Check if primary or secondary cell numbers are already used in ANY record (excluding the current record)
            $stmt = $pdo->prepare("
                SELECT * FROM transport 
                WHERE (primary_cell_no = :primaryCellNo OR secondary_cell_no = :primaryCellNo OR primary_cell_no = :secondaryCellNo OR secondary_cell_no = :secondaryCellNo) 
                AND id != :id
            ");
            $stmt->bindParam(':primaryCellNo', $primaryCellNo);
            $stmt->bindParam(':secondaryCellNo', $secondaryCellNo);
            $stmt->bindParam(':id', $transportId);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                // If duplicate numbers are found in ANY record, show an error message
                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Warning!',
                            text: 'The phone number already exists in another record.',
                            showConfirmButton: true
                        });
                    });
                </script>";
            } else {
                // Update the transport record
                $stmt = $pdo->prepare("
                    UPDATE transport 
                    SET transport_name = :transportName, transporter_name = :transporterName, 
                        primary_cell_no = :primaryCellNo, secondary_cell_no = :secondaryCellNo, 
                        address = :address, city_id = :cityId 
                    WHERE id = :id
                ");
                $stmt->bindParam(':transportName', $transportName);
                $stmt->bindParam(':transporterName', $transporterName);
                $stmt->bindParam(':primaryCellNo', $primaryCellNo);
                $stmt->bindParam(':secondaryCellNo', $secondaryCellNo);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':cityId', $cityId);
                $stmt->bindParam(':id', $transportId);

                if ($stmt->execute()) {
                    // Show success message and redirect
                    echo "<script>
                        document.addEventListener('DOMContentLoaded', function() {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: 'Transport record updated successfully.',
                                showConfirmButton: true
                            }).then(function() {
                                window.location.href = 'transport_list.php';
                            });
                        });
                    </script>";
                } else {
                    echo "<script>
                        document.addEventListener('DOMContentLoaded', function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Failed to update transport record.',
                                showConfirmButton: true
                            });
                        });
                    </script>";
                }
            }
        }
    } catch (PDOException $e) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'An error occurred: " . addslashes($e->getMessage()) . "',
                    showConfirmButton: true
                });
            });
        </script>";
    }
}

// Fetch cities for dropdown
$cities = $pdo->query("SELECT * FROM city");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transport</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="p-4 md:p-6">
    <div class="max-w-4xl mx-auto bg-gray-100 rounded-xl shadow-lg">
        <div class="p-6 md:p-8">
            <!-- Transport List Button -->
            <div class="mb-6">
                <a href="transport_list.php" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-200 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <i class="fas fa-list mr-2"></i> Transport List
                </a>
            </div>

            <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-6 text-center">Edit Transport</h2>

            <form id="editTransportForm" method="POST" action="">
                <div class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Transport ID</label>
                            <div class="relative">
                                <input type="text" id="transportId" name="transportId" readonly
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all bg-gray-100"
                                    value="<?= $formattedId ?>">
                            </div>
                        </div>

                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Transport Name</label>
                            <div class="relative">
                                <input type="text" id="transportName" name="transportName" required
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all"
                                    value="<?= $transport['transport_name'] ?>">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Transporter Name</label>
                            <div class="relative">
                                <input type="text" id="transporterName" name="transporterName"
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all"
                                    value="<?= $transport['transporter_name'] ?>">
                            </div>
                        </div>

                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Primary Cell No</label>
                            <div class="relative">
                                <input type="tel" id="primaryCellNo" name="primaryCellNo"
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all"
                                    value="<?= $transport['primary_cell_no'] ?>" maxlength="16">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Secondary Cell No</label>
                            <div class="relative">
                                <input type="tel" id="secondaryCellNo" name="secondaryCellNo"
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all"
                                    value="<?= $transport['secondary_cell_no'] ?>" maxlength="16">
                            </div>
                        </div>

                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                            <div class="relative">
                                <input type="text" id="address" name="address"
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all"
                                    value="<?= $transport['address'] ?>">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">City</label>
                            <div class="relative">
                                <div class="flex justify-center items-center">
                                    <select id="cityId" name="cityId"
                                        class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all">
                                        <option value="">Select City</option>
                                        <?php while ($row = $cities->fetch(PDO::FETCH_ASSOC)) : ?>
                                            <option value="<?= $row['id'] ?>" <?= $row['id'] == $transport['city_id'] ? 'selected' : '' ?>>
                                                <?= $row['name'] ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <span class="flex justify-center items-center">
                                        <button type="button" onclick="showAddCityModal()"
                                            class="flex items-center justify-center bg-gray-300 mx-2 p-[7px] rounded-md">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round" stroke-linejoin="round"
                                                class="lucide lucide-plus">
                                                <path d="M5 12h14" />
                                                <path d="M12 5v14" />
                                            </svg>
                                        </button>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 text-center">
                        <button type="submit"
                            class="w-full md:w-auto px-8 py-3 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors duration-200 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 text-center">
                            Update
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Add City Modal -->
    <div id="addCityModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center">
        <div class="bg-white p-6 rounded-lg w-96">
            <h3 class="text-xl font-bold mb-4">Add New City</h3>
            <form id="addCityForm" method="POST" action="add_city.php">
                <input type="text" id="newCityName" name="newCityName"
                    class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all mb-4"
                    placeholder="Enter city name">
                <div class="flex justify-end">
                    <button type="button" onclick="hideAddCityModal()"
                        class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-lg mr-2">Cancel</button>
                    <button type="submit"
                        class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">Add</button>
                </div>
            </form>
        </div>
    </div>

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function showAddCityModal() {
            document.getElementById('addCityModal').classList.remove('hidden');
        }

        function hideAddCityModal() {
            document.getElementById('addCityModal').classList.add('hidden');
        }

        // Handle add city form submission
        document.getElementById('addCityForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('add_city.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'City added successfully!',
                        showConfirmButton: true
                    }).then(() => {
                        location.reload(); // Reload the page to update the dropdown
                    });
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning!',
                        text: 'Error: ' + data.message,
                        showConfirmButton: true
                    });
                }
            })
            .catch(error => console.error('Error:', error));
        });
       
    document.getElementById('editTransportForm').addEventListener('submit', function (e) {
        const primaryCellNo = document.getElementById('primaryCellNo').value;
        const secondaryCellNo = document.getElementById('secondaryCellNo').value;

        if (primaryCellNo === secondaryCellNo) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Warning!',
                text: 'Primary and Secondary cell numbers cannot be the same.',
                showConfirmButton: true
            });
        }
    });
</script>
</body>

</html>