<?php
/**
 * Product Details Page (product.php?id=...)
 * Displays full fragrance details, gallery thumbnails with crossfade,
 * size selector (30ml, 50ml, 100ml), key ingredients & olfactory pyramid,
 * expandable notes & ingredients accordion, add to cart, wishlist toggle,
 * customer reviews submission, and related products.
 */

// Load database and helpers BEFORE outputting HTML so header() redirects work without warnings
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch requested product and category name
$stmt = $pdo->prepare('
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.product_id = ?
');
$stmt->execute([$product_id]);
$product = $stmt->fetch();

// Handle new review submission (POST) BEFORE header.php prints HTML
if ($product && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!is_logged_in()) {
        set_flash('error', 'Please sign in to submit a fragrance review.');
        header('Location: ' . BASE_URL . '/login.php?redirect=' . urlencode('product.php?id=' . $product_id));
        exit;
    }

    $rating  = (int)($_POST['rating'] ?? 5);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5 || $comment === '') {
        set_flash('error', 'Please select a star rating and write a brief review.');
    } else {
        $ins = $pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)');
        $ins->execute([$product_id, (int)$_SESSION['user_id'], $rating, $comment]);
        set_flash('success', 'Thank you. Your review has been published.');
        header('Location: ' . BASE_URL . '/product.php?id=' . $product_id . '#reviews');
        exit;
    }
}

$page_title = $product ? $product['name'] : 'Fragrance Details';
$active_nav = 'shop';
require_once __DIR__ . '/includes/header.php';

if (!$product) {
    echo '<section class="section-pad"><div class="container" style="text-align:center;">';
    echo '<h1 style="font-size:2.2rem;margin-bottom:12px;">Fragrance Not Found</h1>';
    echo '<p style="color:var(--text-muted);margin-bottom:24px;">The perfume you requested could not be found in our archive.</p>';
    echo '<a href="' . BASE_URL . '/shop.php" class="btn btn-outline">RETURN TO SHOP</a>';
    echo '</div></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$rating_info  = get_product_rating($pdo, $product_id);
$wishlist_ids = get_user_wishlist_ids($pdo);
$is_wished    = in_array($product_id, $wishlist_ids, true);

// Fetch product reviews with reviewer name
$rev_stmt = $pdo->prepare('
    SELECT r.*, u.name AS author_name
    FROM reviews r
    JOIN users u ON r.user_id = u.user_id
    WHERE r.product_id = ?
    ORDER BY r.created_at DESC
');
$rev_stmt->execute([$product_id]);
$reviews = $rev_stmt->fetchAll();

// Fetch up to 4 related products from same category (or other products)
$rel_stmt = $pdo->prepare('
    SELECT p.*, COALESCE(ROUND(AVG(r.rating), 1), 4.9) AS avg_rating, COUNT(r.review_id) AS review_count
    FROM products p
    LEFT JOIN reviews r ON p.product_id = r.product_id
    WHERE p.product_id != ?
    GROUP BY p.product_id
    ORDER BY (p.category_id = ?) DESC, p.featured DESC
    LIMIT 4
');
$rel_stmt->execute([$product_id, (int)$product['category_id']]);
$related_products = $rel_stmt->fetchAll();

// Calculate prices for 30ml, 50ml, 100ml
$price_30  = calculate_size_price($product['price'], '30ml');
$price_50  = calculate_size_price($product['price'], '50ml');
$price_100 = calculate_size_price($product['price'], '100ml');

// Extract individual key ingredient notes from the product's notes string
$note_parts = array_filter(array_map('trim', explode('|', $product['notes'])));
$key_ingredients = [];
foreach ($note_parts as $part) {
    $clean = preg_replace('/^(Top|Heart|Base)\s*:\s*/i', '', $part);
    foreach (explode(',', $clean) as $ing) {
        $ing = trim($ing);
        if ($ing !== '' && !in_array($ing, $key_ingredients, true)) {
            $key_ingredients[] = $ing;
        }
    }
}

$main_image_url = asset_url($product['image']);
$gallery_images = [
    ['src' => $main_image_url, 'alt' => $product['name'] . ' primary bottle'],
    ['src' => BASE_URL . '/assets/images/hero-1.jpg', 'alt' => 'Parfumanto luxury silk presentation'],
    ['src' => BASE_URL . '/assets/images/split-flower.jpg', 'alt' => 'Botanical essence inspiration'],
];
?>

<section class="section-pad" style="padding-top:42px;">
    <div class="container">
        <!-- Breadcrumb -->
        <nav aria-label="Breadcrumb" style="font-size:0.74rem;letter-spacing:0.14em;text-transform:uppercase;color:var(--text-muted);margin-bottom:28px;">
            <a href="<?php echo BASE_URL; ?>/index.php">Home</a> &nbsp;/&nbsp;
            <a href="<?php echo BASE_URL; ?>/shop.php">Shop</a> &nbsp;/&nbsp;
            <span><?php echo e($product['name']); ?></span>
        </nav>

        <div class="product-detail-grid">
            <!-- Left: Gallery with Main Image + Thumbnails -->
            <div data-reveal="image">
                <div class="gallery-main">
                    <img id="productMainImg" src="<?php echo e($main_image_url); ?>" alt="<?php echo e($product['name']); ?>">
                </div>
                <div class="gallery-thumbs">
                    <?php foreach ($gallery_images as $idx => $img): ?>
                        <button type="button"
                                class="gallery-thumb <?php echo $idx === 0 ? 'is-active' : ''; ?>"
                                data-src="<?php echo e($img['src']); ?>"
                                aria-label="View <?php echo e($img['alt']); ?>">
                            <img src="<?php echo e($img['src']); ?>" alt="<?php echo e($img['alt']); ?>">
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Right: Details, Key Ingredients, Size Selector, Add to Cart & Notes -->
            <div data-reveal>
                <span class="eyebrow-label"><?php echo e($product['brand']); ?> &middot; <?php echo e($product['category_name']); ?></span>
                <h1 style="font-size:2.6rem;margin:8px 0 10px;"><?php echo e($product['name']); ?></h1>

                <div class="product-rating-line" style="margin-bottom:14px;">
                    <?php echo render_stars($rating_info['avg']); ?>
                    <span><?php echo e($rating_info['avg']); ?> (<?php echo (int)$rating_info['count']; ?> review<?php echo $rating_info['count'] === 1 ? '' : 's'; ?>)</span>
                </div>

                <div id="productDetailPrice" style="font-size:1.45rem;font-weight:500;margin-bottom:18px;">
                    <?php echo format_price($price_50); ?>
                </div>

                <p style="color:var(--text-muted);margin-bottom:20px;"><?php echo e($product['description']); ?></p>

                <!-- Key Ingredients Preview (helps shoppers choose their scent) -->
                <?php if (!empty($key_ingredients)): ?>
                    <div class="key-ingredients-box">
                        <span class="form-label" style="margin-bottom:8px;">KEY FRAGRANCE INGREDIENTS</span>
                        <div class="ingredient-pills">
                            <?php foreach ($key_ingredients as $ing): ?>
                                <span class="ingredient-pill"><?php echo e($ing); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Size Options -->
                <div>
                    <span class="form-label">SELECT BOTTLE SIZE</span>
                    <div class="size-options" role="group" aria-label="Bottle size">
                        <button type="button" class="size-btn" data-size="30ml" data-price="<?php echo $price_30; ?>">30 ML</button>
                        <button type="button" class="size-btn is-active" data-size="50ml" data-price="<?php echo $price_50; ?>">50 ML</button>
                        <button type="button" class="size-btn" data-size="100ml" data-price="<?php echo $price_100; ?>">100 ML</button>
                    </div>
                </div>

                <!-- Quantity + Add to Cart + Wishlist -->
                <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-bottom:26px;">
                    <input type="number" id="detailQtyInput" class="form-input" value="1" min="1" max="<?php echo max(1, (int)$product['stock']); ?>" style="width:78px;text-align:center;" aria-label="Quantity">

                    <?php if ((int)$product['stock'] > 0): ?>
                        <button type="button"
                                id="detailAddToCartBtn"
                                class="btn btn-burgundy add-to-cart-btn"
                                style="flex:1 1 175px;min-width:0;"
                                data-product-id="<?php echo $product_id; ?>"
                                data-size="50ml">
                            ADD TO CART
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline" disabled style="flex:1;opacity:0.55;">OUT OF STOCK</button>
                    <?php endif; ?>

                    <button type="button"
                            class="btn btn-outline wishlist-heart-btn <?php echo $is_wished ? 'is-wishlisted' : ''; ?>"
                            style="position:static;width:auto;height:auto;padding:12px 16px;"
                            data-product-id="<?php echo $product_id; ?>"
                            aria-label="Save to wishlist">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M12 20.5s-7.5-4.7-9.5-9.2C1 7.8 3.2 4.5 6.7 4.5c2 0 3.7 1.1 5.3 2.9 1.6-1.8 3.3-2.9 5.3-2.9 3.5 0 5.7 3.3 4.2 6.8-2 4.5-9.5 9.2-9.5 9.2z"/>
                        </svg>
                    </button>
                </div>

                <p style="font-size:0.78rem;letter-spacing:0.1em;text-transform:uppercase;color:var(--text-muted);margin-bottom:22px;">
                    Family: <strong><?php echo e($product['fragrance_type']); ?></strong> &nbsp;&middot;&nbsp;
                    Availability: <strong><?php echo (int)$product['stock'] > 0 ? (int)$product['stock'] . ' in boutique' : 'Sold out'; ?></strong>
                </p>

                <!-- Expandable Fragrance Notes, Ingredients & Details Accordion -->
                <div class="accordion">
                    <div class="accordion-item is-open">
                        <button type="button" class="accordion-trigger">
                            <span>OLFACTORY NOTES</span>
                            <span class="acc-symbol">&minus;</span>
                        </button>
                        <div class="accordion-panel">
                            <?php foreach ($note_parts as $part): ?>
                                <p style="margin-bottom:6px;font-size:0.9rem;"><?php echo e($part); ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <button type="button" class="accordion-trigger">
                            <span>INGREDIENTS &amp; FORMULATION</span>
                            <span class="acc-symbol">+</span>
                        </button>
                        <div class="accordion-panel">
                            <p style="font-size:0.9rem;color:var(--text-dark);margin-bottom:8px;">
                                <strong>Key Botanical &amp; Aromatic Extracts:</strong> <?php echo e(implode(', ', $key_ingredients)); ?>.
                            </p>
                            <p style="font-size:0.86rem;color:var(--text-muted);line-height:1.65;">
                                <strong>Full Ingredient List:</strong> Alcohol Denat. (Organic Grain Alcohol), Parfum (Fragrance), Aqua (Purified Water),
                                Limonene, Linalool, Citronellol, Geraniol, Coumarin, Benzyl Salicylate, Citral, Farnesol.
                                Formulated without parabens, phthalates, or synthetic dyes.
                            </p>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <button type="button" class="accordion-trigger">
                            <span>BOUTIQUE DELIVERY &amp; PACKAGING</span>
                            <span class="acc-symbol">+</span>
                        </button>
                        <div class="accordion-panel">
                            <p style="font-size:0.9rem;color:var(--text-muted);">
                                Every flacon arrives in our signature ivory presentation box with complimentary shipping over $50 and 14-day unopened returns.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================
             CUSTOMER REVIEWS SECTION
             ========================================================= -->
        <div id="reviews" style="margin-top:76px;padding-top:52px;border-top:1px solid var(--border-light);">
            <div class="section-heading-wrap" data-reveal>
                <span class="section-heading-line"></span>
                <h2 class="section-heading">CLIENT IMPRESSIONS</h2>
                <span class="section-heading-line"></span>
            </div>

            <div class="product-detail-grid" style="gap:36px;">
                <!-- Review List -->
                <div>
                    <?php if (empty($reviews)): ?>
                        <p style="color:var(--text-muted);font-style:italic;">Be the first to share your impression of <?php echo e($product['name']); ?>.</p>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <div class="luxury-card" style="margin-bottom:16px;padding:20px;">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                                    <strong><?php echo e($rev['author_name']); ?></strong>
                                    <span style="font-size:0.74rem;color:var(--text-muted);"><?php echo date('M j, Y', strtotime($rev['created_at'])); ?></span>
                                </div>
                                <div style="margin-bottom:8px;"><?php echo render_stars($rev['rating']); ?></div>
                                <p style="font-size:0.92rem;color:var(--text-dark);"><?php echo e($rev['comment']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Leave a Review Form -->
                <div class="luxury-card">
                    <h3 style="font-size:1.5rem;margin-bottom:6px;">Leave a Review</h3>
                    <p style="font-size:0.84rem;color:var(--text-muted);margin-bottom:16px;">Share how this fragrance wears on your skin.</p>
                    <?php if (is_logged_in()): ?>
                        <form action="<?php echo BASE_URL; ?>/product.php?id=<?php echo $product_id; ?>" method="POST" data-validate="true">
                            <input type="hidden" name="submit_review" value="1">
                            <input type="hidden" name="rating" id="reviewRatingInput" value="5">

                            <div class="form-group">
                                <span class="form-label">YOUR RATING</span>
                                <div class="star-picker" role="group" aria-label="Select star rating">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <button type="button" class="star-picker-btn" data-value="<?php echo $s; ?>" aria-label="<?php echo $s; ?> stars">&#9733;</button>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="reviewComment" class="form-label">YOUR IMPRESSION</label>
                                <textarea id="reviewComment" name="comment" rows="4" class="form-textarea" data-required="true" data-label="Review comment" placeholder="Notes, longevity, and mood..."></textarea>
                            </div>

                            <button type="submit" class="btn btn-burgundy">PUBLISH REVIEW</button>
                        </form>
                    <?php else: ?>
                        <p style="margin-bottom:16px;font-size:0.9rem;">Sign in to your Parfumanto account to write a verified review.</p>
                        <a href="<?php echo BASE_URL; ?>/login.php?redirect=<?php echo urlencode('product.php?id=' . $product_id); ?>" class="btn btn-outline">SIGN IN TO REVIEW</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- =========================================================
             RELATED PRODUCTS
             ========================================================= -->
        <div style="margin-top:76px;">
            <div class="section-heading-wrap" data-reveal>
                <span class="section-heading-line"></span>
                <h2 class="section-heading">YOU MAY ALSO ADMIRE</h2>
                <span class="section-heading-line"></span>
            </div>

            <div class="products-grid">
                <?php foreach ($related_products as $idx => $rel): ?>
                    <?php $rid = (int)$rel['product_id']; ?>
                    <article class="product-card" data-reveal data-delay="<?php echo $idx * 80; ?>">
                        <div class="product-card-media">
                            <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $rid; ?>">
                                <img src="<?php echo e(asset_url($rel['image'])); ?>" alt="<?php echo e($rel['name']); ?>" loading="lazy" decoding="async">
                            </a>
                        </div>
                        <div class="product-card-body">
                            <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $rid; ?>" class="product-card-title"><?php echo e($rel['name']); ?></a>
                            <span class="product-card-brand"><?php echo e($rel['brand']); ?></span>
                            <div class="product-rating-line">
                                <?php echo render_stars($rel['avg_rating']); ?>
                                <span><?php echo e($rel['avg_rating']); ?> (<?php echo (int)$rel['review_count']; ?>)</span>
                            </div>
                            <div class="product-card-price"><?php echo format_price($rel['price']); ?></div>
                            <div class="product-card-actions">
                                <button type="button" class="btn btn-outline btn-block add-to-cart-btn" data-product-id="<?php echo $rid; ?>" data-size="50ml">ADD TO CART</button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
