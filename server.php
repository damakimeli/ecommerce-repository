<?php
// Simple PHP development server router
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Handle static files
if (file_exists(__DIR__ . $uri)) {
    return false;
}

// Handle PHP files
if (file_exists(__DIR__ . $uri . '.php')) {
    require __DIR__ . $uri . '.php';
    return true;
}

// Default to index.php
require __DIR__ . '/index.php'; 