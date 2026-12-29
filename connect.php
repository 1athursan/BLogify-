<?php
// Opens $conn. Settings come from the .env file (XAMPP) or, when there is
// none, from environment variables (Vercel).

$env = [];

if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        // Ignore comments and lines that are not KEY=VALUE
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);

        $env[trim($key)] = trim($value);
    }
}

foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_PORT', 'DB_SSL'] as $key) {
    if (!isset($env[$key]) && getenv($key) !== false) {
        $env[$key] = trim(getenv($key));
    }
}

foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $key) {
    if (!isset($env[$key])) {
        http_response_code(500);
        die("Setup is incomplete: the $key setting is missing. See README.MD.");
    }
}

// Connect. Details go to the server log, never to the visitor.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_init();
    $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

    $flags = 0;

    // Online databases need an encrypted connection with a checked certificate
    if (($env['DB_SSL'] ?? '') === 'true') {
        $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
        $conn->ssl_set(null, null, '/etc/ssl/certs/ca-certificates.crt', null, null);
        $flags = MYSQLI_CLIENT_SSL;
    }

    $port = empty($env['DB_PORT']) ? null : (int)$env['DB_PORT'];

    $conn->real_connect($env['DB_HOST'], $env['DB_USER'], $env['DB_PASS'], $env['DB_NAME'], $port, null, $flags);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    die("The site can't reach its database right now. Please try again later.");
}
