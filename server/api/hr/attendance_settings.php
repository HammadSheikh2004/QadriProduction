<?php
require_once('config.php');
require_once('auth.php');

// Create attendance_settings table if it doesn't exist
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS attendance_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        check_in_start TIME NOT NULL DEFAULT '08:00:00',
        check_in_end TIME NOT NULL DEFAULT '17:00:00',
        late_after TIME NOT NULL DEFAULT '09:00:00',
        absent_after TIME NOT NULL DEFAULT '00:00:00',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
} catch (PDOException $e) {
    $_SESSION['error_message'] = 'Error creating table: ' . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $check_in_start = $_POST['check_in_start'];
        $check_in_end = $_POST['check_in_end'];
        $late_after = $_POST['late_after'];
        $absent_after = $_POST['absent_after'];

        // Validate times
        $times = [$check_in_start, $check_in_end, $late_after, $absent_after];
        foreach ($times as $time) {
            if ($time !== '00:00:00' && !preg_match('/^(?:2[0-3]|[01][0-9]):[0-5][0-9]:[0-5][0-9]$/', $time)) {
                throw new Exception('Invalid time format. Please use HH:MM:SS format.');
            }
        }

        // Update or insert settings
        $stmt = $conn->prepare("SELECT id FROM attendance_settings LIMIT 1");
        $stmt->execute();
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($settings) {
            $stmt = $conn->prepare("UPDATE attendance_settings SET 
                check_in_start = ?, 
                check_in_end = ?, 
                late_after = ?, 
                absent_after = ?
                WHERE id = ?");
            $stmt->execute([$check_in_start, $check_in_end, $late_after, $absent_after, $settings['id']]);
        } else {
            $stmt = $conn->prepare("INSERT INTO attendance_settings 
                (check_in_start, check_in_end, late_after, absent_after) 
                VALUES (?, ?, ?, ?)");
            $stmt->execute([$check_in_start, $check_in_end, $late_after, $absent_after]);
        }

        $_SESSION['success_message'] = 'Attendance settings updated successfully!';
        header('Location: attendance_settings.php');
        exit;

    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        header('Location: attendance_settings.php');
        exit;
    }
}

// Get current settings
try {
    $stmt = $conn->prepare("SELECT * FROM attendance_settings LIMIT 1");
    $stmt->execute();
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings) {
        $settings = [
            'check_in_start' => '08:00:00',
            'check_in_end' => '17:00:00',
            'late_after' => '09:00:00',
            'absent_after' => '00:00:00'
        ];
    }
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Error loading settings: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .time-input {
            width: 150px;
        }
        .setting-card {
            border-left: 4px solid #007bff;
            background-color: #f8f9fa;
            margin-bottom: 1rem;
            padding: 1rem;
            border-radius: 0.25rem;
        }
        .help-text {
            color: #6c757d;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="text-center mb-4">
                            <i class="fas fa-cog me-2"></i>
                            Attendance Settings
                        </h2>

                        <?php if (isset($_SESSION['success_message'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php 
                                    echo $_SESSION['success_message'];
                                    unset($_SESSION['success_message']);
                                ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['error_message'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?php 
                                    echo $_SESSION['error_message'];
                                    unset($_SESSION['error_message']);
                                ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="attendance_settings.php">
                            <div class="setting-card">
                                <div class="mb-3">
                                    <label for="check_in_start" class="form-label">Work Day Start Time</label>
                                    <input type="time" step="1" class="form-control time-input" id="check_in_start" 
                                           name="check_in_start" value="<?php echo $settings['check_in_start']; ?>" required>
                                    <div class="help-text">The official start time of the work day</div>
                                </div>

                                <div class="mb-3">
                                    <label for="check_in_end" class="form-label">Work Day End Time</label>
                                    <input type="time" step="1" class="form-control time-input" id="check_in_end" 
                                           name="check_in_end" value="<?php echo $settings['check_in_end']; ?>" required>
                                    <div class="help-text">The official end time of the work day</div>
                                </div>
                            </div>

                            <div class="setting-card">
                                <div class="mb-3">
                                    <label for="late_after" class="form-label">Late Threshold Time</label>
                                    <input type="time" step="1" class="form-control time-input" id="late_after" 
                                           name="late_after" value="<?php echo $settings['late_after']; ?>" required>
                                    <div class="help-text">Employees will be marked as 'Late' if they check in after this time</div>
                                </div>

                                <div class="mb-3">
                                    <label for="absent_after" class="form-label">Absent Threshold Time</label>
                                    <input type="time" step="1" class="form-control time-input" id="absent_after" 
                                           name="absent_after" value="<?php echo $settings['absent_after']; ?>">
                                    <div class="help-text">Employees will be marked as 'Absent' if they check in after this time (set to 00:00:00 to disable)</div>
                                </div>
                            </div>

                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Save Settings
                                </button>
                                <a href="manage_employees.php" class="btn btn-secondary ms-2">
                                    <i class="fas fa-arrow-left me-2"></i>
                                    Back
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
