<?php
require_once('../../../../server/config/config.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $newCompany = trim($_POST['newCompany']);
        
        if (empty($newCompany)) {
            throw new Exception('Company name cannot be empty');
        }

        // Debug: Log the company name being checked
        error_log("Checking for company: " . $newCompany);

        // More robust duplicate check
        $stmt = $pdo->prepare("SELECT id, name FROM company WHERE LOWER(name) = LOWER(?)");
        $stmt->execute([trim($newCompany)]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Debug: Log the found duplicate
            error_log("Found duplicate: " . json_encode($existing));
            throw new Exception('Company already exists with name: ' . $existing['name']);
        }

        // Start transaction
        $pdo->beginTransaction();

        try {
            // Insert new company with explicit unique check
            $stmt = $pdo->prepare("INSERT INTO company (name) 
                                 SELECT ? 
                                 WHERE NOT EXISTS (
                                     SELECT 1 FROM company WHERE LOWER(name) = LOWER(?)
                                 )");
            $stmt->execute([$newCompany, $newCompany]);

            if ($stmt->rowCount() === 0) {
                throw new Exception('Company could not be added - possible duplicate');
            }

            $newId = $pdo->lastInsertId();
            $pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Company added successfully',
                'company' => [
                    'id' => $newId,
                    'name' => $newCompany
                ]
            ]);

        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }

    } catch (Exception $e) {
        error_log("Error adding company: " . $e->getMessage());
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'debug' => [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}
?>