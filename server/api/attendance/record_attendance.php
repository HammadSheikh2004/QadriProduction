<?php
require_once '../../config/config.php';
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['employee_id']) || empty($input['attendance_date'])) {
        throw new Exception('Employee ID and attendance date are required');
    }

    // Determine status based on check-in time
    $status = 'Present';
    if (!empty($input['check_in'])) {
        $check_in_time = strtotime($input['check_in']);
        $late_threshold = strtotime('09:30:00');
        if ($check_in_time > $late_threshold) {
            $status = 'Late';
        }
    }

    $sql = "INSERT INTO attendance (
        employee_id, attendance_date, check_in, check_out, status, remarks
    ) VALUES (
        :employee_id, :attendance_date, :check_in, :check_out, :status, :remarks
    ) ON DUPLICATE KEY UPDATE
        check_in = VALUES(check_in),
        check_out = VALUES(check_out),
        status = VALUES(status),
        remarks = VALUES(remarks)";

    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        'employee_id' => $input['employee_id'],
        'attendance_date' => $input['attendance_date'],
        'check_in' => $input['check_in'] ?? null,
        'check_out' => $input['check_out'] ?? null,
        'status' => $status,
        'remarks' => $input['remarks'] ?? null
    ]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Attendance recorded successfully',
            'status' => $status
        ]);
    } else {
        throw new Exception('Failed to record attendance');
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
