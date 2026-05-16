<?php
session_start();
require_once('../../config/config.php');
require_once('auth.php');

// Check if user has HR access
$user_id = $_SESSION['user_id'];
$hr_access_query = "SELECT access_level FROM hr_access WHERE user_id = ?";
$stmt = $conn->prepare($hr_access_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: dashboard.php");
    exit("Access Denied");
}

$access_level = $result->fetch_assoc()['access_level'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Module - RDBMS</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .hr-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            margin: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            cursor: pointer;
        }
        
        .hr-card:hover {
            transform: translateY(-5px);
        }
        
        .hr-card i {
            font-size: 2em;
            margin-bottom: 15px;
            color: #007bff;
        }
        
        .hr-card h3 {
            margin-bottom: 10px;
            color: #333;
        }
        
        .hr-card p {
            color: #666;
        }
        
        .hr-section {
            padding: 20px;
        }
        
        .access-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8em;
        }
        
        .access-full { background-color: #28a745; color: white; }
        .access-limited { background-color: #ffc107; color: black; }
        .access-view { background-color: #17a2b8; color: white; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12 bg-primary text-white p-3">
                <h2><i class="fas fa-users-cog"></i> HR Management System</h2>
                <span class="access-badge <?php echo 'access-'.strtolower($access_level); ?>">
                    <?php echo $access_level; ?> Access
                </span>
            </div>
        </div>
        
        <div class="row hr-section">
            <!-- Employee Management -->
            <div class="col-md-4">
                <div class="hr-card" onclick="window.location='employee_management.php'">
                    <i class="fas fa-user-tie"></i>
                    <h3>Employee Management</h3>
                    <p>Add, edit, and manage employee information, contracts, and documentation.</p>
                </div>
            </div>
            
            <!-- Interview Management -->
            <div class="col-md-4">
                <div class="hr-card" onclick="window.location='interview_management.php'">
                    <i class="fas fa-comments"></i>
                    <h3>Interview Management</h3>
                    <p>Schedule interviews, manage candidates, and track recruitment process.</p>
                </div>
            </div>
            
            <!-- Task Management -->
            <div class="col-md-4">
                <div class="hr-card" onclick="window.location='task_management.php'">
                    <i class="fas fa-tasks"></i>
                    <h3>Task Management</h3>
                    <p>Assign tasks, track progress, and manage employee workload.</p>
                </div>
            </div>
            
            <!-- Meeting Management -->
            <div class="col-md-4">
                <div class="hr-card" onclick="window.location='meeting_management.php'">
                    <i class="fas fa-calendar-alt"></i>
                    <h3>Meeting Management</h3>
                    <p>Schedule and organize meetings, manage attendees and follow-ups.</p>
                </div>
            </div>
            
            <!-- Reports -->
            <div class="col-md-4">
                <div class="hr-card" onclick="window.location='hr_reports.php'">
                    <i class="fas fa-chart-bar"></i>
                    <h3>Reports & Analytics</h3>
                    <p>Generate reports and analyze HR metrics and performance data.</p>
                </div>
            </div>
            
            <!-- Settings -->
            <?php if ($access_level === 'Full'): ?>
            <div class="col-md-4">
                <div class="hr-card" onclick="window.location='hr_settings.php'">
                    <i class="fas fa-cog"></i>
                    <h3>HR Settings</h3>
                    <p>Configure HR module settings and manage access permissions.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
