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

// Load categories
$stmt = $conn->prepare("SELECT * FROM categories ORDER BY name ASC");
$stmt->execute();
$categories = $stmt->get_result();

$message = "";
$messageType = "";

if (isset($_POST['submit'])) {

    csrf_verify();

    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category_id = $_POST['category_id'];

    $imageName = "";

    if (!empty($_FILES['image']['name'])) {

        $allowed = ['jpg','jpeg','png','gif'];

        $imageName = time() . "_" . basename($_FILES['image']['name']);

        $extension = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));

        if (!in_array($extension, $allowed)) {

            $message = "Only JPG, JPEG, PNG and GIF images are allowed.";
            $messageType = "error";

        } else {

            move_uploaded_file(
                $_FILES['image']['tmp_name'],
                "image/" . $imageName
            );
        }
    }

    if (empty($message)) {

        $stmt = $conn->prepare("
            INSERT INTO posts
            (title, content, author_id, category_id, image)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssiis",
            $title,
            $content,
            $user_id,
            $category_id,
            $imageName
        );

        if ($stmt->execute()) {

            $message = "Post published successfully!";
            $messageType = "success";

        } else {

            $message = "Failed to publish the post.";
            $messageType = "error";

        }

        $stmt->close();
    }
}
?>

<h2 style="text-align:center;">Create New Blog</h2>

<?php
if (!empty($message)) {
    echo "<div class='$messageType'>$message</div>";
}
?>

<form method="POST" enctype="multipart/form-data">

    <?php echo csrf_field(); ?>

    <label>Blog Title</label>

    <input
        type="text"
        name="title"
        placeholder="Enter blog title"
        required>

    <label>Blog Content</label>

    <textarea
        name="content"
        rows="10"
        placeholder="Write your blog here..."
        required></textarea>

    <label>Category</label>

    <select name="category_id" required>

        <option value="">Select Category</option>

        <?php while($row = $categories->fetch_assoc()) { ?>

            <option value="<?php echo $row['id']; ?>">
                <?php echo htmlspecialchars($row['name']); ?>
            </option>

        <?php } ?>

    </select>

    <label>Featured Image</label>

    <input
        type="file"
        name="image"
        accept=".jpg,.jpeg,.png,.gif">

    <input
        class="btn"
        type="submit"
        name="submit"
        value="Publish Blog">

</form>

<p style="text-align:center; margin-top:20px;">
    <a class="btn" href="dashboard.php">← Back to Dashboard</a>
</p>

<?php
include("footer.php");
?>