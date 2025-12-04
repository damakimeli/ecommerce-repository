<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/rbac.php';
require_once '../includes/error_handler.php';

// Ensure user has permission to view profile
requirePermission('view_profile');

$user = getCurrentUser();
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = sanitizeFormData($_POST);
    
    // Validate required fields
    $requiredFields = ['username', 'email'];
    $validationErrors = validateRequiredFields($formData, $requiredFields);
    
    if (empty($validationErrors)) {
        try {
            // Check if username is already taken by another user
            $stmt = $db->prepare('SELECT id FROM users WHERE username = :username AND id != :user_id');
            $stmt->bindValue(':username', $formData['username'], SQLITE3_TEXT);
            $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
            $result = $stmt->execute();
            if ($result->fetchArray()) {
                $error = 'Username is already taken';
            } else {
                // Check if email is already taken by another user
                $stmt = $db->prepare('SELECT id FROM users WHERE email = :email AND id != :user_id');
                $stmt->bindValue(':email', $formData['email'], SQLITE3_TEXT);
                $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
                $result = $stmt->execute();
                if ($result->fetchArray()) {
                    $error = 'Email is already taken';
                } else {
                    // Update user information
                    $stmt = $db->prepare('
                        UPDATE users 
                        SET username = :username,
                            email = :email
                        WHERE id = :user_id
                    ');
                    $stmt->bindValue(':username', $formData['username'], SQLITE3_TEXT);
                    $stmt->bindValue(':email', $formData['email'], SQLITE3_TEXT);
                    $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
                    
                    if ($stmt->execute()) {
                        // Update password if provided
                        if (!empty($formData['new_password'])) {
                            if (empty($formData['current_password'])) {
                                $error = 'Current password is required to set a new password';
                            } else {
                                // Verify current password
                                $stmt = $db->prepare('SELECT password FROM users WHERE id = :user_id');
                                $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
                                $result = $stmt->execute();
                                $currentUser = $result->fetchArray(SQLITE3_ASSOC);
                                
                                if (password_verify($formData['current_password'], $currentUser['password'])) {
                                    // Update password
                                    $stmt = $db->prepare('UPDATE users SET password = :password WHERE id = :user_id');
                                    $stmt->bindValue(':password', password_hash($formData['new_password'], PASSWORD_DEFAULT), SQLITE3_TEXT);
                                    $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
                                    
                                    if ($stmt->execute()) {
                                        $success = 'Profile and password updated successfully';
                                    } else {
                                        $error = 'Failed to update password';
                                    }
                                } else {
                                    $error = 'Current password is incorrect';
                                }
                            }
                        } else {
                            $success = 'Profile updated successfully';
                        }
                        
                        // Refresh user data
                        $user = getCurrentUser();
                    } else {
                        $error = 'Failed to update profile';
                    }
                }
            }
        } catch (Exception $e) {
            $error = handleDatabaseError($e);
        }
    } else {
        $error = formatValidationErrors($validationErrors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - HR Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">HR Management System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <?php if (hasPermission('manage_employees')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="employees.php">Employees</a>
                    </li>
                    <?php endif; ?>
                    <?php if (hasPermission('manage_reviews')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="performance.php">Performance Reviews</a>
                    </li>
                    <?php endif; ?>
                    <?php if (hasPermission('view_reports')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">Reports</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <?php echo htmlspecialchars($user['username']); ?> (HR)
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item active" href="profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Profile Settings</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>

                            <hr>

                            <h6>Change Password</h6>
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password">
                            </div>

                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password">
                                <div class="form-text">Leave blank to keep current password</div>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Update Profile</button>
                                <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password confirmation validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword && newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match');
            }
        });
    </script>
</body>
</html> 