<?php

class WhatsAppService {
    private $instanceId;
    private $token;
    private $endpoint;
    private $logger;

    public function __construct() {
        // Security constant to prevent direct access to config
        define('SECURE_ACCESS', true);
        
        // Load config
        $config = require_once dirname(__DIR__) . '/config/credentials.php';
        
        // Set credentials
        $this->instanceId = $config['whatsapp']['instanceId'];
        $this->token = $config['whatsapp']['token'];
        $this->endpoint = str_replace('{instance_id}', $this->instanceId, $config['whatsapp']['endpoint_base']);
        
        // Logger setup
        $this->logger = function($message) {
            error_log("[WhatsApp Service] " . $message);
        };
    }

    public function formatPhoneNumber($phone) {
        try {
            // Remove all non-numeric characters
            $phone = preg_replace('/[^0-9]/', '', $phone);
            ($this->logger)("Raw phone number: $phone");
            
            // Remove common prefixes
            $phone = preg_replace('/^00/', '', $phone);
            $phone = preg_replace('/^\+/', '', $phone);
            
            // Format for Pakistan (92 prefix)
            if (strlen($phone) < 10) {
                throw new Exception("Phone number too short: $phone");
            }

            // Handle different formats
            if (substr($phone, 0, 2) === '92') {
                // Already has country code
                $formattedNumber = $phone;
            } elseif (substr($phone, 0, 1) === '0') {
                // Remove leading zero and add country code
                $formattedNumber = '92' . substr($phone, 1);
            } else {
                // Add country code to raw number
                $formattedNumber = '92' . $phone;
            }

            // Validate final format
            if (!preg_match('/^92\d{10}$/', $formattedNumber)) {
                throw new Exception("Invalid phone number format after processing: $formattedNumber");
            }

            ($this->logger)("Formatted phone number: $formattedNumber");
            return $formattedNumber;

        } catch (Exception $e) {
            ($this->logger)("Phone formatting error: " . $e->getMessage());
            return false;
        }
    }

    public function isValidPhoneNumber($phone) {
        return (bool)$this->formatPhoneNumber($phone);
    }

    public function sendMessage($phone, $message) {
        try {
            $formattedPhone = $this->formatPhoneNumber($phone);
            if (!$formattedPhone) {
                throw new Exception("Invalid phone number");
            }

            $ch = curl_init();
            if ($ch === false) {
                throw new Exception("Failed to initialize cURL");
            }

            curl_setopt_array($ch, [
                CURLOPT_URL => $this->endpoint,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode([
                    'chatId' => $formattedPhone . '@c.us',
                    'message' => $message
                ]),
                CURLOPT_HTTPHEADER => [
                    "Accept: application/json",
                    "Content-Type: application/json",
                    "Authorization: Bearer " . $this->token
                ],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1
            ]);

            $response = curl_exec($ch);
            $error = curl_error($ch);
            $errno = curl_errno($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($errno || $error) {
                throw new Exception("Connection error ($errno): $error");
            }

            curl_close($ch);

            if ($httpCode < 200 || $httpCode >= 300) {
                throw new Exception("API error: HTTP $httpCode - " . ($response ? $response : 'No response'));
            }

            return true;
        } catch (Exception $e) {
            ($this->logger)("WhatsApp Send Error: " . $e->getMessage());
            throw $e;
        }
    }
}