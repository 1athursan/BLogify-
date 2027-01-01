<?php
require_once "db.php";
require_role("author");

$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_GET['post_id'] ?? 0);

// Load only the author's own post
$stmt = $conn->prepare("SELECT * FROM posts WHERE id = ? AND author_id = ? AND " . LIVE_POSTS);
$stmt->bind_param("ii", $post_id, $user_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$post) {
    show_not_found("You don't have a post here to edit");
}

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$message = "";

if (isset($_POST['submit'])) {

    csrf_verify();

    $post['title'] = trim($_POST['title']);
    $post['content'] = trim($_POST['content']);
    $post['category_id'] = (int)$_POST['category_id'];

    $oldImage = $post['image'];
    $imageName = $oldImage;

    if ($post['title'] === "" || $post['content'] === "") {
        $message = "Add a title and some text before saving.";
    } elseif (!category_exists($conn, $post['category_id'])) {
        $message = "Choose a category.";
    } elseif (!empty($_FILES['image']['name'])) {
        list($imageName, $message) = save_uploaded_image($conn, $_FILES['image']);
    }

    if ($message === "") {

        $stmt = $conn->prepare("
            UPDATE posts
            SET title = ?, content = ?, category_id = ?, image = ?
            WHERE id = ? AND author_id = ?
        ");
        $stmt->bind_param("ssisii", $post['title'], $post['content'], $post['category_id'], $imageName, $post_id, $user_id);
        $stmt->execute();
        $stmt->close();

        if ($imageName !== $oldImage) {
            delete_unused_image($conn, $oldImage);
        }

        flash("Changes saved");
        redirect("singlepost.php?post_id=$post_id");
    }

    // app.js shows the problem without reloading, so nothing typed is lost
    if (wants_json()) {
        send_json(['error' => $message]);
    }
}

$submitLabel = "Save changes";
$busyLabel = "Saving";
$doneLabel = "Saved";
$pageTitle = "Edit post";
include "allheader.php";
?>

<h1>Edit post</h1>

<?php
include "postform.php";
include "footer.php";
