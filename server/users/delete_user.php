<?php
session_start();

include '../config/config.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

// Get user ID from query parameter
$user_id = $_GET['id'];

// Delete user
$stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();

// Redirect back to the admin panel
header('Location: ../admin/admin_panel.php');
exit;
?>