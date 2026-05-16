<?php
require_once('config.php');

header('Content-Type: application/json');

if (!isset($_GET['dept_code'])) {
    echo json_encode(['success' => false, 'error' => 'Department code is required']);
    exit;
}

try {
    $dept_code = $_GET['dept_code'];
    $year = date('Y');

    // Get the highest sequence number for this department and year
    $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(employee_id, '-', -1) AS UNSIGNED)) as max_sequence 
            FROM employees 
            WHERE employee_id LIKE :pattern";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute(['pattern' => $year . '-' . $dept_code . '-%']);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    $next_sequence = ($result['max_sequence'] ?? 0) + 1;

    echo json_encode([
        'success' => true,
        'sequence' => $next_sequence
    ]);

} catch (Exception $e) {
    error_log("Error generating sequence: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Error generating sequence'
    ]);
}
?>
