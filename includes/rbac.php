<?php
// Define permissions for each role
$ROLE_PERMISSIONS = [
    'admin' => [
        'view_dashboard' => true,
        'manage_companies' => true,
        'manage_users' => true,
        'manage_employees' => true,
        'view_reports' => true,
        'edit_company' => true,
        'delete_company' => true,
        'register_company' => true,
        'register_user' => true,
        'edit_user' => true,
        'delete_user' => true,
        'view_all_employees' => true,
        'view_all_reviews' => true,
        'view_company_details' => true
    ],
    'hr' => [
        'view_dashboard' => true,
        'manage_employees' => true,
        'manage_reviews' => true,
        'view_reports' => true,
        'edit_employee' => true,
        'delete_employee' => true,
        'register_employee' => true,
        'view_company_employees' => true,
        'view_company_reviews' => true,
        'view_company_details' => true
    ],
    'employee' => [
        'view_dashboard' => true,
        'view_own_profile' => true,
        'view_own_reviews' => true,
        'update_own_profile' => true
    ]
];

// Function to check if a user has a specific permission
function hasPermission($permission) {
    global $ROLE_PERMISSIONS;
    
    if (!isset($_SESSION['role'])) {
        return false;
    }
    
    $role = $_SESSION['role'];
    
    if (!isset($ROLE_PERMISSIONS[$role])) {
        return false;
    }
    
    return isset($ROLE_PERMISSIONS[$role][$permission]) && $ROLE_PERMISSIONS[$role][$permission] === true;
}

// Function to require a specific permission
function requirePermission($permission) {
    if (!hasPermission($permission)) {
        header('Location: /unauthorized.php');
        exit();
    }
}

// Function to check if user has access to a specific company's data
function hasCompanyAccess($companyId) {
    if (isAdmin()) {
        return true;
    }
    
    if (isHR()) {
        return isset($_SESSION['company_id']) && $_SESSION['company_id'] == $companyId;
    }
    
    return false;
}

// Function to require company access
function requireCompanyAccess($companyId) {
    if (!hasCompanyAccess($companyId)) {
        header('Location: /unauthorized.php');
        exit();
    }
}

// Function to check if user has access to a specific employee's data
function hasEmployeeAccess($employeeId) {
    global $db;
    
    if (isAdmin()) {
        return true;
    }
    
    if (isHR()) {
        $stmt = $db->prepare('SELECT company_id FROM employees WHERE id = :id');
        $stmt->bindValue(':id', $employeeId, SQLITE3_INTEGER);
        $result = $stmt->execute();
        $employee = $result->fetchArray(SQLITE3_ASSOC);
        
        return $employee && isset($_SESSION['company_id']) && $_SESSION['company_id'] == $employee['company_id'];
    }
    
    if (isset($_SESSION['user_id'])) {
        $stmt = $db->prepare('SELECT id FROM employees WHERE id = :id AND user_id = :user_id');
        $stmt->bindValue(':id', $employeeId, SQLITE3_INTEGER);
        $stmt->bindValue(':user_id', $_SESSION['user_id'], SQLITE3_INTEGER);
        $result = $stmt->execute();
        return $result->fetchArray() !== false;
    }
    
    return false;
}

// Function to require employee access
function requireEmployeeAccess($employeeId) {
    if (!hasEmployeeAccess($employeeId)) {
        header('Location: /unauthorized.php');
        exit();
    }
}

// Function to check if user has access to a specific review
function hasReviewAccess($reviewId) {
    global $db;
    
    if (isAdmin()) {
        return true;
    }
    
    if (isHR()) {
        $stmt = $db->prepare('
            SELECT e.company_id 
            FROM performance_reviews pr 
            JOIN employees e ON pr.employee_id = e.id 
            WHERE pr.id = :id
        ');
        $stmt->bindValue(':id', $reviewId, SQLITE3_INTEGER);
        $result = $stmt->execute();
        $review = $result->fetchArray(SQLITE3_ASSOC);
        
        return $review && isset($_SESSION['company_id']) && $_SESSION['company_id'] == $review['company_id'];
    }
    
    if (isset($_SESSION['user_id'])) {
        $stmt = $db->prepare('
            SELECT pr.id 
            FROM performance_reviews pr 
            JOIN employees e ON pr.employee_id = e.id 
            WHERE pr.id = :id AND e.user_id = :user_id
        ');
        $stmt->bindValue(':id', $reviewId, SQLITE3_INTEGER);
        $stmt->bindValue(':user_id', $_SESSION['user_id'], SQLITE3_INTEGER);
        $result = $stmt->execute();
        return $result->fetchArray() !== false;
    }
    
    return false;
}

// Function to require review access
function requireReviewAccess($reviewId) {
    if (!hasReviewAccess($reviewId)) {
        header('Location: /unauthorized.php');
        exit();
    }
}
?> 