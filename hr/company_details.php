<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/rbac.php';

// Ensure user has permission to view company details
requirePermission('view_company_details');

// Get the current user's details from the session. This is essential for tailoring the view
// This query joins the `companies` table with the `users` table to find the HR contact
$user = getCurrentUser();

// Get company details
$stmt = $db->prepare('
    SELECT c.*, u.username as hr_username, u.email as hr_email
    FROM companies c
    LEFT JOIN users u ON u.company_id = c.id AND u.role = "hr"
    WHERE c.id = :company_id
');
// Bind the user's company ID to the prepared statement to prevent SQL injection.
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
// Execute the query.
$result = $stmt->execute();
// Fetch the single row of company details.
$company = $result->fetchArray(SQLITE3_ASSOC);

// Get department statistics
// This query calculates the employee count and the average performance rating for each department.
$stmt = $db->prepare('
    SELECT 
        department,
        COUNT(*) as employee_count,
        AVG(CASE WHEN pr.rating IS NOT NULL THEN pr.rating ELSE 0 END) as avg_rating
    FROM employees e
    LEFT JOIN performance_reviews pr ON e.id = pr.employee_id
    WHERE e.company_id = :company_id
    GROUP BY department
    ORDER BY employee_count DESC
');
// Bind the company ID for security.
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
// Execute the query and fetch all department rows.
$result = $stmt->execute();
$departments = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $departments[] = $row;
}

// Get recent activities
// Get the most recent activities (new hires and performance reviews) for the user's company.
// This query uses a `UNION ALL` to combine two separate result sets: new employee hires and new performance reviews.
$stmt = $db->prepare('
    SELECT 
        "employee" as type,
        e.first_name,
        e.last_name,
        e.department,
        e.hire_date as date
    FROM employees e
    WHERE e.company_id = :company_id
    UNION ALL
    SELECT 
        "review" as type,
        e.first_name,
        e.last_name,
        e.department,
        pr.review_date as date
    FROM performance_reviews pr
    JOIN employees e ON pr.employee_id = e.id
    WHERE e.company_id = :company_id
    ORDER BY date DESC
    LIMIT 10
');
// Bind the company ID to both parts of the UNION query for security.
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
// Execute the query and fetch all activity rows.
$result = $stmt->execute();
$activities = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $activities[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Details - HR Management System</title>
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
        <div class="row">
            <!-- Company Information -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Company Information</h5>
                    </div>
                    <div class="card-body">
                        <h4><?php echo htmlspecialchars($company['name']); ?></h4>
                        <p><strong>Registration Number:</strong> <?php echo htmlspecialchars($company['registration_number']); ?></p>
                        <p><strong>Address:</strong> <?php echo htmlspecialchars($company['address']); ?></p>
                        <p><strong>Contact Email:</strong> <?php echo htmlspecialchars($company['contact_email']); ?></p>
                        <p><strong>Contact Phone:</strong> <?php echo htmlspecialchars($company['contact_phone']); ?></p>
                        
                        <hr>
                        
                        <h5>HR Contact</h5>
                        <p><strong>Username:</strong> <?php echo htmlspecialchars($company['hr_username']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($company['hr_email']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Department Overview -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Department Overview</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Employees</th>
                                        <th>Avg Rating</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($departments as $dept): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($dept['department']); ?></td>
                                        <td><?php echo $dept['employee_count']; ?></td>
                                        <td>
                                            <?php
                                            $rating = round($dept['avg_rating'], 1);
                                            echo str_repeat('★', floor($rating)) . str_repeat('☆', 5 - floor($rating));
                                            echo " ({$rating})";
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Recent Activities</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activities as $activity): ?>
                                    <tr>
                                        <td>
                                            <?php if ($activity['type'] === 'employee'): ?>
                                                <span class="badge bg-success">New Hire</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary">Performance Review</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($activity['department']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($activity['date'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 