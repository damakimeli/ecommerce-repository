<?php 
// This line includes the database connection file.
require_once '../config/database.php';
// This line includes the login.
require_once '../includes/auth.php';
// This line includes the role based access permission.
require_once '../includes/rbac.php';

// Ensure user has permission to view dashboard
requirePermission('view_dashboard');

// This function gets the logged-in user's information and stores it in the $user variable.
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HR Management System</title>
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
                    <?php if (hasPermission('manage_companies')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="companies.php">Companies</a>
                    </li>
                    <?php endif; ?>
                    <?php if (hasPermission('manage_users')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">Users</a>
                    </li>
                    <?php endif; ?>
                    <?php if (hasPermission('manage_employees')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="employees.php">Employees</a>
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
                            <?php echo htmlspecialchars($user['username']); ?> (<?php echo ucfirst($user['role']); ?>)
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
            <?php if (hasPermission('manage_companies')): ?>
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Companies</h5>
                        <?php
                        // This PHP code counts the total number of companies in the database.
                        $result = $db->query('SELECT COUNT(*) as count FROM companies');
                        // It then fetches the result and stores the count value in the $count variable.
                        // SQLITE3_ASSOC tells the fetchArray() function to use the column names as keys for the array.
                        $count = $result->fetchArray(SQLITE3_ASSOC)['count'];
                        ?>
                        <p class="card-text display-4"><?php echo $count; ?></p>
                        <a href="companies.php" class="btn btn-primary">View Companies</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (hasPermission('manage_users')): ?>
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">HR Users</h5>
                        <?php
                        // This query counts the number of users with the role 'hr'.
                        $result = $db->query('SELECT COUNT(*) as count FROM users WHERE role = "hr"');
                        // SQLITE3_ASSOC tells the fetchArray() function to use the column names as keys for the array.
                        $count = $result->fetchArray(SQLITE3_ASSOC)['count'];
                        ?>
                        <p class="card-text display-4"><?php echo $count; ?></p>
                        <a href="users.php?role=hr" class="btn btn-primary">View HR Users</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (hasPermission('manage_employees')): ?>
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Employees</h5>
                        <?php
                        if (isAdmin()) {
                            // If they are an admin, the query counts ALL employees.
                            $result = $db->query('SELECT COUNT(*) as count FROM employees');
                        } else {
                            // If they are not an admin, the code uses a "prepared statement" to prevent SQL injection attacks.
                            $stmt = $db->prepare('SELECT COUNT(*) as count FROM employees WHERE company_id = :company_id');
                            $stmt->bindValue(':company_id', $_SESSION['company_id'], SQLITE3_INTEGER);
                            $result = $stmt->execute();
                        }
                        $count = $result->fetchArray(SQLITE3_ASSOC)['count'];
                        ?>
                        <p class="card-text display-4"><?php echo $count; ?></p>
                        <a href="employees.php" class="btn btn-primary">View Employees</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Recent Activities</h5>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Company</th>
                                        <th>Action</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if (isAdmin()) {
                                        // If the user is an admin, the query gets the 5 most recent users from all companies.
                                        $query = 'SELECT c.name as company_name, u.username, u.created_at 
                                                 FROM users u 
                                                 JOIN companies c ON u.company_id = c.id 
                                                 ORDER BY u.created_at DESC LIMIT 5';
                                    } else {
                                        // If the user is not an admin, the query gets the 5 most recent users only from their company.
                                        $query = 'SELECT c.name as company_name, u.username, u.created_at 
                                                 FROM users u 
                                                 JOIN companies c ON u.company_id = c.id 
                                                 WHERE c.id = :company_id 
                                                 ORDER BY u.created_at DESC LIMIT 5';
                                    }
                                    // A prepared statement is used for security.
                                    $stmt = $db->prepare($query);
                                    if (!isAdmin()) {
                                        // The company ID is bound to the query if the user is not an admin.
                                        $stmt->bindValue(':company_id', $_SESSION['company_id'], SQLITE3_INTEGER);
                                    }
                                    // The query is executed.
                                    $result = $stmt->execute();
                                    // This loop goes through each row of the query results.
                                    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
                                        // It prints a new table row for each activity.
                                        echo "<tr>";
                                        echo "<td>" . htmlspecialchars($row['company_name']) . "</td>";
                                        echo "<td>New HR user registered: " . htmlspecialchars($row['username']) . "</td>";
                                        echo "<td>" . date('Y-m-d H:i', strtotime($row['created_at'])) . "</td>";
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 