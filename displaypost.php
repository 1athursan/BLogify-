<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include("db.php");
include("allheader.php");


/*
|--------------------------------------------------------------------------
| Get all blog posts
|--------------------------------------------------------------------------
*/

$sql = "
SELECT
    posts.*,
    users.name AS author_name,
    categories.name AS category_name
FROM posts
LEFT JOIN users
    ON posts.author_id = users.id
LEFT JOIN categories
    ON posts.category_id = categories.id
ORDER BY posts.created_at DESC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error : " . $conn->error);
}

?>

<div class="blog-feed">

    <h1 class="blog-feed-title">
        Latest Blog Posts
    </h1>


    <?php while ($row = mysqli_fetch_assoc($result)) { ?>


        <?php

        /*
        |--------------------------------------------------------------------------
        | Blog image
        |--------------------------------------------------------------------------
        */

        $blogImage = "";

        if (
            !empty($row['image']) &&
            file_exists("image/" . $row['image'])
        ) {
            $blogImage = "image/" . $row['image'];
        }


        /*
        |--------------------------------------------------------------------------
        | Blog content preview
        |--------------------------------------------------------------------------
        */

        $content = $row['content'];

        if (strlen($content) > 400) {

            $preview = substr($content, 0, 400) . "...";

        } else {

            $preview = $content;

        }

        ?>


        <article class="blog-post">


            <!-- AUTHOR AND DATE -->

            <div class="post-author">

                <div class="author-details">

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $row['author_name']
                        );
                        ?>

                    </strong>

                    <span>

                        <?php
                        echo htmlspecialchars(
                            $row['created_at']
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

            <h2 class="post-title">

                <?php
                echo htmlspecialchars(
                    $row['title']
                );
                ?>

            </h2>


            <!-- CATEGORY -->

            <?php if (!empty($row['category_name'])) { ?>

                <div class="post-category">

                    <?php
                    echo htmlspecialchars(
                        $row['category_name']
                    );
                    ?>

                </div>

            <?php } ?>


            <!-- CONTENT PREVIEW -->

            <div class="post-content">

                <?php

                echo nl2br(
                    htmlspecialchars(
                        $preview
                    )
                );

                ?>

            </div>


            <!-- READ MORE -->

            <?php if (strlen($content) > 400) { ?>

                <div class="read-more-container">

                    <a
                        href="singlepost.php?post_id=<?php echo $row['id']; ?>"
                        class="read-more-btn"
                    >
                        Read More
                    </a>

                </div>

            <?php } ?>


            <!-- AUTHOR ACTIONS -->

            <?php

            if (isset($_SESSION['user_id'])) {

                if (
                    $_SESSION['user_role'] == "author"
                    &&
                    $_SESSION['user_id'] == $row['author_id']
                ) {

            ?>

                    <div class="post-actions">

                        <a
                            href="updatepost.php?post_id=<?php echo $row['id']; ?>"
                            class="btn"
                        >
                            Edit
                        </a>


                        <form
                            method="POST"
                            action="remove_post.php"
                            class="inline-form"
                            onsubmit="return confirm('Delete this post?')"
                        >

                            <input
                                type="hidden"
                                name="post_id"
                                value="<?php echo $row['id']; ?>"
                            >

                            <?php echo csrf_field(); ?>

                            <button
                                type="submit"
                                class="btn btn-danger"
                            >
                                Delete
                            </button>

                        </form>

                    </div>

            <?php

                }

            }

            ?>


            <!-- COMMENTS -->

            <hr>

            <h3 class="comments-title">
                Comments
            </h3>


            <?php

            $stmt = $conn->prepare("
                SELECT username, comment
                FROM comments
                WHERE post_id = ?
                ORDER BY created_at DESC
            ");

            $stmt->bind_param(
                "i",
                $row['id']
            );

            $stmt->execute();

            $comments = $stmt->get_result();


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

            $stmt->close();

            ?>


            <!-- COMMENT BUTTON -->

            <?php

            if (
                isset($_SESSION['user_id']) &&
                $_SESSION['user_role'] == "subscriber"
            ) {

            ?>

                <a
                    href="addcomment.php?post_id=<?php echo $row['id']; ?>"
                    class="comment-btn"
                >
                    Add Comment
                </a>

            <?php } ?>


        </article>

    <?php } ?>

</div>


<?php
include("footer.php");
?>