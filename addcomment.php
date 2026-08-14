<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include "db.php";
include "allheader.php";

// Only subscribers can comment
if ($_SESSION['user_role'] != "subscriber") {
    header("Location: displaypost.php");
    exit();
}

if (!isset($_GET['post_id'])) {
    die("Invalid Post.");
}

$post_id = (int)$_GET['post_id'];

// Check whether post exists
$stmt = $conn->prepare("SELECT id FROM posts WHERE id=?");
$stmt->bind_param("i",$post_id);
$stmt->execute();

$post = $stmt->get_result();

if($post->num_rows==0){
    die("Post not found.");
}

$message="";
$messageType="";

if(isset($_POST['submit'])){

    csrf_verify();

    $comment=trim($_POST['comment']);

    if(empty($comment)){

        $message="Comment cannot be empty.";
        $messageType="error";

    }else{

        $stmt=$conn->prepare("
            INSERT INTO comments
            (post_id,username,email,comment)
            VALUES(?,?,?,?)
        ");

        $stmt->bind_param(
            "isss",
            $post_id,
            $_SESSION['user_name'],
            $_SESSION['user_email'],
            $comment
        );

        if($stmt->execute()){

            $message="Comment added successfully!";
            $messageType="success";

        }else{

            $message="Failed to add comment.";
            $messageType="error";

        }

        $stmt->close();
    }

}
?>

<h2 style="text-align:center;">Add Comment</h2>

<?php
if(!empty($message)){
    echo "<div class='$messageType'>$message</div>";
}
?>

<form method="POST">

<?php echo csrf_field(); ?>

<label>Your Comment</label>

<textarea
name="comment"
rows="8"
placeholder="Write your comment..."
required></textarea>

<input
class="btn"
type="submit"
name="submit"
value="Post Comment">

</form>

<p style="text-align:center;">
<a class="btn" href="displaypost.php">
← Back to Posts
</a>
</p>

<?php
include("footer.php");
?>