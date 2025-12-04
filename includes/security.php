<?php
// CSRF Protection
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        die('CSRF token validation failed');
    }
    return true;
}

// Session Management
function initSession() {
    // Set session timeout (30 minutes)
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        session_unset();
        session_destroy();
        header('Location: /login.php?timeout=1');
        exit();
    }
    $_SESSION['last_activity'] = time();
}

// Rate Limiting
function checkLoginAttempts($username) {
    $attempts = $_SESSION['login_attempts'][$username] ?? 0;
    $lastAttempt = $_SESSION['last_attempt'][$username] ?? 0;
    
    if ($attempts >= 5 && (time() - $lastAttempt) < 300) { // 5 attempts within 5 minutes
        return false;
    }
    return true;
}

function recordLoginAttempt($username, $success) {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    if (!isset($_SESSION['last_attempt'])) {
        $_SESSION['last_attempt'] = [];
    }
    
    if ($success) {
        unset($_SESSION['login_attempts'][$username]);
        unset($_SESSION['last_attempt'][$username]);
    } else {
        $_SESSION['login_attempts'][$username] = ($_SESSION['login_attempts'][$username] ?? 0) + 1;
        $_SESSION['last_attempt'][$username] = time();
    }
}

// Input Sanitization
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Password Reset Token
function generatePasswordResetToken() {
    return bin2hex(random_bytes(32));
}

function storePasswordResetToken($userId, $token) {
    global $db;
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $stmt = $db->prepare('INSERT INTO password_resets (user_id, token, expiry) VALUES (:user_id, :token, :expiry)');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':token', $token, SQLITE3_TEXT);
    $stmt->bindValue(':expiry', $expiry, SQLITE3_TEXT);
    return $stmt->execute();
}

function validatePasswordResetToken($token) {
    global $db;
    
    $stmt = $db->prepare('SELECT user_id FROM password_resets WHERE token = :token AND expiry > datetime("now") AND used = 0');
    $stmt->bindValue(':token', $token, SQLITE3_TEXT);
    $result = $stmt->execute();
    $row = $result->fetchArray(SQLITE3_ASSOC);
    
    if ($row) {
        // Mark token as used
        $stmt = $db->prepare('UPDATE password_resets SET used = 1 WHERE token = :token');
        $stmt->bindValue(':token', $token, SQLITE3_TEXT);
        $stmt->execute();
        return $row['user_id'];
    }
    return false;
}
?> 