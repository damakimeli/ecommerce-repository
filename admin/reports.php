<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireAdmin();

$user = getCurrentUser();

// Get statistics
$stats = [
    'total_companies' => $db->querySingle('SELECT COUNT(*) FROM companies'),
    'total_users' => $db->querySingle('SELECT COUNT(*) FROM users'),
    'total_employees' => $db->querySingle('SELECT COUNT(*) FROM employees'),
    'total_reviews' => $db->querySingle('SELECT COUNT(*) FROM performance_reviews')
];

// Get recent audit logs
$audit_logs = [];
$result = $db->query('SELECT a.*, u.username 
                      FROM audit_logs a 
                      LEFT JOIN users u ON a.user_id = u.id 
                      ORDER BY a.created_at DESC 
                      LIMIT 10');
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $audit_logs[] = $row;
}

// Get company statistics
$company_stats = [];
$result = $db->query('SELECT c.name, 
                             COUNT(DISTINCT u.id) as user_count,
                             COUNT(DISTINCT e.id) as employee_count
                      FROM companies c
                      LEFT JOIN users u ON c.id = u.company_id
                      LEFT JOIN employees e ON c.id = e.company_id
                      GROUP BY c.id
                      ORDER BY user_count DESC');
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $company_stats[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">Admin Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="companies.php">Companies</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="reports.php">Reports</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <?php echo htmlspecialchars($user['username']); ?>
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
        <h2 class="mb-4">System Reports</h2>

        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Total Companies</h5>
                        <p class="card-text display-4"><?php echo $stats['total_companies']; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Total Users</h5>
                        <p class="card-text display-4"><?php echo $stats['total_users']; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Total Employees</h5>
                        <p class="card-text display-4"><?php echo $stats['total_employees']; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Total Reviews</h5>
                        <p class="card-text display-4"><?php echo $stats['total_reviews']; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Company Statistics</h5>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Company</th>
                                        <th>Users</th>
                                        <th>Employees</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($company_stats as $stat): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($stat['name']); ?></td>
                                            <td><?php echo $stat['user_count']; ?></td>
                                            <td><?php echo $stat['employee_count']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Recent Activity</h5>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Action</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($audit_logs as $log): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></td>
                                            <td><?php echo htmlspecialchars($log['action']); ?></td>
                                            <td><?php echo date('Y-m-d H:i', strtotime($log['created_at'])); ?></td>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 