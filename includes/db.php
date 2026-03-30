<?php
// Simple PDO connection wrapper. Edit the credentials below for your environment.

// --- DB credentials (edit these) ---
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'wbptwa');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log('DB Connection failed: ' . $e->getMessage());
    // Generic message shown to user — do not expose credentials in production
    die('Database connection failed. Please check configuration.');
}

// Optional: helper to get PDO instance
function db(): PDO {
    global $pdo;
    return $pdo;
}
