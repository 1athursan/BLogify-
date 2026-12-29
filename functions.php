<?php
const IMAGE_DIR = __DIR__ . '/image/';
const MAX_IMAGE_BYTES = 4 * 1024 * 1024; // Vercel refuses requests over 4.5 MB

const LOGIN_WINDOW_MINUTES = 15;
const MAX_FAILURES_PER_ACCOUNT = 5;
const MAX_FAILURES_PER_IP = 20;

// Set in the Dockerfile. Vercel doesn't keep files between requests, so
// sessions and uploaded images go in the database there.
function on_vercel() {
    return getenv('BLOGIFY_HOST') === 'vercel';
}

function visitor_ip() {
    // Vercel sits in front of the site and always sets this header itself,
    // so visitors can't fake it. Elsewhere it can't be trusted.
    if (on_vercel() && !empty($_SERVER['HTTP_X_REAL_IP'])) {
        return $_SERVER['HTTP_X_REAL_IP'];
    }
    return $_SERVER['REMOTE_ADDR'];
}

// Address of a post's image, or "" if there is nothing to show.
function image_url($name) {
    if ($name === null || $name === "") {
        return "";
    }
    if (is_file(IMAGE_DIR . $name)) {
        return "image/" . rawurlencode($name);
    }
    return on_vercel() ? "image.php?name=" . rawurlencode($name) : "";
}

// Shorten text without cutting a multi-byte character in half.
function preview($text, $length) {
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length, 'UTF-8') . '...';
}

function category_exists($conn, $category_id) {
    $stmt = $conn->prepare("SELECT id FROM categories WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $exists;
}

// Validate and store an uploaded image under a generated name.
// Returns [file name, error message]; one of the two is always "".
function save_uploaded_image($conn, $file) {
    if ($file['error'] === UPLOAD_ERR_INI_SIZE
        || $file['error'] === UPLOAD_ERR_FORM_SIZE
        || $file['size'] > MAX_IMAGE_BYTES) {
        return ["", "The image must be smaller than 4 MB."];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ["", "The image could not be uploaded. Please try again."];
    }

    // Look at the file's contents, not at the name the browser sent.
    $extensions = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif',
    ];
    $info = @getimagesize($file['tmp_name']);

    if ($info === false || !isset($extensions[$info[2]])) {
        return ["", "Only JPG, JPEG, PNG and GIF images are allowed."];
    }

    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$info[2]];

    if (on_vercel()) {
        $data = file_get_contents($file['tmp_name']);
        $stmt = $conn->prepare("INSERT INTO images (name, mime, data) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $info['mime'], $data);
        $stmt->execute();
        $stmt->close();

        return [$name, ""];
    }

    if (!move_uploaded_file($file['tmp_name'], IMAGE_DIR . $name)) {
        return ["", "The image could not be saved. Please try again."];
    }

    return [$name, ""];
}

// Delete an image, unless a post still uses it.
function delete_unused_image($conn, $name) {
    if ($name === null || $name === "" || $name !== basename($name)) {
        return;
    }

    $stmt = $conn->prepare("SELECT id FROM posts WHERE image = ? LIMIT 1");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $inUse = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if ($inUse) {
        return;
    }

    if (on_vercel()) {
        $stmt = $conn->prepare("DELETE FROM images WHERE name = ?");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $stmt->close();
    } elseif (is_file(IMAGE_DIR . $name)) {
        unlink(IMAGE_DIR . $name);
    }
}

// The login limit needs the login_attempts table from schema.sql. If it is
// missing, the problem is logged and login keeps working without the limit.
function too_many_login_attempts($conn, $email, $ip) {
    try {
        $minutes = LOGIN_WINDOW_MINUTES;
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS by_ip, COALESCE(SUM(email = ?), 0) AS by_account
            FROM login_attempts
            WHERE ip = ? AND attempted_at > NOW() - INTERVAL ? MINUTE
        ");
        $stmt->bind_param("ssi", $email, $ip, $minutes);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row['by_account'] >= MAX_FAILURES_PER_ACCOUNT
            || $row['by_ip'] >= MAX_FAILURES_PER_IP;
    } catch (mysqli_sql_exception $e) {
        error_log("Login limit unavailable (run schema.sql): " . $e->getMessage());
        return false;
    }
}

function record_failed_login($conn, $email, $ip) {
    try {
        $conn->query("DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY");

        $stmt = $conn->prepare("INSERT INTO login_attempts (email, ip) VALUES (?, ?)");
        $stmt->bind_param("ss", $email, $ip);
        $stmt->execute();
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        error_log("Could not record failed login: " . $e->getMessage());
    }
}

function clear_failed_logins($conn, $email, $ip) {
    try {
        $stmt = $conn->prepare("DELETE FROM login_attempts WHERE email = ? AND ip = ?");
        $stmt->bind_param("ss", $email, $ip);
        $stmt->execute();
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        error_log("Could not clear failed logins: " . $e->getMessage());
    }
}

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_date($timestamp) {
    return date('j M Y', strtotime($timestamp));
}

function comment_count_label($count) {
    return $count == 1 ? '1 comment' : $count . ' comments';
}

function redirect($url) {
    // Save the session first, so the next page is sure to see it
    session_write_close();
    header("Location: " . $url);
    exit();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function has_role($role) {
    return is_logged_in() && $_SESSION['user_role'] === $role;
}

function require_role($role) {
    if (!is_logged_in()) {
        redirect("login.php");
    }
    if (!has_role($role)) {
        redirect("dashboard.php");
    }
}

// Remember a message to show on the next page.
function flash($message, $type = "success") {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function show_message($message, $type) {
    if ($message !== "") {
        echo '<p class="message ' . e($type) . '" role="' . ($type === "error" ? "alert" : "status") . '">'
            . e($message) . '</p>';
    }
}

// Stop with a normal page instead of a bare line of text.
function show_not_found($message) {
    http_response_code(404);
    $pageTitle = "Not found";
    include __DIR__ . "/allheader.php";
    echo '<h1>' . e($message) . '</h1>';
    echo '<p>It may have been deleted. <a href="displaypost.php">See the latest posts</a></p>';
    include __DIR__ . "/footer.php";
    exit();
}
