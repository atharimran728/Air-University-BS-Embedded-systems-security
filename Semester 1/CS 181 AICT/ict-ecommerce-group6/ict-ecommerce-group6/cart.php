<?php
/**
 * Full Shopping Bag Page (cart.php)
 * Complements the slide-out cart drawer with a full-page bag table,
 * +/- quantity steppers, item removal, quick "+ Add Product" selector, and checkout link.
 */

// Load database and helper functions BEFORE any HTML output so header() redirects work cleanly
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

// Handle server-side add, quantity update (+/-), or removal BEFORE including header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['cart_action'] ?? '';
    $key    = $_POST['item_key'] ?? '';

    if ($action === 'add') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $size       = $_POST['size'] ?? '50ml';
        if (!in_array($size, ['30ml', '50ml', '100ml'], true)) {
            $size = '50ml';
        }

        $p_stmt = $pdo->prepare('SELECT product_id, name, brand, price, stock, image FROM products WHERE product_id = ?');
        $p_stmt->execute([$product_id]);
        $product = $p_stmt->fetch();

        if ($product && (int)$product['stock'] > 0) {
            if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            $add_key    = $product_id . '_' . $size;
            $unit_price = calculate_size_price($product['price'], $size);

            if (isset($_SESSION['cart'][$add_key])) {
                $_SESSION['cart'][$add_key]['quantity'] = min((int)$product['stock'], $_SESSION['cart'][$add_key]['quantity'] + 1);
            } else {
                $_SESSION['cart'][$add_key] = [
                    'key'        => $add_key,
                    'product_id' => (int)$product['product_id'],
                    'name'       => $product['name'],
                    'brand'      => $product['brand'],
                    'size'       => $size,
                    'price'      => $unit_price,
                    'quantity'   => 1,
                    'image_url'  => asset_url($product['image']),
                ];
            }
            set_flash('success', $product['name'] . ' (' . $size . ') added to your shopping bag.');
        } else {
            set_flash('error', 'Selected fragrance is unavailable or out of stock.');
        }
    } elseif ($action === 'update' && isset($_SESSION['cart'][$key])) {
        $quantity = update_bag_quantity($pdo, $key, (int)($_POST['quantity'] ?? 1));
        if ($quantity > 0) {
            set_flash('success', 'Shopping bag updated.');
        } else {
            set_flash('info', 'Item removed from your shopping bag.');
        }
    } elseif ($action === 'remove' && isset($_SESSION['cart'][$key])) {
        unset($_SESSION['cart'][$key]);
        set_flash('info', 'Item removed from your shopping bag.');
    }

    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

// Fetch in-stock perfumes for the "+ Add Product" quick selector
$available_products = $pdo->query('SELECT product_id, name, brand, price FROM products WHERE stock > 0 ORDER BY featured DESC, name ASC')->fetchAll();

$page_title = 'Shopping Bag';
$active_nav = 'shop';
require_once __DIR__ . '/includes/header.php';

$cart_items = $_SESSION['cart'] ?? [];
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += (float)$item['price'] * (int)$item['quantity'];
}
$shipping = ($subtotal > 0 && $subtotal < 50) ? 10.00 : 0.00;
$grand_total = $subtotal + $shipping;
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-1.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">YOUR SELECTION</span>
        <h1>Shopping Bag</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php if (empty($cart_items)): ?>
            <div class="luxury-card" style="text-align:center;padding:56px 24px;margin-bottom:28px;">
                <h2 style="font-size:1.8rem;margin-bottom:10px;">Your bag is currently empty</h2>
                <p style="color:var(--text-muted);margin-bottom:24px;">Explore our curated collection of luxury fragrances.</p>
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-burgundy">+ ADD A FRAGRANCE &rarr;</a>
            </div>
        <?php else: ?>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
                <span class="eyebrow-label">BAG ITEMS</span>
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-outline btn-sm">+ BROWSE ALL FRAGRANCES</a>
            </div>

            <div class="table-wrap" style="margin-bottom:28px;">
                <table class="luxury-table">
                    <thead>
                        <tr>
                            <th>Fragrance</th>
                            <th>Size</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $key => $item): ?>
                            <?php
                                $qty        = (int)$item['quantity'];
                                $line_total = (float)$item['price'] * $qty;
                            ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:14px;">
                                        <img src="<?php echo e($item['image_url']); ?>" alt="<?php echo e($item['name']); ?>" style="width:62px;height:62px;object-fit:contain;padding:4px;background:#ffffff;border:1px solid var(--border-light);">
                                        <div>
                                            <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo (int)$item['product_id']; ?>" style="font-family:var(--font-serif);font-size:1.15rem;">
                                                <?php echo e($item['name']); ?>
                                            </a>
                                            <div style="font-size:0.78rem;color:var(--text-muted);"><?php echo e($item['brand']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo e($item['size']); ?></td>
                                <td><?php echo format_price($item['price']); ?></td>
                                <td>
                                    <!-- Stepper with - and + buttons -->
                                    <form action="<?php echo BASE_URL; ?>/cart.php" method="POST" class="qty-stepper-form">
                                        <input type="hidden" name="cart_action" value="update">
                                        <input type="hidden" name="item_key" value="<?php echo e($key); ?>">
                                        <div class="qty-stepper qty-stepper-lg">
                                            <button type="submit" name="quantity" value="<?php echo max(0, $qty - 1); ?>" aria-label="Decrease quantity">&minus;</button>
                                            <span><?php echo $qty; ?></span>
                                            <button type="submit" name="quantity" value="<?php echo min(50, $qty + 1); ?>" aria-label="Increase quantity">+</button>
                                        </div>
                                    </form>
                                </td>
                                <td><strong><?php echo format_price($line_total); ?></strong></td>
                                <td>
                                    <form action="<?php echo BASE_URL; ?>/cart.php" method="POST">
                                        <input type="hidden" name="cart_action" value="remove">
                                        <input type="hidden" name="item_key" value="<?php echo e($key); ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">REMOVE</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Quick "+ Add Product" Bar so shoppers can add another fragrance right from the bag -->
        <?php if (!empty($available_products)): ?>
            <div class="luxury-card" style="margin-bottom:32px;padding:22px 24px;">
                <span class="eyebrow-label" style="margin-bottom:10px;">+ ADD ANOTHER PRODUCT</span>
                <form action="<?php echo BASE_URL; ?>/cart.php" method="POST" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-top:8px;">
                    <input type="hidden" name="cart_action" value="add">
                    <select name="product_id" class="form-select quick-add-product" aria-label="Select fragrance to add">
                        <?php foreach ($available_products as $ap): ?>
                            <option value="<?php echo (int)$ap['product_id']; ?>">
                                <?php echo e($ap['name'] . ' — ' . $ap['brand'] . ' (' . format_price($ap['price']) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="size" class="form-select quick-add-size" aria-label="Select bottle size">
                        <option value="30ml">30 ML</option>
                        <option value="50ml" selected>50 ML</option>
                        <option value="100ml">100 ML</option>
                    </select>
                    <button type="submit" class="btn btn-burgundy">+ ADD TO BAG</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if (!empty($cart_items)): ?>
            <div class="luxury-card" style="max-width:440px;margin-left:auto;">
                <h3 style="font-size:1.5rem;margin-bottom:16px;">Order Summary</h3>
                <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                    <span>Subtotal</span>
                    <span><?php echo format_price($subtotal); ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:14px;color:var(--text-muted);">
                    <span>Shipping <?php echo $subtotal >= 50 ? '(Complimentary over $50)' : ''; ?></span>
                    <span><?php echo $shipping == 0 ? 'FREE' : format_price($shipping); ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding-top:14px;border-top:1px solid var(--border-light);font-size:1.2rem;margin-bottom:20px;">
                    <strong>Total</strong>
                    <strong><?php echo format_price($grand_total); ?></strong>
                </div>
                <a href="<?php echo BASE_URL; ?>/checkout.php" class="btn btn-burgundy btn-block">PROCEED TO CHECKOUT &rarr;</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
