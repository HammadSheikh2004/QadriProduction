<?php
function generateUniqueBarcode($conn, $employee_id) {
    do {
        // Generate barcode using employee_id and timestamp for uniqueness
        $timestamp = time();
        $random = mt_rand(1000, 9999);
        
        // Format: EMP-TIMESTAMP-RANDOM (e.g., EMP-1642328476-1234)
        $barcode = 'EMP-' . $timestamp . '-' . $random;
        
        // Check if barcode exists
        $stmt = $conn->prepare("SELECT COUNT(*) FROM employees WHERE barcode = ?");
        $stmt->execute([$barcode]);
        $exists = $stmt->fetchColumn() > 0;
    } while ($exists);
    
    return $barcode;
}

function validateBarcode($barcode) {
    // Validate barcode format
    if (!preg_match('/^EMP-\d{10}-\d{4}$/', $barcode)) {
        return false;
    }
    
    // Additional validation rules
    $parts = explode('-', $barcode);
    if (count($parts) !== 3) {
        return false;
    }
    
    // Timestamp should be a valid past time
    $timestamp = intval($parts[1]);
    if ($timestamp > time() || $timestamp < strtotime('-1 year')) {
        return false;
    }
    
    // Random part should be 4 digits
    if (!preg_match('/^\d{4}$/', $parts[2])) {
        return false;
    }
    
    return true;
}

function generateBarcodeImage($barcode, $output_file = null) {
    // Include the Barcode library (you'll need to install it via composer)
    require_once __DIR__ . '/../vendor/autoload.php';
    
    try {
        // Create Barcode object
        $generator = new Picqer\Barcode\BarcodeGeneratorPNG();
        
        // Generate barcode image
        $barcode_image = $generator->getBarcode(
            $barcode,
            $generator::TYPE_CODE_128,
            3, // bar width
            50 // bar height
        );
        
        if ($output_file) {
            // Save to file if output path is provided
            file_put_contents($output_file, $barcode_image);
            return true;
        } else {
            // Return the image data
            return $barcode_image;
        }
    } catch (Exception $e) {
        error_log("Error generating barcode image: " . $e->getMessage());
        return false;
    }
}
?>
