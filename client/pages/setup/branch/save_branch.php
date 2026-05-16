<?php
// Prevent any output before headers
ob_start();

// Set headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // Allow CORS for local development
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Log errors to a file instead of outputting them
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

require('../../../../server/config/config.php');

// Process form data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    ob_end_flush();
    exit;
}

// Get the raw POST data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Validate JSON
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data received: ' . json_last_error_msg()]);
    ob_end_flush();
    exit;
}

// Sanitize and validate input
$branchName = filter_var($data['branchName'] ?? '', FILTER_SANITIZE_STRING);
$branchCountryCode = filter_var($data['branchCountryCode'] ?? '', FILTER_SANITIZE_STRING);
$branchCity = filter_var($data['branchCity'] ?? '', FILTER_SANITIZE_STRING);
$branchState = filter_var($data['branchState'] ?? '', FILTER_SANITIZE_STRING);
$branchZipCode = filter_var($data['branchZipCode'] ?? '', FILTER_SANITIZE_STRING);
$branchCurrency = filter_var($data['branchCurrency'] ?? '', FILTER_SANITIZE_STRING);
$companyName = filter_var($data['companyName'] ?? '', FILTER_SANITIZE_STRING);
$firstName = filter_var($data['firstName'] ?? '', FILTER_SANITIZE_STRING);
$lastName = filter_var($data['lastName'] ?? '', FILTER_SANITIZE_STRING);
$ntnNumbers = $data['ntnNumbers'] ?? [];

// Filter and validate NTN numbers
$validNtnNumbers = [];
foreach ($ntnNumbers as $ntn) {
    $cleanNtn = filter_var($ntn, FILTER_SANITIZE_STRING);
    if (!empty($cleanNtn)) {
        $validNtnNumbers[] = $cleanNtn;
    }
}

// Convert NTN numbers to JSON for storage
$ntnNumbersJson = json_encode($validNtnNumbers);

// Validate required fields
$requiredFields = [
    'branchName' => $branchName,
    'branchCountryCode' => $branchCountryCode,
    'branchCity' => $branchCity,
    'branchState' => $branchState,
    'branchCurrency' => $branchCurrency,
    'companyName' => $companyName,
    'firstName' => $firstName,
    'lastName' => $lastName
];

$missingFields = [];
foreach ($requiredFields as $field => $value) {
    if (empty($value)) {
        $missingFields[] = $field;
    }
}

if (!empty($missingFields)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missingFields)]);
    ob_end_flush();
    exit;
}

try {
    // Create connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Create table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS branches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            branch_name VARCHAR(255) NOT NULL,
            country_code VARCHAR(10) NOT NULL,
            city VARCHAR(100) NOT NULL,
            state VARCHAR(100) NOT NULL,
            zip_code VARCHAR(20),
            currency VARCHAR(10) NOT NULL,
            company_name VARCHAR(255) NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            ntn_numbers JSON,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )
    ");
    
    // Insert branch data into database
    $stmt = $pdo->prepare("
        INSERT INTO branches (
            branch_name, 
            country_code, 
            city, 
            state, 
            zip_code, 
            currency, 
            company_name, 
            first_name, 
            last_name, 
            ntn_numbers,
            created_at,
            updated_at
        ) VALUES (
            :branchName, 
            :countryCode, 
            :city, 
            :state, 
            :zipCode, 
            :currency, 
            :companyName, 
            :firstName, 
            :lastName, 
            :ntnNumbers,
            NOW(),
            NOW()
        )
    ");
    
    $stmt->bindParam(':branchName', $branchName);
    $stmt->bindParam(':countryCode', $branchCountryCode);
    $stmt->bindParam(':city', $branchCity);
    $stmt->bindParam(':state', $branchState);
    $stmt->bindParam(':zipCode', $branchZipCode);
    $stmt->bindParam(':currency', $branchCurrency);
    $stmt->bindParam(':companyName', $companyName);
    $stmt->bindParam(':firstName', $firstName);
    $stmt->bindParam(':lastName', $lastName);
    $stmt->bindParam(':ntnNumbers', $ntnNumbersJson);
    
    $stmt->execute();
    
    // Clear output buffer and send success response
    ob_end_clean();
    echo json_encode(['success' => true, 'message' => 'Branch saved successfully']);
    exit;
} catch (PDOException $e) {
    // Clear output buffer and send error response
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    // Clear output buffer and send generic error response
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit;
}
?>