<?php
require_once'../../../../server/config/config.php';

// Add barcode field to employees table if it doesn't exist
try {
    $pdo->exec("ALTER TABLE employees ADD COLUMN IF NOT EXISTS barcode VARCHAR(50) UNIQUE");
    $pdo->exec("ALTER TABLE employees ADD COLUMN IF NOT EXISTS photo VARCHAR(255)");
} catch (PDOException $e) {
    // Column might already exist
}

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Handle photo upload
        $photo_path = null;
        if (isset($_FILES['employee_photo']) && $_FILES['employee_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../../uploads/employee_photos/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['employee_photo']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png'];
            
            if (!in_array($file_extension, $allowed_extensions)) {
                throw new Exception('Only JPG, JPEG & PNG files are allowed');
            }
            
            if ($_FILES['employee_photo']['size'] > 2 * 1024 * 1024) {
                throw new Exception('File size should not exceed 2MB');
            }
            
            $photo_name = uniqid() . '_' . time() . '.' . $file_extension;
            $target_path = $upload_dir . $photo_name;
            
            if (!move_uploaded_file($_FILES['employee_photo']['tmp_name'], $target_path)) {
                throw new Exception('Failed to upload photo');
            }
            
            $photo_path = $photo_name;
        }

        // Prepare the data array for employee insertion
        $employee_data = [
            'employee_id' => $_POST['employee_id'],
            'barcode' => $_POST['barcode'],
            'first_name' => $_POST['first_name'],
            'last_name' => $_POST['last_name'],
            'designation' => $_POST['position'] ?? null, // Map position to designation
            'cnic' => $_POST['cnic'] ?? null,
            'email' => $_POST['email'] ?? null,
            'phone_primary' => $_POST['phone_primary'] ?? null,
            'phone_secondary' => $_POST['phone_secondary'] ?? null,
            'photo' => $photo_path, // Changed from photo_path to photo
            'date_of_birth' => !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null,
            'place_of_birth' => $_POST['place_of_birth'] ?? null,
            'gender' => $_POST['gender'] ?? null,
            'marital_status' => $_POST['marital_status'] ?? null,
            'religion' => $_POST['religion'] ?? null,
            'caste' => $_POST['caste'] ?? null,
            'nationality' => $_POST['nationality'] ?? null,
            'address' => $_POST['address'] ?? null,
            'city' => $_POST['city'] ?? null,
            'state' => $_POST['state'] ?? null,
            'postal_code' => $_POST['postal_code'] ?? null,
            'country' => $_POST['country'] ?? null,
            'department_id' => $_POST['department'] ?? null,
            'position' => $_POST['position'] ?? null,
            'employment_type' => $_POST['employment_type'] ?? null,
            'hire_date' => !empty($_POST['hire_date']) ? $_POST['hire_date'] : null,
            'reporting_manager_id' => !empty($_POST['reporting_manager_id']) ? $_POST['reporting_manager_id'] : null,
            'work_location' => $_POST['work_location'] ?? null,
            'blood_group' => $_POST['blood_group'] ?? null,
            'has_diseases' => isset($_POST['has_diseases']) ? 1 : 0,
            'disease_details' => $_POST['disease_details'] ?? null,
            'has_disability' => isset($_POST['has_disability']) ? 1 : 0,
            'disability_details' => $_POST['disability_details'] ?? null,
            'skills' => $_POST['skills'] ?? null,
            'languages' => $_POST['languages'] ?? null,
            'remarks' => $_POST['remarks'] ?? null,
            'status' => 'Active',
        ];

        // Build SQL query dynamically
        $columns = implode(', ', array_keys($employee_data));
        $values = implode(', ', array_fill(0, count($employee_data), '?'));
        
        $sql = "INSERT INTO employees ($columns) VALUES ($values)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($employee_data));
        
        $employee_id = $pdo->lastInsertId();

        // Insert salary components
        if (isset($_POST['basic_salary'])) {
            $salary_sql = "INSERT INTO salary_components (
                employee_id, basic_salary, monthly_bonus, quarterly_bonus,
                yearly_bonus, sales_commission_percentage,
                housing_allowance, transport_allowance, medical_allowance
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $salary_stmt = $pdo->prepare($salary_sql);
            $salary_stmt->execute([
                $employee_id,
                $_POST['basic_salary'] ?? 0,
                $_POST['monthly_bonus'] ?? 0,
                $_POST['quarterly_bonus'] ?? 0,
                $_POST['yearly_bonus'] ?? 0,
                $_POST['sales_commission_percentage'] ?? 0,
                $_POST['housing_allowance'] ?? 0,
                $_POST['transport_allowance'] ?? 0,
                $_POST['medical_allowance'] ?? 0
            ]);
        }

        // Insert education history
        if (isset($_POST['education_level']) && is_array($_POST['education_level'])) {
            $edu_sql = "INSERT INTO employee_education (
                employee_id, education_level_id, institution_name, field_of_study,
                start_date, end_date, grade_or_gpa
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?
            )";
            
            $edu_stmt = $pdo->prepare($edu_sql);
            
            foreach ($_POST['education_level'] as $key => $level) {
                if (!empty($level)) {
                    $edu_data = [
                        $employee_id,
                        $level,
                        $_POST['institution'][$key] ?? null,
                        $_POST['field_of_study'][$key] ?? null,
                        $_POST['edu_start_date'][$key] ?? null,
                        $_POST['edu_end_date'][$key] ?? null,
                        $_POST['grade_gpa'][$key] ?? null
                    ];
                    $edu_stmt->execute($edu_data);
                }
            }
        }

        // Insert work history
        if (isset($_POST['company_name']) && is_array($_POST['company_name'])) {
            $work_sql = "INSERT INTO employee_work_history (
                employee_id, company_name, position,
                start_date, end_date, reference_name, reference_contact
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?
            )";
            
            $work_stmt = $pdo->prepare($work_sql);
            
            foreach ($_POST['company_name'] as $key => $company) {
                if (!empty($company)) {
                    $work_data = [
                        $employee_id,
                        $company,
                        $_POST['work_position'][$key] ?? null,
                        $_POST['work_start_date'][$key] ?? null,
                        $_POST['work_end_date'][$key] ?? null,
                        $_POST['reference_name'][$key] ?? null,
                        $_POST['reference_contact'][$key] ?? null
                    ];
                    $work_stmt->execute($work_data);
                }
            }
        }

        $pdo->commit();
        $success_message = "Employee added successfully!";
        
        // Return JSON response for AJAX request
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            echo json_encode(['success' => true, 'message' => $success_message]);
            exit;
        }
        
        // Regular form submission redirect
        header("Location: manage_employees.php?success=1");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Error: " . $e->getMessage();
        
        // Return JSON response for AJAX request
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            echo json_encode(['success' => false, 'message' => $error_message]);
            exit;
        }
    }
}

// Handle success message from redirect
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success_message = "Employee added successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="css/employee_form.css">
    <style>
        /* Tab Styles */
        .tab-container {
            margin: 20px 0;
        }

        .tab-buttons {
            margin-bottom: 20px;
            border-bottom: 1px solid #dee2e6;
        }

        .tab-button {
            padding: 10px 20px;
            margin-right: 5px;
            border: 1px solid #dee2e6;
            border-bottom: none;
            background: #f8f9fa;
            cursor: pointer;
            border-radius: 5px 5px 0 0;
        }

        .tab-button:hover {
            background: #e9ecef;
        }

        .tab-button.active {
            background: #fff;
            border-bottom: 2px solid #007bff;
            color: #007bff;
        }

        .tab-content {
            display: none;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-top: none;
            border-radius: 0 0 5px 5px;
        }

        .tab-content.active {
            display: block;
        }

        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .required {
            color: red;
        }

        /* Barcode Preview */
        .barcode-preview {
            background: white;
            padding: 10px;
            border: 1px solid #ddd;
            min-height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Button Styles */
        .form-actions {
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
            text-align: right;
        }

        .btn {
            padding: 8px 16px;
            margin-left: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            height: 31px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 60px;
        }

        .btn-primary {
            background: #007bff;
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        /* Delete Button Styles */
        .delete-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .delete-btn:hover {
            background-color: #c82333;
        }

        /* Confirmation Modal Styles */
        .confirmation-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border-radius: 8px;
            width: 400px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            position: relative;
        }

        .modal-header {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #dee2e6;
        }

        .modal-title {
            margin: 0;
            color: #dc3545;
            font-size: 1.25rem;
        }

        .modal-body {
            margin-bottom: 20px;
            color: #495057;
        }

        .modal-footer {
            padding-top: 15px;
            border-top: 1px solid #dee2e6;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-confirm-delete {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-confirm-delete:hover {
            background-color: #c82333;
        }

        .btn-cancel {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-cancel:hover {
            background-color: #5a6268;
        }

        .close-modal {
            position: absolute;
            right: 15px;
            top: 10px;
            font-size: 28px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
        }

        .close-modal:hover {
            color: #000;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 5px;
            align-items: center;
        }

        .action-buttons a,
        .action-buttons button {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            line-height: 1.5;
            border-radius: 0.2rem;
            text-decoration: none;
            border: none;
            cursor: pointer;
            height: 31px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 60px;
        }

        .btn-edit {
            background-color: #007bff;
            color: white;
        }

        .btn-edit:hover {
            background-color: #0056b3;
            color: white;
        }

        .btn-id-card {
            background-color: #17a2b8;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
        }

        .btn-id-card:hover {
            background-color: #138496;
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .btn-id-card i {
            font-size: 14px;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: flex-start;
            align-items: center;
        }

        .action-buttons .btn {
            padding: 5px 10px;
            font-size: 14px;
        }

        /* Page Header Styles */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .back-button {
            background-color: #6c757d;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            transition: background-color 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-button:hover {
            background-color: #5a6268;
            color: white;
            text-decoration: none;
        }

        .back-button i {
            font-size: 0.9em;
        }

        /* Attendance Button Styles */
        .btn-attendance {
            background-color: #17a2b8;
            color: white;
        }

        .btn-attendance:hover {
            background-color: #138496;
            color: white;
        }

        /* Attendance Modal Styles */
        .attendance-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .attendance-modal-content {
            position: relative;
            background-color: #fff;
            margin: 50px auto;
            padding: 20px;
            width: 80%;
            max-width: 800px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .attendance-close {
            position: absolute;
            right: 20px;
            top: 10px;
            font-size: 28px;
            font-weight: bold;
            color: #666;
            cursor: pointer;
        }

        .attendance-close:hover {
            color: #000;
        }

        .attendance-header {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }

        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .attendance-table th,
        .attendance-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .attendance-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }

        .attendance-table tr:hover {
            background-color: #f5f5f5;
        }

        .attendance-status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .status-present {
            background-color: #28a745;
            color: white;
        }

        .status-absent {
            background-color: #dc3545;
            color: white;
        }

        .status-late {
            background-color: #ffc107;
            color: black;
        }

        /* Photo Upload Styles */
        .photo-upload-container {
            text-align: center;
            margin-bottom: 20px;
        }

        .photo-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 10px;
            border: 2px solid #ddd;
        }

        .photo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .upload-btn-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .upload-btn-wrapper input[type=file] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
        }

        /* Add these styles in the <style> section */
        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
            background-color: #fff;
        }

        .history-table th,
        .history-table td {
            padding: 12px;
            border: 1px solid #dee2e6;
        }

        .history-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            text-align: left;
        }

        .history-table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .add-history-btn {
            padding: 8px 16px;
            font-size: 14px;
            border-radius: 4px;
            background: #28a745;
            color: white;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .add-history-btn:hover {
            background: #218838;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .delete-history-btn {
            padding: 4px 8px;
            font-size: 12px;
            border-radius: 3px;
            background: #dc3545;
            color: white;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .delete-history-btn:hover {
            background: #c82333;
        }

        #education-history,
        #work-history {
            margin-bottom: 2rem;
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .checkbox-group {
            padding: 10px;
            border-radius: 4px;
            background: #f8f9fa;
        }

        .checkbox-group textarea {
            margin-top: 10px;
            transition: all 0.3s ease;
        }

        #disease_details_div {
            padding-top: 10px;
            border-top: 1px solid #dee2e6;
            margin-top: 10px;
        }

        /* Add these to your existing styles */
        .is-invalid {
            border-color: #dc3545 !important;
        }

        .form-actions .btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .btn .fa-spinner {
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="page-header">
            <div class="d-flex align-items-center">
                <h2>Employee Management</h2>
            </div>
            <div class="d-flex align-items-center">
                <a href="../../dashboard/dashboard.php" class="back-button">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <!-- Employee Entry Form -->
        <form method="POST" enctype="multipart/form-data" id="employee_form" class="no-print">
            <div class="tab-container">
                <div class="tab-buttons">
                    <button type="button" class="tab-button active" data-tab="basic">Basic Information</button>
                    <button type="button" class="tab-button" data-tab="personal">Personal Details</button>
                    <button type="button" class="tab-button" data-tab="contact">Contact Information</button>
                    <button type="button" class="tab-button" data-tab="employment">Employment Details</button>
                    <button type="button" class="tab-button" data-tab="education">Education & Work History</button>
                    <button type="button" class="tab-button" data-tab="salary">Salary & Benefits</button>
                    <button type="button" class="tab-button" data-tab="health">Health Information</button>
                    <button type="button" class="tab-button" data-tab="additional">Additional Information</button>
                </div>

                <!-- Basic Information Tab -->
                <div class="tab-content active" id="basic-tab">
                    <div class="form-grid">
                        <!-- Photo upload section -->
                        <div class="form-group photo-upload-container">
                            <label>Employee Photo:</label>
                            <div class="custom-file">
                                <input type="file" name="employee_photo" id="employee_photo" class="custom-file-input" accept="image/*">
                                <label class="custom-file-label" for="employee_photo">Choose file</label>
                            </div>
                            <small class="form-text text-muted">Upload a passport-size photo (Max size: 2MB)</small>
                            <div class="mt-2">
                                <img id="photoPreview" src="../../../../assets/images/default-avatar.png" alt="Photo Preview" style="max-width: 150px; display: none;">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Employee ID: <span class="required">*</span></label>
                            <input type="text" name="employee_id" required readonly>
                            <small class="form-text text-muted">Will be auto-generated</small>
                        </div>

                        <div class="form-group">
                            <label>Barcode Preview:</label>
                            <div class="barcode-preview" style="background: white; padding: 10px; border: 1px solid #ddd; min-height: 120px;"></div>
                        </div>

                        <div class="form-group">
                            <label>First Name: <span class="required">*</span></label>
                            <input type="text" name="first_name" required>
                        </div>

                        <div class="form-group">
                            <label>Last Name: <span class="required">*</span></label>
                            <input type="text" name="last_name" required>
                        </div>

                        <div class="form-group">
                            <label>Department: <span class="required">*</span></label>
                            <div class="d-flex">
                                <select name="department" required class="form-control">
                                    <option value="">Select Department</option>
                                    <?php
                                    $dept_query = "SELECT id, dept_name FROM departments ORDER BY dept_name";
                                    $dept_stmt = $pdo->prepare($dept_query);
                                    $dept_stmt->execute();
                                    while ($dept = $dept_stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo "<option value='" . $dept['id'] . "'>" . htmlspecialchars($dept['dept_name']) . "</option>";
                                    }
                                    ?>
                                </select>
                                <button type="button" class="btn btn-primary ml-2" onclick="openDepartmentModal()">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Email: <span class="required"></span></label>
                            <input type="email" name="email">
                        </div>

                        <div class="form-group">
                            <label>CNIC: <span class="required"></span></label>
                            <input type="text" name="cnic" pattern="\d{5}-\d{7}-\d{1}" 
                                   placeholder="12345-1234567-1">
                            <small>Format: XXXXX-XXXXXXX-X</small>
                        </div>

                    </div>
                </div>

                <!-- Personal Details Tab -->
                <div class="tab-content" id="personal-tab">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Date of Birth: <span class="required"></span></label>
                            <input type="date" name="date_of_birth">
                        </div>

                        <div class="form-group">
                            <label>Place of Birth:</label>
                            <input type="text" name="place_of_birth">
                        </div>

                        <div class="form-group">
                            <label>Gender: <span class="required"></span></label>
                            <select name="gender">
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Marital Status: <span class="required"></span></label>
                            <select name="marital_status">
                                <option value="">Select Status</option>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Divorced">Divorced</option>
                                <option value="Widowed">Widowed</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Religion:</label>
                            <input type="text" name="religion" value="Islam">
                        </div>

                        <div class="form-group">
                            <label>Cast:</label>
                            <input type="text" name="caste">
                        </div>

                        <div class="form-group">
                            <label>Nationality: <span class="required"></span></label>
                            <input type="text" name="nationality" value="Pakistan">
                        </div>
                    </div>
                </div>

                <!-- Contact Information Tab -->
                <div class="tab-content" id="contact-tab">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Address:</label>
                            <textarea name="address" rows="3"></textarea>
                        </div>

                        <div class="form-group">
                            <label>City: <span class="required"></span></label>
                            <input type="text" name="city" value="Karachi">
                        </div>

                        <div class="form-group">
                            <label>State:</label>
                            <input type="text" name="state" value="Sindh">
                        </div>

                        <div class="form-group">
                            <label>Postal Code:</label>
                            <input type="text" name="postal_code">
                        </div>

                        <div class="form-group">
                            <label>Country: <span class="required"></span></label>
                            <input type="text" name="country" value="Pakistan">
                        </div>

                        <div class="form-group">
                            <label>Primary Phone: <span class="required"></span></label>
                            <input type="tel" name="phone_primary">
                        </div>

                        <div class="form-group">
                            <label>Secondary Phone:</label>
                            <input type="tel" name="phone_secondary">
                        </div>
                    </div>
                </div>

                <!-- Employment Details Tab -->
                <div class="tab-content" id="employment-tab">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Position: <span class="required">*</span></label>
                            <input type="text" name="position" value="Sales Officer" required>
                        </div>

                        <div class="form-group">
                            <label>Employment Type: <span class="required"></span></label>
                            <select name="employment_type">
                                <option value="Full-time">Full-time</option>
                                <option value="Part-time">Part-time</option>
                                <option value="Contract">Contract</option>
                                <option value="Temporary">Temporary</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Hire Date: <span class="required"></span></label>
                            <input type="date" name="hire_date">
                        </div>

                        <div class="form-group">
                            <label>Reporting Manager:</label>
                            <select name="reporting_manager_id">
                                <option value="">Ahsan Adil</option>
                                <?php
                                $manager_sql = "SELECT id, first_name, last_name FROM employees WHERE status = 'Active' ORDER BY first_name";
                                $manager_stmt = $pdo->query($manager_sql);
                                while ($manager = $manager_stmt->fetch(PDO::FETCH_ASSOC)):
                                ?>
                                <option value="<?php echo $manager['id']; ?>">
                                    <?php echo $manager['first_name'] . ' ' . $manager['last_name']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Work Location:</label>
                            <input type="text" name="work_location">
                        </div>
                    </div>
                </div>

                <!-- Education & Work History Tab -->
                <div class="tab-content" id="education-tab">
                    <h3 class="mb-4">Education History</h3>
                    <div id="education-history">
                        <div class="table-responsive">
                            <table class="history-table">
                                <thead>
                                    <tr>
                                        <th>Level</th>
                                        <th>Institution</th>
                                        <th>Field of Study</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Grade/GPA</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="education-entries">
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="add-history-btn mt-3" onclick="addEducationEntry()">
                            <i class="fas fa-plus"></i> Add Education
                        </button>
                    </div>

                    <h3 class="mb-4 mt-5">Work History</h3>
                    <div id="work-history">
                        <div class="table-responsive">
                            <table class="history-table">
                                <thead>
                                    <tr>
                                        <th>Company</th>
                                        <th>Position</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Reference Name</th>
                                        <th>Reference Contact</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="work-entries">
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="add-history-btn mt-3" onclick="addWorkEntry()">
                            <i class="fas fa-plus"></i> Add Work History
                        </button>
                    </div>
                </div>

                <!-- Salary & Benefits Tab -->
                <div class="tab-content" id="salary-tab">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Base Salary: <span class="required">*</span></label>
                            <input type="number" name="basic_salary" required step="0.01">
                        </div>

                        <div class="form-group">
                            <label>Monthly Bonus:</label>
                            <input type="number" name="monthly_bonus" step="0.01" value="0">
                        </div>

                        <div class="form-group">
                            <label>Quarterly Bonus:</label>
                            <input type="number" name="quarterly_bonus" step="0.01" value="0">
                        </div>

                        <div class="form-group">
                            <label>Yearly Bonus:</label>
                            <input type="number" name="yearly_bonus" step="0.01" value="0">
                        </div>

                        <div class="form-group">
                            <label>Sales Commission (%):</label>
                            <input type="number" name="sales_commission_percentage" step="0.01" value="0">
                        </div>

                        <div class="form-group">
                            <label>Housing Allowance:</label>
                            <input type="number" name="housing_allowance" step="0.01" value="0">
                        </div>

                        <div class="form-group">
                            <label>Transport Allowance:</label>
                            <input type="number" name="transport_allowance" step="0.01" value="0">
                        </div>

                        <div class="form-group">
                            <label>Medical Allowance:</label>
                            <input type="number" name="medical_allowance" step="0.01" value="0">
                        </div>
                    </div>

                    <div class="salary-summary">
                        <h4>Salary Summary</h4>
                        <p>Monthly Total: <span class="salary-total" id="total_monthly">0.00</span></p>
                        <p>Annual Package: <span class="salary-total" id="annual_package">0.00</span></p>
                    </div>
                </div>

                <!-- Health Information Tab -->
                <div class="tab-content" id="health-tab">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="mb-2">Blood Group:</label>
                            <select name="blood_group" class="form-control">
                                <option value="">Select Blood Group</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Medical Conditions:</label>
                            <div class="checkbox-group">
                                <label class="mb-2">
                                    <input type="checkbox" name="has_diseases" id="has_diseases" value="1">
                                    Has Medical Conditions
                                </label>
                                <div id="disease_details_div" style="display: none;">
                                    <textarea name="disease_details" class="form-control" rows="3" 
                                        placeholder="Please specify any medical conditions"></textarea>
                                    <small class="text-muted">* Required when medical conditions are present</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Disability:</label>
                            <div class="checkbox-group">
                                <label>
                                    <input type="checkbox" name="has_disability" id="has_disability" value="1">
                                    Has Disability
                                </label>
                                <div id="disability_details_div" style="display: none;">
                                    <textarea name="disability_details" rows="2" 
                                            placeholder="Please specify disability details"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Information Tab -->
                <div class="tab-content" id="additional-tab">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Skills:</label>
                            <textarea name="skills" rows="3" 
                                    placeholder="List relevant skills"></textarea>
                        </div>

                        <div class="form-group">
                            <label>Languages:</label>
                            <textarea name="languages" rows="3" ave Employee</button>
                                    placeholder="List known languages"></textarea>
                        </div>

                        <div class="form-group">
                            <label>Remarks:</label>
                            <textarea name="remarks" rows="3" 
                                    placeholder="Any additional information"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="saveEmployeeBtn">Save Employee</button>
                <button type="reset" class="btn btn-secondary">Reset Form</button>
            </div>
        </form>

        <!-- Employee List -->
        <div class="mt-4">
            <h3>Employee List</h3>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Employee ID</th>
                            <th>Barcode</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT e.*, d.dept_name 
                                FROM employees e 
                                LEFT JOIN departments d ON e.department_id = d.id 
                                ORDER BY e.id DESC";
                        $stmt = $pdo->query($sql);
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['employee_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['barcode']); ?></td>
                            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['dept_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['position']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td class="action-buttons">
                                <button class="btn btn-id-card" onclick="printIDCard(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-id-card"></i>Card
                                </button>
                                <button class="btn btn-primary" onclick="editEmployee(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-danger" onclick="deleteEmployee(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <button class="btn btn-info" onclick="viewAttendance(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-clock"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Department Modal -->
        <div class="modal fade" id="departmentModal" tabindex="-1" role="dialog" aria-labelledby="departmentModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="departmentModalLabel">Manage Departments</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-5">
                                <form id="departmentForm">
                                    <h5>Add New Department</h5>
                                    <div class="form-group">
                                        <label>Department Name <span class="required">*</span></label>
                                        <input type="text" name="dept_name" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Department Code <small>(optional)</small></label>
                                        <input type="text" name="dept_code" class="form-control">
                                        <small class="form-text text-muted">Used for employee IDs (e.g. HR, IT, FIN)</small>
                                    </div>
                                    <div class="form-group">
                                        <label>Parent Department <small>(optional)</small></label>
                                        <select name="parent_dept_id" class="form-control">
                                            <option value="">None</option>
                                            <!-- Will be populated dynamically -->
                                        </select>
                                    </div>
                                    <button type="button" class="btn btn-primary" onclick="saveDepartment()">
                                        <i class="fas fa-save"></i> Save
                                    </button>
                                </form>
                            </div>
                            <div class="col-md-7">
                                <h5>Department List</h5>
                                <div class="table-responsive">
                                    <table class="table table-striped" id="departmentsList">
                                        <thead>
                                            <tr>
                                                <th>Department Name</th>
                                                <th>Code</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Will be populated dynamically -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div id="deleteConfirmationModal" class="confirmation-modal">
            <div class="modal-content">
                <span class="close-modal" onclick="hideDeleteConfirmation()">&times;</span>
                <div class="modal-header">
                    <h4 class="modal-title">Confirm Delete</h4>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete the employee <strong id="employeeNameToDelete"></strong>?
                    This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <button class="btn-cancel" onclick="hideDeleteConfirmation()">Cancel</button>
                    <button class="btn-confirm-delete" onclick="confirmDelete()">Delete</button>
                </div>
            </div>
        </div>

        <!-- Attendance Modal -->
        <div id="attendanceModal" class="attendance-modal">
            <div class="attendance-modal-content">
                <span class="attendance-close" onclick="closeAttendanceModal()">&times;</span>
                <div class="attendance-header">
                    <h2>Attendance Record</h2>
                    <h3 id="employeeName"></h3>
                </div>
                <div id="attendanceContent">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="attendanceTableBody">
                            <!-- Attendance records will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <script>
            function viewAttendance(id) {
                const row = $(`button[onclick="viewAttendance(${id})"]`).closest('tr');
                const name = row.find('td:nth-child(3)').text();
                const modal = document.getElementById('attendanceModal');
                const employeeNameEl = document.getElementById('employeeName');
                const tableBody = document.getElementById('attendanceTableBody');
                
                modal.style.display = 'block';
                employeeNameEl.textContent = name;
                tableBody.innerHTML = '<tr><td colspan="4" class="text-center">Loading attendance records...</td></tr>';

                fetch(`../../../../server/api/attendance/get_attendance.php?employee_id=${id}`)
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            throw new Error(data.error || 'Failed to load attendance records');
                        }

                        if (!data.data.length) {
                            tableBody.innerHTML = '<tr><td colspan="4" class="text-center">No attendance records found</td></tr>';
                            return;
                        }

                        tableBody.innerHTML = data.data.map(record => {
                            const date = new Date(record.date).toLocaleDateString();
                            const status = getStatusBadge(record.status);
                            
                            return `
                                <tr>
                                    <td>${date}</td>
                                    <td>${record.check_in || '-'}</td>
                                    <td>${record.check_out || '-'}</td>
                                    <td>${status}</td>
                                </tr>
                            `;
                        }).join('');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        tableBody.innerHTML = `
                            <tr>
                                <td colspan="4" class="text-center text-danger">
                                    <p>Error loading attendance data</p>
                                    <small>${error.message}</small>
                                </td>
                            </tr>
                        `;
                    });
            }

            function getStatusBadge(status) {
                const statusClasses = {
                    'Present': 'status-present',
                    'Absent': 'status-absent',
                    'Late': 'status-late'
                };
                const className = statusClasses[status] || '';
                return `<span class="attendance-status ${className}">${status}</span>`;
            }

            function closeAttendanceModal() {
                document.getElementById('attendanceModal').style.display = 'none';
            }

            // Close modal when clicking outside
            window.onclick = function(event) {
                const modal = document.getElementById('attendanceModal');
                if (event.target === modal) {
                    closeAttendanceModal();
                }
            }
        </script>

        <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
        <script>
            // Tab Navigation System
            document.addEventListener('DOMContentLoaded', function() {
                const tabButtons = document.querySelectorAll('.tab-button');
                const tabContents = document.querySelectorAll('.tab-content');

                function switchTab(tabId) {
                    // Hide all tab contents
                    tabContents.forEach(content => {
                        content.style.display = 'none';
                    });
                    
                    // Remove active class from all buttons
                    tabButtons.forEach(button => {
                        button.classList.remove('active');
                    });
                    
                    // Show selected tab content and activate button
                    const selectedTab = document.getElementById(tabId + '-tab');
                    const selectedButton = document.querySelector(`[data-tab="${tabId}"]`);
                    
                    if (selectedTab) {
                        selectedTab.style.display = 'block';
                    }
                    if (selectedButton) {
                        selectedButton.classList.add('active');
                    }
                }

                // Add click event to all tab buttons
                tabButtons.forEach(button => {
                    button.addEventListener('click', function(e) {
                        e.preventDefault();
                        const tabId = this.getAttribute('data-tab');
                        switchTab(tabId);
                    });
                });

                // Show first tab by default
                switchTab('basic');
            });
        </script>
        <script>
            // Combine all JavaScript initialization
            document.addEventListener('DOMContentLoaded', function() {
                console.log('DOM loaded'); // Debug log

                // Initialize department select and ID generation
                const departmentSelect = document.querySelector('select[name="department"]');
                if (departmentSelect) {
                    departmentSelect.addEventListener('change', generateEmployeeId);
                    if (departmentSelect.value) {
                        generateEmployeeId();
                    }
                }
            });

            // Function to generate random string
            function generateRandomString(length) {
                const chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                let result = '';
                for (let i = 0; i < length; i++) {
                    result += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                return result;
            }

            // Function to generate employee ID
            function generateEmployeeId() {
                console.log('Generating employee ID'); // Debug log
                const department = document.querySelector('select[name="department"]');
                console.log('Department select:', department); // Debug log
                
                if (!department || department.selectedIndex === -1) {
                    console.log('No department selected'); // Debug log
                    return;
                }

                const selectedOption = department.options[department.selectedIndex];
                console.log('Selected option:', selectedOption); // Debug log
                
                const deptName = selectedOption.text.trim();
                console.log('Department name:', deptName); // Debug log
                
                // Get department code from name
                const deptCodes = {
                    'General': 'GEN',
                    'Information Technology': 'IT',
                    'Human Resources': 'HR',
                    'Finance': 'FIN',
                    'Marketing': 'MKT',
                    'Sales': 'SLS',
                    'Operations': 'OPS'
                };
                const deptCode = deptCodes[deptName] || 'EMP';
                console.log('Department code:', deptCode); // Debug log

                const randomNum = generateRandomString(4);
                const year = new Date().getFullYear().toString().substr(-2);
                const employeeId = `${deptCode}${year}${randomNum}`;
                console.log('Generated ID:', employeeId); // Debug log
                
                const idInput = document.querySelector('input[name="employee_id"]');
                console.log('ID input field:', idInput); // Debug log
                
                if (idInput) {
                    idInput.value = employeeId;
                    generateBarcode(employeeId);
                } else {
                    console.error('Employee ID input not found'); // Debug log
                }
            }

            // Function to generate barcode
            function generateBarcode(text) {
                console.log('Generating barcode for:', text); // Debug log
                const canvas = document.createElement('canvas');
                try {
                    JsBarcode(canvas, text, {
                        format: "CODE128",
                        width: 2,
                        height: 100,
                        displayValue: true
                    });
                    const barcodePreview = document.querySelector('.barcode-preview');
                    console.log('Barcode preview element:', barcodePreview); // Debug log
                    
                    if (barcodePreview) {
                        barcodePreview.innerHTML = '';
                        barcodePreview.appendChild(canvas);
                        
                        // Add hidden input for barcode if it doesn't exist
                        let barcodeInput = document.querySelector('input[name="barcode"]');
                        if (!barcodeInput) {
                            barcodeInput = document.createElement('input');
                            barcodeInput.type = 'hidden';
                            barcodeInput.name = 'barcode';
                            document.getElementById('employee_form').appendChild(barcodeInput);
                        }
                        barcodeInput.value = text;
                    } else {
                        console.error('Barcode preview element not found'); // Debug log
                    }
                } catch (e) {
                    console.error('Barcode generation failed:', e); // Debug log
                }
            }
        </script>
        <script>
            // Photo preview
            document.getElementById('employee_photo').addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = document.getElementById('photoPreview');
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                }
            });
        </script>
        <script>
            let employeeIdToDelete = null;

            function showDeleteConfirmation(id, name) {
                employeeIdToDelete = id;
                document.getElementById('employeeNameToDelete').textContent = name;
                document.getElementById('deleteConfirmationModal').style.display = 'block';
            }

            function hideDeleteConfirmation() {
                document.getElementById('deleteConfirmationModal').style.display = 'none';
                employeeIdToDelete = null;
            }

            function confirmDelete() {
                if (employeeIdToDelete) {
                    // Send delete request
                    fetch('delete_employee.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + employeeIdToDelete
                    })
                    .then(response => response.text())
                    .then(result => {
                        if (result === 'success') {
                            // Reload the page to show updated list
                            window.location.reload();
                        } else {
                            alert('Error deleting employee: ' + result);
                        }
                    })
                    .catch(error => {
                        alert('Error: ' + error);
                    });
                }
                hideDeleteConfirmation();
            }

            // Close modal when clicking outside
            window.onclick = function(event) {
                const modal = document.getElementById('deleteConfirmationModal');
                if (event.target == modal) {
                    hideDeleteConfirmation();
                }
            }
        </script>
        <script>
            function showAttendanceModal(employeeId, employeeName) {
                const modal = document.getElementById('attendanceModal');
                const tableBody = document.getElementById('attendanceTableBody');
                const employeeNameEl = document.getElementById('employeeName');
                
                modal.style.display = 'block';
                employeeNameEl.textContent = employeeName;
                tableBody.innerHTML = '<tr><td colspan="4" class="text-center">Loading attendance records...</td></tr>';

                // Fetch attendance data
                fetch(`get_attendance.php?employee_id=${employeeId}`)
                    .then(response => {
                        const contentType = response.headers.get('content-type');
                        if (!contentType || !contentType.includes('application/json')) {
                            throw new TypeError("Oops, we haven't got JSON!");
                        }
                        return response.json();
                    })
                    .then(response => {
                        console.log('Attendance response:', response); // Debug log
                        
                        if (!response.success) {
                            throw new Error(response.error || 'Unknown error occurred');
                        }
                        
                        const data = response.data || [];
                        tableBody.innerHTML = '';
                        
                        if (data.length === 0) {
                            tableBody.innerHTML = '<tr><td colspan="4" class="text-center">No attendance records found</td></tr>';
                            return;
                        }
                        
                        data.forEach(record => {
                            const row = document.createElement('tr');
                            const date = new Date(record.date).toLocaleDateString();
                            let statusClass = '';
                            
                            switch(record.status.toLowerCase()) {
                                case 'present':
                                    statusClass = 'status-present';
                                    break;
                                case 'absent':
                                    statusClass = 'status-absent';
                                    break;
                                case 'late':
                                    statusClass = 'status-late';
                                    break;
                            }
                            
                            row.innerHTML = `
                                <td>${date}</td>
                                <td>${record.check_in || '-'}</td>
                                <td>${record.check_out || '-'}</td>
                                <td><span class="attendance-status ${statusClass}">${record.status}</span></td>
                            `;
                            tableBody.appendChild(row);
                        });
                    })
                    .catch(error => {
                        console.error('Error fetching attendance:', error);
                        tableBody.innerHTML = `
                            <tr>
                                <td colspan="4" class="text-center text-danger">
                                    <p><strong>Error loading attendance data:</strong></p>
                                    <p>${error.message}</p>
                                    <p class="small">Please try again or contact support if the issue persists.</p>
                                </td>
                            </tr>
                        `;
                    });
            }

            function closeAttendanceModal() {
                document.getElementById('attendanceModal').style.display = 'none';
            }

            // Close modal when clicking outside
            window.onclick = function(event) {
                const modal = document.getElementById('attendanceModal');
                if (event.target == modal) {
                    closeAttendanceModal();
                }
            }
        </script>
        <script>
            function editEmployee(id) {
                window.location.href = `../../../../server/api/employee/edit_employee.php?id=${id}`;
            }

            function deleteEmployee(id) {
                if (confirm('Are you sure you want to delete this employee?')) {
                    console.log('Deleting employee:', id); // Debug log
                    
                    fetch('../../../../server/api/employee/delete_employee.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ id: id })
                    })
                    .then(response => {
                        console.log('Response status:', response.status); // Debug log
                        if (!response.ok) {
                            return response.json().then(err => Promise.reject(err));
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('Server response:', data); // Debug log
                        if (data.success) {
                            alert('Employee deleted successfully');
                            window.location.reload();
                        } else {
                            throw new Error(data.message || 'Unknown error occurred');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error); // Debug log
                        alert('Error deleting employee: ' + (error.message || 'Unknown error occurred'));
                    });
                }
            }

            function viewAttendance(id) {
                // Get employee name from the row
                const row = $(`button[onclick="viewAttendance(${id})"]`).closest('tr');
                const name = row.find('td:nth-child(3)').text();
                
                $('#attendanceModal').find('.modal-title').text(`Attendance Record - ${name}`);
                $('#attendanceTableBody').html('<tr><td colspan="4" class="text-center">Loading...</td></tr>');
                $('#attendanceModal').modal('show');

                $.ajax({
                    url: 'get_attendance.php',
                    type: 'GET',
                    data: { employee_id: id },
                    success: function(response) {
                        if (response.success) {
                            let html = '';
                            response.data.forEach(record => {
                                const status = record.status === 'Present' ? 
                                    '<span class="badge bg-success">Present</span>' : 
                                    record.status === 'Late' ? 
                                    '<span class="badge bg-warning">Late</span>' : 
                                    '<span class="badge bg-danger">Absent</span>';
                                html += `
                                    <tr>
                                        <td>${record.date}</td>
                                        <td>${record.check_in || 'N/A'}</td>
                                        <td>${record.check_out || 'N/A'}</td>
                                        <td>${status}</td>
                                    </tr>
                                `;
                            });
                            $('#attendanceTableBody').html(html || '<tr><td colspan="4" class="text-center">No records found</td></tr>');
                        } else {
                            $('#attendanceTableBody').html('<tr><td colspan="4" class="text-center text-danger">Error loading attendance data</td></tr>');
                        }
                    },
                    error: function() {
                        $('#attendanceTableBody').html('<tr><td colspan="4" class="text-center text-danger">Error loading attendance data</td></tr>');
                    }
                });
            }

            function printIDCard(id) {
                window.open(`../../print_id_card.php?id=${id}`, '_blank');
            }
        </script>
        <script>
            function openDepartmentModal() {
                loadDepartments(); // Load existing departments
                $('#departmentModal').modal('show');
            }

            function saveDepartment() {
                const form = document.getElementById('departmentForm');
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                const formData = new FormData(form);
                const data = Object.fromEntries(formData.entries());
                
                fetch('../../../../server/api/department/add_department.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Department added successfully');
                        form.reset();
                        loadDepartments();
                        updateDepartmentsDropdown();
                    } else {
                        throw new Error(data.message || 'Failed to add department');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error adding department: ' + error.message);
                });
            }

            function updateDepartmentsDropdown() {
                fetch('../../../../server/api/department/get_departments.php')
                .then(response => response.json())
                .then(departments => {
                    const select = document.querySelector('select[name="department"]');
                    if (select) {
                        // Keep the current selected value if any
                        const currentValue = select.value;
                        
                        // Update main department dropdown
                        select.innerHTML = '<option value="">Select Department</option>';
                        departments.forEach(dept => {
                            select.innerHTML += `<option value="${dept.id}">${dept.dept_name}</option>`;
                        });
                        
                        // Restore selected value if possible
                        if (currentValue) {
                            select.value = currentValue;
                        }
                    }
                })
                .catch(error => console.error('Error updating departments dropdown:', error));
            }

            function loadDepartments() {
                fetch('../../../../server/api/department/get_departments.php')
                .then(response => response.json())
                .then(departments => {
                    const tbody = document.querySelector('#departmentsList tbody');
                    const parentSelect = document.querySelector('select[name="parent_dept_id"]');
                    
                    // Update departments table in modal
                    if (tbody) {
                        tbody.innerHTML = '';
                        departments.forEach(dept => {
                            tbody.innerHTML += `
                                <tr>
                                    <td>${dept.dept_name}</td>
                                    <td>${dept.dept_code || '-'}</td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm" 
                                                onclick="deleteDepartment(${dept.id}, '${dept.dept_name}')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            `;
                        });
                    }
                    
                    // Update parent department dropdown in modal
                    if (parentSelect) {
                        parentSelect.innerHTML = '<option value="">None</option>';
                        departments.forEach(dept => {
                            parentSelect.innerHTML += `<option value="${dept.id}">${dept.dept_name}</option>`;
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading departments:', error);
                    alert('Error loading departments: ' + error.message);
                });
            }

            function deleteDepartment(id, name) {
                if (confirm(`Are you sure you want to delete department "${name}"?`)) {
                    fetch('../../../../server/api/department/delete_department.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ id: id })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Department deleted successfully');
                            loadDepartments();
                            updateDepartmentsDropdown();
                        } else {
                            throw new Error(data.message || 'Failed to delete department');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error deleting department: ' + error.message);
                    });
                }
            }
        </script>
        <script>
            // Add salary calculation functions
            function calculateSalary() {
                const basicSalary = parseFloat($('input[name="basic_salary"]').val()) || 0;
                const monthlyBonus = parseFloat($('input[name="monthly_bonus"]').val()) || 0;
                const quarterlyBonus = parseFloat($('input[name="quarterly_bonus"]').val()) || 0;
                const yearlyBonus = parseFloat($('input[name="yearly_bonus"]').val()) || 0;
                const salesCommission = parseFloat($('input[name="sales_commission_percentage"]').val()) || 0;
                const housingAllowance = parseFloat($('input[name="housing_allowance"]').val()) || 0;
                const transportAllowance = parseFloat($('input[name="transport_allowance"]').val()) || 0;
                const medicalAllowance = parseFloat($('input[name="medical_allowance"]').val()) || 0;

                // Calculate monthly total
                const monthlyTotal = basicSalary + 
                                   monthlyBonus + 
                                   (quarterlyBonus / 3) + 
                                   (yearlyBonus / 12) +
                                   housingAllowance +
                                   transportAllowance +
                                   medicalAllowance;

                // Calculate annual package
                const annualPackage = (basicSalary * 12) + 
                                    (monthlyBonus * 12) +
                                    (quarterlyBonus * 4) +
                                    yearlyBonus +
                                    (housingAllowance * 12) +
                                    (transportAllowance * 12) +
                                    (medicalAllowance * 12);

                // Update the display with PKR currency format
                $('#total_monthly').text(monthlyTotal.toLocaleString('en-PK', {
                    style: 'currency',
                    currency: 'PKR',
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }));
                
                $('#annual_package').text(annualPackage.toLocaleString('en-PK', {
                    style: 'currency',
                    currency: 'PKR',
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }));
            }

            // Add event listeners to salary inputs
            $(document).ready(function() {
                const salaryInputs = [
                    'basic_salary', 'monthly_bonus', 'quarterly_bonus', 'yearly_bonus',
                    'sales_commission_percentage', 'housing_allowance', 
                    'transport_allowance', 'medical_allowance'
                ];

                salaryInputs.forEach(input => {
                    $(`input[name="${input}"]`).on('input', calculateSalary);
                });

                // Calculate initial values
                calculateSalary();
            });
        </script>
        <script>
            // Education and Work History functions
            function addEducationEntry() {
                const entryHtml = `
                    <tr>
                        <td>
                            <select name="education_level[]" class="form-control">
                                <option value="">Select Level</option>
                                <option value="High School">High School</option>
                                <option value="Intermediate">Intermediate</option>
                                <option value="Bachelor">Bachelor's</option>
                                <option value="Master">Master's</option>
                                <option value="PhD">PhD</option>
                            </select>
                        </td>
                        <td><input type="text" name="institution[]" class="form-control"></td>
                        <td><input type="text" name="field_of_study[]" class="form-control"></td>
                        <td><input type="date" name="edu_start_date[]" class="form-control"></td>
                        <td><input type="date" name="edu_end_date[]" class="form-control"></td>
                        <td><input type="text" name="grade_gpa[]" class="form-control"></td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeEntry(this)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
                $('#education-entries').append(entryHtml);
            }

            function addWorkEntry() {
                const entryHtml = `
                    <tr>
                        <td><input type="text" name="company_name[]" class="form-control"></td>
                        <td><input type="text" name="work_position[]" class="form-control"></td>
                        <td><input type="date" name="work_start_date[]" class="form-control"></td>
                        <td><input type="date" name="work_end_date[]" class="form-control"></td>
                        <td><input type="text" name="reference_name[]" class="form-control"></td>
                        <td><input type="text" name="reference_contact[]" class="form-control"></td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeEntry(this)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
                $('#work-entries').append(entryHtml);
            }

            function removeEntry(button) {
                $(button).closest('tr').remove();
            }

            // Initialize with empty entries if none exist
            $(document).ready(function() {
                if ($('#education-entries tr').length === 0) {
                    addEducationEntry();
                }
                if ($('#work-entries tr').length === 0) {
                    addWorkEntry();
                }
            });
        </script>
        <script>
            // Medical Conditions checkbox handler
            $(document).ready(function() {
                // Medical Conditions checkbox handler
                $('#has_diseases').change(function() {
                    const detailsDiv = $('#disease_details_div');
                    const detailsInput = $('textarea[name="disease_details"]');
                    
                    if (this.checked) {
                        detailsDiv.slideDown(300);
                        detailsInput.prop('required', true);
                    } else {
                        detailsDiv.slideUp(300);
                        detailsInput.prop('required', false);
                        detailsInput.val('');
                    }
                });

                // Initialize on page load
                if ($('#has_diseases').is(':checked')) {
                    $('#disease_details_div').show();
                    $('textarea[name="disease_details"]').prop('required', true);
                }

                // Disability checkbox handler (similar functionality)
                $('#has_disability').change(function() {
                    const detailsDiv = $('#disability_details_div');
                    const detailsInput = $('textarea[name="disability_details"]');
                    
                    if (this.checked) {
                        detailsDiv.slideDown(300);
                        detailsInput.prop('required', true);
                    } else {
                        detailsDiv.slideUp(300);
                        detailsInput.prop('required', false);
                        detailsInput.val('');
                    }
                });

                // Initialize disability section
                if ($('#has_disability').is(':checked')) {
                    $('#disability_details_div').show();
                    $('textarea[name="disability_details"]').prop('required', true);
                }
            });
        </script>
        <script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('employee_form');
    const saveBtn = document.getElementById('saveEmployeeBtn');

    // Initialize first entries
    addEducationEntry();
    addWorkEntry();

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Make hidden fields and disabled fields valid before validation
        form.querySelectorAll('input[required], select[required], textarea[required]').forEach(field => {
            if (field.type !== 'hidden') {
                field.classList.remove('ignore-validation');
            }
            if (field.closest('.tab-content') && !field.closest('.tab-content').classList.contains('active')) {
                field.classList.add('ignore-validation');
            }
        });

        // Only validate visible fields
        const visibleRequired = form.querySelectorAll('[required]:not(.ignore-validation)');
        let isValid = true;

        visibleRequired.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('is-invalid');
                
                // Show the tab containing invalid fields
                const tabContent = field.closest('.tab-content');
                if (tabContent) {
                    const tabId = tabContent.id.replace('-tab', '');
                    showTab(tabId);
                }
            } else {
                field.classList.remove('is-invalid');
            }
        });

        if (!isValid) {
            alert('Please fill in all required fields in the current tab');
            return;
        }

        // Disable save button and show loading state
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

        // Submit form
        const formData = new FormData(form);
        
        fetch(form.action, {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(result => {
            if (result.includes('success=1')) {
                window.location.href = 'manage_employees.php?success=1';
            } else {
                alert('Employee saved successfully!');
                location.reload();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error saving employee. Please try again.');
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = 'Save Employee';
        });
    });

    // Function to switch tabs
    function showTab(tabId) {
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
            content.style.display = 'none';
        });

        const selectedTab = document.getElementById(tabId + '-tab');
        const selectedButton = document.querySelector(`[data-tab="${tabId}"]`);
        
        if (selectedTab && selectedButton) {
            selectedTab.classList.add('active');
            selectedTab.style.display = 'block';
            selectedButton.classList.add('active');
        }
    }
});
</script>
    </div>
</body>
</html>