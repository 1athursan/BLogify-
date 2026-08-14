<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("db.php");
include("allheader.php");

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
?>

<p style="text-align:center;">
Role :
<strong><?php echo ucfirst(htmlspecialchars($user_role)); ?></strong>
</p>

<div style="text-align:center; margin:25px 0;">

<?php if($user_role=="author"){ ?>

<a class="btn" href="createpost.php">Create New Blog</a>

<?php } ?>

<a class="btn" href="displaypost.php">View Blogs</a>

<a class="btn btn-danger" href="logout.php">Logout</a>

</div>

<hr>

<?php

if($user_role=="author"){

    echo "<h2>My Blogs</h2>";

    $stmt=$conn->prepare("
        SELECT *
        FROM posts
        WHERE author_id=?
        ORDER BY created_at DESC
    ");

    $stmt->bind_param("i",$user_id);
    $stmt->execute();

    $result=$stmt->get_result();

    if($result->num_rows>0){

        echo "<div class='dashboard'>";

        while($row=$result->fetch_assoc()){

            echo "

            <div class='card'>";

            if(!empty($row['image'])){

                echo "<img
                src='image/".$row['image']."'
                alt='Blog Image'>";

            }

            echo "

            <h2>".htmlspecialchars($row['title'])."</h2>

            <p>".

            nl2br(
            htmlspecialchars(
            substr($row['content'],0,180)
            ))

            ."...</p>

            <a
            class='btn'
            href='updatepost.php?post_id=".$row['id']."'>
            Edit
            </a>

             <form
            method='POST'
            action='remove_post.php'
            class='inline-form'
            onsubmit=\"return confirm('Delete this post?')\">
                <input type='hidden' name='post_id' value='".$row['id']."'>
                ".csrf_field()."
                <button type='submit' class='btn btn-danger'>Delete</button>
            </form>

            </div>";

        }

        echo "</div>";

    }else{

        echo "<p>No blog posts found.</p>";

    }

    $stmt->close();

}else if($user_role=="subscriber"){

    echo "

    <div class='card'>

    <h2>Browse Blogs</h2>

    <p>
    Read blogs and leave comments.
    </p>

    <a
    class='btn'
    href='displaypost.php'>
    View Blogs
    </a>

    </div>";

}else{

    echo "

    <div class='card'>

    <h2>Admin Panel</h2>

    <p>
    Manage blog categories.
    </p>

    <a
    class='btn'
    href='addcategory.php'>
    Manage Categories
    </a>

    </div>";

}

include("footer.php");
?>
