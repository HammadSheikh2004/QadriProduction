<?php
require_once('../../../../server/config/config.php');

$id = $_GET['id'] ?? null;

if ($id === null) {
    die("Invalid vendor ID");
}

try {
    // Fetch vendor data
    $sql = "SELECT * FROM vendors WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        die("Vendor not found");
    }

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $Firm = $_POST['Firm'] ?? '';
        $Owner = $_POST['Owner'] ?? '';
        $P_CellNo = $_POST['P_CellNo'] ?? '';
        $email = $_POST['email'] ?? '';
        $Debit = $_POST['Debit'] ?? '';
        $Credit = $_POST['Credit'] ?? '';
        $Address = $_POST['address'] ?? '';

        $update_sql = "UPDATE vendors SET 
                       Firm = :Firm, 
                       Owner = :Owner, 
                       P_CellNo = :P_CellNo, 
                       email = :email, 
                       Debit = :Debit, 
                       Credit = :Credit,
                       Address = :Address
                       WHERE id = :id";

        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->bindParam(':Firm', $Firm);
        $update_stmt->bindParam(':Owner', $Owner);
        $update_stmt->bindParam(':P_CellNo', $P_CellNo);
        $update_stmt->bindParam(':email', $email);
        $update_stmt->bindParam(':Debit', $Debit);
        $update_stmt->bindParam(':Credit', $Credit);
        $update_stmt->bindParam(':Address', $Address);
        $update_stmt->bindParam(':id', $id, PDO::PARAM_INT);

        if ($update_stmt->execute()) {
            echo '<div class="alert alert-success">Record updated successfully!</div>';
            header("refresh:1;url=index.php");
            exit();
        } else {
            echo '<div class="alert alert-danger">Error updating record: ' . implode(" ", $update_stmt->errorInfo()) . '</div>';
        }
    }
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Vendor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white">
                <h4 class="text-center">Update Vendor</h4>
            </div>
            <div class="card-body">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Firm Name:</label>
                        <input type="text" name="Firm" class="form-control" value="<?= htmlspecialchars($row['Firm']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Owner:</label>
                        <input type="text" name="Owner" class="form-control" value="<?= htmlspecialchars($row['Owner']); ?>" >
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Primary Cell:</label>
                        <input type="tel" name="P_CellNo" class="form-control" value="<?= htmlspecialchars($row['P_CellNo']); ?>" >
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email:</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($row['email']); ?>" >
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Debit:</label>
                        <input type="number" name="Debit" class="form-control" value="<?= htmlspecialchars($row['Debit']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Credit:</label>
                        <input type="number" name="Credit" class="form-control" value="<?= htmlspecialchars($row['Credit']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address:</label>
                        <textarea name="address" class="form-control" rows="3"><?= htmlspecialchars($row['Address']); ?></textarea>
                    </div>
                    <div class="d-flex justify-content-center gap-3">
                        <button type="submit" class="btn btn-success w-2">Update Vendor</button>
                        <a href="index.php" class="btn btn-secondary w-2">Back to Vendors</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
