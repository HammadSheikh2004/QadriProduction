<?php
session_start();
include 'config.php'; // Include database connection

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['return_number'])) {
        // Insert new purchase return
        $stmt = $conn->prepare("INSERT INTO purchase_returns (return_number, date, supplier_name, description, quantity, amount) VALUES (:return_number, :date, :supplier_name, :description, :quantity, :amount)");
        $stmt->bindParam(':return_number', $_POST['return_number']);
        $stmt->bindParam(':date', $_POST['date']);
        $stmt->bindParam(':supplier_name', $_POST['supplier_name']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':quantity', $_POST['quantity']);
        $stmt->bindParam(':amount', $_POST['amount']);
        $stmt->execute();

        header('Location: purchase_return.php');
        exit;
    } elseif (isset($_POST['delete_return_id'])) {
        // Delete purchase return
        $stmt = $conn->prepare("DELETE FROM purchase_returns WHERE id = :id");
        $stmt->bindParam(':id', $_POST['delete_return_id']);
        $stmt->execute();

        header('Location: purchase_return.php');
        exit;
    } elseif (isset($_POST['edit_return_id'])) {
        // Update purchase return
        $stmt = $conn->prepare("UPDATE purchase_returns SET return_number = :return_number, date = :date, supplier_name = :supplier_name, description = :description, quantity = :quantity, amount = :amount WHERE id = :id");
        $stmt->bindParam(':id', $_POST['edit_return_id']);
        $stmt->bindParam(':return_number', $_POST['edit_return_number']);
        $stmt->bindParam(':date', $_POST['edit_date']);
        $stmt->bindParam(':supplier_name', $_POST['edit_supplier_name']);
        $stmt->bindParam(':description', $_POST['edit_description']);
        $stmt->bindParam(':quantity', $_POST['edit_quantity']);
        $stmt->bindParam(':amount', $_POST['edit_amount']);
        $stmt->execute();

        header('Location: purchase_return.php');
        exit;
    }
}

// Fetch all purchase returns
$returns_stmt = $conn->query("SELECT * FROM purchase_returns ORDER BY created_at DESC");
$returns = $returns_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Return</title>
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
        .form-container, .returns-list {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            margin-bottom: 20px;
        }
        .form-container h2, .returns-list h2 {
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
        .form-container input[type="text"], .form-container input[type="date"], .form-container textarea, .form-container input[type="number"] {
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
            width: 100%;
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
        .returns-list {
            overflow-x: auto;
        }
        .returns-list table {
            width: 100%;
            border-collapse: collapse;
        }
        .returns-list th, .returns-list td {
            padding: 12px;
            border: 1px solid #ced4da;
            text-align: left;
        }
        .returns-list th {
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
        .modal form .form-row input[type="text"], .modal form .form-row input[type="date"], .modal form .form-row textarea, .modal form .form-row input[type="number"] {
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
    <h1>Purchase Return</h1>

    <div class="container">
        <?php if (isset($_GET['message'])): ?>
            <p><?= htmlspecialchars($_GET['message']) ?></p>
        <?php endif; ?>

        <div class="form-container">
            <h2>Add Purchase Return</h2>
            <form method="POST" action="purchase_return.php">
                <label for="return_number">Return Number:</label>
                <input type="text" id="return_number" name="return_number" required>
                <label for="date">Date:</label>
                <input type="date" id="date" name="date" required>
                <label for="supplier_name">Supplier Name:</label>
                <input type="text" id="supplier_name" name="supplier_name" required>
                <label for="description">Description:</label>
                <textarea id="description" name="description"></textarea>
                <label for="quantity">Quantity:</label>
                <input type="number" id="quantity" name="quantity" required>
                <label for="amount">Amount:</label>
                <input type="number" id="amount" name="amount" step="0.01" required>
                <button type="submit">Add Purchase Return</button>
            </form>
        </div>

        <div class="returns-list">
            <h2>Existing Returns</h2>
            <table>
                <tr>
                    <th>Return Number</th>
                    <th>Date</th>
                    <th>Supplier Name</th>
                    <th>Description</th>
                    <th>Quantity</th>
                    <th>Amount</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($returns as $return): ?>
                    <tr>
                        <td><?= htmlspecialchars($return['return_number']) ?></td>
                        <td><?= htmlspecialchars($return['date']) ?></td>
                        <td><?= htmlspecialchars($return['supplier_name']) ?></td>
                        <td><?= htmlspecialchars($return['description']) ?></td>
                        <td><?= htmlspecialchars($return['quantity']) ?></td>
                        <td><?= htmlspecialchars($return['amount']) ?></td>
                        <td>
                            <div class="button-container">
                                <form method="POST" action="purchase_return.php" style="display:inline;">
                                    <input type="hidden" name="delete_return_id" value="<?= htmlspecialchars($return['id']) ?>">
                                    <button type="submit" class="delete-button">Delete</button>
                                </form>
                                <button class="edit-button" onclick="openEditModal('<?= htmlspecialchars($return['id']) ?>', '<?= htmlspecialchars($return['return_number']) ?>', '<?= htmlspecialchars($return['date']) ?>', '<?= htmlspecialchars($return['supplier_name']) ?>', '<?= htmlspecialchars($return['description']) ?>', '<?= htmlspecialchars($return['quantity']) ?>', '<?= htmlspecialchars($return['amount']) ?>')">Edit</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <a href="dashboard.php" class="back-button">Back to Dashboard</a>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
            <h2>Edit Purchase Return</h2>
            <form method="POST" action="purchase_return.php">
                <input type="hidden" id="edit_return_id" name="edit_return_id">
                <div class="form-row">
                    <label for="edit_return_number">Return Number:</label>
                    <input type="text" id="edit_return_number" name="edit_return_number" required>
                </div>
                <div class="form-row">
                    <label for="edit_date">Date:</label>
                    <input type="date" id="edit_date" name="edit_date" required>
                </div>
                <div class="form-row">
                    <label for="edit_supplier_name">Supplier Name:</label>
                    <input type="text" id="edit_supplier_name" name="edit_supplier_name" required>
                </div>
                <div class="form-row">
                    <label for="edit_description">Description:</label>
                    <textarea id="edit_description" name="edit_description"></textarea>
                </div>
                <div class="form-row">
                    <label for="edit_quantity">Quantity:</label>
                    <input type="number" id="edit_quantity" name="edit_quantity" required>
                </div>
                <div class="form-row">
                    <label for="edit_amount">Amount:</label>
                    <input type="number" id="edit_amount" name="edit_amount" step="0.01" required>
                </div>
                <button type="submit" class="edit-button">Save</button>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, return_number, date, supplier_name, description, quantity, amount) {
            document.getElementById('edit_return_id').value = id;
            document.getElementById('edit_return_number').value = return_number;
            document.getElementById('edit_date').value = date;
            document.getElementById('edit_supplier_name').value = supplier_name;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_quantity').value = quantity;
            document.getElementById('edit_amount').value = amount;
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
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