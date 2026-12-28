<?php
require_once "db.php";

$post_id = (int)($_GET['post_id'] ?? 0);

$stmt = $conn->prepare("
    SELECT posts.*, users.name AS author_name, categories.name AS category_name
    FROM posts
    LEFT JOIN users ON posts.author_id = users.id
    LEFT JOIN categories ON posts.category_id = categories.id
    WHERE posts.id = ?
");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$post) {
    show_not_found("This post doesn't exist");
}

$stmt = $conn->prepare("
    SELECT username, comment, created_at
    FROM comments
    WHERE post_id = ?
    ORDER BY created_at DESC, id DESC
");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = $post['title'];
include "allheader.php";
?>

<div class="sheet">

<article class="entry entry-full">

    <div class="margin-note">
        <strong><?php echo e($post['author_name'] ?? 'Former member'); ?></strong>
        <span><?php echo format_date($post['created_at']); ?></span>
        <?php if (!empty($post['category_name'])) { ?>
            <a href="displaypost.php?category=<?php echo (int)$post['category_id']; ?>"><?php echo e($post['category_name']); ?></a>
        <?php } ?>
    </div>

    <div class="entry-body">

        <h1><?php echo e($post['title']); ?></h1>

        <?php if (!empty($post['image']) && is_file(IMAGE_DIR . $post['image'])) { ?>
            <img class="entry-image" src="image/<?php echo e(rawurlencode($post['image'])); ?>" alt="">
        <?php } ?>

        <div class="prose"><?php echo nl2br(e($post['content'])); ?></div>

        <?php if (has_role("author") && $_SESSION['user_id'] == $post['author_id']) { ?>
            <div class="actions">
                <a href="updatepost.php?post_id=<?php echo $post_id; ?>">Edit</a>
                <form method="POST" action="remove_post.php" data-confirm="Delete this post and its comments? This can't be undone.">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    <button type="submit" class="link-danger">Delete</button>
                </form>
            </div>
        <?php } ?>

    </div>

</article>

<section class="comments" id="comments" aria-labelledby="comments-title">

    <h2 id="comments-title"><?php echo $comments ? comment_count_label(count($comments)) : 'No comments yet'; ?></h2>

    <?php if (has_role("subscriber")) { ?>
        <form method="POST" action="addcomment.php?post_id=<?php echo $post_id; ?>">
            <?php echo csrf_field(); ?>
            <label for="comment">Your comment</label>
            <textarea name="comment" id="comment" class="ruled" rows="3" required></textarea>
            <button class="btn" type="submit">Post comment</button>
        </form>
    <?php } elseif (!is_logged_in()) { ?>
        <p><a href="login.php?post_id=<?php echo $post_id; ?>">Log in to comment</a></p>
    <?php } ?>

    <?php foreach ($comments as $comment) { ?>
        <div class="comment">
            <p class="comment-by"><strong><?php echo e($comment['username']); ?></strong> <span class="quiet"><?php echo format_date($comment['created_at']); ?></span></p>
            <p><?php echo nl2br(e($comment['comment'])); ?></p>
        </div>
    <?php } ?>

</section>

</div>

<?php include "footer.php"; ?>
