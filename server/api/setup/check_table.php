<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../config/db_connection.php';

try {
    $conn = getConnection();
    
    // Check if table exists
    $result = $conn->query("SHOW TABLES LIKE 'zones'");
    if ($result->num_rows > 0) {
        echo "zones table exists\n";
        
        // Show table structure
        $result = $conn->query("DESCRIBE zones");
        echo "\nTable structure:\n";
        while ($row = $result->fetch_assoc()) {
            echo print_r($row, true) . "\n";
        }
        
        // Show any existing records
        $result = $conn->query("SELECT * FROM zones");
        echo "\nExisting records:\n";
        while ($row = $result->fetch_assoc()) {
            echo print_r($row, true) . "\n";
        }
    } else {
        echo "zones table does not exist\n";
        
        // Create the table
        $sql = file_get_contents(__DIR__ . "/../../Database/zone_setup.sql");
        if ($conn->multi_query($sql)) {
            echo "Table created successfully\n";
        } else {
            echo "Error creating table: " . $conn->error . "\n";
        }
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
