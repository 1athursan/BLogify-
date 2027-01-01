<?php
require_once "db.php";

if (is_logged_in()) {
    redirect("dashboard.php");
}

const MIN_PASSWORD_LENGTH = 8;

// Admin accounts are never created from this public form.
$roles = [
    'subscriber' => 'Read and comment',
    'author'     => 'Write posts',
];

$message = "";
$name = "";
$email = "";
$role = "subscriber";

if (isset($_POST['submit'])) {

    csrf_verify();

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $role = $_POST['role'] ?? "";

    if ($name === "" || mb_strlen($name) > 100) {

        $message = "Enter a name of up to 100 characters.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {

        $message = "Enter a valid email address.";

    } elseif (mb_strlen($password) < MIN_PASSWORD_LENGTH) {

        $message = "Use a password of at least " . MIN_PASSWORD_LENGTH . " characters.";

    } elseif ($password !== $confirm_password) {

        $message = "The passwords don't match.";

    } elseif (!is_string($role) || !isset($roles[$role])) {

        $message = "Choose how you'll use bLogify.";

    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($exists) {

            $message = "That email already has an account. Log in instead.";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
            $stmt->execute();
            $stmt->close();

            flash("Account created. You can log in now.");
            redirect("login.php");
        }
    }
}

$pageTitle = "Create an account";
include "allheader.php";
?>

<div class="spread cover-1">

<div class="cover" data-size="short">
    <h1 class="cover-title">Create an account</h1>
    <p>Already have one? <a href="login.php">Log in</a></p>
</div>

<div class="page">

<?php show_message($message, "error"); ?>

<form method="POST">

    <?php echo csrf_field(); ?>

    <label for="name">Full name</label>
    <input type="text" name="name" id="name" value="<?php echo e($name); ?>" maxlength="100" autocomplete="name" required>

    <label for="email">Email address</label>
    <input type="email" name="email" id="email" value="<?php echo e($email); ?>" maxlength="150" autocomplete="email" required>

    <label for="password">Password</label>
    <p class="hint" id="password-hint">At least <?php echo MIN_PASSWORD_LENGTH; ?> characters.</p>
    <div class="password-wrapper">
        <input type="password" name="password" id="password" minlength="<?php echo MIN_PASSWORD_LENGTH; ?>" aria-describedby="password-hint" autocomplete="new-password" required>
        <button type="button" class="toggle-password" aria-controls="password" aria-label="Show password">Show</button>
    </div>

    <label for="confirm_password">Confirm password</label>
    <div class="password-wrapper">
        <input type="password" name="confirm_password" id="confirm_password" autocomplete="new-password" required>
        <button type="button" class="toggle-password" aria-controls="confirm_password" aria-label="Show password">Show</button>
    </div>

    <fieldset>
        <legend>What do you want to do?</legend>
        <?php foreach ($roles as $value => $label) { ?>
            <label class="choice">
                <input type="radio" name="role" value="<?php echo $value; ?>" <?php echo $role === $value ? 'checked' : ''; ?> required>
                <?php echo $label; ?>
            </label>
        <?php } ?>
    </fieldset>

    <button class="btn" type="submit" name="submit" value="1">Create account</button>

</form>

</div>

</div>

<?php include "footer.php"; ?>
