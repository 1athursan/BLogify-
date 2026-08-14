<?php
// Simple session-based CSRF protection.
// session_start() must already have been called before this file is included.

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Echo this inside every <form method="POST"> ... </form>
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

// Call this at the top of every POST handler, before touching $_POST data.
function csrf_verify() {
    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        die("Invalid or expired form submission (CSRF check failed). Please go back and try again.");
    }
}
?>
