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

            flash("Category added.");
            redirect("addcategory.php");
        }
    }
}

$categories = $conn->query("
    SELECT categories.id, categories.name, COUNT(posts.id) AS post_count
    FROM categories
    LEFT JOIN posts ON posts.category_id = categories.id
    GROUP BY categories.id, categories.name
    ORDER BY categories.name
")->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Categories";
include "allheader.php";
?>

<h1>Categories</h1>

<?php show_message($message, "error"); ?>

<form method="POST" class="inline-add">
    <?php echo csrf_field(); ?>
    <div>
        <label for="name">New category</label>
        <input type="text" name="name" id="name" value="<?php echo e($name); ?>" maxlength="100" required>
    </div>
    <button class="btn" type="submit" name="submit" value="1">Add category</button>
</form>

<?php if ($categories) { ?>
    <ul class="rows">
        <?php foreach ($categories as $category) { ?>
            <li class="row">
                <div class="row-main">
                    <a class="row-title" href="displaypost.php?category=<?php echo (int)$category['id']; ?>"><?php echo e($category['name']); ?></a>
                </div>
                <span class="quiet"><?php echo $category['post_count'] == 1 ? '1 post' : (int)$category['post_count'] . ' posts'; ?></span>
            </li>
        <?php } ?>
    </ul>
<?php } else { ?>
    <p>No categories yet. Authors need at least one before they can publish.</p>
<?php } ?>

<?php include "footer.php"; ?>
