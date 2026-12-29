<?php
require_once __DIR__ . '/db.php';

$currentPage = basename($_SERVER['SCRIPT_NAME']);

function nav_link($page, $label, $currentPage) {
    $current = $page === $currentPage ? ' aria-current="page"' : '';
    echo '<li><a href="' . $page . '"' . $current . '>' . $label . '</a></li>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="google-site-verification" content="Ed1yOMnM3-h0c05t497hDidRtZONfIqMcFxZdgJ_Fus">
<title><?php echo isset($pageTitle) ? e($pageTitle) . ' | bLogify' : 'bLogify'; ?></title>
<link rel="stylesheet" href="allstyle.css?v=<?php echo filemtime(__DIR__ . '/allstyle.css'); ?>">
</head>
<body>

<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="site-header-inner">
        <a class="logo" href="displaypost.php">bLogify</a>

        <nav aria-label="Main">
            <ul>
                <?php
                nav_link('displaypost.php', 'Home', $currentPage);

                if (is_logged_in()) {
                    nav_link('dashboard.php', 'Dashboard', $currentPage);

                    if (has_role('author')) {
                        nav_link('createpost.php', 'Write', $currentPage);
                    }
                    if (has_role('admin')) {
                        nav_link('addcategory.php', 'Categories', $currentPage);
                    }

                    nav_link('logout.php', 'Log out', $currentPage);
                } else {
                    nav_link('login.php', 'Log in', $currentPage);
                    nav_link('register.php', 'Register', $currentPage);
                }
                ?>
            </ul>
        </nav>
    </div>
</header>

<main id="main">
<?php
if (isset($_SESSION['flash'])) {
    show_message($_SESSION['flash']['message'], $_SESSION['flash']['type']);
    unset($_SESSION['flash']);
}
?>
