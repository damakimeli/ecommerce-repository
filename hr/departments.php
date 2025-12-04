<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/rbac.php';

// Ensure user has permission to view departments
requirePermission('manage_employees');

$user = getCurrentUser();

// Handle form submission for adding new department
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_department') {
    $new_department = trim($_POST['department']);
    if (!empty($new_department)) {
        // Check if department already exists
        // First, check if a department with the same name already exists for the user's company to avoid duplicates.
        $stmt = $db->prepare('SELECT COUNT(*) as count FROM employees WHERE company_id = :company_id AND department = :department');
        $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
        $stmt->bindValue(':department', $new_department, SQLITE3_TEXT);
        $result = $stmt->execute();
        $row = $result->fetchArray(SQLITE3_ASSOC);
        
        // If the department does not exist (count is 0), proceed to add it.
        // This ensures that the department name is available in the 'employees' table for future use.
        if ($row['count'] == 0) {
            // Add a dummy employee with the new department to ensure it exists
            $stmt = $db->prepare('INSERT INTO employees (company_id, department, first_name, last_name, position, email) VALUES (:company_id, :department, :first_name, :last_name, :position, :email)');
            $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
            $stmt->bindValue(':department', $new_department, SQLITE3_TEXT);
            $stmt->bindValue(':first_name', 'Department', SQLITE3_TEXT);
            $stmt->bindValue(':last_name', 'Placeholder', SQLITE3_TEXT);
            $stmt->bindValue(':position', 'Department Head', SQLITE3_TEXT);
            $stmt->bindValue(':email', 'placeholder@example.com', SQLITE3_TEXT);
            $stmt->execute();
            
            $success_message = "Department added successfully!";
        } else {
            // If the department already exists, set an error message.
            $error_message = "Department already exists!";
        }
    } else {
        // If the department name is empty, set an error message.
        $error_message = "Department name cannot be empty!";
    }
}

// Get department statistics
$stmt = $db->prepare('
    SELECT 
        department,
        COUNT(*) as employee_count,
        AVG(CASE WHEN pr.rating IS NOT NULL THEN pr.rating ELSE 0 END) as avg_rating,
        COUNT(DISTINCT pr.id) as review_count,
        MAX(pr.review_date) as last_review_date
    FROM employees e
    LEFT JOIN performance_reviews pr ON e.id = pr.employee_id
    WHERE e.company_id = :company_id
    GROUP BY department
    ORDER BY employee_count DESC
');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$departments = [];
// Populate an array with the fetched department data.
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $departments[] = $row;
}

// Get existing departments
$existing_departments = array_column($departments, 'department');

// Define standard departments for suggesting new departments.
$standard_departments = ['IT', 'HR', 'Finance', 'Marketing', 'Operations'];

// Define common departments (excluding standard ones)
$common_departments = [
    'Sales',
    'Customer Service',
    'Research and Development',
    'Legal',
    'Administration',
    'Engineering',
    'Product Management',
    'Quality Assurance',
    'Supply Chain',
    'Human Resources',
    'Information Technology',
    'Business Development',
    'Public Relations',
    'Training',
    'Compliance'
];

// Calculate which departments to suggest by filtering out standard and already existing ones.
// Filter out standard departments and existing departments
$suggested_departments = array_diff($common_departments, $standard_departments, $existing_departments);
// Sort the suggested departments alphabetically for a better user experience.
sort($suggested_departments);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departments - HR Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">HR Management System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <?php if (hasPermission('manage_employees')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="employees.php">Employees</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="departments.php">Departments</a>
                    </li>
                    <?php endif; ?>
                    <?php if (hasPermission('manage_reviews')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="performance.php">Performance Reviews</a>
                    </li>
                    <?php endif; ?>
                    <?php if (hasPermission('view_reports')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">Reports</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <?php echo htmlspecialchars($user['username']); ?> (HR)
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Departments</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                <i class="bi bi-plus-circle"></i> Add Department
            </button>
        </div>

        <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <?php foreach ($departments as $dept): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($dept['department']); ?></h5>
                        <div class="mb-3">
                            <p class="mb-1"><strong>Employees:</strong> <?php echo $dept['employee_count']; ?></p>
                            <p class="mb-1"><strong>Average Rating:</strong> <?php echo number_format($dept['avg_rating'], 1); ?>/5</p>
                            <p class="mb-1"><strong>Reviews:</strong> <?php echo $dept['review_count']; ?></p>
                            <?php if ($dept['last_review_date']): ?>
                            <p class="mb-1"><strong>Last Review:</strong> <?php echo date('M d, Y', strtotime($dept['last_review_date'])); ?></p>
                            <?php endif; ?>
                        </div>
                        <a href="employees.php?department=<?php echo urlencode($dept['department']); ?>" class="btn btn-outline-primary btn-sm">
                            View Employees
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($departments)): ?>
        <div class="alert alert-info">
            No departments found. Add your first department using the button above.
        </div>
        <?php endif; ?>
    </div>

    <!-- Add Department Modal -->
    <div class="modal fade" id="addDepartmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_department">
                        <div class="mb-3">
                            <label for="department" class="form-label">Department Name</label>
                            <input type="text" class="form-control" id="department" name="department" required>
                        </div>
                        <?php if (!empty($suggested_departments)): ?>
                        <div class="mb-3">
                            <label class="form-label">Suggested Departments</label>
                            <div class="list-group">
                                <?php foreach ($suggested_departments as $dept): ?>
                                <button type="button" class="list-group-item list-group-item-action" onclick="document.getElementById('department').value = '<?php echo htmlspecialchars($dept); ?>'">
                                    <?php echo htmlspecialchars($dept); ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Department</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 