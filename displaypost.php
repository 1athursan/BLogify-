<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include("db.php");
include("allheader.php");

$sql = "
SELECT
    posts.*,
    users.name AS author_name,
    categories.name AS category_name
FROM posts
LEFT JOIN users ON posts.author_id = users.id
LEFT JOIN categories ON posts.category_id = categories.id
ORDER BY posts.created_at DESC
";

$result = mysqli_query($conn, $sql);

if(!$result){
    die("Error : ".$conn->error);
}
?>

<h1 style="text-align:center;margin-bottom:30px;">
Latest Blog Posts
</h1>

<div class="dashboard">

<?php while($row=mysqli_fetch_assoc($result)){ ?>

<div class="card">

<?php

$image = "image/no-image.png";

if (!empty($row['image']) && file_exists("image/" . $row['image'])) {
    $image = "image/" . $row['image'];
}

?>

<img
src="<?php echo $image; ?>"
alt="Blog Image">

<h2>
<?php echo htmlspecialchars($row['title']); ?>
</h2>

<p>

<strong>Author :</strong>

<?php echo htmlspecialchars($row['author_name']); ?>

</p>

<p>

<strong>Category :</strong>

<?php echo htmlspecialchars($row['category_name']); ?>

</p>

<p>

<?php
echo nl2br(
htmlspecialchars(
substr($row['content'],0,250)
));
?>

...

</p>

<?php
if(isset($_SESSION['user_id'])){

    if(
        $_SESSION['user_role']=="author"
        &&
        $_SESSION['user_id']==$row['author_id']
    ){
?>

<a
class="btn"
href="updatepost.php?post_id=<?php echo $row['id']; ?>">
Edit
</a>

<form
method="POST"
action="remove_post.php"
class="inline-form"
onsubmit="return confirm('Delete this post?')">
    <input type="hidden" name="post_id" value="<?php echo $row['id']; ?>">
    <?php echo csrf_field(); ?>
    <button type="submit" class="btn btn-danger">Delete</button>
</form>

<?php
    }

    if($_SESSION['user_role']=="subscriber"){
?>

<a
class="btn"
href="addcomment.php?post_id=<?php echo $row['id']; ?>">
Comment
</a>

<?php
    }
}
?>

<hr>

<h3>Comments</h3>

<?php

$stmt=$conn->prepare("
SELECT username,comment
FROM comments
WHERE post_id=?
ORDER BY created_at DESC
");

$stmt->bind_param("i",$row['id']);
$stmt->execute();

$comments=$stmt->get_result();

if($comments->num_rows>0){

while($comment=$comments->fetch_assoc()){

echo "

<div style='margin-bottom:12px;'>

<strong>

".htmlspecialchars($comment['username'])."

</strong>

<br>

".nl2br(htmlspecialchars($comment['comment']))."

</div>

";

}

}else{

echo "<p>No comments yet.</p>";

}

$stmt->close();

?>

</div>

<?php } ?>

</div>

<?php
include("footer.php");
?>