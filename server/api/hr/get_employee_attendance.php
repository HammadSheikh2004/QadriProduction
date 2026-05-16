<?php
session_start();
require_once('config.php');
require_once('auth.php');

if (!isset($_POST['employee_id'])) {
    exit('Employee ID not provided');
}

$employee_id = $_POST['employee_id'];

// Get employee details
$sql = "SELECT * FROM employees WHERE employee_id = :employee_id";
$stmt = $conn->prepare($sql);
$stmt->execute(['employee_id' => $employee_id]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    exit('Employee not found');
}

// Get attendance records for current month
$sql = "SELECT * FROM attendance 
        WHERE employee_id = :employee_id 
        AND MONTH(date) = MONTH(CURRENT_DATE()) 
        AND YEAR(date) = YEAR(CURRENT_DATE())
        ORDER BY date DESC";
$stmt = $conn->prepare($sql);
$stmt->execute(['employee_id' => $employee_id]);
$attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container">
    <h4><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>'s Attendance</h4>
    <div class="row mb-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Monthly Summary</h5>
                    <?php
                    $present = 0;
                    $late = 0;
                    $absent = 0;
                    foreach ($attendance as $record) {
                        switch ($record['status']) {
                            case 'Present': $present++; break;
                            case 'Late': $late++; break;
                            case 'Absent': $absent++; break;
                        }
                    }
                    ?>
                    <p>Present: <?php echo $present; ?> days</p>
                    <p>Late: <?php echo $late; ?> days</p>
                    <p>Absent: <?php echo $absent; ?> days</p>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attendance as $record): ?>
                <tr>
                    <td><?php echo date('Y-m-d', strtotime($record['date'])); ?></td>
                    <td><?php echo $record['check_in'] ? date('H:i:s', strtotime($record['check_in'])) : '-'; ?></td>
                    <td><?php echo $record['check_out'] ? date('H:i:s', strtotime($record['check_out'])) : '-'; ?></td>
                    <td>
                        <span class="badge badge-<?php 
                            echo $record['status'] == 'Present' ? 'success' : 
                                ($record['status'] == 'Late' ? 'warning' : 'danger'); 
                        ?>">
                            <?php echo $record['status']; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
