<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/rbac.php';

// Ensure user has permission to view dashboard
requirePermission('view_dashboard');

$user = getCurrentUser();

// // Prepare and execute a SQL query to fetch the company's information.
// The query uses a prepared statement to prevent SQL injection by binding the user's company ID.
$stmt = $db->prepare('SELECT * FROM companies WHERE id = :company_id');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
// Fetch the company details as an associative array.
$company = $result->fetchArray(SQLITE3_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Dashboard - HR Management System</title>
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
                        <a class="nav-link active" href="dashboard.php">Dashboard</a>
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
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Company Information</h5>
                        <p class="card-text">
                            <strong>Name:</strong> <?php echo htmlspecialchars($company['name']); ?><br>
                            <strong>Registration:</strong> <?php echo htmlspecialchars($company['registration_number']); ?><br>
                            <strong>Email:</strong> <?php echo htmlspecialchars($company['contact_email']); ?><br>
                            <strong>Phone:</strong> <?php echo htmlspecialchars($company['contact_phone']); ?>
                        </p>
                        <a href="company_details.php" class="btn btn-primary">View Details</a>
                    </div>
                </div>
            </div>
            <?php if (hasPermission('manage_employees')): ?>
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Employees</h5>
                        <?php
                        $stmt = $db->prepare('SELECT COUNT(*) as count FROM employees WHERE company_id = :company_id');
                        $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
                        $result = $stmt->execute();
                        $count = $result->fetchArray(SQLITE3_ASSOC)['count'];
                        ?>
                        <p class="card-text display-4"><?php echo $count; ?></p>
                        <a href="employees.php" class="btn btn-primary">Manage Employees</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <?php if (hasPermission('manage_reviews')): ?>
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Pending Reviews</h5>
                        <?php
                        $stmt = $db->prepare('
                            SELECT COUNT(*) as count 
                            FROM performance_reviews pr 
                            JOIN employees e ON pr.employee_id = e.id 
                            WHERE e.company_id = :company_id 
                            AND pr.review_date <= date("now")
                        ');
                        $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
                        $result = $stmt->execute();
                        $count = $result->fetchArray(SQLITE3_ASSOC)['count'];
                        ?>
                        <p class="card-text display-4"><?php echo $count; ?></p>
                        <a href="performance.php" class="btn btn-primary">View Reviews</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if (hasPermission('view_company_employees')): ?>
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Recent Employee Activities</h5>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Position</th>
                                        <th>Hire Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = 'SELECT * FROM employees 
                                             WHERE company_id = :company_id 
                                             ORDER BY hire_date DESC LIMIT 5';
                                    $stmt = $db->prepare($query);
                                    $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
                                    $result = $stmt->execute();
                                    
                                    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
                                        echo "<tr>";
                                        echo "<td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['department']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['position']) . "</td>";
                                        echo "<td>" . date('Y-m-d', strtotime($row['hire_date'])) . "</td>";
                                        echo "</tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 