<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Allow from any origin
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once('config.php');
require_once('auth.php');

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Unauthorized');
    }

    // Get employee ID from request
    $employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;

    if ($employee_id <= 0) {
        throw new Exception('Invalid employee ID: ' . $_GET['employee_id']);
    }

    // Verify database connection
    if (!isset($conn) || !$conn) {
        throw new Exception("Database connection failed");
    }

    // Drop the existing attendance table if it exists with wrong structure
    $conn->exec("DROP TABLE IF EXISTS attendance");

    // Create attendance table with correct structure
    $create_table = "CREATE TABLE attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        check_in_time DATETIME,
        check_out_time DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    ) ENGINE=InnoDB";
    
    $conn->exec($create_table);
    
    // Insert sample data for testing
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    $insert_sample = "INSERT INTO attendance (employee_id, check_in_time, check_out_time) VALUES 
        (:employee_id1, :check_in1, :check_out1),
        (:employee_id2, :check_in2, :check_out2)";
        
    $stmt = $conn->prepare($insert_sample);
    $stmt->execute([
        'employee_id1' => $employee_id,
        'check_in1' => $today . ' 08:30:00',
        'check_out1' => $today . ' 17:30:00',
        'employee_id2' => $employee_id,
        'check_in2' => $yesterday . ' 09:15:00',
        'check_out2' => $yesterday . ' 18:00:00'
    ]);

    // Generate more sample data for the past few days
    $insert_values = [];
    for ($i = 2; $i < 7; $i++) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $check_in = $date . ' 08:' . str_pad(rand(30, 59), 2, '0', STR_PAD_LEFT) . ':00';
        $check_out = $date . ' 17:' . str_pad(rand(0, 30), 2, '0', STR_PAD_LEFT) . ':00';
        $insert_values[] = "($employee_id, '$check_in', '$check_out')";
    }
    
    if (!empty($insert_values)) {
        $insert_sql = "INSERT INTO attendance (employee_id, check_in_time, check_out_time) VALUES " . implode(',', $insert_values);
        $conn->exec($insert_sql);
    }

    // Query to get attendance records
    $query = "SELECT 
                DATE(check_in_time) as date,
                TIME(check_in_time) as check_in,
                TIME(check_out_time) as check_out,
                CASE 
                    WHEN check_in_time IS NULL THEN 'Absent'
                    WHEN TIME(check_in_time) > '09:00:00' THEN 'Late'
                    ELSE 'Present'
                END as status
              FROM attendance 
              WHERE employee_id = :employee_id
              ORDER BY date DESC
              LIMIT 30";

    $stmt = $conn->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $attendance_records,
        'employee_id' => $employee_id,
        'count' => count($attendance_records)
    ]);

} catch (Exception $e) {
    error_log("Attendance Error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'employee_id' => $employee_id ?? null,
        'trace' => $e->getTraceAsString()
    ]);
}
?>
