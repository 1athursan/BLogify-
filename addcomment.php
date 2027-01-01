<?php
// Saves a comment sent from the form on singlepost.php
require_once "db.php";

$post_id = (int)($_GET['post_id'] ?? 0);

if (!is_logged_in()) {
    redirect("login.php?post_id=$post_id");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !has_role("subscriber")) {
    redirect("singlepost.php?post_id=$post_id#comments");
}

csrf_verify();

$stmt = $conn->prepare("SELECT id FROM posts WHERE id = ? AND " . LIVE_POSTS);
$stmt->bind_param("i", $post_id);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$exists) {
    show_not_found("This post doesn't exist");
}

$comment = trim($_POST['comment'] ?? "");

if ($comment === "") {

    flash("Write something before posting your comment.", "error");

} else {

    $stmt = $conn->prepare("INSERT INTO comments (post_id, username, email, comment) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $post_id, $_SESSION['user_name'], $_SESSION['user_email'], $comment);
    $stmt->execute();
    $stmt->close();

    flash("Comment posted");
}

redirect("singlepost.php?post_id=$post_id");
