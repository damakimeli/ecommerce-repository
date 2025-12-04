<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/security.php';

initSession();

$error = '';
$success = '';
$step = 'request'; // request, verify, reset

if (isset($_GET['token'])) {
    $step = 'verify';
    $token = $_GET['token'];
    $userId = validatePasswordResetToken($token);
    if (!$userId) {
        $error = 'Invalid or expired reset token';
        $step = 'request';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'request':
                $email = $_POST['email'] ?? '';
                if (empty($email)) {
                    $error = 'Please enter your email address';
                } else {
                    $stmt = $db->prepare('SELECT id FROM users WHERE email = :email');
                    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
                    $result = $stmt->execute();
                    $user = $result->fetchArray(SQLITE3_ASSOC);
                    
                    if ($user) {
                        $token = generatePasswordResetToken();
                        if (storePasswordResetToken($user['id'], $token)) {
                            // In a real application, send email with reset link
                            $resetLink = "http://{$_SERVER['HTTP_HOST']}/reset_password.php?token=" . $token;
                            $success = 'Password reset instructions have been sent to your email';
                        } else {
                            $error = 'Failed to generate reset token';
                        }
                    } else {
                        $error = 'No account found with that email address';
                    }
                }
                break;
                
            case 'reset':
                $token = $_POST['token'] ?? '';
                $password = $_POST['password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                if (empty($password) || empty($confirm_password)) {
                    $error = 'Please enter and confirm your new password';
                } elseif ($password !== $confirm_password) {
                    $error = 'Passwords do not match';
                } elseif (strlen($password) < 8) {
                    $error = 'Password must be at least 8 characters long';
                } else {
                    $userId = validatePasswordResetToken($token);
                    if ($userId) {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare('UPDATE users SET password = :password WHERE id = :id');
                        $stmt->bindValue(':password', $hashed_password, SQLITE3_TEXT);
                        $stmt->bindValue(':id', $userId, SQLITE3_INTEGER);
                        
                        if ($stmt->execute()) {
                            $success = 'Password has been reset successfully';
                            $step = 'request';
                        } else {
                            $error = 'Failed to reset password';
                        }
                    } else {
                        $error = 'Invalid or expired reset token';
                        $step = 'request';
                    }
                }
                break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Company Registration System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow">
                    <div class="card-body">
                        <h2 class="text-center mb-4">Reset Password</h2>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($step === 'request'): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="request">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Request Reset</button>
                            </form>
                            <div class="text-center mt-3">
                                <a href="login.php">Back to Login</a>
                            </div>
                            
                        <?php elseif ($step === 'verify'): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="reset">
                                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                                <div class="mb-3">
                                    <label for="password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Reset Password</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 