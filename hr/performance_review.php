<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireHR();

$user = getCurrentUser();
$success = '';
$error = '';

// Get employee details
$employee_id = $_GET['id'] ?? null;
if (!$employee_id) {
    header('Location: employees.php');
    exit();
}

$stmt = $db->prepare('SELECT e.*, u.email 
                     FROM employees e 
                     JOIN users u ON e.email = u.email 
                     WHERE e.id = :id AND e.company_id = :company_id');

$stmt->bindValue(':id', $employee_id, SQLITE3_INTEGER);
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$employee = $result->fetchArray(SQLITE3_ASSOC);

if (!$employee) {
    header('Location: employees.php');
    exit();
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = $_POST['rating'] ?? '';
    $comments = $_POST['comments'] ?? '';
    $review_date = date('Y-m-d'); // Automatically set to today's date
    
    if (empty($rating)) {
        $error = 'Rating is required';
    } else {
        try {
            $stmt = $db->prepare('INSERT INTO performance_reviews (employee_id, reviewer_id, rating, comments, review_date) 
                                VALUES (:employee_id, :reviewer_id, :rating, :comments, :review_date)');
            $stmt->bindValue(':employee_id', $employee_id, SQLITE3_INTEGER);
            $stmt->bindValue(':reviewer_id', $user['id'], SQLITE3_INTEGER);
            $stmt->bindValue(':rating', $rating, SQLITE3_INTEGER);
            $stmt->bindValue(':comments', $comments, SQLITE3_TEXT);
            $stmt->bindValue(':review_date', $review_date, SQLITE3_TEXT);
            $stmt->execute();
            
            $success = 'Performance review submitted successfully';
        } catch (Exception $e) {
            $error = 'Failed to submit review: ' . $e->getMessage();
        }
    }
}

// Get previous reviews
$stmt = $db->prepare('SELECT pr.*, u.username as reviewer_name 
                     FROM performance_reviews pr 
                     JOIN users u ON pr.reviewer_id = u.id 
                     WHERE pr.employee_id = :employee_id 
                     ORDER BY pr.review_date DESC');
$stmt->bindValue(':employee_id', $employee_id, SQLITE3_INTEGER);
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
    <title>Performance Review - HR Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">HR Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="employees.php">Employees</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="performance.php">Performance Reviews</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">Reports</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Employee Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></p>
                        <p><strong>Position:</strong> <?php echo htmlspecialchars($employee['position']); ?></p>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($employee['department']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($employee['email']); ?></p>
                        <p><strong>Hire Date:</strong> <?php echo date('Y-m-d', strtotime($employee['hire_date'])); ?></p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Submit Performance Review</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="rating" class="form-label">Rating (1-5)</label>
                                <select class="form-select" id="rating" name="rating" required>
                                    <option value="">Select rating</option>
                                    <option value="1">1 - Poor</option>
                                    <option value="2">2 - Below Average</option>
                                    <option value="3">3 - Average</option>
                                    <option value="4">4 - Above Average</option>
                                    <option value="5">5 - Excellent</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="review_date" class="form-label">Review Date</label>
                                <input type="date" class="form-control" id="review_date" name="review_date" 
                                       value="<?php echo date('Y-m-d'); ?>" readonly>
                            </div>
                            
                            <div class="mb-3">
                                <label for="comments" class="form-label">Comments</label>
                                <textarea class="form-control" id="comments" name="comments" rows="4"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Submit Review</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Performance Review History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Rating</th>
                                        <th>Comments</th>
                                        <th>Reviewer</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reviews as $review): ?>
                                        <tr>
                                            <td><?php echo date('Y-m-d', strtotime($review['review_date'])); ?></td>
                                            <td>
                                                <?php
                                                $stars = '';
                                                for ($i = 1; $i <= 5; $i++) {
                                                    $stars .= $i <= $review['rating'] ? '★' : '☆';
                                                }
                                                echo $stars;
                                                ?>
                                            </td>
                                            <td><?php echo nl2br(htmlspecialchars($review['comments'])); ?></td>
                                            <td><?php echo htmlspecialchars($review['reviewer_name']); ?></td>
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