<?php
require_once "db.php";

if (!is_logged_in()) {
    redirect("login.php");
}

erase_expired_posts($conn);

if (has_role("author")) {

    $stmt = $conn->prepare("
        SELECT posts.id, posts.title, posts.image, posts.created_at, posts.category_id, " . post_counts_sql() . "
        FROM posts
        WHERE posts.author_id = ? AND " . LIVE_POSTS . "
        ORDER BY posts.created_at DESC, posts.id DESC
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);

} else {

    $stmt = $conn->prepare("
        SELECT comments.post_id, comments.comment, comments.created_at, posts.title
        FROM comments
        JOIN posts ON posts.id = comments.post_id
        WHERE comments.email = ? AND " . LIVE_POSTS . "
        ORDER BY comments.created_at DESC, comments.id DESC
        LIMIT 20
    ");
    $stmt->bind_param("s", $_SESSION['user_email']);
}

$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "Dashboard";
include "allheader.php";
?>

<div class="page-top">
    <div>
        <h1>Hello, <?php echo e($_SESSION['user_name']); ?></h1>
        <p class="quiet">You're signed in as <?php echo has_role("subscriber") ? "a" : "an"; ?> <?php echo e($_SESSION['user_role']); ?>.</p>
    </div>

    <?php if (has_role("author")) { ?>
        <a class="btn" href="createpost.php">Write a post</a>
    <?php } elseif (has_role("admin")) { ?>
        <a class="btn" href="addcategory.php">Manage categories</a>
    <?php } else { ?>
        <a class="btn" href="displaypost.php">Read posts</a>
    <?php } ?>
</div>

<?php if (has_role("author")) { ?>

    <h2>Your posts</h2>

    <?php if (!$items) { ?>
        <p>Nothing here yet. <a href="createpost.php">Write your first post</a></p>
    <?php } else { ?>
        <ul class="rows">
            <?php foreach ($items as $item) { ?>
                <li class="row">
                    <span class="mini <?php echo cover_class($conn, $item['category_id']); ?>">
                        <?php if (image_url($item['image']) !== "") { ?>
                            <img src="<?php echo e(image_url($item['image'])); ?>" alt="">
                        <?php } ?>
                    </span>
                    <div class="row-main">
                        <a class="row-title" href="singlepost.php?post_id=<?php echo (int)$item['id']; ?>"><?php echo e($item['title']); ?></a>
                        <p class="quiet"><?php echo format_date($item['created_at']); ?>, <?php echo comment_count_label($item['comment_count']); ?>, <?php echo $item['like_count'] == 1 ? '1 like' : (int)$item['like_count'] . ' likes'; ?></p>
                    </div>
                    <div class="actions">
                        <a href="updatepost.php?post_id=<?php echo (int)$item['id']; ?>">Edit</a>
                        <?php echo delete_button($item['id']); ?>
                    </div>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>

<?php } elseif (has_role("subscriber")) { ?>

    <h2>Your recent comments</h2>

    <?php if (!$items) { ?>
        <p>You haven't commented yet. <a href="displaypost.php">Find a post to read</a></p>
    <?php } else { ?>
        <ul class="rows">
            <?php foreach ($items as $item) { ?>
                <li class="row">
                    <div class="row-main">
                        <p><?php echo e(preview($item['comment'], 160)); ?></p>
                        <p class="quiet">
                            <?php echo format_date($item['created_at']); ?> on
                            <a href="singlepost.php?post_id=<?php echo (int)$item['post_id']; ?>#comments"><?php echo e($item['title']); ?></a>
                        </p>
                    </div>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>

<?php } ?>

<?php include "footer.php"; ?>
