<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/error_handler.php';

// Ensure only admin users can access this page
requireAdmin();

$formData = [
    'username' => '',
    'email' => '',
    'password' => '',
    'company_id' => ''
];

try {
    // Fetch companies for dropdown
    $stmt = $db->query("SELECT id, name FROM companies ORDER BY name");
    $companies = [];
    while ($row = $stmt->fetchArray(SQLITE3_ASSOC)) {
        $companies[] = $row;
    }
} catch (Exception $e) {
    $error = handleDatabaseError($e);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->exec('BEGIN TRANSACTION');
        
        // Sanitize and validate form data
        $formData = sanitizeFormData($_POST);
        
        // Validate required fields
        $requiredFields = ['username', 'email', 'password', 'company_id'];
        $validationErrors = validateRequiredFields($formData, $requiredFields);
        
        if (!empty($validationErrors)) {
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

        // Validate password strength
        if (strlen($formData['password']) < 8) {
            throw new Exception('Password must be at least 8 characters long.');
        }

        // Check if username already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->bindValue(':username', $formData['username'], SQLITE3_TEXT);
        $result = $stmt->execute();
        if ($result->fetchArray()) {
            throw new Exception('This username is already taken. Please choose a different username.');
        }

        // Check if email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->bindValue(':email', $formData['email'], SQLITE3_TEXT);
        $result = $stmt->execute();
        if ($result->fetchArray()) {
            throw new Exception('This email is already registered. Please use a different email address.');
        }

        // Verify company exists and doesn't already have an HR user
        $stmt = $db->prepare("
            SELECT c.id, c.name, 
                   (SELECT COUNT(*) FROM users WHERE company_id = c.id AND role = 'hr') as hr_count 
            FROM companies c 
            WHERE c.id = :company_id
        ");
        $stmt->bindValue(':company_id', $formData['company_id'], SQLITE3_INTEGER);
        $result = $stmt->execute();
        $company = $result->fetchArray(SQLITE3_ASSOC);
        
        if (!$company) {
            throw new Exception('Selected company does not exist.');
        }
        
        if ($company['hr_count'] > 0) {
            throw new Exception('This company already has an HR user. Only one HR user is allowed per company.');
        }

        // Hash password
        $hashedPassword = password_hash($formData['password'], PASSWORD_DEFAULT);

        // Insert new user (only HR role allowed)
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password, role, company_id)
            VALUES (:username, :email, :password, 'hr', :company_id)
        ");
        
        $stmt->bindValue(':username', $formData['username'], SQLITE3_TEXT);
        $stmt->bindValue(':email', $formData['email'], SQLITE3_TEXT);
        $stmt->bindValue(':password', $hashedPassword, SQLITE3_TEXT);
        $stmt->bindValue(':company_id', $formData['company_id'], SQLITE3_INTEGER);
        
        $stmt->execute();
        $db->exec('COMMIT');
        $success = "HR user registered successfully!";
        $formData = []; // Clear form data on success
    } catch (Exception $e) {
        $db->exec('ROLLBACK');
        $error = $e->getMessage();
        logError($e, 'User Registration Error');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register HR User - HR Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0">Register HR User</h3>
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
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control <?php echo isset($error) && strpos($error, 'password') !== false ? 'is-invalid' : ''; ?>" 
                                       id="password" name="password" 
                                       required>
                                <div class="form-text">Password must be at least 8 characters long</div>
                            </div>

                            <div class="mb-3">
                                <label for="company_id" class="form-label">Company</label>
                                <select class="form-select <?php echo isset($error) && strpos($error, 'company') !== false ? 'is-invalid' : ''; ?>" 
                                        id="company_id" name="company_id" required>
                                    <option value="">Select a company</option>
                                    <?php foreach ($companies as $company): ?>
                                        <option value="<?php echo $company['id']; ?>" 
                                                <?php echo (isset($formData['company_id']) && $formData['company_id'] == $company['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($company['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Register HR User</button>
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