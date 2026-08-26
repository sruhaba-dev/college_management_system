<?php
/**
 * Database connection (PDO)
 * Update these constants to match your local XAMPP/MySQL setup.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'college_management_system');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed. Please make sure MySQL is running and the "
        . "'college_management_system' database has been imported. Error: " . $e->getMessage());
}
