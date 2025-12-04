<?php
//Audit Logging Functions
function logAudit($action, $details = '') {
    // Access the global database connection variable.
    global $db;
    
    // Get the user's ID from the session, or null if not logged in.
    $userId = $_SESSION['user_id'] ?? null;
    // Get the user's IP address.
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    
    // Prepare a secure SQL statement to insert data into the audit_logs table.
    $stmt = $db->prepare('INSERT INTO audit_logs (user_id, action, details, ip_address) 
                         VALUES (:user_id, :action, :details, :ip_address)');
    // Bind the values to the placeholders, specifying their data types for security and integrity.                     
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':action', $action, SQLITE3_TEXT);
    $stmt->bindValue(':details', $details, SQLITE3_TEXT);
    $stmt->bindValue(':ip_address', $ipAddress, SQLITE3_TEXT);
    return $stmt->execute();
}

//This function fetches a list of audit logs from the database
function getAuditLogs($limit = 100, $offset = 0, $userId = null) {
    global $db;
    
    // Base SQL query to select all log data and the associated username.
    $query = 'SELECT al.*, u.username 
              FROM audit_logs al 
              LEFT JOIN users u ON al.user_id = u.id';
    $params = [];
    
    // If a user ID is provided, add a WHERE clause to filter the results.
    if ($userId) {
        $query .= ' WHERE al.user_id = :user_id';
        $params[':user_id'] = $userId;
    }
    
    // Append the ORDER BY, LIMIT, and OFFSET clauses for pagination and sorting.
    $query .= ' ORDER BY al.created_at DESC LIMIT :limit OFFSET :offset';
    $params[':limit'] = $limit;
    $params[':offset'] = $offset;
    
    // Prepare the full query.
    $stmt = $db->prepare($query);
    // Bind parameters dynamically based on the params array.
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, is_int($value) ? SQLITE3_INTEGER : SQLITE3_TEXT);
    }
    
    $result = $stmt->execute();
    // Fetch all the results into an associative array.
    $logs = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $logs[] = $row;
    }
    
    return $logs;
}

//This function returns the total number of log entries
function getAuditLogCount($userId = null) {
    global $db;
    
    // Base query to count all logs.
    $query = 'SELECT COUNT(*) as count FROM audit_logs';
    $params = [];
    
    // If a user ID is provided, add a WHERE clause to count only their logs.
    if ($userId) {
        $query .= ' WHERE user_id = :user_id';
        $params[':user_id'] = $userId;
    }
    
    $stmt = $db->prepare($query);
    // Bind the user ID parameter if it was set.
    if ($userId) {
        $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    }
    
    // Execute and fetch the count.
    $result = $stmt->execute();
    $row = $result->fetchArray(SQLITE3_ASSOC);
    // Return the count value.
    return $row['count'];
}

//function for fetching a limited number of recent logs
function getRecentUserActivity($userId, $limit = 10) {
    global $db;
    
    $stmt = $db->prepare('SELECT action, details, created_at 
                         FROM audit_logs 
                         WHERE user_id = :user_id 
                         ORDER BY created_at DESC 
                         LIMIT :limit');
    // Bind the parameters securely.                     
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
    
    // Execute, fetch, and return the results.
    $result = $stmt->execute();
    $activities = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $activities[] = $row;
    }
    
    return $activities;
}

//Retrieves the most recent system-wide activities.
function getSystemActivity($limit = 10) {
    global $db;
    
    // Prepare a query to get recent logs with usernames, ordered by creation date.
    $stmt = $db->prepare('SELECT al.*, u.username 
                         FROM audit_logs al 
                         LEFT JOIN users u ON al.user_id = u.id 
                         ORDER BY al.created_at DESC 
                         LIMIT :limit');
     // Bind the limit parameter.                    
    $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
    
    // Execute, fetch, and return the results.
    $result = $stmt->execute();
    $activities = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $activities[] = $row;
    }
    
    return $activities;
}
?> 