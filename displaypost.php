<?php
require_once "db.php";

erase_expired_posts($conn);

// The newest post takes two places, so 11 posts fill the rows of covers
const POSTS_PER_PAGE = 11;

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Optional category filter
$category_id = (int)($_GET['category'] ?? 0);
$category_name = "";

foreach ($categories as $category) {
    if ($category['id'] == $category_id) {
        $category_name = $category['name'];
    }
}

// Optional search
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100, 'UTF-8') : "";
$pattern = "%" . addcslashes(mb_strtolower($search, 'UTF-8'), '%_\\') . "%";

if ($search !== "") {
    $heading = "Results for “" . $search . "”";
} elseif ($category_name !== "") {
    $heading = "Posts in " . $category_name;
} else {
    $heading = "Latest posts";
}

$where = LIVE_POSTS . "
    AND (? = 0 OR posts.category_id = ?)
    AND (? = '' OR LOWER(posts.title) LIKE ? OR LOWER(posts.content) LIKE ?)
";

$stmt = $conn->prepare("SELECT COUNT(*) FROM posts WHERE $where");
$stmt->bind_param("iisss", $category_id, $category_id, $search, $pattern, $pattern);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_row()[0];
$stmt->close();

$pages = max(1, (int)ceil($total / POSTS_PER_PAGE));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * POSTS_PER_PAGE;
$limit = POSTS_PER_PAGE;

$stmt = $conn->prepare("
    SELECT posts.*, users.name AS author_name, categories.name AS category_name, " . post_counts_sql() . "
    FROM posts
    LEFT JOIN users ON posts.author_id = users.id
    LEFT JOIN categories ON posts.category_id = categories.id
    WHERE $where
    ORDER BY posts.created_at DESC, posts.id DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("iisssii", $category_id, $category_id, $search, $pattern, $pattern, $limit, $offset);
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function page_link($page, $category_id, $search) {
    return e("displaypost.php?" . http_build_query(array_filter([
        'category' => $category_id,
        'q' => $search,
        'page' => $page,
    ])));
}

$pageTitle = $heading;
include "allheader.php";
?>

<div class="home-top">
    <h1><?php echo e($heading); ?></h1>

    <?php if ($category_id === 0 && $search === "" && $page === 1) { ?>
        <p class="intro">A student blog, built with PHP and MySQL as a university project. Anyone can read the posts. You only need an account to write, comment or like.</p>
    <?php } elseif ($search !== "") { ?>
        <p class="intro"><?php echo $total === 1 ? '1 post' : $total . ' posts'; ?> found. <a href="displaypost.php">See all posts</a></p>
    <?php } ?>
</div>

<?php if ($categories && $search === "") { ?>
    <nav class="filters" aria-label="Categories">
        <a href="displaypost.php"<?php echo $category_id === 0 ? ' class="cover-page" aria-current="true"' : ''; ?>>All</a>
        <?php foreach ($categories as $category) { ?>
            <a href="displaypost.php?category=<?php echo (int)$category['id']; ?>"<?php echo $category['id'] == $category_id ? ' class="' . cover_class($conn, $category['id']) . '" aria-current="true"' : ''; ?>><?php echo e($category['name']); ?></a>
        <?php } ?>
    </nav>
<?php } ?>

<?php if (!$posts) { ?>

    <div class="books">
        <?php if ($search !== "") { ?>

            <div class="book featured blank">
                <div class="cover" data-size="short">
                    <h2 class="cover-title">Nothing matches that search</h2>
                    <p class="cover-excerpt">Try a shorter word, or <a href="displaypost.php">browse all posts</a>.</p>
                </div>
            </div>

        <?php } else { ?>

            <div class="book featured <?php echo $category_id ? cover_class($conn, $category_id) : 'cover-0'; ?>">
                <div class="cover" data-size="short">
                    <?php if (has_role("author")) { ?>
                        <h2 class="cover-title">Your post goes here</h2>
                        <div>
                            <p>Nobody has written <?php echo $category_name !== "" ? 'in ' . e($category_name) : 'anything'; ?> yet.</p>
                            <p class="cover-action"><a class="btn" href="createpost.php">Write the first post</a></p>
                        </div>
                    <?php } elseif (!is_logged_in()) { ?>
                        <h2 class="cover-title">Your post goes here</h2>
                        <div>
                            <p>Nobody has written <?php echo $category_name !== "" ? 'in ' . e($category_name) : 'anything'; ?> yet. Create an account and be the first.</p>
                            <p class="cover-action"><a class="btn" href="register.php">Create an account</a></p>
                        </div>
                    <?php } else { ?>
                        <h2 class="cover-title">No posts yet</h2>
                        <p>New posts will appear here as soon as an author publishes one.</p>
                    <?php } ?>
                </div>
            </div>

            <div class="book blank" aria-hidden="true"></div>

        <?php } ?>
    </div>

<?php } else { ?>

    <div class="books">
        <?php foreach ($posts as $i => $post) { ?>
            <?php
            $url = "singlepost.php?post_id=" . (int)$post['id'];
            $photo = image_url($post['image']);
            ?>
            <article class="book <?php echo cover_class($conn, $post['category_id']); ?><?php echo $i === 0 ? ' featured' : ''; ?>" style="--i:<?php echo $i; ?>;view-transition-name:post-<?php echo (int)$post['id']; ?>">
                <div class="cover<?php echo $photo !== "" ? ' with-photo' : ''; ?>" data-size="<?php echo title_size($post['title']); ?>">

                    <?php if ($photo !== "") { ?>
                        <img class="cover-photo" src="<?php echo e($photo); ?>" alt=""<?php echo $i > 2 ? ' loading="lazy"' : ''; ?>>
                    <?php } ?>

                    <div class="cover-text">
                        <h2 class="cover-title"><a href="<?php echo $url; ?>"><?php echo e($post['title']); ?></a></h2>
                        <?php if ($i === 0) { ?>
                            <p class="cover-excerpt"><?php echo e(preview($post['content'], 130)); ?></p>
                        <?php } ?>
                    </div>

                    <div class="cover-foot">
                        <p>
                            <strong><?php echo e($post['author_name'] ?? 'Former member'); ?></strong>, <?php echo format_date($post['created_at']); ?><br>
                            <?php if (!empty($post['category_name'])) { ?>
                                <a href="displaypost.php?category=<?php echo (int)$post['category_id']; ?>"><?php echo e($post['category_name']); ?></a>,
                            <?php } ?>
                            <a href="<?php echo $url; ?>#comments"><?php echo comment_count_label($post['comment_count']); ?></a>
                        </p>
                        <?php echo like_button($post); ?>
                    </div>

                </div>
            </article>
        <?php } ?>
    </div>

    <?php if ($pages > 1) { ?>
        <nav class="pager" aria-label="Pages">
            <?php if ($page > 1) { ?><a href="<?php echo page_link($page - 1, $category_id, $search); ?>">Newer posts</a><?php } ?>
            <span>Page <?php echo $page; ?> of <?php echo $pages; ?></span>
            <?php if ($page < $pages) { ?><a href="<?php echo page_link($page + 1, $category_id, $search); ?>">Older posts</a><?php } ?>
        </nav>
    <?php } ?>

<?php } ?>

<?php include "footer.php"; ?>
