<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

include("csrf.php");
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

csrf_verify();

if ($_SESSION['user_role'] !== "author") {
    header("Location: dashboard.php");
    exit();
}

if (!isset($_POST['post_id']) || !is_numeric($_POST['post_id'])) {
    die("Invalid Request.");
}

$user_id = (int) $_SESSION['user_id'];
$post_id = (int) $_POST['post_id'];

/*
 * Start transaction
 */
$conn->begin_transaction();

try {


    $stmt = $conn->prepare("
        DELETE FROM comments
        WHERE post_id = ?
    ");

    if (!$stmt) {
        throw new Exception($conn->error);
    }

    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("
        DELETE FROM posts
        WHERE id = ?
        AND author_id = ?
    ");

    if (!$stmt) {
        throw new Exception($conn->error);
    }

    $stmt->bind_param("ii", $post_id, $user_id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        $stmt->close();
        throw new Exception("Access denied or post not found.");
    }

    $stmt->close();

    /*
     * Everything worked
     */
    $conn->commit();

    echo "<script>
            alert('Post deleted successfully!');
            window.location='dashboard.php';
          </script>";
    exit();

} catch (Exception $e) {

   
    $conn->rollback();

    die("Delete failed: " . htmlspecialchars($e->getMessage()));
}

$conn->close();

?>