<?php
require('../../../../server/config/config.php');
$pdo = new mysqli($servername, $username, $password, $dbname);

if ($pdo->connect_error) {
    die("Connection failed: " . $pdo->connect_error);
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM branches WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        $message = "Branch deleted successfully!";
    } else {
        $message = "Error deleting branch!";
    }
    $stmt->close();
}

// Handle update action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {
    $id = $_POST['id'];
    $branchName = $_POST['branchName'];
    $countryCode = $_POST['branchCountryCode'];
    $city = $_POST['branchCity'];
    $state = $_POST['branchState'];
    $zipCode = $_POST['branchZipCode'];
    $currency = $_POST['branchCurrency'];
    $companyName = $_POST['companyName'];
    $firstName = $_POST['firstName'];
    $lastName = $_POST['lastName'];
    
    // Convert NTN array to JSON string
    $ntnNumbers = isset($_POST['ntnNumbers']) ? json_encode($_POST['ntnNumbers']) : '[]';
    
    $stmt = $pdo->prepare("UPDATE branches SET 
        branch_name = ?, 
        country_code = ?, 
        city = ?, 
        state = ?, 
        zip_code = ?, 
        currency = ?, 
        company_name = ?, 
        first_name = ?, 
        last_name = ?, 
        ntn_numbers = ?
        WHERE id = ?");
    
    $stmt->bind_param("ssssssssssi", 
        $branchName, 
        $countryCode, 
        $city, 
        $state, 
        $zipCode, 
        $currency, 
        $companyName, 
        $firstName, 
        $lastName, 
        $ntnNumbers, 
        $id);
    
    if ($stmt->execute()) {
        $message = "Branch updated successfully!";
    } else {
        $message = "Error updating branch: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch all branches
$sql = "SELECT * FROM branches";
$result = $pdo->query($sql);
$branches = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $branches[] = $row;
    }
}

// Fetch single branch for edit or show
$branchData = null;
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM branches WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $branchData = $result->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch List</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <?php if (isset($message)): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                <p><?php echo $message; ?></p>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h2 class="text-2xl font-semibold text-gray-800">Branch List</h2>
                <a href="index.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                    <i class="fas fa-plus mr-2"></i> Add New Branch
                </a>
                
            </div>
          
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">S.No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Branch Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">City</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Country</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Company</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($branches as $index => $branch): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo $index + 1; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($branch['branch_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($branch['city']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($branch['country_code']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($branch['company_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="openShowModal(<?php echo $branch['id']; ?>)" class="text-blue-600 hover:text-blue-900 mr-3">
                                    <i class="fas fa-eye"></i> Show
                                </button>
                                <button onclick="openEditModal(<?php echo $branch['id']; ?>)" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?action=delete&id=<?php echo $branch['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete this branch?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-3/4 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center pb-3">
                <h3 class="text-2xl font-bold text-gray-800">Edit Branch</h3>
                <button onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="editForm" method="POST" action="list.php">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="editId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Left Column - Branch Information -->
                    <div>
                        <h4 class="text-lg font-semibold mb-4">Branch Information</h4>
                        
                        <div class="space-y-4">
                            <div>
                                <label for="editBranchName" class="block text-sm font-medium text-gray-700 mb-1">Branch Name</label>
                                <input type="text" id="editBranchName" name="branchName" class="w-full px-3 py-2 border rounded">
                            </div>

                            <div>
                                <label for="editCountryCode" class="block text-sm font-medium text-gray-700 mb-1">Country Code</label>
                                <input type="text" id="editCountryCode" name="branchCountryCode" class="w-full px-3 py-2 border rounded">
                            </div>

                            <div>
                                <label for="editCity" class="block text-sm font-medium text-gray-700 mb-1">City</label>
                                <input type="text" id="editCity" name="branchCity" class="w-full px-3 py-2 border rounded">
                            </div>

                            <div>
                                <label for="editState" class="block text-sm font-medium text-gray-700 mb-1">State/Region</label>
                                <input type="text" id="editState" name="branchState" class="w-full px-3 py-2 border rounded">
                            </div>

                            <div>
                                <label for="editZipCode" class="block text-sm font-medium text-gray-700 mb-1">Zip/Postal Code</label>
                                <input type="text" id="editZipCode" name="branchZipCode" class="w-full px-3 py-2 border rounded">
                            </div>

                            <div>
                                <label for="editCurrency" class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
                                <select id="editCurrency" name="branchCurrency" class="w-full px-3 py-2 border rounded">
                                    <option value="USD">US Dollar (USD)</option>
                                    <option value="EUR">Euro (EUR)</option>
                                    <option value="GBP">British Pound (GBP)</option>
                                    <option value="JPY">Japanese Yen (JPY)</option>
                                    <option value="PKR">Pakistani Rupee (PKR)</option>
                                    <option value="INR">Indian Rupee (INR)</option>
                                    <option value="CAD">Canadian Dollar (CAD)</option>
                                    <option value="AUD">Australian Dollar (AUD)</option>
                                    <option value="CNY">Chinese Yuan (CNY)</option>
                                    <option value="AED">UAE Dirham (AED)</option>
                                    <option value="SAR">Saudi Riyal (SAR)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column - Company Information -->
                    <div>
                        <h4 class="text-lg font-semibold mb-4">Company Information</h4>
                        
                        <div class="space-y-4">
                            <div>
                                <label for="editCompanyName" class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
                                <input type="text" id="editCompanyName" name="companyName" class="w-full px-3 py-2 border rounded">
                            </div>

                            <div>
                                <label for="editFirstName" class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                                <input type="text" id="editFirstName" name="firstName" class="w-full px-3 py-2 border rounded">
                            </div>

                            <div>
                                <label for="editLastName" class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                                <input type="text" id="editLastName" name="lastName" class="w-full px-3 py-2 border rounded">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">NTN Numbers</label>
                                <div id="editNtnContainer">
                                    <!-- NTN inputs will be added here dynamically -->
                                </div>
                                <button type="button" onclick="addNtnField()" class="mt-2 bg-blue-500 text-white px-3 py-1 rounded text-sm">
                                    <i class="fas fa-plus mr-1"></i> Add NTN
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-6 mt-6 border-t">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 border rounded text-gray-700 hover:bg-gray-100">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">
                        <i class="fas fa-save mr-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Show Modal -->
    <div id="showModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-3/4 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center pb-3">
                <h3 class="text-2xl font-bold text-gray-800">Branch Details</h3>
                <button onclick="closeShowModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Left Column - Branch Information -->
                <div>
                    <h4 class="text-lg font-semibold mb-4">Branch Information</h4>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Branch Name</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showBranchName"></div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Country Code</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showCountryCode"></div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">City</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showCity"></div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">State/Region</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showState"></div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Zip/Postal Code</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showZipCode"></div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showCurrency"></div>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Company Information -->
                <div>
                    <h4 class="text-lg font-semibold mb-4">Company Information</h4>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showCompanyName"></div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showFirstName"></div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showLastName"></div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">NTN Numbers</label>
                            <div class="w-full px-3 py-2 border rounded bg-gray-100" id="showNtnNumbers"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-6 mt-6 border-t">
                <button onclick="closeShowModal()" class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        // Open edit modal and load data
        function openEditModal(id) {
            fetch(`list.php?action=edit&id=${id}`)
                .then(response => response.text())
                .then(html => {
                    // Parse the response to extract the branch data
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const branchData = JSON.parse(doc.getElementById('branchData').textContent);
                    
                    // Fill the form with branch data
                    document.getElementById('editId').value = branchData.id;
                    document.getElementById('editBranchName').value = branchData.branch_name;
                    document.getElementById('editCountryCode').value = branchData.country_code;
                    document.getElementById('editCity').value = branchData.city;
                    document.getElementById('editState').value = branchData.state;
                    document.getElementById('editZipCode').value = branchData.zip_code;
                    document.getElementById('editCurrency').value = branchData.currency;
                    document.getElementById('editCompanyName').value = branchData.company_name;
                    document.getElementById('editFirstName').value = branchData.first_name;
                    document.getElementById('editLastName').value = branchData.last_name;
                    
                    // Clear and repopulate NTN numbers
                    const ntnContainer = document.getElementById('editNtnContainer');
                    ntnContainer.innerHTML = '';
                    
                    if (branchData.ntn_numbers) {
                        try {
                            const ntnNumbers = JSON.parse(branchData.ntn_numbers);
                            if (Array.isArray(ntnNumbers)) {
                                ntnNumbers.forEach(ntn => {
                                    if (ntn.trim() !== '') {
                                        addNtnField(ntn.trim());
                                    }
                                });
                            }
                        } catch (e) {
                            console.error('Error parsing NTN numbers:', e);
                        }
                    }
                    
                    // Show the modal
                    document.getElementById('editModal').classList.remove('hidden');
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading branch data');
                });
        }

        // Close edit modal
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        // Open show modal and load data
        function openShowModal(id) {
            fetch(`list.php?action=show&id=${id}`)
                .then(response => response.text())
                .then(html => {
                    // Parse the response to extract the branch data
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const branchData = JSON.parse(doc.getElementById('branchData').textContent);
                    
                    // Fill the show modal with branch data
                    document.getElementById('showBranchName').textContent = branchData.branch_name || '-';
                    document.getElementById('showCountryCode').textContent = branchData.country_code || '-';
                    document.getElementById('showCity').textContent = branchData.city || '-';
                    document.getElementById('showState').textContent = branchData.state || '-';
                    document.getElementById('showZipCode').textContent = branchData.zip_code || '-';
                    document.getElementById('showCurrency').textContent = getCurrencyName(branchData.currency) || '-';
                    document.getElementById('showCompanyName').textContent = branchData.company_name || '-';
                    document.getElementById('showFirstName').textContent = branchData.first_name || '-';
                    document.getElementById('showLastName').textContent = branchData.last_name || '-';
                    
                    // Display NTN numbers
                    const ntnNumbersElement = document.getElementById('showNtnNumbers');
                    if (branchData.ntn_numbers) {
                        try {
                            const ntnNumbers = JSON.parse(branchData.ntn_numbers);
                            if (Array.isArray(ntnNumbers)) {
                                ntnNumbersElement.textContent = ntnNumbers.join(', ') || '-';
                            } else {
                                ntnNumbersElement.textContent = '-';
                            }
                        } catch (e) {
                            ntnNumbersElement.textContent = branchData.ntn_numbers || '-';
                        }
                    } else {
                        ntnNumbersElement.textContent = '-';
                    }
                    
                    // Show the modal
                    document.getElementById('showModal').classList.remove('hidden');
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading branch data');
                });
        }

        // Close show modal
        function closeShowModal() {
            document.getElementById('showModal').classList.add('hidden');
        }

        // Add NTN field to edit form
        function addNtnField(value = '') {
            const container = document.getElementById('editNtnContainer');
            const div = document.createElement('div');
            div.className = 'flex items-center mb-2';
            div.innerHTML = `
                <input type="text" name="ntnNumbers[]" value="${value}" 
                    class="flex-1 px-3 py-2 border rounded mr-2" placeholder="Enter NTN number">
                <button type="button" onclick="this.parentElement.remove()" class="text-red-500">
                    <i class="fas fa-times"></i>
                </button>
            `;
            container.appendChild(div);
        }

        // Helper function to get currency name
        function getCurrencyName(code) {
            const currencies = {
                'USD': 'US Dollar (USD)',
                'EUR': 'Euro (EUR)',
                'GBP': 'British Pound (GBP)',
                'JPY': 'Japanese Yen (JPY)',
                'PKR': 'Pakistani Rupee (PKR)',
                'INR': 'Indian Rupee (INR)',
                'CAD': 'Canadian Dollar (CAD)',
                'AUD': 'Australian Dollar (AUD)',
                'CNY': 'Chinese Yuan (CNY)',
                'AED': 'UAE Dirham (AED)',
                'SAR': 'Saudi Riyal (SAR)'
            };
            return currencies[code] || code;
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const editModal = document.getElementById('editModal');
            const showModal = document.getElementById('showModal');
            
            if (event.target == editModal) {
                closeEditModal();
            }
            if (event.target == showModal) {
                closeShowModal();
            }
        }
    </script>

    <!-- Hidden element to pass branch data from PHP to JS -->
    <?php if (isset($branchData)): ?>
    <script id="branchData" type="application/json"><?php echo json_encode($branchData); ?></script>
    <?php endif; ?>
</body>
</html>