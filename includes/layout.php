<?php
require_once 'feedback.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : ''; ?>Company Registration System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .feedback-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
            max-width: 400px;
        }
        .alert {
            margin-bottom: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .alert-dismissible {
            padding-right: 3rem;
        }
        .alert .btn-close {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
        }
        .alert-heading {
            font-size: 1rem;
            font-weight: 600;
        }
        .alert p {
            font-size: 0.875rem;
            margin-bottom: 0;
        }
        .alert i {
            font-size: 1.5rem;
        }
        .alert-success i { color: #198754; }
        .alert-danger i { color: #dc3545; }
        .alert-warning i { color: #ffc107; }
        .alert-info i { color: #0dcaf0; }
    </style>
    <?php if (isset($extraStyles)) echo $extraStyles; ?>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="/">Company Registration System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <?php if (isLoggedIn()): ?>
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="/dashboard.php">Dashboard</a>
                        </li>
                        <?php if (isAdmin()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/admin/companies.php">Companies</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/admin/users.php">Users</a>
                            </li>
                        <?php endif; ?>
                        <?php if (isHR()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/hr/employees.php">Employees</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/hr/performance.php">Performance</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                    <ul class="navbar-nav">
                        <li class="nav-item">
                            <a class="nav-link" href="/profile.php">Profile</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/logout.php">Logout</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if (hasFeedback()): ?>
            <div class="feedback-container">
                <?php echo renderFeedback(); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($content)) echo $content; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
    <?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html> 