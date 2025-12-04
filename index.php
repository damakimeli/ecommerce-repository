<?php
require_once 'includes/session_config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/security.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else if (isHR()) {
        header('Location: hr/dashboard.php');
    } else {
        header('Location: employee/dashboard.php');
    }
} else {
    header('Location: login.php');
}
exit();
?> 