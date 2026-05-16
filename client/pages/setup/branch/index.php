<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Entry Form</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        },
                        secondary: {
                            50: '#f5f3ff',
                            100: '#ede9fe',
                            200: '#ddd6fe',
                            300: '#c4b5fd',
                            400: '#a78bfa',
                            500: '#8b5cf6',
                            600: '#7c3aed',
                            700: '#6d28d9',
                            800: '#5b21b6',
                            900: '#4c1d95',
                        }
                    },
                    boxShadow: {
                        'custom': '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)',
                        'custom-hover': '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)',
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in-out',
                        'scale-in': 'scaleIn 0.3s ease-in-out',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0', transform: 'translateY(10px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                        scaleIn: {
                            '0%': { transform: 'scale(0.95)' },
                            '100%': { transform: 'scale(1)' },
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .input-highlight {
            transition: all 0.3s ease;
            border-color: #c4b5fd;
        }
        .input-highlight:focus {
            border-color: #8b5cf6;
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.2);
        }
        .btn {
            transition: all 0.3s ease;
            transform: translateY(0);
            border: 2px solid transparent;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        .header-btn {
            border: 2px solid #ffffff;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
        }
        .header-btn:hover {
            border-color: #bae6fd;
        }
        .action-btn {
            border: 2px solid #0284c7;
        }
        .action-btn:hover {
            border-color: #0369a1;
        }
        .ntn-btn {
            border: 2px solid #0284c7;
        }
        .ntn-btn:hover {
            border-color: #0369a1;
        }
        .ntn-btn-remove {
            border: 2px solid #dc2626;
        }
        .ntn-btn-remove:hover {
            border-color: #b91c1c;
        }
        .header-icon {
            transition: transform 0.3s ease;
        }
        .header-icon:hover {
            transform: scale(1.1);
        }
        .success-message {
            animation: fadeIn 0.5s ease-in-out;
            transform: translateY(0);
        }
        .success-message.hidden {
            display: none;
        }
        .error-message {
            animation: fadeIn 0.5s ease-in-out;
            transform: translateY(0);
        }
        .error-message.hidden {
            display: none;
        }
        .form-section-title {
            padding-bottom: 0.75rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #e5e7eb;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-12">
        <!-- Success Message -->
        <div id="successMessage" class="success-message hidden bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-6 max-w-4xl mx-auto flex items-center">
            <i class="fas fa-check-circle mr-3 text-2xl"></i>
            <div>
                <p class="font-semibold">Success!</p>
                <p>Branch information has been saved successfully.</p>
            </div>
            <button onclick="hideSuccessMessage()" class="ml-auto text-green-700 hover:text-green-900">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Error Message -->
        <div id="errorMessage" class="error-message hidden bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6 max-w-4xl mx-auto flex items-center">
            <i class="fas fa-exclamation-circle mr-3 text-2xl"></i>
            <div>
                <p class="font-semibold">Error!</p>
                <p id="errorText">An error occurred while saving the branch.</p>
            </div>
            <button onclick="hideErrorMessage()" class="ml-auto text-red-700 hover:text-red-900">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Form Container -->
        <div class="bg-white rounded-2xl shadow-custom overflow-hidden animate-fade-in max-w-6xl mx-auto">
            <!-- Form Header -->
            <div class="bg-gradient-to-r from-primary-600 to-secondary-600 p-8 flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold text-white">Branch Entry Form</h2>
                    <p class="text-primary-100 mt-1">Enter your branch details with ease</p>
                </div>
                <div class="flex space-x-4">
                    <a href="dashboard.html" class="text-white hover:text-primary-100 transition-colors flex items-center header-btn btn">
                        <i class="fas fa-arrow-left mr-2 header-icon"></i> Back to Dashboard
                    </a>
                    <a href="list.php" class="text-white hover:text-primary-100 transition-colors flex items-center header-btn btn">
                        <i class="fas fa-list mr-2 header-icon"></i> Branch List
                    </a>
                </div>
            </div>

            <!-- Main Form -->
            <form id="branchForm" class="p-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Left Column - Branch Information -->
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-6 form-section-title">Branch Information</h3>
                        
                        <div class="space-y-6">
                            <!-- Branch Name -->
                            <div>
                                <label for="branchName" class="block text-sm font-medium text-gray-700 mb-2">Branch Name</label>
                                <input type="text" id="branchName" name="branchName"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                                    placeholder="Enter branch name">
                            </div>

                            <!-- Branch Country Code (Auto-filled) -->
                            <div>
                                <label for="branchCountryCode" class="block text-sm font-medium text-gray-700 mb-2">Country Code</label>
                                <div class="relative">
                                    <input type="text" id="branchCountryCode" name="branchCountryCode" readonly
                                        class="w-full px-4 py-3 rounded-lg border border-gray-300 bg-gray-100"
                                        placeholder="Loading...">
                                    <div id="locationLoading" class="absolute inset-y-0 right-0 flex items-center pr-4">
                                        <i class="fas fa-spinner fa-spin text-primary-600"></i>
                                    </div>
                                </div>
                            </div>

                            <!-- Branch City (Auto-filled but editable) -->
                            <div>
                                <label for="branchCity" class="block text-sm font-medium text-gray-700 mb-2">City</label>
                                <input type="text" id="branchCity" name="branchCity"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                                    placeholder="Loading...">
                            </div>

                            <!-- Branch State (Auto-filled but editable) -->
                            <div>
                                <label for="branchState" class="block text-sm font-medium text-gray-700 mb-2">State/Region</label>
                                <input type="text" id="branchState" name="branchState"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                                    placeholder="Loading...">
                            </div>

                            <!-- Branch Zip Code (Auto-filled but editable) -->
                            <div>
                                <label for="branchZipCode" class="block text-sm font-medium text-gray-700 mb-2">Zip/Postal Code</label>
                                <input type="text" id="branchZipCode" name="branchZipCode"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                                    placeholder="Loading...">
                            </div>

                            <!-- Branch Currency -->
                            <div>
                                <label for="branchCurrency" class="block text-sm font-medium text-gray-700 mb-2">Currency</label>
                                <select id="branchCurrency" name="branchCurrency"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white">
                                    <option value="">Select Currency</option>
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
                        <h3 class="text-xl font-semibold text-gray-900 mb-6 form-section-title">Company Information</h3>
                        
                        <div class="space-y-6">
                            <!-- Company Name -->
                            <div>
                                <label for="companyName" class="block text-sm font-medium text-gray-700 mb-2">Company Name</label>
                                <input type="text" id="companyName" name="companyName"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                                    placeholder="Enter company name">
                            </div>

                            <!-- First Name -->
                            <div>
                                <label for="firstName" class="block text-sm font-medium text-gray-700 mb-2">First Name</label>
                                <input type="text" id="firstName" name="firstName"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                                    placeholder="Enter first name">
                            </div>

                            <!-- Last Name -->
                            <div>
                                <label for="lastName" class="block text-sm font-medium text-gray-700 mb-2">Last Name</label>
                                <input type="text" id="lastName" name="lastName"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                                    placeholder="Enter last name">
                            </div>

                            <!-- NTN Numbers Section -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-3">NTN Numbers</label>
                                <div id="ntnContainer">
                                    <!-- Initial NTN input -->
                                    <div class="ntn-input-group flex items-center space-x-3 mb-3">
                                        <input type="text" name="ntnNumbers[]" 
                                            class="flex-1 px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                                            placeholder="Enter NTN number">
                                        <button type="button" onclick="addNtnField()" class="bg-primary-500 hover:bg-primary-600 text-white p-3 rounded-lg btn ntn-btn">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="flex justify-end space-x-4 pt-8 border-t border-gray-200 mt-8">
                 
                    <button type="submit" id="saveButton" class="px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white rounded-lg btn action-btn flex items-center">
                        <i class="fas fa-save mr-2"></i> Save Branch
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Fetch location data when page loads
        document.addEventListener('DOMContentLoaded', function() {
            fetchLocationData();
        });

        // Function to fetch location data from IP-API
        function fetchLocationData() {
            const loadingIndicator = document.getElementById('locationLoading');
            const countryCodeField = document.getElementById('branchCountryCode');
            const cityField = document.getElementById('branchCity');
            const stateField = document.getElementById('branchState');
            const zipField = document.getElementById('branchZipCode');
            const currencyField = document.getElementById('branchCurrency');

            fetch('http://ip-api.com/json/')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        countryCodeField.value = data.countryCode || '';
                        cityField.value = data.city || '';
                        stateField.value = data.regionName || '';
                        zipField.value = data.zip || '';

                        const countryCurrencyMap = {
                            'US': 'USD',
                            'GB': 'GBP',
                            'PK': 'PKR',
                            'IN': 'INR',
                            'CA': 'CAD',
                            'AU': 'AUD',
                            'CN': 'CNY',
                            'AE': 'AED',
                            'SA': 'SAR',
                            'JP': 'JPY'
                        };

                        if (countryCurrencyMap[data.countryCode]) {
                            currencyField.value = countryCurrencyMap[data.countryCode];
                        } else if (['DE', 'FR', 'ES', 'IT'].includes(data.countryCode)) {
                            currencyField.value = 'EUR';
                        }

                        loadingIndicator.innerHTML = '<i class="fas fa-check text-green-500"></i>';
                    } else {
                        handleLocationError();
                    }
                })
                .catch(error => {
                    console.error('Error fetching location:', error);
                    handleLocationError();
                });
        }

        function handleLocationError() {
            const loadingIndicator = document.getElementById('locationLoading');
            loadingIndicator.innerHTML = '<i class="fas fa-exclamation-triangle text-yellow-500"></i>';
            document.getElementById('branchCountryCode').readOnly = false;
            document.getElementById('branchCountryCode').placeholder = 'Enter country code';
            document.getElementById('branchCity').placeholder = 'Enter city';
            document.getElementById('branchState').placeholder = 'Enter state/region';
            document.getElementById('branchZipCode').placeholder = 'Enter zip/postal code';
        }

        // NTN Number Field Management
        function addNtnField() {
            const container = document.getElementById('ntnContainer');
            const newGroup = document.createElement('div');
            newGroup.className = 'ntn-input-group flex items-center space-x-3 mb-3';
            newGroup.innerHTML = `
                <input type="text" name="ntnNumbers[]" 
                    class="flex-1 px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                    placeholder="Enter NTN number">
                <button type="button" onclick="removeNtnField(this)" class="bg-red-500 hover:bg-red-600 text-white p-3 rounded-lg btn ntn-btn-remove">
                    <i class="fas fa-minus"></i>
                </button>
            `;
            container.appendChild(newGroup);
        }

        function removeNtnField(button) {
            const group = button.closest('.ntn-input-group');
            if (document.querySelectorAll('.ntn-input-group').length > 1) {
                group.remove();
            } else {
                group.querySelector('input').value = '';
            }
        }

        // Hide success message
        function hideSuccessMessage() {
            document.getElementById('successMessage').classList.add('hidden');
        }

        // Hide error message
        function hideErrorMessage() {
            document.getElementById('errorMessage').classList.add('hidden');
        }

        // Show error message with custom text
        function showError(message) {
            document.getElementById('errorText').textContent = message;
            document.getElementById('errorMessage').classList.remove('hidden');
        }

        // Form submission handling with AJAX
        document.getElementById('branchForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const saveButton = document.getElementById('saveButton');
            const originalText = saveButton.innerHTML;
            saveButton.disabled = true;
            saveButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Saving...';
            
            // Hide any previous messages
            hideSuccessMessage();
            hideErrorMessage();
            
            // Prepare form data
            const formData = new FormData(this);
            
            // Convert form data to JSON
            const jsonData = {};
            formData.forEach((value, key) => {
                if (key === 'ntnNumbers[]') {
                    if (!jsonData.ntnNumbers) {
                        jsonData.ntnNumbers = [];
                    }
                    if (value.trim()) {
                        jsonData.ntnNumbers.push(value.trim());
                    }
                } else {
                    jsonData[key] = value.trim();
                }
            });
            
            try {
                // Send AJAX request
                const response = await fetch('save_branch.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(jsonData)
                });
                
                const data = await response.json();
                
                saveButton.disabled = false;
                saveButton.innerHTML = originalText;
                
                if (response.ok && data.success) {
                    document.getElementById('successMessage').classList.remove('hidden');
                    // Reset form and NTN fields
                    this.reset();
                    const ntnContainer = document.getElementById('ntnContainer');
                    ntnContainer.innerHTML = `
                        <div class="ntn-input-group flex items-center space-x-3 mb-3">
                            <input type="text" name="ntnNumbers[]" 
                                class="flex-1 px-4 py-3 rounded-lg border border-gray-300 focus:outline-none input-highlight focus:ring-2 focus:ring-primary-500 bg-white"
                                placeholder="Enter NTN number">
                            <button type="button" onclick="addNtnField()" class="bg-primary-500 hover:bg-primary-600 text-white p-3 rounded-lg btn ntn-btn">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    `;
                    // Reset location fields
                    document.getElementById('branchCountryCode').value = '';
                    document.getElementById('branchCountryCode').readOnly = true;
                    document.getElementById('branchCountryCode').placeholder = 'Loading...';
                    document.getElementById('branchCity').value = '';
                    document.getElementById('branchCity').placeholder = 'Loading...';
                    document.getElementById('branchState').value = '';
                    document.getElementById('branchState').placeholder = 'Loading...';
                    document.getElementById('branchZipCode').value = '';
                    document.getElementById('branchZipCode').placeholder = 'Loading...';
                    document.getElementById('branchCurrency').value = '';
                    document.getElementById('locationLoading').innerHTML = '<i class="fas fa-spinner fa-spin text-primary-600"></i>';
                    // Re-fetch location data
                    fetchLocationData();
                    setTimeout(hideSuccessMessage, 5000);
                } else {
                    showError(data.message || 'An error occurred while saving the branch.');
                }
            } catch (error) {
                console.error('Error:', error);
                saveButton.disabled = false;
                saveButton.innerHTML = originalText;
                showError('An error occurred while saving the branch: ' + error.message);
            }
        });
    </script>
</body>
</html>