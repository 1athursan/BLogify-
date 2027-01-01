<?php
require_once "db.php";
require_role("admin");

$message = "";
$name = "";

if (isset($_POST['submit'])) {

    csrf_verify();

    $name = trim($_POST['name']);

    if ($name === "" || mb_strlen($name) > 100) {

        $message = "Enter a category name of up to 100 characters.";

    } else {

        $check = $conn->prepare("SELECT id FROM categories WHERE name = ?");
        $check->bind_param("s", $name);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($exists) {

            $message = "That category already exists.";

        } else {

            $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $stmt->close();

            flash("Category added");
            redirect("addcategory.php");
        }
    }
}

// TiDB doesn't allow a subquery in a JOIN condition, so the posts are counted here
$categories = $conn->query("
    SELECT categories.id, categories.name,
        (SELECT COUNT(*) FROM posts WHERE posts.category_id = categories.id AND " . LIVE_POSTS . ") AS post_count
    FROM categories
    ORDER BY categories.name
")->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Categories";
include "allheader.php";
?>

<h1>Categories</h1>

<?php show_message($message, "error"); ?>

<form method="POST" class="inline-add page">
    <?php echo csrf_field(); ?>
    <div>
        <label for="name">New category</label>
        <input type="text" name="name" id="name" value="<?php echo e($name); ?>" maxlength="100" required>
    </div>
    <button class="btn" type="submit" name="submit" value="1">Add category</button>
</form>

<?php if ($categories) { ?>
    <ul class="books small">
        <?php foreach ($categories as $i => $category) { ?>
            <li class="book <?php echo cover_class($conn, $category['id']); ?>" style="--i:<?php echo $i; ?>">
                <div class="cover" data-size="medium">
                    <p class="cover-title"><a href="displaypost.php?category=<?php echo (int)$category['id']; ?>"><?php echo e($category['name']); ?></a></p>
                    <p><?php echo $category['post_count'] == 1 ? '1 post' : (int)$category['post_count'] . ' posts'; ?></p>
                </div>
            </li>
        <?php } ?>
    </ul>
<?php } else { ?>
    <p>No categories yet. Authors need at least one before they can publish.</p>
<?php } ?>

<?php include "footer.php"; ?>
