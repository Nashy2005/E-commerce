<?php
startSession();
$cart_count  = cartCount();
$current_user = getCurrentUser();
$categories  = getCategories();
$current_page = basename($_SERVER['PHP_SELF']);
$current_cat  = $_GET['cat'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Sapad – Home & Living' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/Style.css?v=<?= filemtime('css/Style.css') ?>">
</head>
<body>

<div class="announcement-bar">
    <marquee behavior="scroll" direction="left" scrollamount="3">
        ✦ FREE SHIPPING on orders over $49 &nbsp;&nbsp;|&nbsp;&nbsp; Summer Sale – Up to 70% OFF &nbsp;&nbsp;|&nbsp;&nbsp; New arrivals every week &nbsp;&nbsp;|&nbsp;&nbsp; 30-Day Easy Returns ✦
    </marquee>
</div>

<header class="site-header">
    <div class="header-inner">
        <a href="index.php" class="logo">
            <span class="logo-mark">S</span>
            <span class="logo-text">Sapad – Home & Living</span>
        </a>

        <div class="search-bar">
            <form action="search.php" method="GET">
                <input type="text" name="q" placeholder="Search furniture, décor, and more…"
                       value="<?= sanitize($_GET['q'] ?? '') ?>">
                <button type="submit" aria-label="Search">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                </button>
            </form>
        </div>

        <div class="header-actions">
            <?php if ($current_user): ?>
            <a href="account.php" class="action-btn" title="My Account">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span><?= sanitize($current_user['first_name']) ?></span>
            </a>
            <?php else: ?>
            <a href="login.php" class="action-btn" title="Sign In">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Sign In</span>
            </a>
            <?php endif; ?>

            <a href="wishlist.php" class="action-btn" title="Wishlist">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                <span>Wishlist</span>
            </a>

            <a href="cart.php" class="action-btn cart-btn" title="Cart">
                <span class="cart-icon-wrap">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <span class="cart-badge" id="cart-badge" <?= $cart_count == 0 ? 'style="display:none"' : '' ?>><?= $cart_count ?></span>
                </span>
                <span>Cart</span>
            </a>
        </div>
    </div>

    <nav class="category-nav">
        <div class="nav-inner">
            <a href="index.php" class="nav-link <?= !$current_cat && $current_page === 'index.php' ? 'active' : '' ?>">All</a>
            <?php foreach ($categories as $cat):
                $active = ($current_cat === $cat['slug']) ? 'active' : '';
            ?>
            <a href="index.php?cat=<?= urlencode($cat['slug']) ?>" class="nav-link <?= $active ?>">
                <?= sanitize($cat['name']) ?>
            </a>
            <?php endforeach; ?>
            <a href="index.php?sale=1" class="nav-link sale-link <?= isset($_GET['sale']) ? 'active' : '' ?>">Sale 🔥</a>
        </div>
    </nav>
</header>

<!-- Toast Notification -->
<div id="site-toast" class="toast" aria-live="polite"></div>