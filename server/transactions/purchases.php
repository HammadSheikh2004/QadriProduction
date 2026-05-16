<?php
session_start();
include 'config.php'; // Include database connection

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['purchase_number'])) {
        // Insert new purchase
        $stmt = $conn->prepare("INSERT INTO purchases (purchase_number, date, supplier_name, description, quantity, total_amount) VALUES (:purchase_number, :date, :supplier_name, :description, :quantity, :total_amount)");
        $stmt->bindParam(':purchase_number', $_POST['purchase_number']);
        $stmt->bindParam(':date', $_POST['date']);
        $stmt->bindParam(':supplier_name', $_POST['supplier_name']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':quantity', $_POST['quantity']);
        $stmt->bindParam(':total_amount', $_POST['total_amount']);
        $stmt->execute();

        header('Location: purchases.php');
        exit;
    } elseif (isset($_POST['delete_purchase_id'])) {
        // Delete purchase
        $stmt = $conn->prepare("DELETE FROM purchases WHERE id = :id");
        $stmt->bindParam(':id', $_POST['delete_purchase_id']);
        $stmt->execute();

        header('Location: purchases.php');
        exit;
    } elseif (isset($_POST['edit_purchase_id'])) {
        // Update purchase
        $stmt = $conn->prepare("UPDATE purchases SET purchase_number = :purchase_number, date = :date, supplier_name = :supplier_name, description = :description, quantity = :quantity, total_amount = :total_amount WHERE id = :id");
        $stmt->bindParam(':id', $_POST['edit_purchase_id']);
        $stmt->bindParam(':purchase_number', $_POST['edit_purchase_number']);
        $stmt->bindParam(':date', $_POST['edit_date']);
        $stmt->bindParam(':supplier_name', $_POST['edit_supplier_name']);
        $stmt->bindParam(':description', $_POST['edit_description']);
        $stmt->bindParam(':quantity', $_POST['edit_quantity']);
        $stmt->bindParam(':total_amount', $_POST['edit_total_amount']);
        $stmt->execute();

        header('Location: purchases.php');
        exit;
    }
}

// Fetch all purchases
$purchases_stmt = $conn->query("SELECT * FROM purchases ORDER BY created_at DESC");
$purchases = $purchases_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchases</title>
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
        .form-container, .purchases-list {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            margin-bottom: 20px;
        }
        .form-container h2, .purchases-list h2 {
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
        .purchases-list {
            overflow-x: auto;
        }
        .purchases-list table {
            width: 100%;
            border-collapse: collapse;
        }
        .purchases-list th, .purchases-list td {
            padding: 12px;
            border: 1px solid #ced4da;
            text-align: left;
        }
        .purchases-list th {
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
    <h1>Purchases</h1>

    <div class="container">
        <?php if (isset($_GET['message'])): ?>
            <p><?= htmlspecialchars($_GET['message']) ?></p>
        <?php endif; ?>

        <div class="form-container">
            <h2>Add Purchase</h2>
            <form method="POST" action="purchases.php">
                <label for="purchase_number">Purchase Number:</label>
                <input type="text" id="purchase_number" name="purchase_number" required>
                <label for="date">Date:</label>
                <input type="date" id="date" name="date" required>
                <label for="supplier_name">Supplier Name:</label>
                <input type="text" id="supplier_name" name="supplier_name" required>
                <label for="description">Description:</label>
                <textarea id="description" name="description"></textarea>
                <label for="quantity">Quantity:</label>
                <input type="number" id="quantity" name="quantity" required>
                <label for="total_amount">Total Amount:</label>
                <input type="number" id="total_amount" name="total_amount" step="0.01" required>
                <button type="submit">Add Purchase</button>
            </form>
        </div>

        <div class="purchases-list">
            <h2>Existing Purchases</h2>
            <table>
                <tr>
                    <th>Purchase Number</th>
                    <th>Date</th>
                    <th>Supplier Name</th>
                    <th>Description</th>
                    <th>Quantity</th>
                    <th>Total Amount</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($purchases as $purchase): ?>
                    <tr>
                        <td><?= htmlspecialchars($purchase['purchase_number']) ?></td>
                        <td><?= htmlspecialchars($purchase['date']) ?></td>
                        <td><?= htmlspecialchars($purchase['supplier_name']) ?></td>
                        <td><?= htmlspecialchars($purchase['description']) ?></td>
                        <td><?= htmlspecialchars($purchase['quantity']) ?></td>
                        <td><?= htmlspecialchars($purchase['total_amount']) ?></td>
                        <td>
                            <div class="button-container">
                                <form method="POST" action="purchases.php" style="display:inline;">
                                    <input type="hidden" name="delete_purchase_id" value="<?= htmlspecialchars($purchase['id']) ?>">
                                    <button type="submit" class="delete-button">Delete</button>
                                </form>
                                <button class="edit-button" onclick="openEditModal('<?= htmlspecialchars($purchase['id']) ?>', '<?= htmlspecialchars($purchase['purchase_number']) ?>', '<?= htmlspecialchars($purchase['date']) ?>', '<?= htmlspecialchars($purchase['supplier_name']) ?>', '<?= htmlspecialchars($purchase['description']) ?>', '<?= htmlspecialchars($purchase['quantity']) ?>', '<?= htmlspecialchars($purchase['total_amount']) ?>')">Edit</button>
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
            <h2>Edit Purchase</h2>
            <form method="POST" action="purchases.php">
                <input type="hidden" id="edit_purchase_id" name="edit_purchase_id">
                <div class="form-row">
                    <label for="edit_purchase_number">Purchase Number:</label>
                    <input type="text" id="edit_purchase_number" name="edit_purchase_number" required>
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
                    <label for="edit_total_amount">Total Amount:</label>
                    <input type="number" id="edit_total_amount" name="edit_total_amount" step="0.01" required>
                </div>
                <button type="submit" class="edit-button">Save</button>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, purchase_number, date, supplier_name, description, quantity, total_amount) {
            document.getElementById('edit_purchase_id').value = id;
            document.getElementById('edit_purchase_number').value = purchase_number;
            document.getElementById('edit_date').value = date;
            document.getElementById('edit_supplier_name').value = supplier_name;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_quantity').value = quantity;
            document.getElementById('edit_total_amount').value = total_amount;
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