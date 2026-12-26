<?php
/**
 * Shop Collection Page (shop.php)
 * Displays all fragrances from MySQL with:
 *  - Category filter, Brand filter, Fragrance-type filter, Price range filter
 *  - Keyword search box & live search suggestions
 *  - Sorting (Newest, Price Low-High, Price High-Low)
 *  - Active filter tags & curated Brands section
 */

$page_title = 'Shop Collection';
$active_nav = 'shop';
require_once __DIR__ . '/includes/header.php';

// Read filter parameters safely from GET query string
$category_id    = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$brand          = trim($_GET['brand'] ?? '');
$fragrance_type = trim($_GET['type'] ?? '');
$max_price      = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : 0;
$search         = trim($_GET['search'] ?? '');
$sort           = $_GET['sort'] ?? 'newest';

// Fetch filter dropdown options from database
$categories      = $pdo->query('SELECT * FROM categories ORDER BY category_id ASC')->fetchAll();
$brands_list     = $pdo->query('SELECT DISTINCT brand FROM products ORDER BY brand ASC')->fetchAll(PDO::FETCH_COLUMN);
$types_list      = $pdo->query('SELECT DISTINCT fragrance_type FROM products ORDER BY fragrance_type ASC')->fetchAll(PDO::FETCH_COLUMN);

// Build dynamic SQL WHERE clauses using prepared statement parameters
$where  = [];
$params = [];

if ($category_id > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $category_id;
}
if ($brand !== '') {
    $where[]  = 'p.brand = ?';
    $params[] = $brand;
}
if ($fragrance_type !== '') {
    $where[]  = 'p.fragrance_type = ?';
    $params[] = $fragrance_type;
}
if ($max_price > 0) {
    $where[]  = 'p.price <= ?';
    $params[] = $max_price;
}
if ($search !== '') {
    $where[]  = '(p.name LIKE ? OR p.brand LIKE ? OR p.notes LIKE ? OR p.fragrance_type LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql_where = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Sort order whitelist
switch ($sort) {
    case 'price_asc':
        $order_by = 'p.price ASC';
        break;
    case 'price_desc':
        $order_by = 'p.price DESC';
        break;
    default:
        $order_by = 'p.created_at DESC, p.product_id DESC';
        break;
}

$sql = "
    SELECT p.*, c.name AS category_name,
           COALESCE(ROUND(AVG(r.rating), 1), 4.9) AS avg_rating,
           COUNT(r.review_id) AS review_count
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN reviews r ON p.product_id = r.product_id
    {$sql_where}
    GROUP BY p.product_id
    ORDER BY {$order_by}
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$wishlist_ids = get_user_wishlist_ids($pdo);
?>

<!-- Page Title Banner -->
<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-2.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">HAUTE PARFUMERIE</span>
        <h1>The Fragrance Collection</h1>
        <p>Rare botanicals, luminous florals, and warm resinous woods curated from the world&rsquo;s most revered houses.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <div class="shop-layout">
            <!-- =====================================================
                 FILTER SIDEBAR
                 ===================================================== -->
            <aside class="shop-sidebar" aria-label="Filter fragrances">
                <form action="<?php echo BASE_URL; ?>/shop.php" method="GET" id="shopFilterForm">
                    <!-- Search -->
                    <div class="filter-group">
                        <h4>SEARCH</h4>
                        <input type="text" name="search" class="form-input" value="<?php echo e($search); ?>" placeholder="Name, brand, or note...">
                    </div>

                    <!-- Category -->
                    <div class="filter-group">
                        <h4>COLLECTION</h4>
                        <div class="filter-list">
                            <label>
                                <input type="radio" name="category" value="0" <?php echo $category_id === 0 ? 'checked' : ''; ?>>
                                All Collections
                            </label>
                            <?php foreach ($categories as $cat): ?>
                                <label>
                                    <input type="radio" name="category" value="<?php echo (int)$cat['category_id']; ?>" <?php echo $category_id === (int)$cat['category_id'] ? 'checked' : ''; ?>>
                                    <?php echo e($cat['name']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Brand -->
                    <div class="filter-group">
                        <h4>PERFUME HOUSE</h4>
                        <select name="brand" class="form-select">
                            <option value="">All Houses</option>
                            <?php foreach ($brands_list as $b): ?>
                                <option value="<?php echo e($b); ?>" <?php echo $brand === $b ? 'selected' : ''; ?>>
                                    <?php echo e($b); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Fragrance Type -->
                    <div class="filter-group">
                        <h4>FRAGRANCE FAMILY</h4>
                        <select name="type" class="form-select">
                            <option value="">All Families</option>
                            <?php foreach ($types_list as $t): ?>
                                <option value="<?php echo e($t); ?>" <?php echo $fragrance_type === $t ? 'selected' : ''; ?>>
                                    <?php echo e($t); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Price Filter -->
                    <div class="filter-group">
                        <h4>MAXIMUM PRICE</h4>
                        <select name="max_price" class="form-select">
                            <option value="">Any Price</option>
                            <option value="160" <?php echo $max_price == 160 ? 'selected' : ''; ?>>Up to $160</option>
                            <option value="200" <?php echo $max_price == 200 ? 'selected' : ''; ?>>Up to $200</option>
                            <option value="250" <?php echo $max_price == 250 ? 'selected' : ''; ?>>Up to $250</option>
                            <option value="350" <?php echo $max_price == 350 ? 'selected' : ''; ?>>Up to $350</option>
                        </select>
                    </div>

                    <input type="hidden" name="sort" value="<?php echo e($sort); ?>">

                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <button type="submit" class="btn btn-burgundy btn-block">APPLY FILTERS</button>
                        <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-outline btn-block">RESET ALL</a>
                    </div>
                </form>
            </aside>

            <!-- =====================================================
                 PRODUCTS GRID & SORT TOOLBAR
                 ===================================================== -->
            <div>
                <div class="shop-toolbar">
                    <span class="shop-results-count">
                        Showing <?php echo count($products); ?> fragrance<?php echo count($products) === 1 ? '' : 's'; ?>
                    </span>

                    <form action="<?php echo BASE_URL; ?>/shop.php" method="GET" class="shop-controls-row">
                        <!-- Preserve current filters when changing sort -->
                        <input type="hidden" name="category" value="<?php echo (int)$category_id; ?>">
                        <input type="hidden" name="brand" value="<?php echo e($brand); ?>">
                        <input type="hidden" name="type" value="<?php echo e($fragrance_type); ?>">
                        <input type="hidden" name="max_price" value="<?php echo $max_price > 0 ? e($max_price) : ''; ?>">
                        <input type="hidden" name="search" value="<?php echo e($search); ?>">

                        <label for="sortSelect" class="eyebrow-label" style="white-space:nowrap;">SORT BY</label>
                        <select name="sort" id="sortSelect" class="form-select" style="width:auto;" onchange="this.form.submit()">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest Arrivals</option>
                            <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                    </form>
                </div>

                <!-- Active Filter Tags -->
                <?php if ($category_id || $brand !== '' || $fragrance_type !== '' || $max_price > 0 || $search !== ''): ?>
                    <div class="active-filter-tags">
                        <?php if ($search !== ''): ?>
                            <span class="filter-tag">Search: &ldquo;<?php echo e($search); ?>&rdquo;</span>
                        <?php endif; ?>
                        <?php if ($brand !== ''): ?>
                            <span class="filter-tag">House: <?php echo e($brand); ?></span>
                        <?php endif; ?>
                        <?php if ($fragrance_type !== ''): ?>
                            <span class="filter-tag">Family: <?php echo e($fragrance_type); ?></span>
                        <?php endif; ?>
                        <?php if ($max_price > 0): ?>
                            <span class="filter-tag">Under <?php echo format_price($max_price); ?></span>
                        <?php endif; ?>
                        <a href="<?php echo BASE_URL; ?>/shop.php" class="filter-tag" style="border-color:var(--burgundy);">Clear All &times;</a>
                    </div>
                <?php endif; ?>

                <?php if (empty($products)): ?>
                    <div class="luxury-card" style="text-align:center;padding:54px 24px;">
                        <h3 style="font-size:1.6rem;margin-bottom:10px;">No Fragrances Found</h3>
                        <p style="color:var(--text-muted);margin-bottom:22px;">Try clearing one or more filters to explore our full boutique selection.</p>
                        <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-outline">VIEW ALL FRAGRANCES</a>
                    </div>
                <?php else: ?>
                    <div class="products-grid">
                        <?php foreach ($products as $index => $product): ?>
                            <?php
                                $pid          = (int)$product['product_id'];
                                $is_wished    = in_array($pid, $wishlist_ids, true);
                                $delay        = ($index % 6) * 80;
                                $review_count = (int)$product['review_count'];
                            ?>
                            <article class="product-card" data-reveal data-delay="<?php echo $delay; ?>">
                                <div class="product-card-media">
                                    <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $pid; ?>">
                                        <img src="<?php echo e(asset_url($product['image'])); ?>" alt="<?php echo e($product['name']); ?>" loading="lazy" decoding="async">
                                    </a>
                                    <button type="button"
                                            class="wishlist-heart-btn <?php echo $is_wished ? 'is-wishlisted' : ''; ?>"
                                            data-product-id="<?php echo $pid; ?>"
                                            aria-label="Toggle wishlist">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <path d="M12 20.5s-7.5-4.7-9.5-9.2C1 7.8 3.2 4.5 6.7 4.5c2 0 3.7 1.1 5.3 2.9 1.6-1.8 3.3-2.9 5.3-2.9 3.5 0 5.7 3.3 4.2 6.8-2 4.5-9.5 9.2-9.5 9.2z"/>
                                        </svg>
                                    </button>
                                </div>

                                <div class="product-card-body">
                                    <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $pid; ?>" class="product-card-title">
                                        <?php echo e($product['name']); ?>
                                    </a>
                                    <span class="product-card-brand"><?php echo e($product['brand']); ?> &middot; <?php echo e($product['category_name']); ?> &middot; <?php echo e($product['fragrance_type']); ?></span>
                                    <span class="product-card-notes"><?php echo e(preg_replace('/^(Top|Heart|Base)\s*:\s*/i', '', explode('|', $product['notes'])[0] ?? '')); ?></span>

                                    <div class="product-rating-line">
                                        <?php echo render_stars($product['avg_rating']); ?>
                                        <span><?php echo e($product['avg_rating']); ?> (<?php echo $review_count; ?>)</span>
                                    </div>

                                    <div class="product-card-price"><?php echo format_price($product['price']); ?></div>

                                    <div class="product-card-actions">
                                        <?php if ((int)$product['stock'] > 0): ?>
                                            <button type="button"
                                                    class="btn btn-outline btn-block add-to-cart-btn"
                                                    data-product-id="<?php echo $pid; ?>"
                                                    data-size="50ml">
                                                ADD TO CART
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-outline btn-block" disabled style="opacity:0.5;cursor:not-allowed;">
                                                OUT OF STOCK
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Curated Houses Anchor Section -->
                <div class="brands-showcase" id="brands" data-reveal>
                    <span class="eyebrow-label">CURATED HOUSES</span>
                    <h2 style="font-size:1.8rem;margin-top:6px;">Browse by Perfume House</h2>
                    <div class="brands-pill-row">
                        <?php foreach ($brands_list as $b): ?>
                            <a href="<?php echo BASE_URL; ?>/shop.php?brand=<?php echo urlencode($b); ?>"
                               class="btn <?php echo $brand === $b ? 'btn-burgundy' : 'btn-outline'; ?> btn-sm">
                                <?php echo e($b); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
