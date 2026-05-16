<?php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);

    if ($name) {
        try {
            // Use prepared statements to prevent SQL injection
            $stmt = $conn->prepare("INSERT INTO accountheads (name, description) VALUES (:name, :description)");
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->execute();

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            // Log error to a file
            file_put_contents('pdo_errors.log', $e->getMessage(), FILE_APPEND);
            echo "Error: Could not add the account head.";
        }
    } else {
        echo "Name is required.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Account Head</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h1>Add Account Head</h1>
    <form method="POST">
        <label for="name">Name:</label>
        <input type="text" id="name" name="name" required>
        <br>
        <label for="description">Description:</label>
        <textarea id="description" name="description"></textarea>
        <br>
        <button type="submit">Add</button>
    </form>
    <a href="index.php">Back</a>
</body>
</html>