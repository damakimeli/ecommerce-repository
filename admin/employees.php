<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireAdmin();

// to display feedback to the user on the web page.
$success = '';
$error = '';

// Get filter parameters from the URL query string ($_GET).
$company_id = $_GET['company_id'] ?? '';
$department = $_GET['department'] ?? '';
$search = $_GET['search'] ?? '';

// Build the query
$query = 'SELECT e.*, c.name as company_name 
          FROM employees e 
          LEFT JOIN companies c ON e.company_id = c.id 
          WHERE 1=1';
// The `WHERE 1=1` allows easY append `AND` clauses later

// Initialize an empty array to store the parameters 
$params = [];

// Check if a company ID filter has been provided.
if (!empty($company_id)) {
    $query .= ' AND e.company_id = :company_id';
    // Add the company ID to the parameters array, keyed with the placeholder name.
    $params[':company_id'] = $company_id;
}

// Check if a department filter has been provided.
if (!empty($department)) {
    $query .= ' AND e.department = :department';
    $params[':department'] = $department;
}

// Check if a search term has been provided.
if (!empty($search)) {
    $query .= ' AND (e.first_name LIKE :search OR e.last_name LIKE :search OR e.email LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

// Add the final `ORDER BY` clause to sort the results.
$query .= ' ORDER BY e.last_name, e.first_name';

// Execute the query
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$result = $stmt->execute();

// Get companies for filter
$companies = [];
$companyResult = $db->query('SELECT id, name FROM companies ORDER BY name');
// Loop through the results and add each company to the `$companies` array.
while ($row = $companyResult->fetchArray(SQLITE3_ASSOC)) {
    $companies[] = $row;
}

// Get departments for filter
$departments = [];
$deptResult = $db->query('SELECT DISTINCT department FROM employees WHERE department IS NOT NULL ORDER BY department');
// Loop through the results and add each department to the `$departments` array.
while ($row = $deptResult->fetchArray(SQLITE3_ASSOC)) {
    $departments[] = $row['department'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Admin Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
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
                        <a class="nav-link active" href="employees.php">Employees</a>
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

        <div class="card mb-4">
            <div class="card-header">
                <h4 class="mb-0">Employees Overview</h4>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label for="company_id" class="form-label">Company</label>
                        <select class="form-select" id="company_id" name="company_id">
                            <option value="">All Companies</option>
                            <?php foreach ($companies as $company): ?>
                                <option value="<?php echo htmlspecialchars($company['id']); ?>" 
                                        <?php echo $company_id == $company['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($company['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="department" class="form-label">Department</label>
                        <select class="form-select" id="department" name="department">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>"
                                        <?php echo $department === $dept ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Search by name or email">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Position</th>
                                <th>Company</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($employee = $result->fetchArray(SQLITE3_ASSOC)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($employee['email']); ?></td>
                                    <td><?php echo htmlspecialchars($employee['department']); ?></td>
                                    <td><?php echo htmlspecialchars($employee['position']); ?></td>
                                    <td><?php echo htmlspecialchars($employee['company_name']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $employee['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst(htmlspecialchars($employee['status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 