<?php
require_once "db.php";

// Set when someone follows "Log in to comment" on a post
$return_post = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;
$destination = $return_post > 0 ? "singlepost.php?post_id=$return_post#comments" : "dashboard.php";

if (is_logged_in()) {
    redirect($destination);
}

$message = "";
$email = "";

if (isset($_POST['submit'])) {

    csrf_verify();

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $ip = visitor_ip();

    if (too_many_login_attempts($conn, $email, $ip)) {

        $message = "Too many failed attempts. Wait " . LOGIN_WINDOW_MINUTES . " minutes, then try again.";

    } else {

        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $loginSuccess = false;

        if (!$user) {

            // Do the same work as for a real account, so that response
            // time doesn't reveal which emails are registered.
            password_hash($password, PASSWORD_DEFAULT);

        } elseif (password_get_info($user['password'])['algo'] !== null) {

            $loginSuccess = password_verify($password, $user['password']);

        } elseif (hash_equals($user['password'], $password)) {

            // Old account still stored as plain text: convert it to a hash.
            // Never reached for hashed passwords, so a leaked hash can't be
            // used to log in.
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->bind_param("si", $newHash, $user['id']);
            $update->execute();
            $update->close();

            $loginSuccess = true;
        }

        if ($loginSuccess) {

            clear_failed_logins($conn, $email, $ip);
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];

            redirect($destination);
        }

        record_failed_login($conn, $email, $ip);
        $message = "Email or password is incorrect.";
    }
}

$pageTitle = "Log in";
include "allheader.php";
?>

<div class="spread cover-0">

<div class="cover" data-size="short">
    <h1 class="cover-title">Log in</h1>
    <p>New to bLogify? <a href="register.php">Create an account</a></p>
</div>

<div class="page">

<?php show_message($message, "error"); ?>

<form method="POST">

    <?php echo csrf_field(); ?>

    <label for="email">Email address</label>
    <input type="email" name="email" id="email" value="<?php echo e($email); ?>" autocomplete="email" required>

    <label for="password">Password</label>
    <div class="password-wrapper">
        <input type="password" name="password" id="password" autocomplete="current-password" required>
        <button type="button" class="toggle-password" aria-controls="password" aria-label="Show password">Show</button>
    </div>

    <button class="btn" type="submit" name="submit" value="1">Log in</button>

</form>

</div>

</div>

<?php include "footer.php"; ?>
