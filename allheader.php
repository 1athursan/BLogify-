<?php

if (session_status() == PHP_SESSION_NONE) {

    $sessionPath = __DIR__ . '/sessions';

    if (!is_dir($sessionPath)) {
        mkdir($sessionPath, 0755, true);
    }

    session_save_path($sessionPath);

    session_start();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>bLogify</title>

<link
    rel="stylesheet"
    href="allstyle.css?v=<?php echo filemtime('allstyle.css'); ?>"
>

</head>

<body>


<header class="mainheader">


    <!-- LOGO -->

    <div class="logo">

        <a href="displaypost.php">
            bLogify
        </a>

    </div>


    <!-- NAVIGATION -->

    <nav>

        <ul>

            <li>
                <a href="displaypost.php">
                    Home
                </a>
            </li>


            <?php if (isset($_SESSION['user_id'])) { ?>


                <li>
                    <a href="dashboard.php">
                        Dashboard
                    </a>
                </li>


                <?php if ($_SESSION['user_role'] == "author") { ?>

                    <li>
                        <a href="createpost.php">
                            Create Post
                        </a>
                    </li>

                <?php } ?>


                <?php if ($_SESSION['user_role'] == "admin") { ?>

                    <li>
                        <a href="addcategory.php">
                            Categories
                        </a>
                    </li>

                <?php } ?>


                <li>
                    <a href="logout.php">
                        Logout
                    </a>
                </li>


            <?php } else { ?>


                <li>
                    <a href="login.php">
                        Login
                    </a>
                </li>


                <li>
                    <a href="register.php">
                        Register
                    </a>
                </li>


            <?php } ?>

        </ul>

    </nav>


</header>


<div class="container">