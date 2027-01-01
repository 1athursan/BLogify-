<?php
require_once __DIR__ . '/db.php';

$currentPage = basename($_SERVER['SCRIPT_NAME']);

function nav_link($page, $label, $currentPage, $class = '') {
    $current = $page === $currentPage ? ' aria-current="page"' : '';
    $class = $class ? ' class="' . $class . '"' : '';
    echo '<li><a href="' . $page . '"' . $class . $current . '>' . $label . '</a></li>';
}

function asset($file) {
    return $file . '?v=' . filemtime(__DIR__ . '/' . $file);
}

$searchText = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#191b45">
<meta name="google-site-verification" content="Ed1yOMnM3-h0c05t497hDidRtZONfIqMcFxZdgJ_Fus">
<title><?php echo isset($pageTitle) ? e($pageTitle) . ' | bLogify' : 'bLogify'; ?></title>
<link rel="preload" href="fonts/StickNoBills.ttf" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="<?php echo asset('allstyle.css'); ?>">
<script>
document.documentElement.classList.add('js');

// Covers arrive one after another, except when the browser is already
// animating from the previous page.
if ('onpagereveal' in window) {
    addEventListener('pagereveal', function (event) {
        if (!event.viewTransition) {
            document.documentElement.classList.add('arriving');
        }
    });
} else {
    document.documentElement.classList.add('arriving');
}
</script>
<script src="<?php echo asset('app.js'); ?>" defer></script>
</head>
<body>

<a class="skip-link" href="#main">Skip to content</a>

<div class="toasts" id="toasts">
<?php
if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $undoPost = (int)($flash['undo_post'] ?? 0);
    ?>
    <div class="toast toast-<?php echo e($flash['type']); ?>" role="<?php echo $flash['type'] === 'error' ? 'alert' : 'status'; ?>">
        <?php if ($undoPost) { ?>
            <span class="ring" aria-hidden="true">
                <svg viewBox="0 0 36 36"><circle class="track" cx="18" cy="18" r="15"/><circle class="time" cx="18" cy="18" r="15"/></svg>
                <span class="seconds">10</span>
            </span>
        <?php } ?>
        <p><?php echo e($flash['message']); ?></p>
        <?php if ($undoPost) { ?>
            <form method="POST" action="undo_remove.php">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="post_id" value="<?php echo $undoPost; ?>">
                <button type="submit" class="toast-action">Undo</button>
            </form>
        <?php } else { ?>
            <button type="button" class="toast-close" aria-label="Dismiss message">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        <?php } ?>
    </div>
    <?php
}
?>
</div>

<header class="site-header">
    <a class="logo" href="displaypost.php">bLogify</a>

    <form class="search<?php echo $searchText !== '' ? ' open' : ''; ?>" action="displaypost.php" role="search">
        <label class="sr-only" for="q">Search posts</label>
        <input type="search" name="q" id="q" value="<?php echo e($searchText); ?>" maxlength="100" placeholder="Search posts">
        <button type="submit" aria-label="Search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.500 15.500L21 21"/></svg>
        </button>
    </form>

    <nav aria-label="Main">
        <ul>
            <?php
            nav_link('displaypost.php', 'Home', $currentPage);

            if (is_logged_in()) {
                nav_link('dashboard.php', 'Dashboard', $currentPage);

                if (has_role('admin')) {
                    nav_link('addcategory.php', 'Categories', $currentPage);
                }

                nav_link('logout.php', 'Log out', $currentPage);

                if (has_role('author')) {
                    nav_link('createpost.php', 'Write', $currentPage, 'nav-main');
                }
            } else {
                nav_link('login.php', 'Log in', $currentPage);
                nav_link('register.php', 'Register', $currentPage, 'nav-main');
            }
            ?>
        </ul>
    </nav>
</header>

<main id="main">
