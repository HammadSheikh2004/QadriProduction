<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../config/db_connection.php';

try {
    $conn = getConnection();
    
    // Read and execute the SQL file
    $sql = file_get_contents("../../Database/zone_setup.sql");
    
    if ($conn->multi_query($sql)) {
        echo "Table structure updated successfully\n";
        
        // Clear out any remaining results
        while ($conn->more_results() && $conn->next_result()) {
            if ($res = $conn->store_result()) {
                $res->free();
            }
        }
        
        // Show the current table structure
        $result = $conn->query("DESCRIBE zones");
        echo "\nCurrent table structure:\n";
        while ($row = $result->fetch_assoc()) {
            print_r($row);
            echo "\n";
        }
    } else {
        echo "Error executing SQL: " . $conn->error . "\n";
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
