<?php
// API endpoint for sending WhatsApp messages
header('Content-Type: application/json');

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'error' => 'Only POST method is allowed']);
    exit;
}

// Get the request body
$requestData = json_decode(file_get_contents('php://input'), true);

// Validate the request
if (!isset($requestData['recipient']) || !isset($requestData['message'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'error' => 'Missing recipient or message']);
    exit;
}

// Include WhatsApp service
require_once dirname(__DIR__) . '/services/whatsapp.php';

try {
    // Create WhatsApp service instance
    $whatsappService = new WhatsAppService();
    
    // Send the message
    $whatsappService->sendMessage($requestData['recipient'], $requestData['message']);
    
    // Return success response
    echo json_encode(['success' => true, 'message' => 'WhatsApp message sent successfully']);
} catch (Exception $e) {
    // Log the error
    error_log("WhatsApp API Error: " . $e->getMessage());
    
    // Return error response
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>