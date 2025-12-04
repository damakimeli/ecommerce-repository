<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/rbac.php';

// Ensure user has permission to manage reviews
requirePermission('manage_reviews');

$user = getCurrentUser();

// Handle form submission for new review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_review') {
        $employee_id = $_POST['employee_id'];
        $review_date = $_POST['review_date'];
        $rating = $_POST['rating'];
        $comments = $_POST['comments'];
        
        $stmt = $db->prepare('
            INSERT INTO performance_reviews (employee_id, review_date, rating, comments, reviewer_id)
            VALUES (:employee_id, :review_date, :rating, :comments, :reviewer_id)
        ');
        
        $stmt->bindValue(':employee_id', $employee_id, SQLITE3_INTEGER);
        $stmt->bindValue(':review_date', $review_date, SQLITE3_TEXT);
        $stmt->bindValue(':rating', $rating, SQLITE3_INTEGER);
        $stmt->bindValue(':comments', $comments, SQLITE3_TEXT);
        $stmt->bindValue(':reviewer_id', $user['id'], SQLITE3_INTEGER);
        
        if ($stmt->execute()) {
            $success = "Performance review added successfully.";
        } else {
            $error = "Error adding performance review.";
        }
    }
}

// Get all employees for the company
$stmt = $db->prepare('
    SELECT id, first_name, last_name, department, position 
    FROM employees 
    WHERE company_id = :company_id 
    ORDER BY last_name, first_name
');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$employees = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $employees[] = $row;
}

// Get recent performance reviews
$stmt = $db->prepare('
    SELECT pr.*, e.first_name, e.last_name, e.department
    FROM performance_reviews pr
    JOIN employees e ON pr.employee_id = e.id
    WHERE e.company_id = :company_id
    ORDER BY pr.review_date DESC
    LIMIT 10
');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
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
    <title>Performance Reviews - HR Management System</title>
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
                        <a class="nav-link active" href="performance.php">Performance Reviews</a>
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
        <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Add New Review</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="add_review">
                            
                            <div class="mb-3">
                                <label for="employee_id" class="form-label">Employee</label>
                                <select class="form-select" id="employee_id" name="employee_id" required>
                                    <option value="">Select Employee</option>
                                    <?php foreach ($employees as $employee): ?>
                                    <option value="<?php echo $employee['id']; ?>">
                                        <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>
                                        (<?php echo htmlspecialchars($employee['department']); ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="review_date" class="form-label">Review Date</label>
                                <input type="date" class="form-control" id="review_date" name="review_date" required>
                            </div>

                            <div class="mb-3">
                                <label for="rating" class="form-label">Rating</label>
                                <select class="form-select" id="rating" name="rating" required>
                                    <option value="">Select Rating</option>
                                    <option value="1">1 - Poor</option>
                                    <option value="2">2 - Below Average</option>
                                    <option value="3">3 - Average</option>
                                    <option value="4">4 - Above Average</option>
                                    <option value="5">5 - Excellent</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="comments" class="form-label">Comments</label>
                                <textarea class="form-control" id="comments" name="comments" rows="4" required></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary">Add Review</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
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
                                    <?php foreach ($reviews as $review): ?>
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
</body>
</html> 