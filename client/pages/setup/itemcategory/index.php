<?php
require_once('../../../../server/config/config.php');

// Add Category
if (isset($_POST['btn_add'])) {
    $name = $_POST['name'];

    try {
        $query = "INSERT INTO categories (name) VALUES (:name)";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->execute();

        // Set success message for JavaScript
        echo "<script>const successMessage = 'Category Added';</script>";
    } catch (PDOException $e) {
        // Set error message for JavaScript
        echo "<script>const errorMessage = 'Insertion failed: " . $e->getMessage() . "';</script>";
    }
}

// Update Category
if (isset($_POST['btn_update'])) {
    $id = $_POST['category_id'];
    $name = $_POST['name'];

    try {
        $query = "UPDATE categories SET name=:name WHERE id=:id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        // Set success message for JavaScript
        echo "<script>const successMessage = 'Category Updated';</script>";
    } catch (PDOException $e) {
        // Set error message for JavaScript
        echo "<script>const errorMessage = 'Update failed: " . $e->getMessage() . "';</script>";
    }
}

// Delete Category
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];

    try {
        $delete_query = "DELETE FROM categories WHERE id = :id";
        $stmt = $pdo->prepare($delete_query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        // Set success message for JavaScript
        echo "<script>const successMessage = 'Category Deleted';</script>";
    } catch (PDOException $e) {
        // Set error message for JavaScript
        echo "<script>const errorMessage = 'Deletion failed: " . $e->getMessage() . "';</script>";
    }
}

// Fetch Category for Edit or View
$edit_category = null;
if (isset($_GET['edit_id']) || isset($_GET['view_id'])) {
    $id = isset($_GET['edit_id']) ? $_GET['edit_id'] : $_GET['view_id'];

    try {
        $query = "SELECT * FROM categories WHERE id=:id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $edit_category = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "<script>const errorMessage = 'Error fetching category: " . $e->getMessage() . "';</script>";
    }
}

// Fetch Next ID for Add
try {
    $query = "SELECT MAX(id) AS max_id FROM categories";
    $stmt = $pdo->query($query);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $next_id = ($row['max_id'] !== null) ? $row['max_id'] + 1 : 1;
} catch (PDOException $e) {
    echo "<script>const errorMessage = 'Error fetching next ID: " . $e->getMessage() . "';</script>";
}

// Fetch All Categories
try {
    $query = "SELECT * FROM categories";
    $stmt = $pdo->query($query);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<script>const errorMessage = 'Error fetching categories: " . $e->getMessage() . "';</script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>item Category Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Arial', sans-serif;
        }
        .container {
            max-width: 800px;
            margin: 40px auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
        }
        .btn-small {
            display: inline-block;
            padding: 5px 10px;
            font-size: 14px;
        }
        @media (max-width: 768px) {
            .category-list table, .category-list th, .category-list td {
                display: block;
                width: 100%;
            }
            .category-list tr {
                margin-bottom: 10px;
                border: 1px solid #ddd;
                padding: 10px;
                background: white;
            }
            .category-list th {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <a href="../../dashboard/dashboard.php" class="btn btn-primary btn-sm mb-3">Back to Dashboard</a>
    <h2> Item Category Management</h2>

    <!-- Category Form -->
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Category ID</label>
            <input type="text" class="form-control form-control-sm" name="category_id" readonly 
                   value="<?= $edit_category ? $edit_category['id'] : $next_id ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Category Name</label>
            <input type="text" class="form-control form-control-sm" name="name" required 
                   value="<?= $edit_category ? $edit_category['name'] : '' ?>"
                   <?= isset($_GET['view_id']) ? 'readonly' : '' ?>>
        </div>
        <div class="text-center">
            <?php if (isset($_GET['edit_id'])): ?>
                <button class="btn btn-success btn-sm btn-small" type="submit" name="btn_update">Update</button>
                <a href="index.php" class="btn btn-danger btn-sm btn-small">Cancel</a>
            <?php elseif (isset($_GET['view_id'])): ?>
                <a href="index.php" class="btn btn-warning btn-sm btn-small">Back</a>
            <?php else: ?>
                <button class="btn btn-primary btn-sm btn-small" type="submit" name="btn_add">Add Category</button>
            <?php endif; ?>
        </div>
    </form>

    <!-- Category List -->
    <div class="category-list mt-4">
        <h3>Existing Categories</h3>
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= $category['id'] ?></td>
                        <td><?= $category['name'] ?></td>
                        <td>
                            <a href="?view_id=<?= $category['id'] ?>" class="btn btn-info btn-sm btn-small">View</a>
                            <a href="?edit_id=<?= $category['id'] ?>" class="btn btn-warning btn-sm btn-small">Edit</a>
                            <a href="?delete_id=<?= $category['id'] ?>" class="btn btn-danger btn-sm btn-small"
                               onclick="return confirmDelete(<?= $category['id'] ?>)">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    // Show success or error message if set
    if (typeof successMessage !== 'undefined') {
        Swal.fire({
            title: successMessage,
            icon: 'success',
            showConfirmButton: false,
            timer: 1000
        }).then(() => {
            window.location.href = "index.php"; // Reload the page after showing the message
        });
    } else if (typeof errorMessage !== 'undefined') {
        Swal.fire({
            title: 'Error',
            text: errorMessage,
            icon: 'error',
            showConfirmButton: true
        });
    }

    // Confirm delete action
    function confirmDelete(id) {
        Swal.fire({
            title: "Are you sure?",
            text: "This action cannot be undone.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = "?delete_id=" + id;
            }
        });
        return false;
    }
</script>

</body>
</html>