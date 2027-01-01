<?php
require_once "db.php";

const POSTS_PER_PAGE = 10;

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Optional category filter
$category_id = (int)($_GET['category'] ?? 0);
$heading = "Latest posts";

foreach ($categories as $category) {
    if ($category['id'] == $category_id) {
        $heading = "Posts in " . $category['name'];
    }
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM posts WHERE ? = 0 OR category_id = ?");
$stmt->bind_param("ii", $category_id, $category_id);
$stmt->execute();
$total = $stmt->get_result()->fetch_row()[0];
$stmt->close();

$pages = max(1, (int)ceil($total / POSTS_PER_PAGE));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * POSTS_PER_PAGE;
$limit = POSTS_PER_PAGE;

$stmt = $conn->prepare("
    SELECT posts.*, users.name AS author_name, categories.name AS category_name,
           (SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id) AS comment_count
    FROM posts
    LEFT JOIN users ON posts.author_id = users.id
    LEFT JOIN categories ON posts.category_id = categories.id
    WHERE ? = 0 OR posts.category_id = ?
    ORDER BY posts.created_at DESC, posts.id DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("iiii", $category_id, $category_id, $limit, $offset);
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageLink = "displaypost.php?" . ($category_id ? "category=$category_id&amp;" : "") . "page=";

$pageTitle = $heading;
include "allheader.php";
?>

<h1><?php echo e($heading); ?></h1>

<?php if ($category_id === 0 && $page === 1) { ?>
    <p class="intro">A student blog, built with PHP and MySQL as a university project. Anyone can read the posts. You only need an account to write or comment.</p>
<?php } ?>

<?php if ($categories) { ?>
    <nav class="filters" aria-label="Categories">
        <a href="displaypost.php"<?php echo $category_id === 0 ? ' aria-current="true"' : ''; ?>>All</a>
        <?php foreach ($categories as $category) { ?>
            <a href="displaypost.php?category=<?php echo (int)$category['id']; ?>"<?php echo $category['id'] == $category_id ? ' aria-current="true"' : ''; ?>><?php echo e($category['name']); ?></a>
        <?php } ?>
    </nav>
<?php } ?>

<?php if (!$posts) { ?>

    <p>No posts here yet.
        <?php if (has_role("author")) { ?><a href="createpost.php">Write one</a><?php } ?>
    </p>

<?php } else { ?>

    <div class="sheet">
        <?php foreach ($posts as $post) { ?>
            <?php $url = "singlepost.php?post_id=" . (int)$post['id']; ?>
            <article class="entry">

                <div class="margin-note">
                    <strong><?php echo e($post['author_name'] ?? 'Former member'); ?></strong>
                    <span><?php echo format_date($post['created_at']); ?></span>
                </div>

                <div class="entry-body">
                    <?php if (image_url($post['image']) !== "") { ?>
                        <img class="entry-thumb" src="<?php echo e(image_url($post['image'])); ?>" alt="" loading="lazy">
                    <?php } ?>

                    <h2><a href="<?php echo $url; ?>"><?php echo e($post['title']); ?></a></h2>
                    <p class="excerpt"><?php echo e(preview($post['content'], 260)); ?></p>

                    <p class="entry-links">
                        <a href="<?php echo $url; ?>#comments"><?php echo comment_count_label($post['comment_count']); ?></a>
                        <?php if (!empty($post['category_name'])) { ?>
                            <a href="displaypost.php?category=<?php echo (int)$post['category_id']; ?>"><?php echo e($post['category_name']); ?></a>
                        <?php } ?>
                        <?php if (has_role("author") && $_SESSION['user_id'] == $post['author_id']) { ?>
                            <a href="updatepost.php?post_id=<?php echo (int)$post['id']; ?>">Edit</a>
                        <?php } ?>
                    </p>
                </div>

            </article>
        <?php } ?>
    </div>

    <?php if ($pages > 1) { ?>
        <nav class="pager" aria-label="Pages">
            <?php if ($page > 1) { ?><a href="<?php echo $pageLink . ($page - 1); ?>">Newer posts</a><?php } ?>
            <span class="quiet">Page <?php echo $page; ?> of <?php echo $pages; ?></span>
            <?php if ($page < $pages) { ?><a href="<?php echo $pageLink . ($page + 1); ?>">Older posts</a><?php } ?>
        </nav>
    <?php } ?>

<?php } ?>

<?php include "footer.php"; ?>
