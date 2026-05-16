<?php
header('Content-Type: application/json');

// Include the database connection file
require_once('../../../../server/config/config.php');

$newCityName = $_POST["newCityName"];

try {
    // Check if city already exists
    $stmt = $pdo->prepare("SELECT * FROM city WHERE name = :name");
    $stmt->bindParam(':name', $newCityName);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo json_encode(["success" => false, "message" => "City already exists."]);
    } else {
        // Insert new city
        $stmt = $pdo->prepare("INSERT INTO city (name) VALUES (:name)");
        $stmt->bindParam(':name', $newCityName);

        if ($stmt->execute()) {
            // Fetch the updated list of cities
            $stmt = $pdo->query("SELECT id, name FROM city");
            $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(["success" => true, "cities" => $cities]);
        } else {
            echo json_encode(["success" => false, "message" => "Error adding city."]);
        }
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
}

// Close the connection
$pdo = null;
?>