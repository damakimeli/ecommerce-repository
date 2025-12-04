<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/security.php';
require_once 'includes/audit.php';
require_once 'includes/feedback.php';

initSession();
requireLogin();

$user = getCurrentUser();
$pageTitle = 'Profile Settings';

function updateUserProfile($userId, $email, $currentPassword, $newPassword) {
    global $db, $user;
    
    try {
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }

        // Check if email is already in use by another user
        $stmt = $db->prepare('SELECT id FROM users WHERE email = :email AND id != :id');
        $stmt->bindValue(':email', $email, SQLITE3_TEXT);
        $stmt->bindValue(':id', $userId, SQLITE3_INTEGER);
        $result = $stmt->execute();
        if ($result->fetchArray()) {
            throw new Exception('Email address is already in use');
        }

        $db->exec('BEGIN TRANSACTION');
        
        $updates = [];
        $params = [];
        
        // Check if email is being changed
        if ($email !== $user['email']) {
            $updates[] = 'email = :email';
            $params[':email'] = $email;
        }
        
        // Check if password is being changed
        if (!empty($currentPassword)) {
            if (password_verify($currentPassword, $user['password'])) {
                if (!empty($newPassword)) {
                    if (validatePassword($newPassword)) {
                        $updates[] = 'password = :password';
                        $params[':password'] = password_hash($newPassword, PASSWORD_DEFAULT);
                    } else {
                        throw new Exception('Password does not meet complexity requirements');
                    }
                }
            } else {
                throw new Exception('Current password is incorrect');
            }
        }
        
        if (!empty($updates)) {
            $query = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = :id';
            $params[':id'] = $userId;
            
            $stmt = $db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, SQLITE3_TEXT);
            }
            
            if (!$stmt->execute()) {
                throw new Exception('Failed to update profile. Please try again later.');
            }
        }
        
        $db->exec('COMMIT');
        return true;
    } catch (Exception $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}

function validatePassword($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Password must contain at least one special character';
    }
    
    if (!empty($errors)) {
        throw new Exception(implode("\n", $errors));
    }
    
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        addError('Security validation failed. Please refresh the page and try again.');
    } else if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $email = sanitizeInput($_POST['email'] ?? '');
                $current_password = $_POST['current_password'] ?? '';
                $new_password = $_POST['new_password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                if (empty($email)) {
                    addError('Email is required');
                } else {
                    try {
                        if (updateUserProfile($user['id'], $email, $current_password, $new_password)) {
                            addSuccess('Profile updated successfully');
                            logAudit('profile_update', 'User updated their profile');
                            $user = getCurrentUser(); // Refresh user data
                        }
                    } catch (Exception $e) {
                        addError($e->getMessage());
                    }
                }
                break;
        }
    }
}

$csrf_token = generateCSRFToken();

ob_start();
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">Profile Settings</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="" id="profileForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                        <small class="text-muted">Username cannot be changed</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        <div class="invalid-feedback" id="emailError"></div>
                    </div>
                    
                    <hr>
                    <h5>Change Password</h5>
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" class="form-control" id="current_password" name="current_password">
                        <div class="invalid-feedback" id="currentPasswordError"></div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" class="form-control" id="new_password" name="new_password">
                        <div class="password-strength"></div>
                        <div class="invalid-feedback" id="newPasswordError"></div>
                        <small class="text-muted">
                            Password must be at least 8 characters long and contain:
                            <ul>
                                <li>At least one uppercase letter</li>
                                <li>At least one lowercase letter</li>
                                <li>At least one number</li>
                                <li>At least one special character</li>
                            </ul>
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                        <div class="invalid-feedback" id="confirmPasswordError"></div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$extraStyles = <<<HTML
<style>
    .password-strength {
        height: 5px;
        margin-top: 5px;
        border-radius: 2px;
    }
    .strength-weak { background-color: #dc3545; width: 25%; }
    .strength-medium { background-color: #ffc107; width: 50%; }
    .strength-good { background-color: #28a745; width: 75%; }
    .strength-strong { background-color: #20c997; width: 100%; }
    .form-error {
        border-color: #dc3545;
    }
    .form-error:focus {
        border-color: #dc3545;
        box-shadow: 0 0 0 0.25rem rgba(220, 53, 69, 0.25);
    }
</style>
HTML;

$extraScripts = <<<HTML
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('profileForm');
        const email = document.getElementById('email');
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        const strengthIndicator = document.querySelector('.password-strength');
        
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        function checkPasswordStrength(password) {
            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthIndicator.className = 'password-strength';
            if (strength <= 2) strengthIndicator.classList.add('strength-weak');
            else if (strength === 3) strengthIndicator.classList.add('strength-medium');
            else if (strength === 4) strengthIndicator.classList.add('strength-good');
            else strengthIndicator.classList.add('strength-strong');
            
            return strength;
        }
        
        function showError(input, message) {
            input.classList.add('form-error');
            const errorDiv = document.getElementById(input.id + 'Error');
            if (errorDiv) {
                errorDiv.textContent = message;
                errorDiv.style.display = 'block';
            }
        }
        
        function clearError(input) {
            input.classList.remove('form-error');
            const errorDiv = document.getElementById(input.id + 'Error');
            if (errorDiv) {
                errorDiv.textContent = '';
                errorDiv.style.display = 'none';
            }
        }
        
        email.addEventListener('input', function() {
            if (!validateEmail(this.value)) {
                showError(this, 'Please enter a valid email address');
            } else {
                clearError(this);
            }
        });
        
        newPassword.addEventListener('input', function() {
            const strength = checkPasswordStrength(this.value);
            if (this.value && strength < 3) {
                showError(this, 'Password is too weak');
            } else {
                clearError(this);
            }
        });
        
        confirmPassword.addEventListener('input', function() {
            if (this.value && this.value !== newPassword.value) {
                showError(this, 'Passwords do not match');
            } else {
                clearError(this);
            }
        });
        
        form.addEventListener('submit', function(e) {
            let hasError = false;
            
            // Validate email
            if (!validateEmail(email.value)) {
                showError(email, 'Please enter a valid email address');
                hasError = true;
            }
            
            // Validate password if being changed
            if (newPassword.value || confirmPassword.value) {
                if (newPassword.value !== confirmPassword.value) {
                    showError(confirmPassword, 'Passwords do not match');
                    hasError = true;
                }
                
                const strength = checkPasswordStrength(newPassword.value);
                if (strength < 3) {
                    showError(newPassword, 'Password is too weak');
                    hasError = true;
                }
            }
            
            if (hasError) {
                e.preventDefault();
            }
        });
    });
</script>
HTML;

$content = ob_get_clean();
require_once 'includes/layout.php';
?> 