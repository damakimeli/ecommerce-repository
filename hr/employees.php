<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireHR();

$user = getCurrentUser();
$success = '';
$error = '';

// Handle employee deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (isset($_POST['employee_id'])) {
        try {
            $db->exec('BEGIN TRANSACTION');
            
            // Get employee email before deletion
            $stmt = $db->prepare('SELECT email FROM employees WHERE id = :id AND company_id = :company_id');
            $stmt->bindValue(':id', $_POST['employee_id'], SQLITE3_INTEGER);
            $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
            $result = $stmt->execute();
            $employee = $result->fetchArray(SQLITE3_ASSOC);
            
            if ($employee) {
                // Delete employee record
                $stmt = $db->prepare('DELETE FROM employees WHERE id = :id AND company_id = :company_id');
                $stmt->bindValue(':id', $_POST['employee_id'], SQLITE3_INTEGER);
                $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
                $stmt->execute();
                
                // Delete associated user account
                $stmt = $db->prepare('DELETE FROM users WHERE email = :email AND company_id = :company_id');
                $stmt->bindValue(':email', $employee['email'], SQLITE3_TEXT);
                $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
                $stmt->execute();
                
                $db->exec('COMMIT');
                $success = 'Employee deleted successfully';
            } else {
                $error = 'Employee not found';
            }
        } catch (Exception $e) {
            $db->exec('ROLLBACK');
            $error = 'Failed to delete employee: ' . $e->getMessage();
        }
    }
}

// Handle employee creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $position = $_POST['position'] ?? '';
    $department = $_POST['department'] ?? '';
    $hire_date = $_POST['hire_date'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($first_name) || empty($last_name) || empty($email) || empty($position) || 
        empty($department) || empty($hire_date) || empty($username) || empty($password)) {
        $error = 'All fields are required';
    } else {
        try {
            $db->exec('BEGIN TRANSACTION');
            
            // Create user account
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO users (company_id, username, password, email, role) 
                                VALUES (:company_id, :username, :password, :email, "employee")');
            $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
            $stmt->bindValue(':username', $username, SQLITE3_TEXT);
            $stmt->bindValue(':password', $hashed_password, SQLITE3_TEXT);
            $stmt->bindValue(':email', $email, SQLITE3_TEXT);
            $stmt->execute();
            
            $user_id = $db->lastInsertRowID();
            
            // Create employee record
            $stmt = $db->prepare('INSERT INTO employees (company_id, email, first_name, last_name, position, department, hire_date) 
                                VALUES (:company_id, :email, :first_name, :last_name, :position, :department, :hire_date)');
            $stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
            $stmt->bindValue(':email', $email, SQLITE3_TEXT);
            $stmt->bindValue(':first_name', $first_name, SQLITE3_TEXT);
            $stmt->bindValue(':last_name', $last_name, SQLITE3_TEXT);
            $stmt->bindValue(':position', $position, SQLITE3_TEXT);
            $stmt->bindValue(':department', $department, SQLITE3_TEXT);
            $stmt->bindValue(':hire_date', $hire_date, SQLITE3_TEXT);
            $stmt->execute();
            
            $db->exec('COMMIT');
            $success = 'Employee created successfully';
        } catch (Exception $e) {
            $db->exec('ROLLBACK');
            $error = 'Failed to create employee: ' . $e->getMessage();
        }
    }
}

// Get employees with their user accounts
$stmt = $db->prepare('
    SELECT e.*, u.username
    FROM employees e
    LEFT JOIN users u ON e.email = u.email
    WHERE e.company_id = :company_id
    ORDER BY e.department, e.last_name, e.first_name
');
$stmt->bindValue(':company_id', $user['company_id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$employees = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $employees[] = $row;
}

// Get unique departments from existing employees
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
    <title>Employee Management - HR Dashboard</title>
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

        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Add New Employee</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="create">
                            
                            <div class="mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="position" class="form-label">Position</label>
                                <input type="text" class="form-control" id="position" name="position" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-select" id="department" name="department" required>
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo htmlspecialchars($dept); ?>">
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
                                <input type="date" class="form-control" id="hire_date" name="hire_date" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Add Employee</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Employee List</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Position</th>
                                        <th>Department</th>
                                        <th>Email</th>
                                        <th>Hire Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($employees as $employee): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($employee['position']); ?></td>
                                            <td><?php echo htmlspecialchars($employee['department']); ?></td>
                                            <td><?php echo htmlspecialchars($employee['email']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($employee['hire_date'])); ?></td>
                                            <td>
                                                <div class="btn-group">
                                                    <a href="edit_employee.php?id=<?php echo $employee['id']; ?>" 
                                                       class="btn btn-sm btn-primary" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="performance_review.php?id=<?php echo $employee['id']; ?>" 
                                                       class="btn btn-sm btn-info" title="Performance Review">
                                                        <i class="bi bi-star"></i>
                                                    </a>
                                                    <form method="POST" class="d-inline" 
                                                          onsubmit="return confirm('Are you sure you want to delete this employee? This action cannot be undone.');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="employee_id" value="<?php echo $employee['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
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