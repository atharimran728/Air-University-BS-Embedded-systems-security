<?php
/**
 * Home Page (index.php)
 * Matches the luxury editorial layout of the PARFUMANTO design reference.
 * Features:
 *  - Split Hero section with 3-slide slow fade image slider
 *  - Cream Trust Strip (4 features with inline SVG icons)
 *  - Best Sellers (4 featured products loaded from MySQL)
 *  - Split "More than a fragrance." brand story section
 *  - Cream Newsletter subscription strip
 */

$page_title = 'Home';
$active_nav = 'home';
require_once __DIR__ . '/includes/header.php';

// Fetch 4 featured products along with their average rating and review count
$stmt = $pdo->query('
    SELECT p.*, c.name AS category_name,
           COALESCE(ROUND(AVG(r.rating), 1), 4.9) AS avg_rating,
           COUNT(r.review_id) AS review_count
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN reviews r ON p.product_id = r.product_id
    WHERE p.featured = 1
    GROUP BY p.product_id
    ORDER BY p.product_id ASC
    LIMIT 4
');
$featured_products = $stmt->fetchAll();

// Fetch logged-in user's wishlist IDs so heart buttons reflect saved state
$wishlist_ids = get_user_wishlist_ids($pdo);
?>

<!-- =========================================================
     1. HERO SPLIT SECTION (Left Burgundy / Right Silk Slider)
     ========================================================= -->
<section class="hero-section">
    <div class="hero-grid">
        <div class="hero-content">
            <span class="hero-brand-label">PARFUMANTO</span>
            <h1 class="hero-title">
                Fragrance
                <em>that stays with you</em>
            </h1>
            <div class="hero-rule" aria-hidden="true"></div>
            <p class="hero-desc">
                Discover a curated collection of the world&rsquo;s finest perfumes.
            </p>
            <div class="hero-cta-wrap">
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-ivory">
                    EXPLORE COLLECTION &rarr;
                </a>
            </div>
        </div>

        <div class="hero-media" aria-label="Featured fragrance gallery">
            <div class="hero-slide is-active" aria-hidden="false">
                <img src="<?php echo BASE_URL; ?>/assets/images/hero-1.jpg" alt="Parfumanto signature amber flacon on champagne silk with white camellia" fetchpriority="high">
            </div>
            <div class="hero-slide" aria-hidden="true">
                <img src="<?php echo BASE_URL; ?>/assets/images/hero-2.jpg" alt="Smoked amber perfume bottle on warm silk and travertine stone" decoding="async">
            </div>
            <div class="hero-slide" aria-hidden="true">
                <img src="<?php echo BASE_URL; ?>/assets/images/split-flower.jpg" alt="Luminous white peony resting against deep burgundy silk" decoding="async">
            </div>

            <div class="hero-slider-dots" role="group" aria-label="Hero slides">
                <button type="button" class="hero-dot is-active" aria-label="Show slide 1" aria-pressed="true"></button>
                <button type="button" class="hero-dot" aria-label="Show slide 2" aria-pressed="false"></button>
                <button type="button" class="hero-dot" aria-label="Show slide 3" aria-pressed="false"></button>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     2. CREAM TRUST STRIP (4 Features with Thin Dividers)
     ========================================================= -->
<section class="trust-strip" aria-label="Boutique guarantees">
    <div class="container">
        <div class="trust-grid">
            <div class="trust-item" data-reveal data-delay="0">
                <svg class="trust-icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                    <rect x="2" y="6" width="13" height="11"></rect>
                    <path d="M15 9h4l3 3v5h-7V9z"></path>
                    <circle cx="6.5" cy="18.5" r="1.5"></circle>
                    <circle cx="18.5" cy="18.5" r="1.5"></circle>
                </svg>
                <div class="trust-text">
                    <h4>FREE SHIPPING</h4>
                    <p>on orders over $50</p>
                </div>
            </div>

            <div class="trust-item" data-reveal data-delay="100">
                <svg class="trust-icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                    <path d="M12 3l8 3.5v5.5c0 4.8-3.4 8.2-8 9.5-4.6-1.3-8-4.7-8-9.5V6.5L12 3z"></path>
                    <path d="M9 12l2 2 4-4"></path>
                </svg>
                <div class="trust-text">
                    <h4>100% AUTHENTIC</h4>
                    <p>products</p>
                </div>
            </div>

            <div class="trust-item" data-reveal data-delay="200">
                <svg class="trust-icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                    <path d="M6 4h12l4 5-10 11L2 9l4-5z"></path>
                    <path d="M2 9h20"></path>
                    <path d="M12 20L8.5 9 12 4l3.5 5L12 20z"></path>
                </svg>
                <div class="trust-text">
                    <h4>PREMIUM QUALITY</h4>
                    <p>fragrances</p>
                </div>
            </div>

            <div class="trust-item" data-reveal data-delay="300">
                <svg class="trust-icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                    <path d="M4 12a8 8 0 0 1 13.7-5.6L20 8.5"></path>
                    <path d="M20 4v4.5h-4.5"></path>
                    <path d="M20 12a8 8 0 0 1-13.7 5.6L4 15.5"></path>
                    <path d="M4 20v-4.5h4.5"></path>
                </svg>
                <div class="trust-text">
                    <h4>EASY RETURNS</h4>
                    <p>within 14 days</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     3. BEST SELLERS (4 Featured Product Cards from Database)
     ========================================================= -->
<section class="section-pad">
    <div class="container">
        <div class="section-heading-wrap" data-reveal>
            <span class="section-heading-line" aria-hidden="true"></span>
            <h2 class="section-heading">BEST SELLERS</h2>
            <span class="section-heading-line" aria-hidden="true"></span>
        </div>

        <div class="products-grid">
            <?php foreach ($featured_products as $index => $product): ?>
                <?php
                    $pid          = (int)$product['product_id'];
                    $is_wished    = in_array($pid, $wishlist_ids, true);
                    $delay        = $index * 110;
                    $review_count = (int)$product['review_count'];
                ?>
                <article class="product-card" data-reveal data-delay="<?php echo $delay; ?>">
                    <div class="product-card-media">
                        <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $pid; ?>">
                            <img src="<?php echo e(asset_url($product['image'])); ?>" alt="<?php echo e($product['name'] . ' by ' . $product['brand']); ?>" loading="lazy" decoding="async">
                        </a>
                        <button type="button"
                                class="wishlist-heart-btn <?php echo $is_wished ? 'is-wishlisted' : ''; ?>"
                                data-product-id="<?php echo $pid; ?>"
                                aria-label="Save <?php echo e($product['name']); ?> to wishlist">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M12 20.5s-7.5-4.7-9.5-9.2C1 7.8 3.2 4.5 6.7 4.5c2 0 3.7 1.1 5.3 2.9 1.6-1.8 3.3-2.9 5.3-2.9 3.5 0 5.7 3.3 4.2 6.8-2 4.5-9.5 9.2-9.5 9.2z"/>
                            </svg>
                        </button>
                    </div>

                    <div class="product-card-body">
                        <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $pid; ?>" class="product-card-title">
                            <?php echo e($product['name']); ?>
                        </a>
                        <span class="product-card-brand"><?php echo e($product['brand']); ?> &middot; <?php echo e($product['fragrance_type']); ?></span>
                        <span class="product-card-notes"><?php echo e(preg_replace('/^(Top|Heart|Base)\s*:\s*/i', '', explode('|', $product['notes'])[0] ?? '')); ?></span>

                        <div class="product-rating-line">
                            <?php echo render_stars($product['avg_rating']); ?>
                            <span><?php echo e($product['avg_rating']); ?> (<?php echo $review_count; ?>)</span>
                        </div>

                        <div class="product-card-price"><?php echo format_price($product['price']); ?></div>

                        <div class="product-card-actions">
                            <button type="button"
                                    class="btn btn-outline btn-block add-to-cart-btn"
                                    data-product-id="<?php echo $pid; ?>"
                                    data-size="50ml">
                                ADD TO CART
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- =========================================================
     4. SPLIT "MORE THAN A FRAGRANCE." SECTION
     ========================================================= -->
<section class="split-feature">
    <div class="split-grid">
        <div class="split-content" data-reveal>
            <span class="eyebrow-label">PARFUMANTO</span>
            <h2>More than a fragrance.</h2>
            <p>
                A curated space for those who appreciate beauty in the details,
                elegance in simplicity, and luxury in every moment.
            </p>
            <a href="<?php echo BASE_URL; ?>/about.php" class="btn btn-ivory">ABOUT US &rarr;</a>
        </div>
        <div class="split-media" data-reveal="image">
            <img src="<?php echo BASE_URL; ?>/assets/images/split-flower.jpg" alt="Ivory floral bloom resting on deep burgundy silk" loading="lazy" decoding="async">
        </div>
    </div>
</section>

<!-- =========================================================
     5. CREAM NEWSLETTER STRIP
     ========================================================= -->
<section class="newsletter-strip">
    <div class="container">
        <div class="newsletter-inner" data-reveal>
            <div class="newsletter-copy">
                <span class="eyebrow-label">STAY IN TOUCH</span>
                <h3>Be the first to know about new arrivals and exclusive offers.</h3>
            </div>
            <div>
                <form id="newsletterForm" class="newsletter-form" novalidate>
                    <input type="email" name="email" placeholder="Your email address" aria-label="Your email address" autocomplete="email" aria-describedby="newsletterMessage" required>
                    <button type="submit" class="btn btn-burgundy">SUBSCRIBE</button>
                </form>
                <p id="newsletterMessage" role="status" aria-live="polite" aria-atomic="true" style="margin-top:8px;font-size:0.82rem;"></p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
