<?php
require_once('../../../../server/config/config.php');

// Insert Data
if (isset($_POST['add'])) {
    $batchid = $_POST['batchid'];
    $batchno = $_POST['batchno'];
    $mfgdate = $_POST['mfgdate'];
    $expdate = $_POST['expdate'];
    $itemname = $_POST['itemname'];

    try {
        $stmt = $pdo->prepare("INSERT INTO batchsetup (batchid, batchno, mfgdate, expdate, itemname) 
                                VALUES (:batchid, :batchno, :mfgdate, :expdate, :itemname)");
        $stmt->bindParam(':batchid', $batchid);
        $stmt->bindParam(':batchno', $batchno);
        $stmt->bindParam(':mfgdate', $mfgdate);
        $stmt->bindParam(':expdate', $expdate);
        $stmt->bindParam(':itemname', $itemname);
        $stmt->execute();
        echo "<script>alert('Batch added successfully!');</script>";
    } catch (PDOException $e) {
        echo "<script>alert('Error adding batch: " . $e->getMessage() . "');</script>";
    }
}

// Delete Data
if (isset($_POST['delete'])) {
    $id = $_POST['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM batchsetup WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        echo "<script>alert('Batch deleted successfully!');</script>";
    } catch (PDOException $e) {
        echo "<script>alert('Error deleting batch: " . $e->getMessage() . "');</script>";
    }
}

// Update Data
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $batchid = $_POST['batchid'];
    $batchno = $_POST['batchno'];
    $mfgdate = $_POST['mfgdate'];
    $expdate = $_POST['expdate'];
    $itemname = $_POST['itemname'];

    try {
        $stmt = $pdo->prepare("UPDATE batchsetup SET batchid=:batchid, batchno=:batchno, mfgdate=:mfgdate, expdate=:expdate, itemname=:itemname WHERE id=:id");
        $stmt->bindParam(':batchid', $batchid);
        $stmt->bindParam(':batchno', $batchno);
        $stmt->bindParam(':mfgdate', $mfgdate);
        $stmt->bindParam(':expdate', $expdate);
        $stmt->bindParam(':itemname', $itemname);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        echo "<script>alert('Batch updated successfully!');</script>";
    } catch (PDOException $e) {
        echo "<script>alert('Error updating batch: " . $e->getMessage() . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Batch Number Setup</title>
    <link rel="stylesheet" href="batchsetup.css">

    <style>

.back-button-container {
    text-align: center; /* Centers the button horizontally */
    margin-top: 20px;
}

.back-button {
    display: inline-block;
    padding: 10px 20px;
    background-color: #007bff; /* Primary blue */
    color: #fff;
    font-size: 16px;
    font-weight: bold;
    text-decoration: none;
    border-radius: 5px;
    transition: background 0.3s ease-in-out, transform 0.2s ease-in-out;
}

.back-button:hover {
    background-color: #0056b3; /* Darker blue on hover */
    transform: scale(1.05); /* Slight zoom effect */
}

        </style>
</head>
<body>
    <div class="form-container">
        <h2>Batch Number Setup</h2>
        <form method="POST" id="BatchForm">
            <input type="hidden" name="id" id="id">
            <div class="form-group">
                <label>Batch ID:</label>
                <input type="text" name="batchid" id="batchid" required>
            </div>
            <div class="form-group">
                <label>Batch No:</label>
                <input type="text" name="batchno" id="batchno" required>
            </div>
            <div class="form-group">
                <label>MFG Date:</label>
                <input type="date" name="mfgdate" id="mfgdate" required>
            </div>
            <div class="form-group">
                <label>EXP Date:</label>
                <input type="date" name="expdate" id="expdate" required>
            </div>
            <div class="form-group">
                <label>Item Name:</label>
                <input type="text" name="itemname" id="itemname" required>
            </div>
            <button type="submit" name="add">Add</button>
            <button type="submit" name="update">Re-Edits</button>
        </form>
    </div>

    <h3>Batch Setup Details</h3>
    <table>
        <tr>
            <th>Batch ID</th>
            <th>Batch NO</th>
            <th>MFG Date</th>
            <th>EXP Date</th>
            <th>Item Name</th>
            <th>Actions</th>
        </tr>
        <?php
        try {
            $stmt = $pdo->query("SELECT * FROM batchsetup");
            if ($stmt->rowCount() > 0) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    echo "<tr>
                            <td>" . htmlspecialchars($row["batchid"]) . "</td>
                            <td>" . htmlspecialchars($row["batchno"]) . "</td>
                            <td>" . htmlspecialchars($row["mfgdate"]) . "</td>
                            <td>" . htmlspecialchars($row["expdate"]) . "</td>
                            <td>" . htmlspecialchars($row["itemname"]) . "</td>
                            <td>
                                <button onclick='batchedit(" . $row["id"] . ", \"" . htmlspecialchars($row["batchid"]) . "\", \"" . htmlspecialchars($row["batchno"]) . "\", \"" . htmlspecialchars($row["mfgdate"]) . "\", \"" . htmlspecialchars($row["expdate"]) . "\", \"" . htmlspecialchars($row["itemname"]) . "\")'>Edit</button>
                                <form method='POST' style='display:inline;' onsubmit='return confirmDelete()'>
                                    <input type='hidden' name='id' value='" . $row["id"] . "'>
                                    <button type='submit' name='delete' class='delete'>Delete</button>
                                </form>
                            </td>
                          </tr>";
                }
            } else {
                echo "<tr><td colspan='6'>No Batch ID found</td></tr>";
            }
        } catch (PDOException $e) {
            echo "<tr><td colspan='6'>Error fetching data: " . $e->getMessage() . "</td></tr>";
        }
        ?>
    </table>

    <!-- Back to Dashboard Button -->
    <div class="back-button-container">
    <a href="../../dashboard/dashboard.php" class="back-button">Back to Dashboard</a>
</div>


    <script>
        // Function to pre-fill form for editing
        function batchedit(id, batchid, batchno, mfgdate, expdate, itemname) {
            document.getElementById('id').value = id;
            document.getElementById('batchid').value = batchid;
            document.getElementById('batchno').value = batchno;
            document.getElementById('mfgdate').value = mfgdate;
            document.getElementById('expdate').value = expdate;
            document.getElementById('itemname').value = itemname;
        }

        // Function to confirm delete operation
        function confirmDelete() {
            return confirm("Are you sure you want to delete this batch?");
        }
    </script>
</body>
</html>