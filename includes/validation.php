<?php
function validateField($value, $rules) {
    $errors = [];
    
    foreach ($rules as $rule => $params) {
        switch ($rule) {
            case 'required':
                if (empty(trim($value))) {
                    $errors[] = $params['message'] ?? 'This field is required';
                }
                break;
                
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = $params['message'] ?? 'Please enter a valid email address';
                }
                break;
                
            case 'min_length':
                if (strlen($value) < $params['length']) {
                    $errors[] = $params['message'] ?? "Must be at least {$params['length']} characters";
                }
                break;
                
            case 'max_length':
                if (strlen($value) > $params['length']) {
                    $errors[] = $params['message'] ?? "Must not exceed {$params['length']} characters";
                }
                break;
                
            case 'pattern':
                if (!preg_match($params['regex'], $value)) {
                    $errors[] = $params['message'] ?? 'Invalid format';
                }
                break;
                
            case 'unique':
                if (isset($params['callback']) && $params['callback']($value)) {
                    $errors[] = $params['message'] ?? 'This value is already taken';
                }
                break;
        }
    }
    
    return $errors;
}

function validateForm($data, $rules) {
    $errors = [];
    $fieldErrors = [];
    
    foreach ($rules as $field => $fieldRules) {
        $value = $data[$field] ?? '';
        $fieldErrors[$field] = validateField($value, $fieldRules);
        
        if (!empty($fieldErrors[$field])) {
            $errors[$field] = $fieldErrors[$field];
        }
    }
    
    return [
        'isValid' => empty($errors),
        'errors' => $errors,
        'fieldErrors' => $fieldErrors
    ];
}

function getFieldErrorClass($field, $errors) {
    return isset($errors[$field]) && !empty($errors[$field]) ? 'is-invalid' : '';
}

function getFieldErrorFeedback($field, $errors) {
    if (isset($errors[$field]) && !empty($errors[$field])) {
        $errorMessages = array_map(function($error) {
            return htmlspecialchars($error);
        }, $errors[$field]);
        
        return '<div class="invalid-feedback">' . implode('<br>', $errorMessages) . '</div>';
    }
    return '';
}

function getFormErrorSummary($errors) {
    if (empty($errors)) {
        return '';
    }
    
    $summary = '<div class="alert alert-danger">';
    $summary .= '<h5 class="alert-heading">Please correct the following errors:</h5>';
    $summary .= '<ul class="mb-0">';
    
    foreach ($errors as $field => $fieldErrors) {
        foreach ($fieldErrors as $error) {
            $summary .= '<li>' . htmlspecialchars($error) . '</li>';
        }
    }
    
    $summary .= '</ul></div>';
    return $summary;
}

function getFieldValue($field, $data, $default = '') {
    return htmlspecialchars($data[$field] ?? $default);
}

function getSelectedOption($field, $value, $data) {
    return (isset($data[$field]) && $data[$field] == $value) ? 'selected' : '';
}

function getCheckedOption($field, $value, $data) {
    return (isset($data[$field]) && $data[$field] == $value) ? 'checked' : '';
} 