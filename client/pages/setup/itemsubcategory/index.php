<?php
require_once('../../../../server/config/config.php');

$edit_id = "";
$edit_subcategory = "";
$edit_category = "";

// Fetch the next ID for subcategories
$next_id_query = "SELECT MAX(id) AS max_id FROM subcategories";
$next_id_stmt = $pdo->query($next_id_query);
$next_id_row = $next_id_stmt->fetch(PDO::FETCH_ASSOC);
$next_id = $next_id_row['max_id'] + 1;

// Fetch all categories
$categories_query = "SELECT name FROM categories";
$categories_stmt = $pdo->query($categories_query);
$categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);

// Handle edit or view action
if (isset($_GET['edit_id']) || isset($_GET['view_id'])) {
    $id = isset($_GET['edit_id']) ? $_GET['edit_id'] : $_GET['view_id'];
    $query = "SELECT * FROM subcategories WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$id]);

    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $edit_id = $row['id'];
        $edit_subcategory = $row['subcategory'];
        $edit_category = $row['category'];
    }
}

// Handle add action
if (isset($_POST['btn_add'])) {
    if (!empty($_POST['subcategory']) && !empty($_POST['category'])) {
        $subcategory = htmlspecialchars($_POST['subcategory']);
        $category = htmlspecialchars($_POST['category']);

        $query = "INSERT INTO subcategories (id, subcategory, category) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($query);
        if ($stmt->execute([$next_id, $subcategory, $category])) {
            echo "<script>const successMessage = 'Subcategory Added';</script>";
        } else {
            echo "<script>const errorMessage = 'Insertion failed';</script>";
        }
    } else {
        echo "<script>const errorMessage = 'All fields are required';</script>";
    }
}

// Handle edit action
if (isset($_POST['btn_edit']) && !empty($_POST['subcategory']) && !empty($_POST['category']) && !empty($edit_id)) {
    $new_subcategory = htmlspecialchars($_POST['subcategory']);
    $new_category = htmlspecialchars($_POST['category']);

    $query = "UPDATE subcategories SET subcategory = ?, category = ? WHERE id = ?";
    $stmt = $pdo->prepare($query);
    if ($stmt->execute([$new_subcategory, $new_category, $edit_id])) {
        echo "<script>const successMessage = 'Subcategory Updated';</script>";
    } else {
        echo "<script>const errorMessage = 'Update failed';</script>";
    }
}

// Handle delete action
if (isset($_GET['delete_id']) && is_numeric($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $delete_query = "DELETE FROM subcategories WHERE id = ?";
    $stmt = $pdo->prepare($delete_query);

    if ($stmt->execute([$delete_id])) {
        reorderSubcategoryIDs($pdo); // Reorder IDs after deletion
        echo "<script>const successMessage = 'Subcategory Deleted';</script>";
    } else {
        echo "<script>const errorMessage = 'Deletion failed';</script>";
    }
}

// Handle new category addition
if (isset($_POST['new_category'])) {
    $new_category = trim($_POST['new_category']);

    if (!empty($new_category)) {
        $check_query = "SELECT * FROM categories WHERE name = ?";
        $stmt = $pdo->prepare($check_query);
        $stmt->execute([$new_category]);

        if ($stmt->rowCount() == 0) {
            $insert_query = "INSERT INTO categories (name) VALUES (?)";
            $stmt_insert = $pdo->prepare($insert_query);
            if ($stmt_insert->execute([$new_category])) {
                echo "success";
                exit();
            }
        } else {
            echo "exists";
            exit();
        }
    }
    echo "error";
    exit();
}

// Function to reorder subcategory IDs
function reorderSubcategoryIDs($pdo) {
    $pdo->beginTransaction();
    try {
        // Reset the auto-increment counter
        $pdo->exec("SET @count = 0");
        $pdo->exec("UPDATE subcategories SET id = @count := @count + 1");
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error reordering subcategory IDs: " . $e->getMessage());
    }
}

// Fetch all subcategories
try {
    $query = "SELECT * FROM subcategories";
    $stmt = $pdo->query($query);
    $subcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<script>const errorMessage = 'Error fetching subcategories: " . $e->getMessage() . "';</script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Item Subcategory Management</title>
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

    <h2> Item Subcategory Management</h2>

    <!-- Subcategory Form -->
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">ID</label>
            <input type="text" class="form-control form-control-sm" name="id" readonly 
                   value="<?= $edit_id ? $edit_id : $next_id ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Subcategory</label>
            <input type="text" class="form-control form-control-sm" name="subcategory" required 
                   value="<?= $edit_subcategory ?>" <?= isset($_GET['view_id']) ? 'readonly' : '' ?>>
        </div>
        <div class="mb-3">
            <label class="form-label">Category</label>
            <select class="form-control form-control-sm" name="category" required <?= isset($_GET['view_id']) ? 'disabled' : '' ?>>
                <option value="">Select Category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category ?>" <?= ($edit_category === $category) ? 'selected' : '' ?>><?= $category ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-secondary btn-sm mt-2" onclick="addCategory()">+ Add Category</button>
        </div>
        <div class="text-center">
            <?php if (isset($_GET['edit_id'])): ?>
                <button class="btn btn-success btn-sm btn-small" type="submit" name="btn_edit">Update</button>
                <a href="index.php" class="btn btn-danger btn-sm btn-small">Cancel</a>
            <?php elseif (isset($_GET['view_id'])): ?>
                <a href="index.php" class="btn btn-warning btn-sm btn-small">Back</a>
            <?php else: ?>
                <button class="btn btn-primary btn-sm btn-small" type="submit" name="btn_add">Add Subcategory</button>
            <?php endif; ?>
        </div>
    </form>

    <!-- Subcategory List -->
    <div class="category-list mt-4">
        <h3>Existing Subcategories</h3>
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Subcategory</th>
                    <th>Category</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subcategories as $subcategory): ?>
                    <tr>
                        <td><?= $subcategory['id'] ?></td>
                        <td><?= $subcategory['subcategory'] ?></td>
                        <td><?= $subcategory['category'] ?></td>
                        <td>
                            <a href="?view_id=<?= $subcategory['id'] ?>" class="btn btn-info btn-sm btn-small">View</a>
                            <a href="?edit_id=<?= $subcategory['id'] ?>" class="btn btn-warning btn-sm btn-small">Edit</a>
                            <a href="?delete_id=<?= $subcategory['id'] ?>" class="btn btn-danger btn-sm btn-small"
                               onclick="return confirmDelete(<?= $subcategory['id'] ?>)">Delete</a>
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

    // Add new category
    function addCategory() {
        let category = prompt("Enter new category:");
        if (category) {
            fetch("index.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                },
                body: `new_category=${encodeURIComponent(category)}`,
            })
            .then(response => response.text())
            .then(response => {
                if (response === "success") {
                    Swal.fire({
                        title: "Category Added",
                        icon: "success",
                        showConfirmButton: false,
                        timer: 1000
                    }).then(() => {
                        location.reload();
                    });
                } else if (response === "exists") {
                    Swal.fire({
                        title: "Error",
                        text: "Category already exists.",
                        icon: "error",
                        showConfirmButton: true
                    });
                } else {
                    Swal.fire({
                        title: "Error",
                        text: "Failed to add category.",
                        icon: "error",
                        showConfirmButton: true
                    });
                }
            });
        }
    }
</script>

</body>
</html>