<?php
require_once('config.php');
require_once('includes/header.php');

// Get attendance settings
function getAttendanceSettings($conn) {
    $stmt = $conn->prepare("SELECT * FROM attendance_settings LIMIT 1");
    $stmt->execute();
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$settings) {
        // Set default settings if none exist
        $stmt = $conn->prepare("INSERT INTO attendance_settings (check_in_start, check_in_end, late_after, absent_after) VALUES (?, ?, ?, ?)");
        $stmt->execute(['08:00:00', '17:00:00', '09:00:00', '00:00:00']);
        return [
            'check_in_start' => '08:00:00',
            'check_in_end' => '17:00:00',
            'late_after' => '09:00:00',
            'absent_after' => '00:00:00'
        ];
    }
    
    return $settings;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $response = ['status' => 'error', 'message' => 'Invalid request'];
        
        // Handle barcode/QR code scan
        if (isset($_POST['scan_data'])) {
            $scan_data = $_POST['scan_data'];
            
            // Find employee by barcode
            $stmt = $conn->prepare("SELECT id, employee_id, first_name, last_name FROM employees WHERE barcode = :barcode OR employee_id = :employee_id");
            $stmt->execute([
                'barcode' => $scan_data,
                'employee_id' => $scan_data
            ]);
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$employee) {
                throw new Exception('Employee not found');
            }

            $current_date = date('Y-m-d');
            $current_time = date('H:i:s');
            $current_datetime = date('Y-m-d H:i:s');
            
            // Get attendance settings
            $settings = getAttendanceSettings($conn);
            
            // Check if attendance record exists for today
            $stmt = $conn->prepare("SELECT * FROM attendance WHERE employee_id = ? AND DATE(check_in_time) = ?");
            $stmt->execute([$employee['id'], $current_date]);
            $attendance = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$attendance) {
                // Check in
                $status = 'Present';
                if ($current_time > $settings['late_after']) {
                    $status = 'Late';
                }
                if ($settings['absent_after'] != '00:00:00' && $current_time > $settings['absent_after']) {
                    $status = 'Absent';
                }
                
                $stmt = $conn->prepare("INSERT INTO attendance (employee_id, check_in_time, status) VALUES (?, ?, ?)");
                $stmt->execute([$employee['id'], $current_datetime, $status]);
                
                $response = [
                    'status' => 'success',
                    'message' => "Welcome {$employee['first_name']}! Check-in recorded at " . date('h:i A'),
                    'type' => 'check_in',
                    'time' => date('h:i A'),
                    'employee' => $employee
                ];
            } else if (!$attendance['check_out_time']) {
                // Check out
                $stmt = $conn->prepare("UPDATE attendance SET check_out_time = ? WHERE id = ?");
                $stmt->execute([$current_datetime, $attendance['id']]);
                
                $response = [
                    'status' => 'success',
                    'message' => "Goodbye {$employee['first_name']}! Check-out recorded at " . date('h:i A'),
                    'type' => 'check_out',
                    'time' => date('h:i A'),
                    'employee' => $employee
                ];
            } else {
                throw new Exception('Already checked out for today');
            }
        }
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Create attendance_settings table if it doesn't exist
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS attendance_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        check_in_start TIME NOT NULL DEFAULT '08:00:00',
        check_in_end TIME NOT NULL DEFAULT '17:00:00',
        late_after TIME NOT NULL DEFAULT '09:00:00',
        absent_after TIME NOT NULL DEFAULT '00:00:00',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Table might already exist
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Scanner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://unpkg.com/@zxing/library@latest"></script>
    <style>
        .scanner-container {
            position: relative;
            width: 100%;
            max-width: 500px;
            margin: 20px auto;
            border-radius: 10px;
            overflow: hidden;
        }
        #interactive.viewport {
            position: relative;
            width: 100%;
            height: 300px;
        }
        #interactive.viewport > canvas, #interactive.viewport > video {
            max-width: 100%;
            width: 100%;
        }
        .scanner-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.3);
            border: 2px solid #fff;
            border-radius: 10px;
        }
        .scanner-laser {
            position: absolute;
            left: 0;
            right: 0;
            top: 50%;
            height: 2px;
            background: #f00;
            animation: scan 2s infinite;
        }
        @keyframes scan {
            0% { top: 20%; }
            50% { top: 80%; }
            100% { top: 20%; }
        }
        .result-container {
            margin-top: 20px;
            padding: 20px;
            border-radius: 10px;
            background: #f8f9fa;
        }
        .status-badge {
            font-size: 1.2em;
            padding: 5px 15px;
            border-radius: 20px;
        }
        .status-success {
            background-color: #28a745;
            color: white;
        }
        .status-error {
            background-color: #dc3545;
            color: white;
        }
        .manual-input {
            margin-top: 20px;
            padding: 20px;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="text-center mb-4">
                            <i class="fas fa-qrcode me-2"></i>
                            Attendance Scanner
                        </h2>
                        
                        <div class="scanner-container">
                            <div id="interactive" class="viewport">
                                <video autoplay="true" preload="auto" src="" muted="true" playsinline="true"></video>
                                <canvas class="drawingBuffer"></canvas>
                                <div class="scanner-overlay">
                                    <div class="scanner-laser"></div>
                                </div>
                            </div>
                        </div>

                        <div class="manual-input">
                            <h5>Manual Entry</h5>
                            <div class="input-group">
                                <input type="text" id="manual-code" class="form-control" placeholder="Enter ID or scan barcode">
                                <button class="btn btn-primary" onclick="processManualCode()">
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="result-container">
                            <h4><i class="fas fa-history me-2"></i>Recent Scans</h4>
                            <div id="scanResult"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let codeReader;
        let selectedDeviceId;

        function initScanner() {
            codeReader = new ZXing.BrowserMultiFormatReader();
            codeReader.listVideoInputDevices()
                .then((videoInputDevices) => {
                    if (videoInputDevices.length > 0) {
                        selectedDeviceId = videoInputDevices[0].deviceId;
                        startScanning();
                    } else {
                        console.error('No cameras found.');
                        alert('No cameras found.');
                    }
                })
                .catch((err) => {
                    console.error(err);
                    alert('Error accessing camera.');
                });
        }

        function startScanning() {
            codeReader.decodeFromVideoDevice(selectedDeviceId, 'interactive video', (result, err) => {
                if (result) {
                    processCode(result.text);
                }
                if (err && !(err instanceof ZXing.NotFoundException)) {
                    console.error(err);
                }
            });
        }

        function processCode(code) {
            $.ajax({
                url: 'scan_attendance.php',
                type: 'POST',
                data: { scan_data: code },
                success: function(response) {
                    const data = JSON.parse(response);
                    let statusClass = data.status === 'success' ? 'status-success' : 'status-error';
                    let icon = data.type === 'check_in' ? 'sign-in-alt' : 'sign-out-alt';
                    
                    $('#scanResult').prepend(`
                        <div class="alert alert-${data.status === 'success' ? 'success' : 'danger'} fade show">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-${icon} me-3 fa-2x"></i>
                                <div>
                                    <strong>${data.message}</strong>
                                    ${data.employee ? `<br><small>Employee ID: ${data.employee.employee_id}</small>` : ''}
                                    <br><small>Time: ${data.time}</small>
                                </div>
                            </div>
                        </div>
                    `);

                    // Remove old alerts if there are more than 5
                    if ($('#scanResult .alert').length > 5) {
                        $('#scanResult .alert:last').remove();
                    }
                },
                error: function(xhr) {
                    const data = JSON.parse(xhr.responseText);
                    $('#scanResult').prepend(`
                        <div class="alert alert-danger fade show">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            ${data.message}
                        </div>
                    `);
                }
            });
        }

        function processManualCode() {
            const code = $('#manual-code').val().trim();
            if (code) {
                processCode(code);
                $('#manual-code').val('');
            }
        }

        // Handle Enter key in manual input
        $('#manual-code').keypress(function(e) {
            if (e.which == 13) {
                processManualCode();
            }
        });

        // Initialize scanner when page loads
        $(document).ready(function() {
            initScanner();
        });

        // Cleanup when page is closed
        window.addEventListener('beforeunload', function() {
            if (codeReader) {
                codeReader.reset();
            }
        });
    </script>
</body>
</html>
