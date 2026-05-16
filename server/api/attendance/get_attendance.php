<?php
require_once '../../config/config.php';
header('Content-Type: application/json');

try {
    if (!isset($_GET['employee_id'])) {
        throw new Exception('Employee ID is required');
    }

    $sql = "SELECT 
                a.attendance_date as date,
                a.check_in,
                a.check_out,
                a.status,
                a.remarks,
                TIMEDIFF(a.check_out, a.check_in) as hours_worked
            FROM attendance a 
            WHERE a.employee_id = ? 
            ORDER BY a.attendance_date DESC 
            LIMIT 30";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_GET['employee_id']]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate statistics
    $stats = [
        'present' => 0,
        'absent' => 0,
        'late' => 0,
        'total_hours' => 0
    ];

    foreach ($records as $record) {
        $stats[$record['status']]++;
        if ($record['hours_worked']) {
            $stats['total_hours'] += strtotime($record['hours_worked']) - strtotime('00:00:00');
        }
    }

    $stats['total_hours'] = round($stats['total_hours'] / 3600, 2); // Convert to hours

    echo json_encode([
        'success' => true,
        'data' => $records,
        'stats' => $stats
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
