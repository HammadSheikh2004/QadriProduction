<?php
require_once('../server/config/config.php');

$term = $_GET['term'] ?? '';
$stmt = $pdo->prepare("SELECT name FROM products WHERE name LIKE ?");
$stmt->execute(["$term%"]);
$names = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo json_encode($names);
?>
