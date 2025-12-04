<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
// Includes error handling functions to display user-friendly error messages.
require_once '../includes/error_handler.php';

// This is a security function that checks if the logged-in user has the 'admin' role. 
// If not, it blocks access 
requireAdmin();

// Initialize variables to store success and error messages.
$success = '';
$error = '';
$company = null;
// A variable to hold the company data fetched from the database.

// Get company ID from URL
$company_id = $_GET['id'] ?? '';
// Check if the company ID is empty. If it is, redirect the user back to the companies list.
if (empty($company_id)) {
    header('Location: companies.php');
    exit;
}

// Fetch company details
try {
    // Prepare an SQL query to select all data for a company with a specific ID.
    $stmt = $db->prepare('SELECT * FROM companies WHERE id = :id');
    // Safely binds the ID from the URL to the placeholder in the query.
    // SQLITE3_INTEGER tells the database that the value is an integer.
    $stmt->bindValue(':id', $company_id, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $company = $result->fetchArray(SQLITE3_ASSOC);
    // Fetch the result as an associative array, where column names are used as keys.
    
    if (!$company) {
        throw new Exception('Company not found');
        // If no company was found with that ID, throw an exception.
    }
} catch (Exception $e) {
    $error = handleDatabaseError($e);
    // Calls a function to handle the database error and set the `$error` message.
}

// Handle form submission the code only runs when the form is submitted via the POST method.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize the form data to remove any potentially malicious code.
    $formData = sanitizeFormData($_POST);
    // Define an array of fields that are required to be filled out.
    $requiredFields = ['name', 'registration_number', 'address', 'contact_email', 'contact_phone'];
    
    // Validate the form data, checking if all required fields are present.
    $validation = handleFormSubmission($formData, $requiredFields);
    if (!empty($validation['error'])) {
        $error = $validation['error']; // Set an error if validation fails.
    } else {
        try {
            // Check if registration number is already used by another company
            $stmt = $db->prepare('SELECT id FROM companies WHERE registration_number = :registration_number AND id != :id');
            $stmt->bindValue(':registration_number', $formData['registration_number'], SQLITE3_TEXT);
            // Safely binds the ID from the URL to the placeholder in the query.
            $stmt->bindValue(':id', $company_id, SQLITE3_INTEGER);
            $result = $stmt->execute();
            if ($result->fetchArray()) {
                throw new Exception('UNIQUE constraint failed: companies.registration_number');
            }
            
            // Update company
            $stmt = $db->prepare('UPDATE companies SET 
                                name = :name,
                                registration_number = :registration_number,
                                address = :address,
                                contact_email = :contact_email,
                                contact_phone = :contact_phone
                                WHERE id = :id');
            
            // Bind the sanitized form data to the prepared statement.
            $stmt->bindValue(':name', $formData['name'], SQLITE3_TEXT);
            $stmt->bindValue(':registration_number', $formData['registration_number'], SQLITE3_TEXT);
            $stmt->bindValue(':address', $formData['address'], SQLITE3_TEXT);
            $stmt->bindValue(':contact_email', $formData['contact_email'], SQLITE3_TEXT);
            $stmt->bindValue(':contact_phone', $formData['contact_phone'], SQLITE3_TEXT);
            $stmt->bindValue(':id', $company_id, SQLITE3_INTEGER);
            
            $stmt->execute();
            $success = 'Company updated successfully'; // Set a success message.
            
            // Refresh company data
            $stmt = $db->prepare('SELECT * FROM companies WHERE id = :id');
            $stmt->bindValue(':id', $company_id, SQLITE3_INTEGER);
            $result = $stmt->execute();
            $company = $result->fetchArray(SQLITE3_ASSOC);
            
        } catch (Exception $e) {
            $error = handleDatabaseError($e);
            // Catch and handle any database errors.
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Company - Admin Dashboard</title>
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
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Edit Company</h4>
                        <a href="companies.php" class="btn btn-secondary">Back to Companies</a>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <?php echo displayAlert($success, 'success'); ?>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <?php echo displayAlert($error, 'danger'); ?>
                        <?php endif; ?>
                        
                        <?php if ($company): ?>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Company Name</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($company['name']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="registration_number" class="form-label">Registration Number</label>
                                    <input type="text" class="form-control" id="registration_number" name="registration_number" 
                                           value="<?php echo htmlspecialchars($company['registration_number']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="address" class="form-label">Address</label>
                                    <textarea class="form-control" id="address" name="address" rows="3" required><?php echo htmlspecialchars($company['address']); ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="contact_email" class="form-label">Contact Email</label>
                                    <input type="email" class="form-control" id="contact_email" name="contact_email" 
                                           value="<?php echo htmlspecialchars($company['contact_email']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="contact_phone" class="form-label">Contact Phone</label>
                                    <input type="tel" class="form-control" id="contact_phone" name="contact_phone" 
                                           value="<?php echo htmlspecialchars($company['contact_phone']); ?>" required>
                                </div>

                                <button type="submit" class="btn btn-primary">Update Company</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 