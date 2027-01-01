<?php
// Brings back a post that was just deleted
require_once "db.php";
require_role("author");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("dashboard.php");
}

csrf_verify();

$post_id = (int)($_POST['post_id'] ?? 0);

$stmt = $conn->prepare("DELETE FROM deleted_posts WHERE post_id = ? AND author_id = ?");
$stmt->bind_param("ii", $post_id, $_SESSION['user_id']);
$stmt->execute();
$restored = $stmt->affected_rows > 0;
$stmt->close();

if ($restored) {
    flash("Post restored");
} else {
    flash("It's too late to bring that post back.", "error");
}

redirect("dashboard.php");
