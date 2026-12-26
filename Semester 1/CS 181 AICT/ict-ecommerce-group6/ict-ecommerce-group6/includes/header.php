<?php
/**
 * Shared Header Template (includes/header.php)
 * Included on every page for consistent branding, navigation, search overlay, and cart drawer.
 *
 * Expected optional variables before including:
 * - $page_title (string): Page <title>
 * - $active_nav (string): 'home' | 'shop' | 'brands' | 'about' | 'journal' | 'contact'
 */

require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/functions.php';

$page_title = isset($page_title) ? $page_title . ' | PARFUMANTO' : 'PARFUMANTO — Luxury Perfumery';
$active_nav = $active_nav ?? '';
$cart_count = get_session_cart_count();
$wishlist_count = count(get_user_wishlist_ids($pdo));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?></title>

    <!-- Google Fonts: Cormorant Garamond (editorial serif) & Jost (light uppercase sans) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">

    <!-- Single Shared Stylesheet -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/style.css?v=<?php echo filemtime(__DIR__ . '/../css/style.css'); ?>">
</head>
<body class="page-fade-in" data-base-url="<?php echo BASE_URL; ?>" data-logged-in="<?php echo is_logged_in() ? '1' : '0'; ?>">

    <a class="skip-to-content" href="#mainContent">Skip to content</a>

    <!-- =========================================================
         FIXED SITE HEADER (Announcement Bar + Cream Navbar)
         ========================================================= -->
    <header class="site-header" id="siteHeader">
        <!-- 1. Thin Dark Burgundy Announcement Bar (stays visible; height does not change on scroll) -->
        <div class="announcement-bar" id="announcementBar">
            <div class="container announcement-inner">
                <div class="announcement-spacer" aria-hidden="true"></div>
                <div class="announcement-center">
                    <span class="hairline-h" aria-hidden="true"></span>
                    <span class="announcement-text">FREE SHIPPING ON ORDERS OVER $50</span>
                    <span class="hairline-h" aria-hidden="true"></span>
                </div>
                <div class="announcement-actions">
                    <button type="button" class="utility-btn" id="openSearchBtn" aria-label="Open search">
                        <span>SEARCH</span>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <line x1="16.5" y1="16.5" x2="21" y2="21"></line>
                        </svg>
                    </button>

                    <a href="<?php echo BASE_URL; ?>/wishlist.php?v=wishlist" class="utility-btn" title="My Wishlist" aria-label="View wishlist">
                        <span>WISHLIST<?php echo is_logged_in() ? ' (<span id="headerWishlistCount">' . (int)$wishlist_count . '</span>)' : ''; ?></span>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="M12 20.5s-7.5-4.7-9.5-9.2C1 7.8 3.2 4.5 6.7 4.5c2 0 3.7 1.1 5.3 2.9 1.6-1.8 3.3-2.9 5.3-2.9 3.5 0 5.7 3.3 4.2 6.8-2 4.5-9.5 9.2-9.5 9.2z"/>
                        </svg>
                    </a>

                    <?php if (is_logged_in()): ?>
                        <a href="<?php echo BASE_URL; ?>/account.php" class="utility-btn" title="My Account">
                            <span><?php echo is_admin() ? 'ADMIN' : 'ACCOUNT'; ?></span>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="12" cy="8" r="4"></circle>
                                <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"></path>
                            </svg>
                        </a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/login.php" class="utility-btn" title="Sign In">
                            <span>ACCOUNT</span>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="12" cy="8" r="4"></circle>
                                <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"></path>
                            </svg>
                        </a>
                    <?php endif; ?>

                    <button type="button" class="utility-btn" id="openCartBtn" aria-label="Open shopping bag">
                        <span>CART (<span id="headerCartCount"><?php echo (int)$cart_count; ?></span>)</span>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="M6 7h12l1 13H5L6 7z"></path>
                            <path d="M9 7V5a3 3 0 0 1 6 0v2"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Cream Main Navbar -->
        <nav class="main-navbar" aria-label="Main navigation">
            <div class="container navbar-inner">
                <!-- Mobile Hamburger Button -->
                <button type="button" class="hamburger-btn" id="mobileMenuOpen" aria-label="Open menu" aria-expanded="false">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <!-- Left Navigation Links (Desktop) -->
                <ul class="nav-group nav-left">
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>/index.php" class="nav-link <?php echo $active_nav === 'home' ? 'active' : ''; ?>"<?php echo $active_nav === 'home' ? ' aria-current="page"' : ''; ?>>HOME</a>
                    </li>
                    <li class="nav-item has-dropdown">
                        <a href="<?php echo BASE_URL; ?>/shop.php" class="nav-link <?php echo $active_nav === 'shop' ? 'active' : ''; ?>"<?php echo $active_nav === 'shop' ? ' aria-current="page"' : ''; ?>>
                            SHOP <span class="caret" aria-hidden="true">&#9662;</span>
                        </a>
                        <div class="nav-dropdown">
                            <a href="<?php echo BASE_URL; ?>/shop.php">All Fragrances</a>
                            <a href="<?php echo BASE_URL; ?>/shop.php?category=1">Women</a>
                            <a href="<?php echo BASE_URL; ?>/shop.php?category=2">Men</a>
                            <a href="<?php echo BASE_URL; ?>/shop.php?category=3">Unisex</a>
                            <a href="<?php echo BASE_URL; ?>/wishlist.php">My Wishlist</a>
                            <a href="<?php echo BASE_URL; ?>/orders.php">My Orders</a>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>/shop.php#brands" class="nav-link <?php echo $active_nav === 'brands' ? 'active' : ''; ?>"<?php echo $active_nav === 'brands' ? ' aria-current="page"' : ''; ?>>BRANDS</a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>/about.php" class="nav-link <?php echo $active_nav === 'about' ? 'active' : ''; ?>"<?php echo $active_nav === 'about' ? ' aria-current="page"' : ''; ?>>ABOUT</a>
                    </li>
                </ul>

                <!-- Centred PARFUMANTO Logo (Intertwined PP Monogram + Wordmark) -->
                <a href="<?php echo BASE_URL; ?>/index.php" class="brand-logo" aria-label="PARFUMANTO Home">
                    <svg class="brand-monogram" viewBox="0 0 44 34" width="34" height="26" fill="none" aria-hidden="true">
                        <path d="M12 29V6h7c4 0 6.5 2 6.5 5.5S23 17 19 17h-7" stroke="currentColor" stroke-width="1.35"/>
                        <path d="M21 29V6h7c4 0 6.5 2 6.5 5.5S32 17 28 17h-7" stroke="currentColor" stroke-width="1.35"/>
                        <line x1="9" y1="29" x2="15" y2="29" stroke="currentColor" stroke-width="1.1"/>
                        <line x1="18" y1="29" x2="24" y2="29" stroke="currentColor" stroke-width="1.1"/>
                    </svg>
                    <span class="brand-wordmark">PARFUMANTO</span>
                </a>

                <!-- Right Navigation Links (Desktop) -->
                <ul class="nav-group nav-right">
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>/orders.php" class="nav-link <?php echo $active_nav === 'orders' ? 'active' : ''; ?>"<?php echo $active_nav === 'orders' ? ' aria-current="page"' : ''; ?>>ORDERS</a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>/journal.php" class="nav-link <?php echo $active_nav === 'journal' ? 'active' : ''; ?>"<?php echo $active_nav === 'journal' ? ' aria-current="page"' : ''; ?>>JOURNAL</a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>/contact.php" class="nav-link <?php echo $active_nav === 'contact' ? 'active' : ''; ?>"<?php echo $active_nav === 'contact' ? ' aria-current="page"' : ''; ?>>CONTACT</a>
                    </li>
                    <?php if (is_admin()): ?>
                        <li class="nav-item">
                            <a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="nav-link">ADMIN</a>
                        </li>
                    <?php endif; ?>
                </ul>

                <!-- Mobile Right Cart Icon -->
                <button type="button" class="mobile-cart-btn" id="mobileCartBtn" aria-label="Open bag">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M6 7h12l1 13H5L6 7z"></path>
                        <path d="M9 7V5a3 3 0 0 1 6 0v2"></path>
                    </svg>
                    <span class="mobile-cart-badge" id="mobileCartCount"><?php echo (int)$cart_count; ?></span>
                </button>
            </div>
        </nav>
    </header>
    <div class="header-spacer" id="headerSpacer" aria-hidden="true"></div>

    <!-- =========================================================
         FULL-WIDTH SEARCH OVERLAY
         ========================================================= -->
    <div class="search-overlay" id="searchOverlay" aria-hidden="true">
        <div class="container search-overlay-inner">
            <div class="search-overlay-top">
                <span class="eyebrow-label">SEARCH THE COLLECTION</span>
                <button type="button" class="icon-close-btn" id="closeSearchBtn" aria-label="Close search">&times;</button>
            </div>
            <form action="<?php echo BASE_URL; ?>/shop.php" method="GET" class="search-overlay-form" autocomplete="off">
                <input type="text" name="search" id="overlaySearchInput" placeholder="Search by perfume name, house, or note..." aria-label="Search perfumes">
                <button type="submit" class="btn btn-outline">SEARCH</button>
            </form>
            <div class="search-suggestions" id="overlaySearchResults"></div>
        </div>
    </div>

    <!-- =========================================================
         MOBILE SLIDE-IN NAVIGATION DRAWER
         ========================================================= -->
    <div class="drawer-backdrop" id="drawerBackdrop"></div>
    <aside class="mobile-drawer" id="mobileDrawer" aria-label="Mobile menu" aria-hidden="true">
        <div class="mobile-drawer-head">
            <span class="brand-wordmark-sm">PARFUMANTO</span>
            <button type="button" class="icon-close-btn" id="mobileMenuClose" aria-label="Close menu">&times;</button>
        </div>
        <nav class="mobile-drawer-links" aria-label="Mobile navigation">
            <a href="<?php echo BASE_URL; ?>/index.php"<?php echo $active_nav === 'home' ? ' aria-current="page"' : ''; ?>>Home</a>
            <a href="<?php echo BASE_URL; ?>/shop.php"<?php echo $active_nav === 'shop' && !in_array($_GET['category'] ?? '', ['1', '2', '3'], true) ? ' aria-current="page"' : ''; ?>>Shop All</a>
            <a href="<?php echo BASE_URL; ?>/shop.php?category=1"<?php echo $active_nav === 'shop' && ($_GET['category'] ?? '') === '1' ? ' aria-current="page"' : ''; ?>>Women</a>
            <a href="<?php echo BASE_URL; ?>/shop.php?category=2"<?php echo $active_nav === 'shop' && ($_GET['category'] ?? '') === '2' ? ' aria-current="page"' : ''; ?>>Men</a>
            <a href="<?php echo BASE_URL; ?>/shop.php?category=3"<?php echo $active_nav === 'shop' && ($_GET['category'] ?? '') === '3' ? ' aria-current="page"' : ''; ?>>Unisex</a>
            <a href="<?php echo BASE_URL; ?>/about.php"<?php echo $active_nav === 'about' ? ' aria-current="page"' : ''; ?>>About Us</a>
            <a href="<?php echo BASE_URL; ?>/journal.php"<?php echo $active_nav === 'journal' ? ' aria-current="page"' : ''; ?>>Journal</a>
            <a href="<?php echo BASE_URL; ?>/contact.php"<?php echo $active_nav === 'contact' ? ' aria-current="page"' : ''; ?>>Contact</a>
            <a href="<?php echo BASE_URL; ?>/wishlist.php">Wishlist</a>
            <a href="<?php echo BASE_URL; ?>/orders.php"<?php echo $active_nav === 'orders' ? ' aria-current="page"' : ''; ?>>My Orders</a>
            <?php if (is_logged_in()): ?>
                <a href="<?php echo BASE_URL; ?>/account.php">My Account</a>
                <?php if (is_admin()): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/dashboard.php">Admin Panel</a>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>/logout.php">Sign Out</a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/login.php">Sign In / Register</a>
            <?php endif; ?>
        </nav>
    </aside>

    <!-- =========================================================
         SLIDE-OUT CART DRAWER (Right)
         ========================================================= -->
    <aside class="cart-drawer" id="cartDrawer" aria-label="Shopping Bag" aria-hidden="true">
        <div class="cart-drawer-header">
            <h3>YOUR BAG</h3>
            <button type="button" class="icon-close-btn" id="closeCartBtn" aria-label="Close shopping bag">&times;</button>
        </div>
        <div class="cart-shipping-note" id="cartShippingNote">
            Complimentary shipping on orders over $50.
        </div>
        <div class="cart-drawer-body" id="cartDrawerBody">
            <!-- Populated dynamically by js/cart.js -->
        </div>
        <div class="cart-drawer-footer" id="cartDrawerFooter">
            <div class="cart-subtotal-row">
                <span>SUBTOTAL</span>
                <strong id="cartDrawerSubtotal">$0.00</strong>
            </div>
            <p class="cart-tax-note">Complimentary gift wrapping included at checkout.</p>
            <div class="cart-drawer-actions">
                <a href="<?php echo BASE_URL; ?>/checkout.php" class="btn btn-burgundy btn-block" id="drawerCheckoutBtn">PROCEED TO CHECKOUT &rarr;</a>
                <a href="<?php echo BASE_URL; ?>/cart.php" class="btn btn-outline btn-block">VIEW FULL BAG</a>
            </div>
        </div>
    </aside>

    <!-- Toast Notification Container -->
    <div class="toast-container" id="toastContainer" aria-live="polite"></div>

    <!-- Server Flash Messages -->
    <?php display_flash(); ?>

    <main id="mainContent" tabindex="-1">
