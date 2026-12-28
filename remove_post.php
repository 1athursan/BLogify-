<?php
require_once "db.php";
require_role("author");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("dashboard.php");
}

csrf_verify();

$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);

// Check ownership before touching anything
$stmt = $conn->prepare("SELECT image FROM posts WHERE id = ? AND author_id = ?");
$stmt->bind_param("ii", $post_id, $user_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$post) {
    flash("That post isn't yours or no longer exists.", "error");
    redirect("dashboard.php");
}

$conn->begin_transaction();

try {

    $stmt = $conn->prepare("DELETE FROM comments WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM posts WHERE id = ? AND author_id = ?");
    $stmt->bind_param("ii", $post_id, $user_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

} catch (mysqli_sql_exception $e) {

    $conn->rollback();
    error_log("Deleting post $post_id failed: " . $e->getMessage());

    flash("The post couldn't be deleted. Please try again.", "error");
    redirect("dashboard.php");
}

delete_unused_image($conn, $post['image']);

flash("Post deleted.");
redirect("dashboard.php");
