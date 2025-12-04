<?php
require_once 'includes/session_config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/security.php';
require_once 'includes/audit.php';

initSession();

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: /admin/dashboard.php');
    } else if (isHR()) {
        header('Location: /hr/dashboard.php');
    } else {
        header('Location: /employee/dashboard.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        die('CSRF token validation failed');
    }

    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        if (!checkLoginAttempts($username)) {
            $error = 'Too many login attempts. Please try again in 5 minutes.';
        } else {
            if (login($username, $password)) {
                recordLoginAttempt($username, true);
                logAudit('login', "User logged in successfully");
                
                // Update last login time
                $stmt = $db->prepare('UPDATE users SET last_login = datetime("now") WHERE id = :id');
                $stmt->bindValue(':id', $_SESSION['user_id'], SQLITE3_INTEGER);
                $stmt->execute();
                
                if (isAdmin()) {
                    header('Location: /admin/dashboard.php');
                } else if (isHR()) {
                    header('Location: /hr/dashboard.php');
                } else {
                    header('Location: /employee/dashboard.php');
                }
                exit();
            } else {
                recordLoginAttempt($username, false);
                logAudit('login_failed', "Failed login attempt for username: $username");
                $error = 'Invalid username or password';
            }
        }
    }
}

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Company Registration System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow">
                    <div class="card-body">
                        <h2 class="text-center mb-4">Login</h2>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Login</button>
                        </form>
                        <div class="text-center mt-3">
                            <a href="reset_password.php">Forgot Password?</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 