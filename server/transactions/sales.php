<?php
session_start();
include 'config.php'; // Include database connection

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['sale_number'])) {
        // Insert new sale
        $stmt = $conn->prepare("INSERT INTO sales (sale_number, date, customer_name, description, quantity, total_amount) VALUES (:sale_number, :date, :customer_name, :description, :quantity, :total_amount)");
        $stmt->bindParam(':sale_number', $_POST['sale_number']);
        $stmt->bindParam(':date', $_POST['date']);
        $stmt->bindParam(':customer_name', $_POST['customer_name']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':quantity', $_POST['quantity']);
        $stmt->bindParam(':total_amount', $_POST['total_amount']);
        $stmt->execute();

        header('Location: sales.php');
        exit;
    } elseif (isset($_POST['delete_sale_id'])) {
        // Delete sale
        $stmt = $conn->prepare("DELETE FROM sales WHERE id = :id");
        $stmt->bindParam(':id', $_POST['delete_sale_id']);
        $stmt->execute();

        header('Location: sales.php');
        exit;
    } elseif (isset($_POST['edit_sale_id'])) {
        // Update sale
        $stmt = $conn->prepare("UPDATE sales SET sale_number = :sale_number, date = :date, customer_name = :customer_name, description = :description, quantity = :quantity, total_amount = :total_amount WHERE id = :id");
        $stmt->bindParam(':id', $_POST['edit_sale_id']);
        $stmt->bindParam(':sale_number', $_POST['edit_sale_number']);
        $stmt->bindParam(':date', $_POST['edit_date']);
        $stmt->bindParam(':customer_name', $_POST['edit_customer_name']);
        $stmt->bindParam(':description', $_POST['edit_description']);
        $stmt->bindParam(':quantity', $_POST['edit_quantity']);
        $stmt->bindParam(':total_amount', $_POST['edit_total_amount']);
        $stmt->execute();

        header('Location: sales.php');
        exit;
    }
}

// Fetch all sales
$sales_stmt = $conn->query("SELECT * FROM sales ORDER BY created_at DESC");
$sales = $sales_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales</title>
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
        .form-container, .sales-list {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            margin-bottom: 20px;
        }
        .form-container h2, .sales-list h2 {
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
        .sales-list {
            overflow-x: auto;
        }
        .sales-list table {
            width: 100%;
            border-collapse: collapse;
        }
        .sales-list th, .sales-list td {
            padding: 12px;
            border: 1px solid #ced4da;
            text-align: left;
        }
        .sales-list th {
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
    <h1>Sales</h1>

    <div class="container">
        <?php if (isset($_GET['message'])): ?>
            <p><?= htmlspecialchars($_GET['message']) ?></p>
        <?php endif; ?>

        <div class="form-container">
            <h2>Add Sale</h2>
            <form method="POST" action="sales.php">
                <label for="sale_number">Sale Number:</label>
                <input type="text" id="sale_number" name="sale_number" required>
                <label for="date">Date:</label>
                <input type="date" id="date" name="date" required>
                <label for="customer_name">Customer Name:</label>
                <input type="text" id="customer_name" name="customer_name" required>
                <label for="description">Description:</label>
                <textarea id="description" name="description"></textarea>
                <label for="quantity">Quantity:</label>
                <input type="number" id="quantity" name="quantity" required>
                <label for="total_amount">Total Amount:</label>
                <input type="number" id="total_amount" name="total_amount" step="0.01" required>
                <button type="submit">Add Sale</button>
            </form>
        </div>

        <div class="sales-list">
            <h2>Existing Sales</h2>
            <table>
                <tr>
                    <th>Sale Number</th>
                    <th>Date</th>
                    <th>Customer Name</th>
                    <th>Description</th>
                    <th>Quantity</th>
                    <th>Total Amount</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td><?= htmlspecialchars($sale['sale_number']) ?></td>
                        <td><?= htmlspecialchars($sale['date']) ?></td>
                        <td><?= htmlspecialchars($sale['customer_name']) ?></td>
                        <td><?= htmlspecialchars($sale['description']) ?></td>
                        <td><?= htmlspecialchars($sale['quantity']) ?></td>
                        <td><?= htmlspecialchars($sale['total_amount']) ?></td>
                        <td>
                            <div class="button-container">
                                <form method="POST" action="sales.php" style="display:inline;">
                                    <input type="hidden" name="delete_sale_id" value="<?= htmlspecialchars($sale['id']) ?>">
                                    <button type="submit" class="delete-button">Delete</button>
                                </form>
                                <button class="edit-button" onclick="openEditModal('<?= htmlspecialchars($sale['id']) ?>', '<?= htmlspecialchars($sale['sale_number']) ?>', '<?= htmlspecialchars($sale['date']) ?>', '<?= htmlspecialchars($sale['customer_name']) ?>', '<?= htmlspecialchars($sale['description']) ?>', '<?= htmlspecialchars($sale['quantity']) ?>', '<?= htmlspecialchars($sale['total_amount']) ?>')">Edit</button>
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
            <h2>Edit Sale</h2>
            <form method="POST" action="sales.php">
                <input type="hidden" id="edit_sale_id" name="edit_sale_id">
                <div class="form-row">
                    <label for="edit_sale_number">Sale Number:</label>
                    <input type="text" id="edit_sale_number" name="edit_sale_number" required>
                </div>
                <div class="form-row">
                    <label for="edit_date">Date:</label>
                    <input type="date" id="edit_date" name="edit_date" required>
                </div>
                <div class="form-row">
                    <label for="edit_customer_name">Customer Name:</label>
                    <input type="text" id="edit_customer_name" name="edit_customer_name" required>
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
        function openEditModal(id, sale_number, date, customer_name, description, quantity, total_amount) {
            document.getElementById('edit_sale_id').value = id;
            document.getElementById('edit_sale_number').value = sale_number;
            document.getElementById('edit_date').value = date;
            document.getElementById('edit_customer_name').value = customer_name;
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