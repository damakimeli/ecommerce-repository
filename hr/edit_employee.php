<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ../login.php');
    exit;
}

// Initialize variables for success and error messages.
$error = '';
$success = '';

// Get the employee ID from the URL query parameter 'id'. If not present, assign an empty string.
$employee_id = $_GET['id'] ?? '';

// If the employee ID is missing, redirect to the employees list page.
if (empty($employee_id)) {
    header('Location: employees.php');
    exit;
}

// Prepare and execute a database query to fetch the employee's details.
// It joins the 'employees' table with the 'users' table to get the username.
$stmt = $db->prepare('
    SELECT e.*, u.username 
    FROM employees e
    LEFT JOIN users u ON e.user_id = u.id
    WHERE e.id = :id AND e.company_id = :company_id
');
$stmt->bindValue(':id', $employee_id, SQLITE3_INTEGER);
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$employee = $result->fetchArray(SQLITE3_ASSOC);

// If no employee is found with the given ID and company, redirect back to the employees list.
if (!$employee) {
    header('Location: employees.php');
    exit;
}


// Handle the form submission when the request method is POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $hire_date = trim($_POST['hire_date'] ?? '');
    
    // Validate that all required fields are filled.
    if (empty($first_name) || empty($last_name) || empty($email) || empty($username) || 
        empty($position) || empty($department) || empty($hire_date)) {
        $error = 'All fields are required';
    } else {
        try {
            // Start a database transaction to ensure all updates succeed or fail together.
            $db->exec('BEGIN TRANSACTION');
            
            // Prepare and execute a query to update the employee's record in the 'employees' table.
            $stmt = $db->prepare('
                UPDATE employees 
                SET first_name = :first_name,
                    last_name = :last_name,
                    email = :email,
                    position = :position,
                    department = :department,
                    hire_date = :hire_date
                WHERE id = :id AND company_id = :company_id
            ');
            
            $stmt->bindValue(':first_name', $first_name, SQLITE3_TEXT);
            $stmt->bindValue(':last_name', $last_name, SQLITE3_TEXT);
            $stmt->bindValue(':email', $email, SQLITE3_TEXT);
            $stmt->bindValue(':position', $position, SQLITE3_TEXT);
            $stmt->bindValue(':department', $department, SQLITE3_TEXT);
            $stmt->bindValue(':hire_date', $hire_date, SQLITE3_TEXT);
            $stmt->bindValue(':id', $employee_id, SQLITE3_INTEGER);
            $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
            $stmt->execute();
            
            // Update user account
            $stmt = $db->prepare('
                UPDATE users 
                SET username = :username,
                    email = :email
                WHERE email = :old_email AND company_id = :company_id
            ');
            
            $stmt->bindValue(':username', $username, SQLITE3_TEXT);
            $stmt->bindValue(':email', $email, SQLITE3_TEXT);
            $stmt->bindValue(':old_email', $employee['email'], SQLITE3_TEXT);
            $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
            $stmt->execute();
            // Update the associated user account's username and email in the 'users' table.
            // The old email is used as a unique identifier for the update.
            
            // Update password if provided, hash it and update the user's password in the database.
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $db->prepare('
                    UPDATE users 
                    SET password = :password
                    WHERE email = :email AND company_id = :company_id
                ');
                $stmt->bindValue(':password', $password, SQLITE3_TEXT);
                $stmt->bindValue(':email', $email, SQLITE3_TEXT);
                $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
                $stmt->execute();
            }
            
            // Commit the transaction to save all changes to the database.
            $db->exec('COMMIT');
            $success = 'Employee updated successfully';
            
            // Re-fetch the employee data to display the updated information on the page without a redirect.
            $stmt = $db->prepare('
                SELECT e.*, u.username 
                FROM employees e
                LEFT JOIN users u ON e.email = u.email
                WHERE e.id = :id AND e.company_id = :company_id
            ');
            $stmt->bindValue(':id', $employee_id, SQLITE3_INTEGER);
            $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
            $result = $stmt->execute();
            $employee = $result->fetchArray(SQLITE3_ASSOC);
            
        } catch (Exception $e) {
            $db->exec('ROLLBACK');
            $error = 'Failed to update employee: ' . $e->getMessage();
        }
    }
}

// Get unique departments
$stmt = $db->prepare('
    SELECT DISTINCT department 
    FROM employees 
    WHERE company_id = :company_id 
    ORDER BY department
');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$departments = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $departments[] = $row['department'];
}

// Add standard departments if they don't exist
$standard_departments = [
    'IT',
    'HR',
    'Finance',
    'Marketing',
    'Operations'
];

// Add the standard departments to the list if they are not already present.
foreach ($standard_departments as $dept) {
    if (!in_array($dept, $departments)) {
        $departments[] = $dept;
    }
}
sort($departments);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Employee - HR Dashboard</title>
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
                        <a class="nav-link active" href="employees.php">Employees</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="performance.php">Performance Reviews</a>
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

        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Edit Employee</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                       value="<?php echo htmlspecialchars($employee['first_name']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                       value="<?php echo htmlspecialchars($employee['last_name']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($employee['email']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($employee['username']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Leave blank to keep current password">
                                <small class="text-muted">Only fill this if you want to change the password</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="position" class="form-label">Position</label>
                                <input type="text" class="form-control" id="position" name="position" 
                                       value="<?php echo htmlspecialchars($employee['position']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-select" id="department" name="department" required>
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo htmlspecialchars($dept); ?>" 
                                                <?php echo $dept === $employee['department'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($dept); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="other">Other (Please specify)</option>
                                </select>
                            </div>
                            
                            <div class="mb-3" id="otherDepartmentDiv" style="display: none;">
                                <label for="other_department" class="form-label">Specify Department</label>
                                <input type="text" class="form-control" id="other_department" name="other_department">
                            </div>
                            
                            <div class="mb-3">
                                <label for="hire_date" class="form-label">Hire Date</label>
                                <input type="date" class="form-control" id="hire_date" name="hire_date" 
                                       value="<?php echo date('Y-m-d', strtotime($employee['hire_date'])); ?>" required>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="employees.php" class="btn btn-secondary">Back to Employees</a>
                                <button type="submit" class="btn btn-primary">Update Employee</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('department').addEventListener('change', function() {
            const otherDiv = document.getElementById('otherDepartmentDiv');
            const otherInput = document.getElementById('other_department');
            if (this.value === 'other') {
                otherDiv.style.display = 'block';
                otherInput.required = true;
            } else {
                otherDiv.style.display = 'none';
                otherInput.required = false;
            }
        });
    </script>
</body>
</html> 