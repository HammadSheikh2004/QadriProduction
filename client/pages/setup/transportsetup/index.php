<?php
// Include the database connection file
require_once('../../../../server/config/config.php');

// Function to generate formatted ID
function generateFormattedId($pdo) {
    $year = date("Y"); // Current year
    $stmt = $pdo->query("SELECT MAX(id) as max_id FROM transport");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $lastId = $result['max_id'];

    if ($lastId) {
        $newNumber = $lastId + 1; // Increment the last ID
    } else {
        $newNumber = 1; // Start from 1 if no records exist
    }

    return "T-" . $year . "-" . str_pad($newNumber, 4, "0", STR_PAD_LEFT); // Format: T-YYYY-XXXX
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $transportName = $_POST["transportName"];
    $transporterName = $_POST["transporterName"];
    $primaryCellNo = $_POST["primaryCellNo"];
    $secondaryCellNo = !empty($_POST["secondaryCellNo"]) ? $_POST["secondaryCellNo"] : null; // Use null if secondaryCellNo is empty
    $address = $_POST["address"];
    $cityId = !empty($_POST["cityId"]) ? $_POST["cityId"] : null;

    try {
        // Check if primary and secondary numbers are the same in the same record
        if ($secondaryCellNo && $primaryCellNo === $secondaryCellNo) {
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning!',
                        text: 'Primary and Secondary cell numbers cannot be the same.',
                        showConfirmButton: true
                    }).then(function() {
                        // Repopulate form data from session storage
                        repopulateForm();
                    });
                });
            </script>";
        } else {
            // Check if primary or secondary cell numbers are already used in ANY record
            $sql = "
                SELECT 
                    CASE 
                        WHEN primary_cell_no = :primaryCellNo THEN 'primary'
                        WHEN secondary_cell_no = :primaryCellNo THEN 'secondary'
                        " . ($secondaryCellNo ? "WHEN primary_cell_no = :secondaryCellNo THEN 'primary'
                        WHEN secondary_cell_no = :secondaryCellNo THEN 'secondary'" : "") . "
                    END AS duplicate_type
                FROM transport 
                WHERE (primary_cell_no = :primaryCellNo OR secondary_cell_no = :primaryCellNo" . ($secondaryCellNo ? " OR primary_cell_no = :secondaryCellNo OR secondary_cell_no = :secondaryCellNo" : "") . ")
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':primaryCellNo', $primaryCellNo);
            if ($secondaryCellNo) {
                $stmt->bindParam(':secondaryCellNo', $secondaryCellNo);
            }
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                // Fetch the duplicate type (primary or secondary)
                $duplicate = $stmt->fetch(PDO::FETCH_ASSOC);
                $duplicateType = $duplicate['duplicate_type'];

                // Determine which phone number is duplicate
                $duplicateNumber = ($duplicateType === 'primary') ? $primaryCellNo : $secondaryCellNo;

                // Show warning message with the duplicate number
                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Warning!',
                            text: 'The $duplicateType phone number ($duplicateNumber) already exists in another record.',
                            showConfirmButton: true
                        }).then(function() {
                            // Repopulate form data from session storage
                            repopulateForm();
                        });
                    });
                </script>";
            } else {
                // Insert data into transport table
                $stmt = $pdo->prepare("INSERT INTO transport (transport_name, transporter_name, primary_cell_no, secondary_cell_no, address, city_id) VALUES (:transportName, :transporterName, :primaryCellNo, :secondaryCellNo, :address, :cityId)");
                $stmt->bindParam(':transportName', $transportName);
                $stmt->bindParam(':transporterName', $transporterName);
                $stmt->bindParam(':primaryCellNo', $primaryCellNo);
                $stmt->bindParam(':secondaryCellNo', $secondaryCellNo);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':cityId', $cityId);

                if ($stmt->execute()) {
                    // Show success message and redirect
                    echo "<script>
                        document.addEventListener('DOMContentLoaded', function() {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: 'Data inserted successfully.',
                                showConfirmButton: true
                            }).then(function() {
                                // Clear saved form data
                                sessionStorage.removeItem('formData');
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
                                text: 'Failed to insert data.',
                                showConfirmButton: true
                            }).then(function() {
                                // Repopulate form data from session storage
                                repopulateForm();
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
                }).then(function() {
                    // Repopulate form data from session storage
                    repopulateForm();
                });
            });
        </script>";
    }
}

// Fetch cities for dropdown
$cities = $pdo->query("SELECT * FROM city");

// Generate formatted ID for display
$formattedId = generateFormattedId($pdo);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transport Setup</title>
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
            <!-- Buttons Wrapper -->
            <div class="mb-6 flex justify-between">
                <!-- Transport List Button (Left) -->
                <a href="transport_list.php" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-200 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <i class="fas fa-list mr-2"></i> Transport List
                </a>

                <!-- Dashboard Button (Right) -->
                <a href="../../dashboard/dashboard.php" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-200 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <i class="fas fa-home mr-2"></i> Dashboard
                </a>
            </div>

            <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-6 text-center">Transport Setup</h2>

            <form id="transportForm" method="POST" action="">
                <div class="space-y-6">
                    <!-- Form fields here (same as before) -->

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
                                    placeholder="Enter transport name">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Transporter Name</label>
                            <div class="relative">
                                <input type="text" id="transporterName" name="transporterName"
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all"
                                    placeholder="Enter transporter Name">
                            </div>
                        </div>

                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Primary Cell No</label>
                            <div class="relative">
                                <input type="tel" id="primaryCellNo" name="primaryCellNo"
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all"
                                    placeholder="+92 XXX XXXXXXX" maxlength="16">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Secondary Cell No</label>
                            <div class="relative">
                                <input type="tel" id="secondaryCellNo" name="secondaryCellNo"
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all"
                                    placeholder="+92 XXX XXXXXXX" maxlength="16">
                            </div>
                        </div>

                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                            <div class="relative">
                                <input type="text" id="address" name="address"
                                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-gray-300 focus:border-gray-300 outline-none transition-all"
                                    placeholder="Enter your Address">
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
                                            <option value="<?= $row['id'] ?>"><?= $row['name'] ?></option>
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
                                        <button type="button" onclick="deleteSelectedCity()"
                                            class="flex items-center justify-center bg-red-500 hover:bg-red-600 text-white p-[7px] rounded-md">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round" stroke-linejoin="round"
                                                class="lucide lucide-trash-2">
                                                <path d="M3 6h18" />
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                                <line x1="10" y1="11" x2="10" y2="17" />
                                                <line x1="14" y1="11" x2="14" y2="17" />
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
                            Submit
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
            <form id="addCityForm">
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

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>

    // Function to save form data to session storage
    function saveFormData() {
        const formData = {
            transportName: document.getElementById('transportName').value,
            transporterName: document.getElementById('transporterName').value,
            primaryCellNo: document.getElementById('primaryCellNo').value,
            secondaryCellNo: document.getElementById('secondaryCellNo').value,
            address: document.getElementById('address').value,
            cityId: document.getElementById('cityId').value
        };
        sessionStorage.setItem('formData', JSON.stringify(formData));
    }

    // Function to repopulate form data from session storage
    function repopulateForm() {
        const formData = JSON.parse(sessionStorage.getItem('formData'));
        if (formData) {
            document.getElementById('transportName').value = formData.transportName || '';
            document.getElementById('transporterName').value = formData.transporterName || '';
            document.getElementById('primaryCellNo').value = formData.primaryCellNo || '';
            document.getElementById('secondaryCellNo').value = formData.secondaryCellNo || '';
            document.getElementById('address').value = formData.address || '';
            document.getElementById('cityId').value = formData.cityId || '';
        }
    }

    // Save form data before submitting
    document.getElementById('transportForm').addEventListener('submit', function () {
        saveFormData();
    });

    // Repopulate form data on page load
    document.addEventListener('DOMContentLoaded', function () {
        repopulateForm();
    });

    // Function to show the add city modal
    function showAddCityModal() {
        document.getElementById('addCityModal').classList.remove('hidden');
    }

    // Function to hide the add city modal
    function hideAddCityModal() {
        document.getElementById('addCityModal').classList.add('hidden');
    }

    // Handle add city form submission
    document.getElementById('addCityForm').addEventListener('submit', function (e) {
        e.preventDefault(); // Prevent default form submission

        const newCityName = document.getElementById('newCityName').value;

        // Send data to add_city.php via AJAX
        fetch('add_city.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `newCityName=${encodeURIComponent(newCityName)}`,
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Close the modal
                hideAddCityModal();

                // Show success message
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: 'City added successfully.',
                    showConfirmButton: true
                }).then(() => {
                    // Refresh the city dropdown
                    fetchCities();
                });
            } else {
                // Show error message
                Swal.fire({
                    icon: 'warning',
                    title: 'Warning!',
                    text: data.message || 'Error adding city.',
                    showConfirmButton: true
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'An error occurred while adding the city.',
                showConfirmButton: true
            });
        });
    });

    // Function to fetch cities and update the dropdown
    function fetchCities() {
        fetch('get_cities.php') // Use a separate endpoint to fetch cities
            .then(response => response.json())
            .then(data => {
                const cityDropdown = document.getElementById('cityId');
                cityDropdown.innerHTML = '<option value="">Select City</option>'; // Clear existing options

                data.forEach(city => {
                    const option = document.createElement('option');
                    option.value = city.id;
                    option.textContent = city.name;
                    cityDropdown.appendChild(option);
                });
            })
            .catch(error => console.error('Error fetching cities:', error));
    }

    // Function to delete selected city
    function deleteSelectedCity() {
        const citySelect = document.getElementById('cityId');
        const selectedCityId = citySelect.value;
        const selectedCityName = citySelect.options[citySelect.selectedIndex].text;

        if (!selectedCityId) {
            Swal.fire({
                icon: 'warning',
                title: 'Warning!',
                text: 'Please select a city to delete.',
                showConfirmButton: true
            });
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: 'Confirm Deletion',
            text: `Are you sure you want to delete ${selectedCityName}?`,
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#d33'
        }).then((result) => {
            if (result.isConfirmed) {
                // Send delete request to server
                fetch('delete_city.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `cityId=${encodeURIComponent(selectedCityId)}`,
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text().then(text => {
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            throw new Error('Invalid JSON response: ' + text);
                        }
                    });
                })
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: 'City deleted successfully.',
                            showConfirmButton: true
                        }).then(() => {
                            fetchCities();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: data.message || 'Error deleting city.',
                            showConfirmButton: true
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'An error occurred while deleting the city: ' + error.message,
                        showConfirmButton: true
                    });
                });
            }
        });
    }

</script>

</body>

</html>