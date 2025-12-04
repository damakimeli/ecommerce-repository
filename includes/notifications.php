<?php
function createNotification($userId, $title, $message, $type = 'info') {
    global $db;
    
    $stmt = $db->prepare('INSERT INTO notifications (user_id, title, message, type) 
                         VALUES (:user_id, :title, :message, :type)');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':title', $title, SQLITE3_TEXT);
    $stmt->bindValue(':message', $message, SQLITE3_TEXT);
    $stmt->bindValue(':type', $type, SQLITE3_TEXT);
    return $stmt->execute();
}

function getUnreadNotifications($userId) {
    global $db;
    
    $stmt = $db->prepare('SELECT * FROM notifications 
                         WHERE user_id = :user_id AND read = 0 
                         ORDER BY created_at DESC');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    
    $result = $stmt->execute();
    $notifications = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $notifications[] = $row;
    }
    
    return $notifications;
}

function markNotificationAsRead($notificationId) {
    global $db;
    
    $stmt = $db->prepare('UPDATE notifications SET read = 1 WHERE id = :id');
    $stmt->bindValue(':id', $notificationId, SQLITE3_INTEGER);
    return $stmt->execute();
}

function markAllNotificationsAsRead($userId) {
    global $db;
    
    $stmt = $db->prepare('UPDATE notifications SET read = 1 WHERE user_id = :user_id');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    return $stmt->execute();
}

function getNotificationCount($userId) {
    global $db;
    
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM notifications 
                         WHERE user_id = :user_id AND read = 0');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    
    $result = $stmt->execute();
    $row = $result->fetchArray(SQLITE3_ASSOC);
    return $row['count'];
}

function deleteOldNotifications($days = 30) {
    global $db;
    
    $stmt = $db->prepare('DELETE FROM notifications 
                         WHERE created_at < datetime("now", "-:days days")');
    $stmt->bindValue(':days', $days, SQLITE3_INTEGER);
    return $stmt->execute();
}

// Helper function to create system notifications
function notifyUser($userId, $title, $message, $type = 'info') {
    if (createNotification($userId, $title, $message, $type)) {
        return true;
    }
    return false;
}

// Helper function to notify all users of a company
function notifyCompany($companyId, $title, $message, $type = 'info') {
    global $db;
    
    $stmt = $db->prepare('SELECT id FROM users WHERE company_id = :company_id');
    $stmt->bindValue(':company_id', $companyId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    
    $success = true;
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        if (!createNotification($row['id'], $title, $message, $type)) {
            $success = false;
        }
    }
    
    return $success;
}
?> 