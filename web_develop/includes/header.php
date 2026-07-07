<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - <?php echo $page_title ?? 'Home'; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/style.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <div class="nav-brand">
                    <a href="<?php echo SITE_URL; ?>/index.php"><img src="<?php echo SITE_URL; ?>/background.png" alt="Logo" style="height: 1.5em; width: 1.5em; object-fit: cover; vertical-align: middle; margin-right: 5px; border-radius: 50%; transition: transform 0.3s ease;"> Bookstore</a>
                </div>
                <ul class="nav-menu">
                    <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/books.php">Books</a></li>

                    <?php if (isLoggedIn()): ?>
                    <?php
                    // Gabatee notifications keessaa ergaa dubbisamee hin dhumne lakkaawi
                    $notifications_count = getUserNotificationCount($_SESSION['user_id']);

                    // Admin ykn Seller yoo ta'e, ajajoota 'pending' ta'an dabalataan itti herreemi
                    if (isAdmin() || isSeller()) {
                        $notifications_count += getPendingOrderCount();
                    }
                    ?>
                    <?php if (isAdmin() || isSeller()): ?>
                        <li style="position: relative;">
                            <a href="<?php echo SITE_URL; ?>/notifications.php" class="notification-link" title="Notifications">
                                <i class="fas fa-bell" style="font-size: 1.15rem;"></i>
                                <?php if (isset($notifications_count) && $notifications_count > 0): ?>
                                    <span class="notification-badge"><?php echo $notifications_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="dropdown">
                            <a href="javascript:void(0)" class="dropbtn" style="background: #e67e22; color: white !important; border-radius: 4px; padding: 3px 7px;">DASHBOARD
                                <i class="fas fa-caret-down" style="color: inherit;"></i>
                            </a>
                            <div class="dropdown-content">
                                <a href="<?php echo SITE_URL; ?>/admin/dashboard.php">Admin Home</a>
                                <a href="<?php echo SITE_URL; ?>/profile.php">Profile</a>
                                <a href="<?php echo SITE_URL; ?>/add-book.php">Add Book</a>
                                <a href="<?php echo SITE_URL; ?>/admin/add-admin.php">Add Admin</a>
                                <a href="<?php echo SITE_URL; ?>/admin/manage-books.php">Manage Books</a>
                                <a href="<?php echo SITE_URL; ?>/cart.php">Cart 🛒</a>
                                <a href="<?php echo SITE_URL; ?>/logout.php" style="color: #ef4444 !important; font-weight: bold;">Logout</a>
                            </div>
                        </li>
                    <?php else: ?>
                        <li style="position: relative;">
                            <a href="<?php echo SITE_URL; ?>/notifications.php" class="notification-link" title="Notifications">
                                <i class="fas fa-bell" style="font-size: 1.15rem;"></i>
                                <?php if (isset($notifications_count) && $notifications_count > 0): ?>
                                    <span class="notification-badge"><?php echo $notifications_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="dropdown">
                            <a href="javascript:void(0)" class="dropbtn">
                                <i class="fas fa-user-circle"></i> Account
                                <i class="fas fa-caret-down"></i>
                            </a>
                            <div class="dropdown-content">
                                <a href="<?php echo SITE_URL; ?>/my-books.php">My Library</a>
                                <a href="<?php echo SITE_URL; ?>/profile.php">Profile</a>
                                <a href="<?php echo SITE_URL; ?>/cart.php">Cart 🛒</a>
                                <a href="<?php echo SITE_URL; ?>/logout.php" style="color: #e74c3c !important; font-weight: bold;">Logout</a>
                            </div>
                        </li>
                    <?php endif; ?>
                    <?php else: ?>
                   <li><a href="<?php echo SITE_URL; ?>/login.php">Login</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/register.php">Register</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/about.php">About</a></li>
                    <?php endif; ?>

                    <?php if (isset($page_title) && !in_array($page_title, ['Home', 'Add Book'])): ?>
                        <li style="display: flex; align-items: center; margin-left: 10px;">
                            <form action="<?php echo SITE_URL; ?>/books.php" method="GET" style="display: flex;">
                                <input type="text" name="search" placeholder="Search..." style="height: 36px; padding: 0 12px; border: none; border-radius: 8px 0 0 8px; width: 180px; font-size: 0.9rem; background: white; color: #333;">
                                <button type="submit" style="height: 36px; padding: 0 12px; background: #e74c3c; color: white; border: none; border-radius: 0 8px 8px 0; cursor: pointer; font-size: 0.9rem;">🔍</button>
                            </form>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>
    <main>