<?php
// Include necessary files: the database connection, authentication functions,
// security functions, and notification-related functions.
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/security.php';
require_once '../includes/notifications.php';

// Initialize the session, which is necessary for managing user state.
initSession();
requireLogin();

// Set the content type of the response to JSON
header('Content-Type: application/json');

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Attempt to mark all notifications as read for the current user.
    if (markAllNotificationsAsRead($_SESSION['user_id'])) {
        echo json_encode(['success' => true]);
        // If the function call is successful, return a JSON object indicating success.
    } else {
        // If the function fails for any reason (e.g., database error), return a JSON
        // object with a 'success' status of false and an error message.
        echo json_encode(['success' => false, 'error' => 'Failed to mark all notifications as read']);
    }
} else {
    // If the request method is not POST, return a JSON object with an error message.
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?> 