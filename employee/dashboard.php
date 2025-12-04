<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireLogin();

$user = getCurrentUser();

// Get employee details
$stmt = $db->prepare('SELECT e.*, c.name as company_name 
                     FROM employees e 
                     JOIN companies c ON e.company_id = c.id 
                     WHERE e.user_id = :user_id');
$stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$employee = $result->fetchArray(SQLITE3_ASSOC);

// Get performance reviews
$stmt = $db->prepare('SELECT pr.*, u.username as reviewer_name 
                     FROM performance_reviews pr 
                     JOIN users u ON pr.reviewer_id = u.id 
                     WHERE pr.employee_id = :employee_id 
                     ORDER BY pr.review_date DESC');
$stmt->bindValue(':employee_id', $employee['id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$reviews = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $reviews[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - Company Registration System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">Employee Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../profile.php">Profile</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">Logout</a>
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
                        <h5 class="card-title">Profile Information</h5>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></p>
                        <p><strong>Company:</strong> <?php echo htmlspecialchars($employee['company_name']); ?></p>
                        <p><strong>Position:</strong> <?php echo htmlspecialchars($employee['position']); ?></p>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($employee['department']); ?></p>
                        <p><strong>Hire Date:</strong> <?php echo htmlspecialchars($employee['hire_date']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Performance Reviews</h5>
                        <?php if (empty($reviews)): ?>
                            <p class="text-muted">No performance reviews available.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Reviewer</th>
                                            <th>Rating</th>
                                            <th>Comments</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reviews as $review): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($review['review_date']); ?></td>
                                                <td><?php echo htmlspecialchars($review['reviewer_name']); ?></td>
                                                <td><?php echo htmlspecialchars($review['rating']); ?>/5</td>
                                                <td><?php echo htmlspecialchars($review['comments']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 