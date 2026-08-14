<?php
// Load .env file
$env = [];

if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        // Ignore comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // Split KEY=VALUE
        list($key, $value) = explode('=', $line, 2);

        $env[trim($key)] = trim($value);
    }
}

require_once __DIR__ . '/csrf.php';

// Database credentials
$server = $env['DB_HOST'];
$dbname = $env['DB_NAME'];
$user   = $env['DB_USER'];
$pass   = $env['DB_PASS'];

// Connect
$conn = mysqli_connect($server, $user, $pass, $dbname);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>