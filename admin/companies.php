<?php
// This line loads a file that connects our code to the database where all company info is stored
require_once '../config/database.php';
// This line brings in another file that checks who is allowed to see or use this page
require_once '../includes/auth.php';
// This makes sure only the admin can use this page

requireAdmin();

// This gets the details of the person who is logged in right now
$user = getCurrentUser();

// Handle company deletion
if (isset($_POST['delete_company']) && isset($_POST['company_id'])) {
    $company_id = (int)$_POST['company_id'];
    $stmt = $db->prepare('DELETE FROM companies WHERE id = :id');
    // This gives the command the actual ID number to delete
    $stmt->bindValue(':id', $company_id, SQLITE3_INTEGER);
    // This runs the command to delete the company
    $stmt->execute();
    // This sends the user back to the list of companies with a “deleted” message
    header('Location: companies.php?deleted=1');
    exit();
}

// Get all companies
$companies = [];// Start with an empty list
// Ask the database: give all the companies, count how many users each one has, sort them by name
$result = $db->query('SELECT c.*, COUNT(u.id) as user_count 
                      FROM companies c 
                      LEFT JOIN users u ON c.id = u.company_id 
                      GROUP BY c.id 
                      ORDER BY c.name');
// Go through each company one-by-one and add it to our $companies list
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $companies[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- This sets up the page’s text and mobile view -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Companies - Admin Dashboard</title>
    <!-- These lines make the page use a nice style and icons from Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <!-- This is the dark navigation bar at the top -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <!-- The logo for the page -->
            <a class="navbar-brand" href="#">Admin Dashboard</a>
             <!-- This button appears on small screens to open the menu -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <!-- Menu items -->
            <div class="collapse navbar-collapse" id="navbarNav">
                 <!-- Links to other pages -->
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="companies.php">Companies</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">Reports</a>
                    </li>
                    <!-- User menu on the right -->
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                         <!-- Shows the logged-in user's name -->
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <?php echo htmlspecialchars($user['username']); ?>
                        </a>
                         <!-- Dropdown menu with profile and logout -->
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
        <!-- Page title and button to add a new company -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Companies</h2>
            <a href="register_company.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Register New Company
            </a>
        </div>

        <!-- Show a green message if a company was deleted -->
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">Company has been deleted successfully.</div>
        <?php endif; ?>

        <!-- A card to hold the table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Registration Number</th>
                                <th>Address</th>
                                <th>Contact</th>
                                <th>Users</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Show each company in its own row -->
                            <?php foreach ($companies as $company): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($company['name']); ?></td>
                                    <td><?php echo htmlspecialchars($company['registration_number']); ?></td>
                                    <td><?php echo htmlspecialchars($company['address']); ?></td>
                                    <td><?php echo htmlspecialchars($company['contact_email']); ?></td>
                                    <td><?php echo $company['user_count']; ?></td>
                                    <td>
                                        <!-- Edit button -->
                                        <a href="edit_company.php?id=<?php echo $company['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <!-- Delete button with a confirmation popup -->
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this company?');">
                                            <input type="hidden" name="company_id" value="<?php echo $company['id']; ?>">
                                            <button type="submit" name="delete_company" class="btn btn-sm btn-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- This loads the JavaScript that makes Bootstrap features work -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 