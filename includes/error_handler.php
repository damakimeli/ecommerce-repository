<?php
/**
 * Centralized error handling system
 */

// Custom error messages for common database errors
const ERROR_MESSAGES = [
    'UNIQUE constraint failed: companies.registration_number' => 'A company with this registration number already exists.',
    'UNIQUE constraint failed: users.email' => 'A user with this email address already exists.',
    'UNIQUE constraint failed: users.username' => 'This username is already taken.',
    'FOREIGN KEY constraint failed' => 'This operation cannot be completed because it would violate data integrity.',
    'NOT NULL constraint failed' => 'Required fields cannot be empty.',
    'CHECK constraint failed' => 'The provided data does not meet the required criteria.'
];

/**
 * Format error message for user display
 * @param string $error The error message
 * @return string Formatted error message
 */
function formatErrorMessage($error) {
    // Check if we have a custom message for this error
    foreach (ERROR_MESSAGES as $key => $message) {
        // Use strpos to check if the raw error string contains a known key.
        if (strpos($error, $key) !== false) {
            return $message;
        }
    }
    
    // For unknown errors, return a generic message
    return 'An error occurred. Please try again or contact support if the problem persists.';
}

/**
 * Log error for debugging
 * @param string $error The error message
 * @param string $file The file where the error occurred
 * @param int $line The line number where the error occurred
 */
function logError($error, $file = '', $line = 0) {\
    // Construct the log message with a timestamp.
    $logMessage = date('Y-m-d H:i:s') . " - Error: $error";
    if ($file) {
        $logMessage .= " in $file";
    }
    if ($line) {
        $logMessage .= " on line $line";
    }
    $logMessage .= "\n";
     // Append the log message to the specified error log file.
    // The `3` parameter tells error_log to append to a file.
    error_log($logMessage, 3, __DIR__ . '/../logs/error.log');
}

/**
 * Handle database errors
 * @param Exception $e The exception object
 * @return string User-friendly error message
 */
function handleDatabaseError($e) {
    // Get the raw error message from the exception object.
    $error = $e->getMessage();
    // Log the detailed error for debugging.
    logError($error, $e->getFile(), $e->getLine());
    // Return a user-friendly version of the error message.
    return formatErrorMessage($error);
}

/**
 * Display error message with Bootstrap styling
 * @param string $message The error message
 * @param string $type The type of message (danger, warning, success, info)
 * @return string HTML for the alert
 */
function displayAlert($message, $type = 'danger') {
    // Use sprintf to safely format the HTML string.
    return sprintf(
        '<div class="alert alert-%s alert-dismissible fade show" role="alert">
            %s
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>',
        $type,
        htmlspecialchars($message)
    );
}

/**
 * Validate required fields
 * @param array $fields Array of field names and values
 * @return array Array of missing field names
 */
function validateRequiredFields($fields) {
    $missing = [];
    // Loop through the fields to check if their values are empty.
    foreach ($fields as $name => $value) {
        // trim() removes whitespace, then empty() checks if the value is empty.
        if (empty(trim($value))) {
             // Format the field name for a user-friendly message
            $missing[] = ucfirst(str_replace('_', ' ', $name));
        }
    }
    return $missing;
}

/**
 * Format validation error message
 * @param array $missingFields Array of missing field names
 * @return string Formatted error message
 */
// Handle the case of a single missing field.
function formatValidationError($missingFields) {
    if (empty($missingFields)) {
        return '';
    }
    
    if (count($missingFields) === 1) {
        return $missingFields[0] . ' is required.';
    }
    
    // Handle multiple missing fields by joining them with commas and 'and'.
    $lastField = array_pop($missingFields);
    return implode(', ', $missingFields) . ' and ' . $lastField . ' are required.';
}

/**
 * Handle form submission errors
 * @param array $formData The form data
 * @param array $requiredFields Array of required field names
 * @return array Array containing error message and validated data
 */
function handleFormSubmission($formData, $requiredFields) {
    // Filter the form data to only include the required fields, then validate them.
    $missingFields = validateRequiredFields(array_intersect_key($formData, array_flip($requiredFields)));
    
    // If there are missing fields, format the error and return it.
    if (!empty($missingFields)) {
        return [
            'error' => formatValidationError($missingFields),
            'data' => $formData
        ];
    }
    
    // If validation passes, return an empty error message and the data.
    return [
        'error' => '',
        'data' => $formData
    ];
}

/**
 * Sanitize form data
 * @param array $data The form data to sanitize
 * @return array Sanitized form data
 */
function sanitizeFormData($data) {
    $sanitized = [];
    foreach ($data as $key => $value) {
        if (is_string($value)) {
            $sanitized[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        } else {
            // If the value is not a string (e.g., an integer), keep it as is.
            $sanitized[$key] = $value;
        }
    }
    return $sanitized;
} 