<?php
const IMAGE_DIR = __DIR__ . '/image/';
const MAX_IMAGE_BYTES = 4 * 1024 * 1024; // Vercel refuses requests over 4.5 MB

const LOGIN_WINDOW_MINUTES = 15;
const MAX_FAILURES_PER_ACCOUNT = 5;
const MAX_FAILURES_PER_IP = 20;

// Use in WHERE: leaves out posts that were deleted but can still be undone.
const LIVE_POSTS = "NOT EXISTS (SELECT 1 FROM deleted_posts WHERE deleted_posts.post_id = posts.id)";

// The Undo pop-up runs for 10 seconds, and pauses while someone points at it.
// Posts left behind when its page is closed are erased after this long.
const UNDO_LIMIT_MINUTES = 10;

const COVER_COLOURS = 5;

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

// Requests from app.js ask for JSON instead of a page.
function wants_json() {
    return ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
}

function send_json($data) {
    session_write_close();
    header("Content-Type: application/json");
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

function redirect($url) {
    if (wants_json()) {
        send_json(['redirect' => $url]);
    }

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

// Remember a message to pop up on the next page. With $undo_post, it offers
// to bring that post back.
function flash($message, $type = "success", $undo_post = 0) {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type, 'undo_post' => $undo_post];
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

// Cover colour of a category. Categories take turns, in the order they were
// added, so neighbours always differ.
function cover_class($conn, $category_id) {
    static $order = null;

    if ($order === null) {
        $order = array_flip(array_column(
            $conn->query("SELECT id FROM categories ORDER BY id")->fetch_all(MYSQLI_ASSOC),
            'id'
        ));
    }

    return isset($order[$category_id]) ? 'cover-' . ($order[$category_id] % COVER_COLOURS) : 'cover-none';
}

// Long titles, and titles with a very long word, are set smaller.
// app.js repeats these limits for the preview.
function title_size($title) {
    $length = mb_strlen($title, 'UTF-8');
    $longest = 0;

    foreach (preg_split('/\s+/u', $title) ?: [] as $word) {
        $longest = max($longest, mb_strlen($word, 'UTF-8'));
    }

    if ($length > 70 || $longest > 14) {
        return 'long';
    }
    return $length > 32 || $longest > 11 ? 'medium' : 'short';
}

// Everything about a post that lists and pages show next to it.
function post_counts_sql() {
    $user_id = (int)($_SESSION['user_id'] ?? 0);

    return "
        (SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id) AS comment_count,
        (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id) AS like_count,
        (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id AND likes.user_id = $user_id) AS liked
    ";
}

// The heart. Visitors who aren't logged in get a link to log in instead.
function like_button($post) {
    $id = (int)$post['id'];
    $count = (int)$post['like_count'];
    $liked = (bool)$post['liked'];
    $shape = 'M12 20.5S3 15 3 8.800A4.700 4.700 0 0 1 12 6.900a4.700 4.700 0 0 1 9 1.900c0 6.200-9 11.700-9 11.700z';

    $heart = '<svg class="heart" viewBox="0 0 24 24" aria-hidden="true">'
        . "<clipPath id=\"heart-$id\"><path d=\"$shape\"/></clipPath>"
        . "<g clip-path=\"url(#heart-$id)\"><path class=\"liquid\" d=\"M-24 3q6-3 12 0t12 0 12 0 12 0 12 0 12 0V30H-24z\"/></g>"
        . "<path class=\"outline\" d=\"$shape\"/></svg>"
        . "<span class=\"like-count\">$count</span>";

    if (!is_logged_in()) {
        return "<a class=\"like\" href=\"login.php?post_id=$id\" aria-label=\"Log in to like this post. Likes: $count\">$heart</a>";
    }

    return '<form class="like-form" method="POST" action="like.php">' . csrf_field()
        . "<input type=\"hidden\" name=\"post_id\" value=\"$id\">"
        . '<input type="hidden" name="liked" value="' . ($liked ? 0 : 1) . '">'
        . '<button type="submit" class="like" aria-pressed="' . ($liked ? 'true' : 'false') . "\" aria-label=\"Like this post. Likes: $count\">$heart</button></form>";
}

// The delete button for a post's author. app.js makes it hold-to-delete.
function delete_button($post_id) {
    return '<form class="delete-form" method="POST" action="remove_post.php">' . csrf_field()
        . '<input type="hidden" name="post_id" value="' . (int)$post_id . '">'
        . '<button type="submit" class="delete"><span class="fill"></span><span class="label">Delete</span></button></form>';
}

// Erase one deleted post for good. Does nothing if it was brought back.
function erase_post($conn, $post_id) {
    $conn->begin_transaction();

    try {
        // Lock the row, so that Undo and erasing can't both win
        $stmt = $conn->prepare("SELECT post_id FROM deleted_posts WHERE post_id = ? FOR UPDATE");
        $stmt->bind_param("i", $post_id);
        $stmt->execute();
        $waiting = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if (!$waiting) {
            $conn->rollback();
            return;
        }

        $stmt = $conn->prepare("SELECT image FROM posts WHERE id = ?");
        $stmt->bind_param("i", $post_id);
        $stmt->execute();
        $post = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        foreach (["comments WHERE post_id", "likes WHERE post_id", "posts WHERE id", "deleted_posts WHERE post_id"] as $rows) {
            $stmt = $conn->prepare("DELETE FROM $rows = ?");
            $stmt->bind_param("i", $post_id);
            $stmt->execute();
            $stmt->close();
        }

        $conn->commit();
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        error_log("Erasing post $post_id failed: " . $e->getMessage());
        return;
    }

    delete_unused_image($conn, $post['image'] ?? "");
}

// Erase deleted posts whose time to undo has passed.
function erase_expired_posts($conn) {
    $minutes = UNDO_LIMIT_MINUTES;
    $stmt = $conn->prepare("SELECT post_id FROM deleted_posts WHERE deleted_at < NOW() - INTERVAL ? MINUTE");
    $stmt->bind_param("i", $minutes);
    $stmt->execute();
    $expired = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($expired as $row) {
        erase_post($conn, (int)$row['post_id']);
    }
}
