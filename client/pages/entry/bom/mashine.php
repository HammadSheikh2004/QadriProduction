<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Machine </title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="styles.css">

</head>

<body class="bg-gray-100 p-4">
<div class="header">
<div class="buttons">
<button class="go-to-dashboard" onclick="back()">
                <i class="fas fa-home"></i> Go Back
            </button>
            </div>
            </div>
    <div class="container mx-auto">
    <!-- Machine Master Section -->
    <div class="flex justify-between items-center mb-4">
            <h1 class="text-2xl font-bold">Machine </h1>
            <button id="openMachineDialog" class="bg-purple-500 text-white px-4 py-2 rounded">+ Machine</button>
        </div>

        <!-- Machine Master Table -->
        <div id="machineTable" class="grid sm:grid-cols-5 gap-4 bg-white p-4 rounded shadow relative overflow-x-auto">
            <div class="font-bold">St: No.</div>
            <div class="font-bold">Name</div>
            <div class="font-bold">Machine Code</div>
            <div class="font-bold">Description</div>
            <div class="font-bold">Actions</div>
        </div>
    </div>

 <!-- Machine Dialog -->
 <div id="machineDialog" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden">
        <div class="bg-white p-6 rounded shadow-lg max-w-sm mx-auto mt-20">
            <h2 class="text-xl font-bold mb-4">Add Machine</h2>
            <form id="machineForm">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Name</label>
                    <input type="text" name="machineName"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Machine Code</label>
                    <input type="number" name="machineCode"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="description" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md"
                        required></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="button" id="cancelMachineButton"
                        class="bg-gray-500 text-white px-4 py-2 rounded mr-2">Cancel</button>
                    <button type="submit" class="bg-purple-500 text-white px-4 py-2 rounded">Save</button>
                </div>
            </form>
        </div>
    </div>

    <script>
          // Machine Master Logic
          document.getElementById('openMachineDialog').addEventListener('click', function () {
            document.getElementById('machineDialog').classList.remove('hidden');
        });

        document.getElementById('cancelMachineButton').addEventListener('click', function () {
            document.getElementById('machineDialog').classList.add('hidden');
        });

        document.getElementById('machineForm').addEventListener('submit', function (event) {
            event.preventDefault();
            const machineName = event.target.machineName.value;
            const machineCode = event.target.machineCode.value;
            const description = event.target.description.value;

            // Correct Table Selection
            const machineTable = document.getElementById('machineTable');

            const newRow = document.createElement('div');
            newRow.className = 'col-span-5 grid grid-cols-5 gap-4';
            newRow.innerHTML = `
        <div>${machineTable.children.length / 5}</div>
        <div>${machineName}</div>
        <div>${machineCode}</div>
        <div>${description}</div>
        <div class="flex  gap-x-1">
                                                <div>
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28"
                                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                        class="lucide lucide-plus  cursor-pointer bg-gray-500 hover:bg-gray-600 p-1 rounded-md">
                                                        <path d="M5 12h14" />
                                                        <path d="M12 5v14" />
                                                    </svg>
                                                </div>
                                                <div>
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28"
                                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                        class="lucide lucide-file-pen-line  cursor-pointer bg-blue-500 hover:bg-blue-600 p-1 rounded-md">
                                                        <path
                                                            d="m18 5-2.414-2.414A2 2 0 0 0 14.172 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2" />
                                                        <path
                                                            d="M21.378 12.626a1 1 0 0 0-3.004-3.004l-4.01 4.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z" />
                                                        <path d="M8 18h1" />
                                                    </svg>
                                                </div>
                                                <div>
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28"
                                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                        class="lucide lucide-trash-2 bg-red-500 hover:bg-red-600  cursor-pointer rounded-md p-1">
                                                        <path d="M3 6h18" />
                                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                                        <line x1="10" x2="10" y1="11" y2="17" />
                                                        <line x1="14" x2="14" y1="11" y2="17" />
                                                    </svg>
                                                </div>
                                            </div>
    `;

            machineTable.appendChild(newRow);
            document.getElementById('machineDialog').classList.add('hidden');
            event.target.reset();
        });

        function back() {
    window.location.href = "index.php";
}

    </script>

    </body>

</html>







