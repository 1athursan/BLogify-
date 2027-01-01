<?php
// Likes or unlikes a post
require_once "db.php";

$post_id = (int)($_POST['post_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("displaypost.php");
}

if (!is_logged_in()) {
    redirect("login.php?post_id=$post_id");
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

$liked = ($_POST['liked'] ?? '') === '1';

// The page says which state it wants, so sending the same request twice is harmless
$stmt = $conn->prepare($liked
    ? "INSERT IGNORE INTO likes (post_id, user_id) VALUES (?, ?)"
    : "DELETE FROM likes WHERE post_id = ? AND user_id = ?");
$stmt->bind_param("ii", $post_id, $_SESSION['user_id']);
$stmt->execute();
$stmt->close();

if (wants_json()) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $count = (int)$stmt->get_result()->fetch_row()[0];
    $stmt->close();

    send_json(['liked' => $liked, 'count' => $count]);
}

redirect("singlepost.php?post_id=$post_id");
