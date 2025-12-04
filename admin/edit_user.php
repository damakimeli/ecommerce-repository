<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/error_handler.php';
require_once '../includes/rbac.php';

// Ensure user has permission to edit users
requirePermission('edit_user');

$formData = [
    // Initialize an associative array to hold the form data.
    'username' => '',
    'email' => '',
    'company_id' => '',
    'company_name' => ''
];

try { // handle potential exceptions (errors) gracefully.
    // Get user details if ID is provided
    if (isset($_GET['id'])) {
        $stmt = $db->prepare("
            SELECT u.*, c.name as company_name 
            FROM users u 
            LEFT JOIN companies c ON u.company_id = c.id 
            WHERE u.id = :id AND u.role = 'hr'
        ");
        // Bind the user ID from the URL to the prepared statement.
        $stmt->bindValue(':id', $_GET['id'], SQLITE3_INTEGER);
        $result = $stmt->execute();
        $user = $result->fetchArray(SQLITE3_ASSOC);
        
        // Check if a user was found in the database.
        if ($user) {
            // Check if admin has access to this user's company
            if (!hasCompanyAccess($user['company_id'])) {
                // If the user doesn't have access, throw an exception.
                throw new Exception('You do not have permission to edit this user.');
            }
            
            // This data will be used to fill in the HTML form fields.
            $formData = [
                'username' => $user['username'],
                'email' => $user['email'],
                'company_id' => $user['company_id'],
                'company_name' => $user['company_name']
            ];
        } else {
            // If no user is found with the given ID and 'hr' role, throw an exception.
            throw new Exception('HR user not found.');
        }
    }

    // This part of the code handles the form submission when the user clicks "Update".
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $db->exec('BEGIN TRANSACTION');
        // Start a database transaction. 
        
        // Sanitize and validate form data
        $formData = sanitizeFormData($_POST);
        
        // Validate required fields
        $requiredFields = ['username', 'email'];
        $validationErrors = validateRequiredFields($formData, $requiredFields);
        
        if (!empty($validationErrors)) {
            // If there are any validation errors, throw an exception with an error message.
            throw new Exception(formatValidationErrors($validationErrors));
        }

        // Validate username format (allow letters, numbers, spaces, and basic punctuation)
        if (!preg_match('/^[a-zA-Z0-9\s\-_\.]+$/', $formData['username'])) {
            throw new Exception('Username can only contain letters, numbers, spaces, hyphens, underscores, and periods.');
        }

        // Validate email format
        if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }

        // Check if username already exists (excluding current user)
        $stmt = $db->prepare("SELECT id FROM users WHERE username = :username AND id != :id");
        $stmt->bindValue(':username', $formData['username'], SQLITE3_TEXT);
        $stmt->bindValue(':id', $_GET['id'], SQLITE3_INTEGER);
        $result = $stmt->execute();
        if ($result->fetchArray()) {
            throw new Exception('This username is already taken. Please choose a different username.');
        }

        // Check if email already exists (excluding current user)
        $stmt = $db->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
        $stmt->bindValue(':email', $formData['email'], SQLITE3_TEXT);
        $stmt->bindValue(':id', $_GET['id'], SQLITE3_INTEGER);
        $result = $stmt->execute();
        if ($result->fetchArray()) {
            throw new Exception('This email is already registered. Please use a different email address.');
        }

        // Update user (keeping the same company)
        // Prepare and execute the SQL UPDATE statement to change the user's username and email.
        $stmt = $db->prepare("
            UPDATE users 
            SET username = :username,
                email = :email
            WHERE id = :id AND role = 'hr'
        ");
        
        // Bind the new username, email, and user ID to the statement.
        $stmt->bindValue(':username', $formData['username'], SQLITE3_TEXT);
        $stmt->bindValue(':email', $formData['email'], SQLITE3_TEXT);
        $stmt->bindValue(':id', $_GET['id'], SQLITE3_INTEGER);
        
        $stmt->execute();
        // Commit the transaction, making all changes permanent in the database.
        $db->exec('COMMIT');
        $success = "HR user updated successfully!";
    }

    // If any of the code throws an exception, it will be caught here.
} catch (Exception $e) {
    // Check if the database connection exists.
    if (isset($db)) {
        // Rollback the transaction to undo any changes made before the error occurred.
        $db->exec('ROLLBACK');
    }
    $error = $e->getMessage();
    // Log the error for debugging purposes.
    logError($e, 'HR User Edit Error');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit HR User - HR Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0">Edit HR User</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <?php echo displayAlert($error, 'danger'); ?>
                        <?php endif; ?>
                        
                        <?php if (isset($success)): ?>
                            <?php echo displayAlert($success, 'success'); ?>
                        <?php endif; ?>

                        <form method="POST" class="needs-validation" novalidate>
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control <?php echo isset($error) && strpos($error, 'username') !== false ? 'is-invalid' : ''; ?>" 
                                       id="username" name="username" 
                                       value="<?php echo htmlspecialchars($formData['username'] ?? ''); ?>" 
                                       required>
                                <div class="form-text">Username can contain letters, numbers, spaces, hyphens, underscores, and periods</div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control <?php echo isset($error) && strpos($error, 'email') !== false ? 'is-invalid' : ''; ?>" 
                                       id="email" name="email" 
                                       value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>" 
                                       required>
                            </div>

                            <div class="mb-3">
                                <label for="company" class="form-label">Company</label>
                                <input type="text" class="form-control" 
                                       id="company" 
                                       value="<?php echo htmlspecialchars($formData['company_name'] ?? ''); ?>" 
                                       readonly>
                                <div class="form-text">HR users cannot be reassigned to a different company</div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Update HR User</button>
                                <a href="users.php" class="btn btn-secondary">Back to Users</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 