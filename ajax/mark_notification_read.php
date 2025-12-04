<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/security.php';
require_once '../includes/notifications.php';

// Initialize the session to maintain user state across requests.
initSession();
// Check if the user is logged in. If not, they are redirected to the login page.
requireLogin();

// Set the response header to indicate that the content is in JSON format.
header('Content-Type: application/json');

// Check if the request method is POST. 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the `id` of the notification from the POST data.
    $notificationId = $_POST['id'] ?? null;
    
    // Validate the received notification ID. It must exist and be a numeric value.
    if ($notificationId && is_numeric($notificationId)) {
        // Attempt to mark the specific notification as read by calling the function.
        if (markNotificationAsRead($notificationId)) {
            // If the database operation is successful, return a success JSON response.
            echo json_encode(['success' => true]);
        } else {
            // return a failure JSON response with a descriptive error message.
            echo json_encode(['success' => false, 'error' => 'Failed to mark notification as read']);
        }
    } else {
    // If the notification ID is invalid or missing, return a failure JSON response.    
        echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
    }
} else {
     // If the request method is not POST, return an error message to enforce
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?> 