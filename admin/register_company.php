<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/error_handler.php';
require_once '../includes/validation.php';

requireAdmin();

$success = '';
$error = '';
// Initialize an associative array to hold the form data.
$formData = [
    'name' => '',
    'registration_number' => '',
    'address' => '',
    'contact_email' => '',
    'contact_phone' => '',
    'hr_username' => '',
    'hr_email' => '',
    'hr_password' => ''
];

// Check if the request method is POST, which means the form has been submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize all form data to prevent potential security issues
    $formData = sanitizeFormData($_POST);
    
    // Define validation rules
    $validationRules = [
        'name' => [
            'required' => ['message' => 'Company name is required'],
            'min_length' => ['length' => 2, 'message' => 'Company name must be at least 2 characters'],
            'max_length' => ['length' => 100, 'message' => 'Company name must not exceed 100 characters']
        ],
        // Define an array of validation rules for each form field.
        'registration_number' => [
            'required' => ['message' => 'Registration number is required'],
            'pattern' => ['regex' => '/^[A-Z0-9-]+$/', 'message' => 'Registration number can only contain uppercase letters, numbers, and hyphens'],
            // The 'unique' rule uses a callback function to check for uniqueness in the database.
            'unique' => [
                'callback' => function($value) use ($db) {
                    $stmt = $db->prepare('SELECT id FROM companies WHERE registration_number = :reg_num');
                    $stmt->bindValue(':reg_num', $value, SQLITE3_TEXT);
                    return $stmt->execute()->fetchArray() !== false;
                },
                'message' => 'This registration number is already registered'
            ]
        ],
        'address' => [
            'required' => ['message' => 'Address is required'],
            'min_length' => ['length' => 5, 'message' => 'Address must be at least 5 characters']
        ],
        'contact_email' => [
            'required' => ['message' => 'Contact email is required'],
            'email' => ['message' => 'Please enter a valid email address'],
            'max_length' => ['length' => 100, 'message' => 'Email must not exceed 100 characters'],
            'pattern' => ['regex' => '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', 'message' => 'Please enter a valid email address']
        ],
        'contact_phone' => [
            'required' => ['message' => 'Contact phone is required'],
            'pattern' => ['regex' => '/^[0-9+\-\s()]{8,20}$/', 'message' => 'Please enter a valid phone number (8-20 digits)'],
            'max_length' => ['length' => 20, 'message' => 'Phone number must not exceed 20 characters']
        ],
        'hr_username' => [
            'required' => ['message' => 'HR username is required'],
            'min_length' => ['length' => 3, 'message' => 'Username must be at least 3 characters'],
            'max_length' => ['length' => 50, 'message' => 'Username must not exceed 50 characters'],
            'pattern' => ['regex' => '/^[a-zA-Z0-9]+(?: [a-zA-Z0-9]+)*$/', 'message' => 'Username can only contain letters and numbers'],
            // The 'unique' callback for HR username.
            'unique' => [
                'callback' => function($value) use ($db) {
                    $stmt = $db->prepare('SELECT id FROM users WHERE username = :username');
                    $stmt->bindValue(':username', $value, SQLITE3_TEXT);
                    return $stmt->execute()->fetchArray() !== false;
                },
                'message' => 'This username is already taken'
            ]
        ],
        'hr_email' => [
            'required' => ['message' => 'HR email is required'],
            'email' => ['message' => 'Please enter a valid email address'],
            'unique' => [
                'callback' => function($value) use ($db) {
                    $stmt = $db->prepare('SELECT id FROM users WHERE email = :email');
                    $stmt->bindValue(':email', $value, SQLITE3_TEXT);
                    return $stmt->execute()->fetchArray() !== false;
                },
                'message' => 'This email is already registered'
            ]
        ],
        'hr_password' => [
            'required' => ['message' => 'HR password is required'],
            'min_length' => ['length' => 8, 'message' => 'Password must be at least 8 characters']
        ]
    ];
    
    // Validate the form data against the defined rules.
    $validation = validateForm($formData, $validationRules);
    
    // If validation passes, proceed with database operations.
    if ($validation['isValid']) {
        try {
            $db->exec('BEGIN TRANSACTION');
            
            // Check if company name already exists
            $stmt = $db->prepare("SELECT id FROM companies WHERE name = :name");
            $stmt->bindValue(':name', $formData['name'], SQLITE3_TEXT);
            $result = $stmt->execute();
            if ($result->fetchArray()) {
                throw new Exception('A company with this name already exists.');
            }

            // Check if registration number already exists
            $stmt = $db->prepare("SELECT id FROM companies WHERE registration_number = :registration_number");
            $stmt->bindValue(':registration_number', $formData['registration_number'], SQLITE3_TEXT);
            $result = $stmt->execute();
            if ($result->fetchArray()) {
                throw new Exception('A company with this registration number already exists.');
            }

            // Check if HR email already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->bindValue(':email', $formData['hr_email'], SQLITE3_TEXT);
            $result = $stmt->execute();
            if ($result->fetchArray()) {
                throw new Exception('This email is already registered.');
            }

            // Check if HR username already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->bindValue(':username', $formData['hr_username'], SQLITE3_TEXT);
            $result = $stmt->execute();
            if ($result->fetchArray()) {
                throw new Exception('This username is already taken.');
            }
            
            // Insert company
            $stmt = $db->prepare('INSERT INTO companies (name, registration_number, address, contact_email, contact_phone) 
                                VALUES (:name, :registration_number, :address, :contact_email, :contact_phone)');
            
            $stmt->bindValue(':name', $formData['name'], SQLITE3_TEXT);
            $stmt->bindValue(':registration_number', $formData['registration_number'], SQLITE3_TEXT);
            $stmt->bindValue(':address', $formData['address'], SQLITE3_TEXT);
            $stmt->bindValue(':contact_email', $formData['contact_email'], SQLITE3_TEXT);
            $stmt->bindValue(':contact_phone', $formData['contact_phone'], SQLITE3_TEXT);
            
            $stmt->execute();
            // Get the ID of the newly inserted company.
            $company_id = $db->lastInsertRowID();
            
            // Insert HR user
            // Hash the HR user's password for secure storage.
            $hashed_password = password_hash($formData['hr_password'], PASSWORD_DEFAULT);
            // Insert the new HR user into the 'users' table.
            $stmt = $db->prepare('INSERT INTO users (company_id, username, password, email, role) 
                                VALUES (:company_id, :username, :password, :email, :role)');
            
            $stmt->bindValue(':company_id', $company_id, SQLITE3_INTEGER);
            $stmt->bindValue(':username', $formData['hr_username'], SQLITE3_TEXT);
            $stmt->bindValue(':password', $hashed_password, SQLITE3_TEXT);
            $stmt->bindValue(':email', $formData['hr_email'], SQLITE3_TEXT);
            $stmt->bindValue(':role', 'hr', SQLITE3_TEXT);
            
            $stmt->execute();
            
            $db->exec('COMMIT');
            $success = 'Company and HR user registered successfully';
            
            // Clear form data on success
            $formData = array_fill_keys(array_keys($formData), '');
            
        } catch (Exception $e) {
            // If an exception is caught, roll back the transaction to undo any changes.
            $db->exec('ROLLBACK');
            // Handle the database error and set the error message.
            $error = handleDatabaseError($e);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Company - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Admin Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="companies.php">Companies</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Register New Company</h4>
                        <a href="companies.php" class="btn btn-secondary">Back to Companies</a>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <?php echo displayAlert($success, 'success'); ?>
                        <?php endif; ?>
                        
                        <?php if (isset($validation) && !$validation['isValid']): ?>
                            <?php echo getFormErrorSummary($validation['errors']); ?>
                        <?php endif; ?>
                        
                        <form method="POST" action="" class="needs-validation" novalidate>
                            <h5 class="mb-3">Company Information</h5>
                            <div class="mb-3">
                                <label for="name" class="form-label">Company Name</label>
                                <input type="text" class="form-control <?php echo getFieldErrorClass('name', $validation['fieldErrors'] ?? []); ?>" 
                                       id="name" name="name" 
                                       value="<?php echo getFieldValue('name', $formData); ?>" required>
                                <?php echo getFieldErrorFeedback('name', $validation['fieldErrors'] ?? []); ?>
                            </div>
                            
                            <div class="mb-3">
                                <label for="registration_number" class="form-label">Registration Number</label>
                                <input type="text" class="form-control <?php echo getFieldErrorClass('registration_number', $validation['fieldErrors'] ?? []); ?>" 
                                       id="registration_number" name="registration_number" 
                                       value="<?php echo getFieldValue('registration_number', $formData); ?>" required>
                                <?php echo getFieldErrorFeedback('registration_number', $validation['fieldErrors'] ?? []); ?>
                            </div>
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Address</label>
                                <textarea class="form-control <?php echo getFieldErrorClass('address', $validation['fieldErrors'] ?? []); ?>" 
                                          id="address" name="address" rows="3" required><?php echo getFieldValue('address', $formData); ?></textarea>
                                <?php echo getFieldErrorFeedback('address', $validation['fieldErrors'] ?? []); ?>
                            </div>

                            <div class="mb-3">
                                <label for="contact_email" class="form-label">Contact Email</label>
                                <input type="email" class="form-control <?php echo getFieldErrorClass('contact_email', $validation['fieldErrors'] ?? []); ?>" 
                                       id="contact_email" name="contact_email" 
                                       value="<?php echo getFieldValue('contact_email', $formData); ?>" required>
                                <?php echo getFieldErrorFeedback('contact_email', $validation['fieldErrors'] ?? []); ?>
                            </div>

                            <div class="mb-3">
                                <label for="contact_phone" class="form-label">Contact Phone</label>
                                <input type="tel" class="form-control <?php echo getFieldErrorClass('contact_phone', $validation['fieldErrors'] ?? []); ?>" 
                                       id="contact_phone" name="contact_phone" 
                                       value="<?php echo getFieldValue('contact_phone', $formData); ?>" required>
                                <?php echo getFieldErrorFeedback('contact_phone', $validation['fieldErrors'] ?? []); ?>
                            </div>
                            
                            <h5 class="mb-3 mt-4">HR User Information</h5>
                            <div class="mb-3">
                                <label for="hr_username" class="form-label">HR Username</label>
                                <input type="text" class="form-control <?php echo getFieldErrorClass('hr_username', $validation['fieldErrors'] ?? []); ?>" 
                                       id="hr_username" name="hr_username" 
                                       value="<?php echo getFieldValue('hr_username', $formData); ?>" required>
                                <?php echo getFieldErrorFeedback('hr_username', $validation['fieldErrors'] ?? []); ?>
                            </div>
                            
                            <div class="mb-3">
                                <label for="hr_email" class="form-label">HR Email</label>
                                <input type="email" class="form-control <?php echo getFieldErrorClass('hr_email', $validation['fieldErrors'] ?? []); ?>" 
                                       id="hr_email" name="hr_email" 
                                       value="<?php echo getFieldValue('hr_email', $formData); ?>" required>
                                <?php echo getFieldErrorFeedback('hr_email', $validation['fieldErrors'] ?? []); ?>
                            </div>
                            
                            <div class="mb-3">
                                <label for="hr_password" class="form-label">HR Password</label>
                                <input type="password" class="form-control <?php echo getFieldErrorClass('hr_password', $validation['fieldErrors'] ?? []); ?>" 
                                       id="hr_password" name="hr_password" required>
                                <?php echo getFieldErrorFeedback('hr_password', $validation['fieldErrors'] ?? []); ?>
                            </div>

                            <button type="submit" class="btn btn-primary">Register Company</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 