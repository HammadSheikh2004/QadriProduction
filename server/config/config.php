<?php
// config.php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "qadri_updated";

try {
    $pdo = new PDO("mysql:host=$servername;port=3307;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die(json_encode(['error' => 'Connection failed: ' . $e->getMessage()]));
}
