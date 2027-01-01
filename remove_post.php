<?php
// Deletes a post. It is hidden straight away and erased once the time to undo
// is over; the Undo pop-up sends "finish" when its countdown ends.
require_once "db.php";
require_role("author");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("dashboard.php");
}

csrf_verify();

$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);

// Check ownership before touching anything
$stmt = $conn->prepare("SELECT id FROM posts WHERE id = ? AND author_id = ?");
$stmt->bind_param("ii", $post_id, $user_id);
$stmt->execute();
$own = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (isset($_POST['finish'])) {
    if ($own) {
        erase_post($conn, $post_id);
    }
    send_json(['finished' => true]);
}

if (!$own) {
    flash("That post isn't yours or no longer exists.", "error");
    redirect("dashboard.php");
}

$stmt = $conn->prepare("INSERT IGNORE INTO deleted_posts (post_id, author_id) VALUES (?, ?)");
$stmt->bind_param("ii", $post_id, $user_id);
$stmt->execute();
$stmt->close();

flash("Post deleted", "undo", $post_id);
redirect("dashboard.php");
