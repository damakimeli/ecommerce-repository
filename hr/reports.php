<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/rbac.php';

// Ensure user has permission to view reports
requirePermission('view_reports');

$user = getCurrentUser();

// Get company statistics
$stmt = $db->prepare('
    SELECT 
        COUNT(*) as total_employees,
        COUNT(CASE WHEN department = "IT" THEN 1 END) as it_employees,
        COUNT(CASE WHEN department = "HR" THEN 1 END) as hr_employees,
        COUNT(CASE WHEN department = "Finance" THEN 1 END) as finance_employees,
        COUNT(CASE WHEN department = "Marketing" THEN 1 END) as marketing_employees,
        COUNT(CASE WHEN department = "Operations" THEN 1 END) as operations_employees
    FROM employees 
    WHERE company_id = :company_id
');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$company_stats = $result->fetchArray(SQLITE3_ASSOC);

// Get performance review statistics
$stmt = $db->prepare('
    SELECT 
        AVG(rating) as avg_rating,
        COUNT(*) as total_reviews,
        COUNT(CASE WHEN rating >= 4 THEN 1 END) as high_performers,
        COUNT(CASE WHEN rating <= 2 THEN 1 END) as low_performers
    FROM performance_reviews pr
    JOIN employees e ON pr.employee_id = e.id
    WHERE e.company_id = :company_id
');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$performance_stats = $result->fetchArray(SQLITE3_ASSOC);

// Get department-wise performance
$stmt = $db->prepare('
    SELECT 
        e.department,
        COUNT(DISTINCT e.id) as employee_count,
        AVG(pr.rating) as avg_rating,
        COUNT(DISTINCT pr.id) as review_count
    FROM employees e
    LEFT JOIN performance_reviews pr ON e.id = pr.employee_id
    WHERE e.company_id = :company_id
    GROUP BY e.department
    ORDER BY avg_rating DESC
');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$department_stats = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $department_stats[] = $row;
}

// Get recent performance reviews
$stmt = $db->prepare('
    SELECT 
        pr.*,
        e.first_name,
        e.last_name,
        e.department
    FROM performance_reviews pr
    JOIN employees e ON pr.employee_id = e.id
    WHERE e.company_id = :company_id
    ORDER BY pr.review_date DESC
    LIMIT 5
');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$recent_reviews = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $recent_reviews[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - HR Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                        <a class="nav-link active" href="reports.php">Reports</a>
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
        <h2 class="mb-4">Company Reports</h2>

        <div class="row">
            <!-- Employee Statistics -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Employee Statistics</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="employeeChart"></canvas>
                        <div class="mt-3">
                            <p><strong>Total Employees:</strong> <?php echo $company_stats['total_employees']; ?></p>
                            <p><strong>IT Department:</strong> <?php echo $company_stats['it_employees']; ?></p>
                            <p><strong>HR Department:</strong> <?php echo $company_stats['hr_employees']; ?></p>
                            <p><strong>Finance Department:</strong> <?php echo $company_stats['finance_employees']; ?></p>
                            <p><strong>Marketing Department:</strong> <?php echo $company_stats['marketing_employees']; ?></p>
                            <p><strong>Operations Department:</strong> <?php echo $company_stats['operations_employees']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Statistics -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Performance Statistics</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="performanceChart"></canvas>
                        <div class="mt-3">
                            <p><strong>Average Rating:</strong> <?php echo number_format($performance_stats['avg_rating'], 1); ?>/5</p>
                            <p><strong>Total Reviews:</strong> <?php echo $performance_stats['total_reviews']; ?></p>
                            <p><strong>High Performers:</strong> <?php echo $performance_stats['high_performers']; ?></p>
                            <p><strong>Low Performers:</strong> <?php echo $performance_stats['low_performers']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Department Performance -->
            <div class="col-md-12 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Department Performance</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Employee Count</th>
                                        <th>Average Rating</th>
                                        <th>Review Count</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($department_stats as $dept): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($dept['department']); ?></td>
                                        <td><?php echo $dept['employee_count']; ?></td>
                                        <td><?php echo number_format($dept['avg_rating'], 1); ?>/5</td>
                                        <td><?php echo $dept['review_count']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Reviews -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Recent Performance Reviews</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Date</th>
                                        <th>Rating</th>
                                        <th>Comments</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_reviews as $review): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($review['department']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($review['review_date'])); ?></td>
                                        <td>
                                            <?php
                                            $rating = $review['rating'];
                                            echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($review['comments']); ?></td>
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
    <script>
        // Employee Distribution Chart
        const employeeCtx = document.getElementById('employeeChart').getContext('2d');
        new Chart(employeeCtx, {
            type: 'pie',
            data: {
                labels: ['IT', 'HR', 'Finance', 'Marketing', 'Operations'],
                datasets: [{
                    data: [
                        <?php echo $company_stats['it_employees']; ?>,
                        <?php echo $company_stats['hr_employees']; ?>,
                        <?php echo $company_stats['finance_employees']; ?>,
                        <?php echo $company_stats['marketing_employees']; ?>,
                        <?php echo $company_stats['operations_employees']; ?>
                    ],
                    backgroundColor: [
                        '#FF6384',
                        '#36A2EB',
                        '#FFCE56',
                        '#4BC0C0',
                        '#9966FF'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Performance Distribution Chart
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        new Chart(performanceCtx, {
            type: 'bar',
            data: {
                labels: ['High Performers', 'Average', 'Low Performers'],
                datasets: [{
                    label: 'Number of Employees',
                    data: [
                        <?php echo $performance_stats['high_performers']; ?>,
                        <?php echo $performance_stats['total_reviews'] - $performance_stats['high_performers'] - $performance_stats['low_performers']; ?>,
                        <?php echo $performance_stats['low_performers']; ?>
                    ],
                    backgroundColor: [
                        '#4BC0C0',
                        '#FFCE56',
                        '#FF6384'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>
</body>
</html> 