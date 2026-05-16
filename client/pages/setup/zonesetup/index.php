<?php
require_once('../../../../server/config/config.php');

// Insert Data
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add'])) {
    $city = $_POST['city'];
    $zone = $_POST['zone'];
    $area = $_POST['area'];

    try {
        $stmt = $pdo->prepare("INSERT INTO zones (city, zone, area) VALUES (:city, :zone, :area)");
        $stmt->bindParam(':city', $city);
        $stmt->bindParam(':zone', $zone);
        $stmt->bindParam(':area', $area);
        $stmt->execute();
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Success',
                        text: 'Zone added successfully!',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    });
                });
              </script>";
    } catch (PDOException $e) {
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Error',
                        text: 'Error adding zone: " . $e->getMessage() . "',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
              </script>";
    }
}

// Update Data
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update'])) {
    $id = $_POST['id'];
    $city = $_POST['city'];
    $zone = $_POST['zone'];
    $area = $_POST['area'];

    try {
        $stmt = $pdo->prepare("UPDATE zones SET city=:city, zone=:zone, area=:area WHERE id=:id");
        $stmt->bindParam(':city', $city);
        $stmt->bindParam(':zone', $zone);
        $stmt->bindParam(':area', $area);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Success',
                        text: 'Zone updated successfully!',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    });
                });
              </script>";
    } catch (PDOException $e) {
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Error',
                        text: 'Error updating zone: " . $e->getMessage() . "',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
              </script>";
    }
}

// Delete Data
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete'])) {
    $id = $_POST['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM zones WHERE id=:id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Success',
                        text: 'Zone deleted successfully!',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    });
                });
              </script>";
    } catch (PDOException $e) {
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Error',
                        text: 'Error deleting zone: " . $e->getMessage() . "',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
              </script>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Zone Setup</title>
    <link rel="stylesheet" href="zone.css">
    <!-- SweetAlert2 CSS and JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>

.delete-btn {
            background-color: #ff0000; /* Red background */
            color: white; /* White text */
}

.delete-btn:hover {
            background-color: #cc0000; /* Darker red on hover */
        }
        </style>
</head>
<body>
    <!-- Back to Dashboard Button -->
    <div style="text-align: left; margin-bottom: 20px;">
        <a href="../../dashboard/dashboard.php" style="text-decoration: none; padding: 10px 20px; background: #007bff; color: white; border-radius: 5px;">Back to Dashboard</a>
    </div>

    <div class="form-container">
        <h2>Zone Setup</h2>
        <form method="POST" id="zoneForm">
            <input type="hidden" name="id" id="id">
            <div class="form-group">
                <label>City:</label>
                <input type="text" name="city" id="city">
            </div>
            <div class="form-group">
                <label>Zone:</label>
                <input type="text" name="zone" id="zone" required>
            </div>
            <div class="form-group">
                <label>Area:</label>
                <input type="text" name="area" id="area">
            </div>
            <button type="submit" name="add">Add Zone</button>
            <button type="submit" name="update">Update</button>
        </form>
    </div>

    <h3>Existing Zones</h3>
    <table>
        <tr>
            <th>City</th>
            <th>Zone</th>
            <th>Area</th>
            <th>Actions</th>
        </tr>
        <?php
        try {
            // Fetch data from the zones table
            $sql = "SELECT * FROM zones";
            $stmt = $pdo->query($sql);

            // Check if there are any rows
            if ($stmt->rowCount() > 0) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    echo "<tr>
                            <td>" . htmlspecialchars($row["city"]) . "</td>
                            <td>" . htmlspecialchars($row["zone"]) . "</td>
                            <td>" . htmlspecialchars($row["area"]) . "</td>
                            <td>
                                <button onclick='editZone(" . $row["id"] . ", \"" . htmlspecialchars($row["city"]) . "\", \"" . htmlspecialchars($row["zone"]) . "\", \"" . htmlspecialchars($row["area"]) . "\")'>Edit</button>
                                <button class='delete-btn' onclick='deleteZone(" . $row["id"] . ")'>Delete</button>
                            </td>
                          </tr>";
                }
            } else {
                echo "<tr><td colspan='4'>No zones found</td></tr>";
            }
        } catch (PDOException $e) {
            echo "Error fetching data: " . $e->getMessage();
        }
        ?>
    </table>

    <script>
        // Function to edit zone
        function editZone(id, city, zone, area) {
            document.getElementById('id').value = id;
            document.getElementById('city').value = city;
            document.getElementById('zone').value = zone;
            document.getElementById('area').value = area;
        }

        // Function to delete zone with confirmation
        function deleteZone(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: 'You will not be able to recover this zone!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'No, cancel!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit the form to delete the zone
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '';
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'id';
                    input.value = id;
                    form.appendChild(input);
                    const deleteInput = document.createElement('input');
                    deleteInput.type = 'hidden';
                    deleteInput.name = 'delete';
                    form.appendChild(deleteInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    </script>
</body>
</html>