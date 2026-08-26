<?php
/**
 * Global application configuration.
 * This file must be included before any output / session usage.
 */

// Base URL - change if the project folder name is different or deployed elsewhere.
// Example: http://localhost/college-management-system
define('BASE_PATH', dirname(__DIR__));
define('APP_NAME', 'College Management System');

// Session must start before any HTML output.
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

// Basic security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
