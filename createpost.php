<?php
require_once "db.php";
require_role("author");

$user_id = (int)$_SESSION['user_id'];
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$message = "";
$post = ['title' => '', 'content' => '', 'category_id' => 0, 'image' => ''];

if (isset($_POST['submit'])) {

    csrf_verify();

    $post['title'] = trim($_POST['title']);
    $post['content'] = trim($_POST['content']);
    $post['category_id'] = (int)$_POST['category_id'];

    $imageName = "";

    if ($post['title'] === "" || $post['content'] === "") {
        $message = "Add a title and some text before publishing.";
    } elseif (!category_exists($conn, $post['category_id'])) {
        $message = "Choose a category.";
    } elseif (!empty($_FILES['image']['name'])) {
        list($imageName, $message) = save_uploaded_image($conn, $_FILES['image']);
    }

    if ($message === "") {

        $stmt = $conn->prepare("
            INSERT INTO posts (title, content, author_id, category_id, image)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssiis", $post['title'], $post['content'], $user_id, $post['category_id'], $imageName);
        $stmt->execute();
        $post_id = $stmt->insert_id;
        $stmt->close();

        flash("Post published");
        redirect("singlepost.php?post_id=$post_id");
    }

    // app.js shows the problem without reloading, so nothing typed is lost
    if (wants_json()) {
        send_json(['error' => $message]);
    }
}

$submitLabel = "Publish post";
$busyLabel = "Publishing";
$doneLabel = "Published";
$pageTitle = "Write a post";
include "allheader.php";
?>

<h1>Write a post</h1>

<?php
include "postform.php";
include "footer.php";
