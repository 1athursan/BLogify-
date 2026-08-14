<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("db.php");
include("allheader.php");

$user_id = $_SESSION['user_id'];

if ($_SESSION['user_role'] != "author") {
    header("Location: dashboard.php");
    exit();
}

if (!isset($_GET['post_id']) || !is_numeric($_GET['post_id'])) {
    die("Invalid Post.");
}

$post_id = (int)$_GET['post_id'];

/* Load Categories */
$stmt = $conn->prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->get_result();

/* Load only the author's own post */
$stmt = $conn->prepare("
    SELECT *
    FROM posts
    WHERE id=? AND author_id=?
");

$stmt->bind_param("ii", $post_id, $user_id);
$stmt->execute();

$postResult = $stmt->get_result();

if ($postResult->num_rows == 0) {
    die("Access Denied.");
}

$post = $postResult->fetch_assoc();

$message = "";
$messageType = "";

if (isset($_POST['submit'])) {

    csrf_verify();

    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category_id = $_POST['category_id'];

    $imageName = $post['image'];

    if (!empty($_FILES['image']['name'])) {

        $allowed = ['jpg','jpeg','png','gif'];

        $newImage = time() . "_" . basename($_FILES['image']['name']);

        $extension = strtolower(pathinfo($newImage, PATHINFO_EXTENSION));

        if (!in_array($extension, $allowed)) {

            $message = "Only JPG, JPEG, PNG and GIF images are allowed.";
            $messageType = "error";

        } else {

            move_uploaded_file(
                $_FILES['image']['tmp_name'],
                "image/" . $newImage
            );

            $imageName = $newImage;
        }
    }

    if (empty($message)) {

        $stmt = $conn->prepare("
            UPDATE posts
            SET
                title=?,
                content=?,
                category_id=?,
                image=?
            WHERE
                id=?
                AND author_id=?
        ");

        $stmt->bind_param(
            "ssisii",
            $title,
            $content,
            $category_id,
            $imageName,
            $post_id,
            $user_id
        );

        if ($stmt->execute()) {

            $message = "Post updated successfully!";
            $messageType = "success";

            // Reload updated data
            $post['title'] = $title;
            $post['content'] = $content;
            $post['category_id'] = $category_id;
            $post['image'] = $imageName;

        } else {

            $message = "Failed to update post.";
            $messageType = "error";
        }

        $stmt->close();
    }
}
?>

<h2 style="text-align:center;">Update Blog</h2>

<?php if(!empty($message)){ ?>

<div class="<?php echo $messageType; ?>">
    <?php echo htmlspecialchars($message); ?>
</div>

<?php } ?>

<form method="POST" enctype="multipart/form-data">

<?php echo csrf_field(); ?>

<label>Blog Title</label>

<input
type="text"
name="title"
value="<?php echo htmlspecialchars($post['title']); ?>"
required>

<label>Blog Content</label>

<textarea
name="content"
rows="10"
required><?php echo htmlspecialchars($post['content']); ?></textarea>

<label>Category</label>

<select name="category_id">

<?php
mysqli_data_seek($categories,0);

while($row=$categories->fetch_assoc()){

$selected=($row['id']==$post['category_id']) ? "selected" : "";

echo "<option value='{$row['id']}' $selected>"
    .htmlspecialchars($row['name']).
"</option>";

}
?>

</select>

<?php if(!empty($post['image'])){ ?>

<p>Current Image</p>

<img
src="image/<?php echo htmlspecialchars($post['image']); ?>"
width="250"
style="border-radius:10px;">

<?php } ?>

<label>Replace Image</label>

<input
type="file"
name="image"
accept=".jpg,.jpeg,.png,.gif">

<input
class="btn"
type="submit"
name="submit"
value="Update Blog">

</form>

<p style="text-align:center;margin-top:20px;">

<a class="btn" href="dashboard.php">

← Back to Dashboard

</a>

</p>

<?php
include("footer.php");
?>