<?php
session_start();
require_once '../../../../server/config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../../server/auth/login.php');
    exit;
}

// Create bank_info table if it doesn't exist
$create_table_query = "CREATE TABLE IF NOT EXISTS bank_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(255) NOT NULL,
    branch_name VARCHAR(255),
    branch_code VARCHAR(50),
    account_number VARCHAR(50) NOT NULL,
    account_title VARCHAR(255) NOT NULL,
    iban VARCHAR(50),
    swift_code VARCHAR(50),
    bank_address TEXT,
    contact_person VARCHAR(255),
    contact_number VARCHAR(50),
    email VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

try {
    $pdo->exec($create_table_query);
} catch (PDOException $e) {
    $error_message = "Error creating table: " . $e->getMessage();
}

// Handle form submission for adding new bank info
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['edit']) && !isset($_POST['delete'])) {
    $bank_name = $_POST['bank_name'] ?? '';
    $branch_name = $_POST['branch_name'] ?? '';
    $branch_code = $_POST['branch_code'] ?? '';
    $account_number = $_POST['account_number'] ?? '';
    $account_title = $_POST['account_title'] ?? '';
    $iban = $_POST['iban'] ?? '';
    $swift_code = $_POST['swift_code'] ?? '';
    $bank_address = $_POST['bank_address'] ?? '';
    $contact_person = $_POST['contact_person'] ?? '';
    $contact_number = $_POST['contact_number'] ?? '';
    $email = $_POST['email'] ?? '';

    // Insert new bank info
    $stmt = $pdo->prepare("INSERT INTO bank_info (
        bank_name, branch_name, branch_code, account_number, account_title,
        iban, swift_code, bank_address, contact_person, contact_number, email)
        VALUES (
        :bank_name, :branch_name, :branch_code, :account_number, :account_title,
        :iban, :swift_code, :bank_address, :contact_person, :contact_number, :email)");

    // Bind parameters
    $stmt->bindParam(':bank_name', $bank_name);
    $stmt->bindParam(':branch_name', $branch_name);
    $stmt->bindParam(':branch_code', $branch_code);
    $stmt->bindParam(':account_number', $account_number);
    $stmt->bindParam(':account_title', $account_title);
    $stmt->bindParam(':iban', $iban);
    $stmt->bindParam(':swift_code', $swift_code);
    $stmt->bindParam(':bank_address', $bank_address);
    $stmt->bindParam(':contact_person', $contact_person);
    $stmt->bindParam(':contact_number', $contact_number);
    $stmt->bindParam(':email', $email);

    if ($stmt->execute()) {
        $success_message = "Bank information saved successfully!";
    } else {
        $error_info = $stmt->errorInfo();
        $error_message = "Error saving bank information: " . $error_info[2];
    }
}

// Handle form submission for editing bank info
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $id = $_POST['id'];
    $bank_name = $_POST['bank_name'] ?? '';
    $branch_name = $_POST['branch_name'] ?? '';
    $branch_code = $_POST['branch_code'] ?? '';
    $account_number = $_POST['account_number'] ?? '';
    $account_title = $_POST['account_title'] ?? '';
    $iban = $_POST['iban'] ?? '';
    $swift_code = $_POST['swift_code'] ?? '';
    $bank_address = $_POST['bank_address'] ?? '';
    $contact_person = $_POST['contact_person'] ?? '';
    $contact_number = $_POST['contact_number'] ?? '';
    $email = $_POST['email'] ?? '';

    // Update bank info
    $stmt = $pdo->prepare("UPDATE bank_info SET 
        bank_name = :bank_name, 
        branch_name = :branch_name, 
        branch_code = :branch_code, 
        account_number = :account_number, 
        account_title = :account_title, 
        iban = :iban, 
        swift_code = :swift_code, 
        bank_address = :bank_address, 
        contact_person = :contact_person, 
        contact_number = :contact_number, 
        email = :email 
        WHERE id = :id");

    // Bind parameters
    $stmt->bindParam(':id', $id);
    $stmt->bindParam(':bank_name', $bank_name);
    $stmt->bindParam(':branch_name', $branch_name);
    $stmt->bindParam(':branch_code', $branch_code);
    $stmt->bindParam(':account_number', $account_number);
    $stmt->bindParam(':account_title', $account_title);
    $stmt->bindParam(':iban', $iban);
    $stmt->bindParam(':swift_code', $swift_code);
    $stmt->bindParam(':bank_address', $bank_address);
    $stmt->bindParam(':contact_person', $contact_person);
    $stmt->bindParam(':contact_number', $contact_number);
    $stmt->bindParam(':email', $email);

    if ($stmt->execute()) {
        $success_message = "Bank information updated successfully!";
    } else {
        $error_info = $stmt->errorInfo();
        $error_message = "Error updating bank information: " . $error_info[2];
    }
}

// Handle form submission for deleting bank info
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete'])) {
    $id = $_POST['delete_id'];
    
    $stmt = $pdo->prepare("DELETE FROM bank_info WHERE id = :id");
    $stmt->bindParam(':id', $id);
    
    if ($stmt->execute()) {
        $success_message = "Bank information deleted successfully!";
    } else {
        $error_info = $stmt->errorInfo();
        $error_message = "Error deleting bank information: " . $error_info[2];
    }
}

// Fetch existing bank data
$stmt = $pdo->query("SELECT * FROM bank_info");
$bank_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Setup</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        h1 {
            color: #343a40;
        }
        .container {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            max-width: 1200px;
        }
        .form-container, .accounts-list {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            margin-bottom: 20px;
        }
        .form-container h2, .accounts-list h2 {
            color: #343a40;
            margin-top: 0;
        }
        .form-container form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .form-container label {
            font-weight: bold;
            color: #495057;
        }
        .form-container input[type="text"], 
        .form-container input[type="number"], 
        .form-container input[type="email"],
        .form-container textarea {
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
            width: 95%;
            margin-right: auto;
        }
        .form-container button {
            padding: 10px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        .form-container button:hover {
            background-color: #0056b3;
        }
        .accounts-list {
            overflow-x: auto;
        }
        .accounts-list table {
            width: 100%;
            border-collapse: collapse;
        }
        .accounts-list th, .accounts-list td {
            padding: 12px;
            border: 1px solid #ced4da;
            text-align: left;
            white-space: nowrap;
        }
        .accounts-list th {
            background-color: #e9ecef;
            font-weight: bold;
        }
        .button-container {
            display: flex;
            gap: 5px;
        }
        .delete-button, .edit-button {
            padding: 5px 10px;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: background-color 0.3s;
        }
        .delete-button {
            background-color: #dc3545;
        }
        .delete-button:hover {
            background-color: #c82333;
        }
        .edit-button {
            background-color: #28a745;
        }
        .edit-button:hover {
            background-color: #218838;
        }
        .back-button {
            padding: 10px 20px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
            display: inline-block;
            text-decoration: none;
            margin-top: 20px;
        }
        .back-button:hover {
            background-color: #5a6268;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: #fff;
            margin: auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 800px;
            border-radius: 8px;
            text-align: left;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            animation: fadeIn 0.3s ease-in-out;
        }
        @keyframes fadeIn {
            from {opacity: 0;}
            to {opacity: 1;}
        }
        .modal-close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .modal-close:hover,
        .modal-close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }
        .modal form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .modal form .form-row {
            display: flex;
            gap: 10px;
        }
        .modal form .form-row label {
            flex: 1;
            font-weight: bold;
            color: #495057;
        }
        .modal form .form-row input[type="text"], .modal form .form-row input[type="number"], .modal form .form-row textarea {
            flex: 2;
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
            width: 100%;
        }
        .modal button {
            padding: 10px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        .modal button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <h1>Bank Setup</h1>

    <div class="container">
        <?php if (isset($success_message)): ?>
            <p><?= htmlspecialchars($success_message) ?></p>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
            <p><?= htmlspecialchars($error_message) ?></p>
        <?php endif; ?>

        <div class="form-container">
            <h2>Add Bank Account</h2>
            <form method="POST" action="index.php">
                <label for="bank_name">Bank Name:</label>
                <input type="text" id="bank_name" name="bank_name" required>
                <label for="branch_name">Branch Name:</label>
                <input type="text" id="branch_name" name="branch_name">
                <label for="branch_code">Branch Code:</label>
                <input type="text" id="branch_code" name="branch_code">
                <label for="account_number">Account Number:</label>
                <input type="text" id="account_number" name="account_number" required>
                <label for="account_title">Account Title:</label>
                <input type="text" id="account_title" name="account_title" required>
                <label for="iban">IBAN:</label>
                <input type="text" id="iban" name="iban">
                <label for="swift_code">Swift Code:</label>
                <input type="text" id="swift_code" name="swift_code">
                <label for="bank_address">Bank Address:</label>
                <textarea id="bank_address" name="bank_address"></textarea>
                <label for="contact_person">Contact Person:</label>
                <input type="text" id="contact_person" name="contact_person">
                <label for="contact_number">Contact Number:</label>
                <input type="text" id="contact_number" name="contact_number">
                <label for="email">Email:</label>
                <input type="text" id="email" name="email">
                <button type="submit">Add Bank Account</button>
            </form>
        </div>

        <div class="accounts-list">
            <h2>Existing Bank Accounts</h2>
            <table>
                <tr>
                    <th>Bank Name</th>
                    <th>Branch Name</th>
                    <th>Branch Code</th>
                    <th>Account Number</th>
                    <th>Account Title</th>
                    <th>IBAN</th>
                    <th>Swift Code</th>
                    <th>Bank Address</th>
                    <th>Contact Person</th>
                    <th>Contact Number</th>
                    <th>Email</th>
                    <th>Action</th>
                </tr>
                <?php if ($bank_data): ?>
                    <?php foreach ($bank_data as $data): ?>
                        <tr data-id="<?= $data['id'] ?>">
                            <td><?= htmlspecialchars($data['bank_name']) ?></td>
                            <td><?= htmlspecialchars($data['branch_name']) ?></td>
                            <td><?= htmlspecialchars($data['branch_code']) ?></td>
                            <td><?= htmlspecialchars($data['account_number']) ?></td>
                            <td><?= htmlspecialchars($data['account_title']) ?></td>
                            <td><?= htmlspecialchars($data['iban']) ?></td>
                            <td><?= htmlspecialchars($data['swift_code']) ?></td>
                            <td><?= htmlspecialchars($data['bank_address']) ?></td>
                            <td><?= htmlspecialchars($data['contact_person']) ?></td>
                            <td><?= htmlspecialchars($data['contact_number']) ?></td>
                            <td><?= htmlspecialchars($data['email']) ?></td>
                            <td>
                                <div class="button-container">
                                    <button class="edit-button" onclick="openEditModal(<?= $data['id'] ?>)">Edit</button>
                                    <button class="delete-button" onclick="confirmDelete(<?= $data['id'] ?>)">Delete</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="12">No bank accounts found.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>

        <a href="../../dashboard/setup.php" class="back-button">Back to Dashboard</a>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
            <h2>Edit Bank Account</h2>
            <form method="POST" action="index.php">
                <input type="hidden" id="edit_bank_account_id" name="edit_bank_account_id">
                <div class="form-row">
                    <label for="edit_bank_name">Bank Name:</label>
                    <input type="text" id="edit_bank_name" name="edit_bank_name" required>
                </div>
                <div class="form-row">
                    <label for="edit_branch_name">Branch Name:</label>
                    <input type="text" id="edit_branch_name" name="edit_branch_name">
                </div>
                <div class="form-row">
                    <label for="edit_branch_code">Branch Code:</label>
                    <input type="text" id="edit_branch_code" name="edit_branch_code">
                </div>
                <div class="form-row">
                    <label for="edit_account_number">Account Number:</label>
                    <input type="text" id="edit_account_number" name="edit_account_number" required>
                </div>
                <div class="form-row">
                    <label for="edit_account_title">Account Title:</label>
                    <input type="text" id="edit_account_title" name="edit_account_title" required>
                </div>
                <div class="form-row">
                    <label for="edit_iban">IBAN:</label>
                    <input type="text" id="edit_iban" name="edit_iban">
                </div>
                <div class="form-row">
                    <label for="edit_swift_code">Swift Code:</label>
                    <input type="text" id="edit_swift_code" name="edit_swift_code">
                </div>
                <div class="form-row">
                    <label for="edit_bank_address">Bank Address:</label>
                    <textarea id="edit_bank_address" name="edit_bank_address"></textarea>
                </div>
                <div class="form-row">
                    <label for="edit_contact_person">Contact Person:</label>
                    <input type="text" id="edit_contact_person" name="edit_contact_person">
                </div>
                <div class="form-row">
                    <label for="edit_contact_number">Contact Number:</label>
                    <input type="text" id="edit_contact_number" name="edit_contact_number">
                </div>
                <div class="form-row">
                    <label for="edit_email">Email:</label>
                    <input type="text" id="edit_email" name="edit_email">
                </div>
                <button type="submit" class="edit-button">Save</button>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id) {
            // Fetch the data for the selected bank account
            const row = document.querySelector(`tr[data-id='${id}']`);
            document.getElementById('edit_bank_account_id').value = id;
            document.getElementById('edit_bank_name').value = row.children[0].innerText;
            document.getElementById('edit_branch_name').value = row.children[1].innerText;
            document.getElementById('edit_branch_code').value = row.children[2].innerText;
            document.getElementById('edit_account_number').value = row.children[3].innerText;
            document.getElementById('edit_account_title').value = row.children[4].innerText;
            document.getElementById('edit_iban').value = row.children[5].innerText;
            document.getElementById('edit_swift_code').value = row.children[6].innerText;
            document.getElementById('edit_bank_address').value = row.children[7].innerText;
            document.getElementById('edit_contact_person').value = row.children[8].innerText;
            document.getElementById('edit_contact_number').value = row.children[9].innerText;
            document.getElementById('edit_email').value = row.children[10].innerText;

            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function confirmDelete(id) {
            if (confirm('Are you sure you want to delete this bank account?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'index.php';
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'delete';
                input.value = 'true';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'delete_id';
                idInput.value = id;
                
                form.appendChild(input);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close the modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>