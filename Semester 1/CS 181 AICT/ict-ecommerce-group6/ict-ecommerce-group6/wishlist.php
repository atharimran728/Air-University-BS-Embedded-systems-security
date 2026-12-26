<?php
/**
 * Customer Wishlist Page (wishlist.php)
 * Shows saved perfumes for the logged-in user with Add to Cart and Remove actions.
 */

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

require_login('wishlist.php');

$user_id = (int)$_SESSION['user_id'];

// Avoid serving a stale Terms page or other cached response at this account route.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$stmt = $pdo->prepare('
    SELECT p.*, c.name AS category_name,
           COALESCE(ROUND(AVG(r.rating), 1), 4.9) AS avg_rating,
           COUNT(r.review_id) AS review_count
    FROM wishlist w
    JOIN products p ON w.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN reviews r ON p.product_id = r.product_id
    WHERE w.user_id = ?
    GROUP BY p.product_id
    ORDER BY w.added_at DESC
');
$stmt->execute([$user_id]);
$items = $stmt->fetchAll();

$page_title = 'Wishlist';
$active_nav = 'shop';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-2.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">SAVED CURATION</span>
        <h1>My Wishlist</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php if (empty($items)): ?>
            <div class="luxury-card" style="text-align:center;padding:52px 24px;">
                <h2 style="font-size:1.7rem;margin-bottom:10px;">Your Wishlist is Empty</h2>
                <p style="color:var(--text-muted);margin-bottom:22px;">Tap the heart on any fragrance to save it for later.</p>
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-burgundy">EXPLORE COLLECTION</a>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($items as $idx => $product): ?>
                    <?php $pid = (int)$product['product_id']; ?>
                    <article class="product-card" data-reveal data-delay="<?php echo $idx * 90; ?>">
                        <div class="product-card-media">
                            <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $pid; ?>">
                                <img src="<?php echo e(asset_url($product['image'])); ?>" alt="<?php echo e($product['name']); ?>">
                            </a>
                            <button type="button" class="wishlist-heart-btn is-wishlisted" data-product-id="<?php echo $pid; ?>" aria-label="Remove from wishlist">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path d="M12 20.5s-7.5-4.7-9.5-9.2C1 7.8 3.2 4.5 6.7 4.5c2 0 3.7 1.1 5.3 2.9 1.6-1.8 3.3-2.9 5.3-2.9 3.5 0 5.7 3.3 4.2 6.8-2 4.5-9.5 9.2-9.5 9.2z"/>
                                </svg>
                            </button>
                        </div>
                        <div class="product-card-body">
                            <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $pid; ?>" class="product-card-title"><?php echo e($product['name']); ?></a>
                            <span class="product-card-brand"><?php echo e($product['brand']); ?></span>
                            <div class="product-rating-line">
                                <?php echo render_stars($product['avg_rating']); ?>
                                <span><?php echo e($product['avg_rating']); ?> (<?php echo (int)$product['review_count']; ?>)</span>
                            </div>
                            <div class="product-card-price"><?php echo format_price($product['price']); ?></div>
                            <div class="product-card-actions">
                                <button type="button" class="btn btn-outline btn-block add-to-cart-btn" data-product-id="<?php echo $pid; ?>" data-size="50ml">
                                    ADD TO CART
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php
/**
 * Customer Wishlist Page (wishlist.php)
 * Shows saved perfumes for the logged-in user with Add to Cart and Remove actions.
 */

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

require_login('wishlist.php');

$user_id = (int)$_SESSION['user_id'];

// Avoid serving a stale Terms page or other cached response at this account route.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$stmt = $pdo->prepare('
    SELECT p.*, c.name AS category_name,
           COALESCE(ROUND(AVG(r.rating), 1), 4.9) AS avg_rating,
           COUNT(r.review_id) AS review_count
    FROM wishlist w
    JOIN products p ON w.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN reviews r ON p.product_id = r.product_id
    WHERE w.user_id = ?
    GROUP BY p.product_id
    ORDER BY w.added_at DESC
');
$stmt->execute([$user_id]);
$items = $stmt->fetchAll();

$page_title = 'Wishlist';
$active_nav = 'shop';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-2.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">SAVED CURATION</span>
        <h1>My Wishlist</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php if (empty($items)): ?>
            <div class="luxury-card" style="text-align:center;padding:52px 24px;">
                <h2 style="font-size:1.7rem;margin-bottom:10px;">Your Wishlist is Empty</h2>
                <p style="color:var(--text-muted);margin-bottom:22px;">Tap the heart on any fragrance to save it for later.</p>
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-burgundy">EXPLORE COLLECTION</a>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($items as $idx => $product): ?>
                    <?php $pid = (int)$product['product_id']; ?>
                    <article class="product-card" data-reveal data-delay="<?php echo $idx * 90; ?>">
                        <div class="product-card-media">
                            <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $pid; ?>">
                                <img src="<?php echo e(asset_url($product['image'])); ?>" alt="<?php echo e($product['name']); ?>">
                            </a>
                            <button type="button" class="wishlist-heart-btn is-wishlisted" data-product-id="<?php echo $pid; ?>" aria-label="Remove from wishlist">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path d="M12 20.5s-7.5-4.7-9.5-9.2C1 7.8 3.2 4.5 6.7 4.5c2 0 3.7 1.1 5.3 2.9 1.6-1.8 3.3-2.9 5.3-2.9 3.5 0 5.7 3.3 4.2 6.8-2 4.5-9.5 9.2-9.5 9.2z"/>
                                </svg>
                            </button>
                        </div>
                        <div class="product-card-body">
                            <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $pid; ?>" class="product-card-title"><?php echo e($product['name']); ?></a>
                            <span class="product-card-brand"><?php echo e($product['brand']); ?></span>
                            <div class="product-rating-line">
                                <?php echo render_stars($product['avg_rating']); ?>
                                <span><?php echo e($product['avg_rating']); ?> (<?php echo (int)$product['review_count']; ?>)</span>
                            </div>
                            <div class="product-card-price"><?php echo format_price($product['price']); ?></div>
                            <div class="product-card-actions">
                                <button type="button" class="btn btn-outline btn-block add-to-cart-btn" data-product-id="<?php echo $pid; ?>" data-size="50ml">
                                    ADD TO CART
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
