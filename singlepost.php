<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include("db.php");
include("allheader.php");


/*
|--------------------------------------------------------------------------
| Check post ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET['post_id']) || !is_numeric($_GET['post_id'])) {
    die("Invalid blog post.");
}

$post_id = intval($_GET['post_id']);


/*
|--------------------------------------------------------------------------
| Get the selected blog post
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        posts.*,
        users.name AS author_name,
        categories.name AS category_name
    FROM posts
    LEFT JOIN users
        ON posts.author_id = users.id
    LEFT JOIN categories
        ON posts.category_id = categories.id
    WHERE posts.id = ?
");

$stmt->bind_param("i", $post_id);

$stmt->execute();

$result = $stmt->get_result();


/*
|--------------------------------------------------------------------------
| Check if post exists
|--------------------------------------------------------------------------
*/

if ($result->num_rows == 0) {
    die("Blog post not found.");
}

$post = $result->fetch_assoc();

$stmt->close();


/*
|--------------------------------------------------------------------------
| Blog image
|--------------------------------------------------------------------------
*/

$blogImage = "";

if (
    !empty($post['image']) &&
    file_exists("image/" . $post['image'])
) {
    $blogImage = "image/" . $post['image'];
}

?>


<div class="blog-feed">

    <article class="blog-post">


        <!-- AUTHOR AND DATE -->

        <div class="post-author">

            <div class="author-details">

                <strong>

                    <?php
                    echo htmlspecialchars(
                        $post['author_name']
                    );
                    ?>

                </strong>

                <span>

                    <?php
                    echo htmlspecialchars(
                        $post['created_at']
                    );
                    ?>

                </span>

            </div>

        </div>


        <!-- BLOG IMAGE -->

        <?php if ($blogImage != "") { ?>

            <img
                src="<?php echo htmlspecialchars($blogImage); ?>"
                alt="Blog Image"
                class="post-image"
            >

        <?php } ?>


        <!-- BLOG TITLE -->

        <h1 class="post-title">

            <?php
            echo htmlspecialchars(
                $post['title']
            );
            ?>

        </h1>


        <!-- CATEGORY -->

        <?php if (!empty($post['category_name'])) { ?>

            <div class="post-category">

                <?php
                echo htmlspecialchars(
                    $post['category_name']
                );
                ?>

            </div>

        <?php } ?>


        <!-- FULL BLOG CONTENT -->

        <div class="post-content full-post-content">

            <?php

            echo nl2br(
                htmlspecialchars(
                    $post['content']
                )
            );

            ?>

        </div>


        <!-- BACK TO BLOGS -->

        <div class="read-more-container">

            <a
                href="displaypost.php"
                class="read-more-btn"
            >
                ← Back to Blogs
            </a>

        </div>


        <!-- COMMENTS -->

        <hr>

        <h3 class="comments-title">
            Comments
        </h3>


        <?php

        $commentStmt = $conn->prepare("
            SELECT username, comment
            FROM comments
            WHERE post_id = ?
            ORDER BY created_at DESC
        ");

        $commentStmt->bind_param(
            "i",
            $post_id
        );

        $commentStmt->execute();

        $comments = $commentStmt->get_result();


        if ($comments->num_rows > 0) {

            while ($comment = $comments->fetch_assoc()) {

        ?>

                <div class="comment">

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $comment['username']
                        );
                        ?>

                    </strong>

                    <p>

                        <?php
                        echo nl2br(
                            htmlspecialchars(
                                $comment['comment']
                            )
                        );
                        ?>

                    </p>

                </div>

        <?php

            }

        } else {

            echo '<p class="no-comments">No comments yet.</p>';

        }

        $commentStmt->close();

        ?>


        <!-- ADD COMMENT -->

        <?php

        if (
            isset($_SESSION['user_id']) &&
            $_SESSION['user_role'] == "subscriber"
        ) {

        ?>

            <a
                href="addcomment.php?post_id=<?php echo $post_id; ?>"
                class="comment-btn"
            >
                Add Comment
            </a>

        <?php } ?>


    </article>

</div>


<?php
include("footer.php");
?>