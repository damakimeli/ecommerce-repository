# Company Registration System

A comprehensive company registration and management system built with PHP and SQLite.

## Features

### System Admin Dashboard
- Company registration and HR account creation
- View and edit company HR details/accounts
- View lists of registered companies, HR personnel, and user profiles
- Generate reports
- View and manage company details

### Company HR Dashboard
- Profile management (password, username)
- Company details view and limited management
- Employee account creation and management
- Employee performance review and evaluation
- Report generation

## Technical Stack
- PHP 8.0+
- SQLite 3
- HTML5/CSS3
- JavaScript

## Installation
1. Clone the repository
2. Ensure PHP and SQLite are installed
3. Configure database connection in `config/database.php`
4. Run the application using PHP's built-in server:
   ```
   php -S localhost:8000
   ```

## Security Features
- Password hashing
- Session management
- Role-based access control
- Input validation and sanitization

## Directory Structure
```
├── config/             # Configuration files
├── database/          # SQLite database files
├── includes/          # PHP helper functions and classes
├── assets/           # CSS, JS, and images
├── templates/        # Reusable HTML templates
└── views/            # View files for different pages
``` 