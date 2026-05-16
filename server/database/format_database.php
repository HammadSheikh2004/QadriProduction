<?php
session_start();
include '../config/config.php';

// Check admin access
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();

    // Get all tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    // Define protected tables that should not be truncated
    $protected_tables = ['users', 'roles', 'role_permissions'];

    // Disable foreign key checks temporarily
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // Truncate all tables except protected ones
    foreach ($tables as $table) {
        if (!in_array($table, $protected_tables)) {
            $pdo->exec("TRUNCATE TABLE `$table`");
        }
    }

    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // Commit transaction
    $pdo->commit();

    // Set success message
    $_SESSION['success'] = "Database has been formatted successfully (User accounts and permissions preserved)";
    
    // Destroy session for fresh start
    session_destroy();
    
    // Redirect to login page
    header('Location: ../auth/login.php');
    exit;
} catch (Exception $e) {
    // Rollback transaction on error
    $pdo->rollBack();
    $_SESSION['error'] = "Error formatting database: " . $e->getMessage();
    
    // Redirect back to admin panel on error
    header('Location: ../../client/pages/Admin Forms/admin_panel.php');
    exit;
}
