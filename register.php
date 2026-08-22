<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

include "db.php";
include "allheader.php";

$message = "";
$messageType = "";

if (isset($_POST['submit'])) {

    csrf_verify();

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $role = $_POST['role'];

    if ($password != $confirm_password) {

        $message = "Passwords do not match.";
        $messageType = "error";

    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email=?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {

            $message = "Email already exists.";
            $messageType = "error";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO users
                (name,email,password,role)
                VALUES(?,?,?,?)
            ");

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $hashedPassword,
                $role
            );

            if ($stmt->execute()) {

                $message = "Registration successful! You can now login.";
                $messageType = "success";

            } else {

                $message = "Registration failed.";
                $messageType = "error";

            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<h2 style="text-align:center;margin-top:30px;">
Create Account
</h2>

<?php if(!empty($message)){ ?>

<div class="<?php echo $messageType; ?>">
    <?php echo htmlspecialchars($message); ?>
</div>

<?php } ?>

<form method="POST">

<?php echo csrf_field(); ?>

<label>Full Name</label>

<input
type="text"
name="name"
placeholder="Enter your full name"
required>

<label>Email Address</label>

<input
type="email"
name="email"
placeholder="Enter your email"
required>

<label>Password</label>

<div class="password-wrapper">
    <input
    type="password"
    name="password"
    id="password"
    placeholder="Create a password"
    required>
    <span class="toggle-password" onclick="togglePassword('password', this)">Show</span>
</div>

<label>Confirm Password</label>

<div class="password-wrapper">
    <input
    type="password"
    name="confirm_password"
    id="confirm_password"
    placeholder="Confirm your password"
    required>
    <span class="toggle-password" onclick="togglePassword('confirm_password', this)">Show</span>
</div>

<label>Confirm Password</label>

<input
type="password"
name="confirm_password"
placeholder="Confirm your password"
required>

<label>Role</label>

<select name="role">

<option value="subscriber">
Subscriber
</option>

<option value="author">
Author
</option>

</select>

<input
class="btn"
type="submit"
name="submit"
value="Create Account">

</form>

<p style="text-align:center;margin-top:20px;">

Already have an account?

<a href="login.php">
Login Here
</a>

</p>

<?php
include("footer.php");
?>