<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include "db.php";
include "allheader.php";

if ($_SESSION['user_role'] != "admin") {
    header("Location: dashboard.php");
    exit();
}

$message = "";
$messageType = "";

if (isset($_POST['submit'])) {

    csrf_verify();

    $name = trim($_POST['name']);

    if (empty($name)) {

        $message = "Category name cannot be empty.";
        $messageType = "error";

    } else {

        $check = $conn->prepare("SELECT id FROM categories WHERE name=?");
        $check->bind_param("s",$name);
        $check->execute();
        $check->store_result();

        if($check->num_rows>0){

            $message="Category already exists.";
            $messageType="error";

        }else{

            $stmt=$conn->prepare("INSERT INTO categories(name) VALUES(?)");
            $stmt->bind_param("s",$name);

            if($stmt->execute()){

                $message="Category added successfully!";
                $messageType="success";

            }else{

                $message="Something went wrong.";
                $messageType="error";

            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<h2 style="text-align:center;">Add Category</h2>

<?php
if(!empty($message)){
    echo "<div class='$messageType'>$message</div>";
}
?>

<form method="POST">

<?php echo csrf_field(); ?>

<label>Category Name</label>

<input
type="text"
name="name"
placeholder="Enter Category Name"
required>

<input
class="btn"
type="submit"
name="submit"
value="Add Category">

</form>

<p style="text-align:center;">
<a class="btn" href="dashboard.php">← Back to Dashboard</a>
</p>

<?php
include("footer.php");
?>