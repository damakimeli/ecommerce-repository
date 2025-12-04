<?php
session_start();

//user login by verifying credentials against the database.
function login($username, $password) {
    // Access the global database connection variable.
    global $db;
    
    // It retrieves the user's ID, username, hashed password, role, and company ID.
    $stmt = $db->prepare('SELECT id, username, password, role, company_id FROM users WHERE username = :username');
    // Bind the username parameter securely as text.
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $result = $stmt->execute();
    // Fetch the user's record as an associative array.
    $user = $result->fetchArray(SQLITE3_ASSOC);
    
    // Check if a user was found and if the provided password matches 
    if ($user && password_verify($password, $user['password'])) {
        // If credentials are valid, set session variables to maintain the user's state.
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['company_id'] = $user['company_id'];
        return true;
    }
    // Return false if user not found or password does not match.
    return false;
}

//Logs out the current user by destroying the session.
function logout() {
    session_destroy();
    // Redirect the user to the login page.
    header('Location: /login.php');
    exit();
}

//Checks if a user is currently logged in.
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

//Checks if the logged-in user has the 'admin' role.
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

//Checks if the logged-in user has the 'hr' role.
function isHR() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'hr';
}

// Redirects the user to the login page if they are not logged in.
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit();
    }
}

//Requires the user to be logged in and have the 'admin' role
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /unauthorized.php');
        exit();
    }
}

//Requires the user to be logged in and have the 'hr' role.
function requireHR() {
    requireLogin();
    if (!isHR()) {
        header('Location: /unauthorized.php');
        exit();
    }
}

function getCurrentUser() {
    global $db;
    if (!isLoggedIn()) {
        return null;
    }
    
    // Prepare and execute a query to fetch the user's data by ID.
    $stmt = $db->prepare('SELECT * FROM users WHERE id = :id');
    $stmt->bindValue(':id', $_SESSION['user_id'], SQLITE3_INTEGER);
    $result = $stmt->execute();
    return $result->fetchArray(SQLITE3_ASSOC);
}
?> 