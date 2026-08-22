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

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare(
        "SELECT id, name, email, password, role
         FROM users
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {

    // Password is already hashed
    $loginSuccess = true;

} elseif ($password === $user['password']) {

    // Old account has a plain-text password.
    // Convert it to a secure hash.
    $newHash = password_hash($password, PASSWORD_DEFAULT);

    $update = $conn->prepare(
        "UPDATE users SET password = ? WHERE id = ?"
    );

    $update->bind_param("si", $newHash, $user['id']);
    $update->execute();
    $update->close();

    $loginSuccess = true;

} else {

    $loginSuccess = false;
}


if ($loginSuccess) {

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];

    header("Location: dashboard.php");
    exit();

} else {

    $message = "Incorrect password.";
    $messageType = "error";
}

    } else {

        $message = "Email not found.";
        $messageType = "error";

    }

    $stmt->close();
}
?>

<h2 style="text-align:center;margin-top:30px;">
Login
</h2>

<?php if(!empty($message)){ ?>

<div class="<?php echo $messageType; ?>">
    <?php echo htmlspecialchars($message); ?>
</div>

<?php } ?>

<form method="POST">

    <?php echo csrf_field(); ?>

    <label>Email Address</label>

    <input
        type="email"
        name="email"
        placeholder="Enter your email"
        autocomplete="email"
        required>

    <label>Password</label>

    <div class="password-wrapper">
        <input
            type="password"
            name="password"
            id="password"
            placeholder="Enter your password"
            autocomplete="current-password"
            required>
        <span class="toggle-password" onclick="togglePassword('password', this)">Show</span>
    </div>

    <input
        class="btn"
        type="submit"
        name="submit"
        value="Login">

</form>

<p style="text-align:center;margin-top:20px;">
Don't have an account?
<a href="register.php">Register Here</a>
</p>

<?php include("footer.php"); ?>