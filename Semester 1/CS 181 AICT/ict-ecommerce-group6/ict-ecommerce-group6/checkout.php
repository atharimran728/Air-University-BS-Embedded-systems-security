<?php
/**
 * Checkout Page (checkout.php)
 * Protected: requires login (redirects to login.php?redirect=checkout.php).
 * Supports 3 payment methods:
 *  1. Cash on Delivery (payment_status = 'Pending')
 *  2. Bank Transfer (uploads receipt image validated for type & size; payment_status = 'Pending Verification')
 *  3. Debit/Credit Card (SIMULATED demo - never stores or submits card number or CVV!)
 */

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

require_login('checkout.php');

$cart_items = $_SESSION['cart'] ?? [];
if (empty($cart_items)) {
    set_flash('info', 'Your shopping bag is empty. Please add a fragrance before checking out.');
    header('Location: ' . BASE_URL . '/shop.php');
    exit;
}

// Fetch logged-in user's saved profile details to pre-fill form
$u_stmt = $pdo->prepare('SELECT name, email, phone, address FROM users WHERE user_id = ?');
$u_stmt->execute([(int)$_SESSION['user_id']]);
$user = $u_stmt->fetch();

$errors  = [];
$address = $user['address'] ?? '';
$phone   = $user['phone'] ?? '';
$selected_method = 'Cash on Delivery';

// Re-calculate verified server-side totals from database prices
$verified_items = [];
$subtotal = 0.0;
foreach ($cart_items as $item) {
    $p_stmt = $pdo->prepare('SELECT product_id, name, brand, price, stock, image FROM products WHERE product_id = ?');
    $p_stmt->execute([(int)$item['product_id']]);
    $db_prod = $p_stmt->fetch();
    if ($db_prod) {
        $unit_price = calculate_size_price($db_prod['price'], $item['size'] ?? '50ml');
        $qty        = max(1, (int)$item['quantity']);
        $subtotal  += $unit_price * $qty;
        $verified_items[] = [
            'product_id' => (int)$db_prod['product_id'],
            'name'       => $db_prod['name'],
            'brand'      => $db_prod['brand'],
            'size'       => $item['size'] ?? '50ml',
            'quantity'   => $qty,
            'price'      => $unit_price,
            'stock'      => (int)$db_prod['stock'],
        ];
    }
}

$shipping    = ($subtotal > 0 && $subtotal < 50) ? 10.00 : 0.00;
$grand_total = $subtotal + $shipping;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address         = trim($_POST['address'] ?? '');
    $phone           = trim($_POST['phone'] ?? '');
    $selected_method = $_POST['payment_method'] ?? 'Cash on Delivery';

    $allowed_methods = ['Cash on Delivery', 'Bank Transfer', 'Card (Simulated)'];
    if (!in_array($selected_method, $allowed_methods, true)) {
        $errors[] = 'Please select a valid payment method.';
    }
    if (strlen($address) < 8) {
        $errors[] = 'Please enter a complete delivery address.';
    }
    if (!preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
        $errors[] = 'Please enter a valid contact phone number (7–15 digits, optional leading +).';
    }

    // Bottle sizes share one stock count for each product.
    if (count($verified_items) !== count($cart_items)) {
        $errors[] = 'A fragrance is no longer available. Remove it from your bag and try again.';
    }
    $ordered_quantities = [];
    foreach ($verified_items as $vi) {
        $product_id = $vi['product_id'];
        $ordered_quantities[$product_id] = ($ordered_quantities[$product_id] ?? 0) + $vi['quantity'];
        if ($ordered_quantities[$product_id] > $vi['stock']) {
            $errors[] = 'Insufficient stock for ' . $vi['name'] . ' (Available: ' . $vi['stock'] . ').';
        }
    }
    ksort($ordered_quantities);

    // Handle Bank Transfer receipt upload validation
    $receipt_path   = null;
    $payment_status = 'Pending';
    $payment_ref    = 'PARF-' . strtoupper(substr(uniqid(), -6));

    if ($selected_method === 'Bank Transfer' && empty($errors)) {
        $upload_res = validate_uploaded_image($_FILES['receipt_image'] ?? null, 'receipts', 'receipt_');
        if (!$upload_res['success']) {
            $errors[] = $upload_res['error'];
        } else {
            $receipt_path   = $upload_res['path'];
            $payment_status = 'Pending Verification';
        }
    } elseif ($selected_method === 'Card (Simulated)') {
        // Demo-only simulated authorization: never stores card numbers or CVVs
        $payment_status = 'Paid';
        $payment_ref    = 'PARF-SIM-' . random_int(100000, 999999);
    }

    if (empty($errors) && !empty($verified_items)) {
        try {
            $pdo->beginTransaction();

            // 1. Insert order record
            $ord_stmt = $pdo->prepare('
                INSERT INTO orders (user_id, total_amount, address, payment_method, payment_status, status)
                VALUES (?, ?, ?, ?, ?, "Order placed")
            ');
            $ord_stmt->execute([
                (int)$_SESSION['user_id'],
                $grand_total,
                $address . ' | Phone: ' . $phone,
                $selected_method,
                $payment_status
            ]);
            $order_id = (int)$pdo->lastInsertId();

            // 2. Insert order line items and reduce stock
            $item_stmt  = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
            $stock_stmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?');
            foreach ($ordered_quantities as $product_id => $quantity) {
                $stock_stmt->execute([$quantity, $product_id, $quantity]);
                if ($stock_stmt->rowCount() !== 1) {
                    throw new DomainException('Stock changed while you were checking out. Review your bag and try again.');
                }
            }
            foreach ($verified_items as $vi) {
                $item_stmt->execute([$order_id, $vi['product_id'], $vi['quantity'], $vi['price']]);
            }

            // 3. Insert initial tracking timeline step
            $trk_stmt = $pdo->prepare('INSERT INTO order_tracking (order_id, status) VALUES (?, "Order placed")');
            $trk_stmt->execute([$order_id]);

            // 4. Insert payment record
            $pay_stmt = $pdo->prepare('
                INSERT INTO payments (order_id, method, receipt_image, status, reference)
                VALUES (?, ?, ?, ?, ?)
            ');
            $pay_stmt->execute([$order_id, $selected_method, $receipt_path, $payment_status, $payment_ref]);

            $pdo->commit();

            // Clear session cart after successful order
            unset($_SESSION['cart']);
            header('Location: ' . BASE_URL . '/order_confirmation.php?order_id=' . $order_id);
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($receipt_path !== null) {
                $receipt_file = __DIR__ . '/' . $receipt_path;
                if (is_file($receipt_file)) {
                    unlink($receipt_file);
                }
            }
            if ($e instanceof DomainException) {
                $errors[] = $e->getMessage();
            } else {
                error_log('PARFUMANTO checkout: ' . $e->getMessage());
                $errors[] = 'We could not place your order right now. Please try again.';
            }
        }
    }
}

$page_title = 'Checkout';
$active_nav = 'shop';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-2.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">COMPLIMENTARY GIFT PRESENTATION</span>
        <h1>Checkout</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php if (!empty($errors)): ?>
            <div class="flash-banner flash-error" style="padding:14px 18px;margin-bottom:24px;">
                <?php foreach ($errors as $err): ?>
                    <div><?php echo e($err); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo BASE_URL; ?>/checkout.php" method="POST" enctype="multipart/form-data" data-validate="true">
            <div class="product-detail-grid" style="gap:36px;">
                <!-- Left: Delivery Details & Payment Selection -->
                <div class="luxury-card" data-reveal>
                    <span class="eyebrow-label">STEP 1 &middot; DELIVERY</span>
                    <h2 style="font-size:1.7rem;margin:6px 0 18px;">Shipping Details</h2>

                    <div class="form-group">
                        <label class="form-label">RECIPIENT NAME</label>
                        <input type="text" class="form-input" value="<?php echo e($user['name'] ?? ''); ?>" disabled style="opacity:0.75;">
                    </div>

                    <div class="form-group">
                        <label for="checkoutPhone" class="form-label">CONTACT PHONE / WHATSAPP * (numbers &amp; + only)</label>
                        <input type="tel" id="checkoutPhone" name="phone" class="form-input" value="<?php echo e($phone); ?>" inputmode="tel" pattern="^\+?[0-9]{7,15}$" data-required="true" data-phone="true" data-label="Contact phone" placeholder="+923001234567" maxlength="16">
                    </div>

                    <div class="form-group">
                        <label for="checkoutAddress" class="form-label">DELIVERY ADDRESS *</label>
                        <textarea id="checkoutAddress" name="address" rows="3" class="form-textarea" data-required="true" data-minlength="8" data-label="Delivery address"><?php echo e($address); ?></textarea>
                    </div>

                    <span class="eyebrow-label" style="margin-top:16px;">STEP 2 &middot; PAYMENT METHOD</span>
                    <h2 style="font-size:1.7rem;margin:6px 0 16px;">Select Payment</h2>

                    <!-- Option A: Cash on Delivery -->
                    <label class="payment-option-card">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <input type="radio" name="payment_method" value="Cash on Delivery" <?php echo $selected_method === 'Cash on Delivery' ? 'checked' : ''; ?>>
                            <strong>Cash on Delivery</strong>
                        </div>
                        <div class="payment-subpanel">
                            <p style="font-size:0.86rem;color:var(--text-muted);">
                                Pay in cash upon courier arrival. Your order status will begin as Pending until delivered.
                            </p>
                        </div>
                    </label>

                    <!-- Option B: Bank Transfer (Receipt Upload) -->
                    <label class="payment-option-card">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <input type="radio" name="payment_method" value="Bank Transfer" <?php echo $selected_method === 'Bank Transfer' ? 'checked' : ''; ?>>
                            <strong>Bank Transfer (Upload Receipt)</strong>
                        </div>
                        <div class="payment-subpanel">
                            <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:12px;">
                                Transfer total to <strong>Parfumanto Atelier Bank &middot; Acct 4092-8812-00</strong> and attach your receipt image (JPG/PNG/WEBP, max 5MB).
                            </p>
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="receiptUpload" class="form-label">PAYMENT RECEIPT IMAGE *</label>
                                <input type="file" id="receiptUpload" name="receipt_image" accept="image/jpeg,image/png,image/webp" class="form-input" data-required="true" data-label="Bank transfer receipt">
                            </div>
                        </div>
                    </label>

                    <!-- Option C: Debit / Credit Card (Simulated Demo - NO card data transmitted or saved) -->
                    <label class="payment-option-card">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <input type="radio" name="payment_method" value="Card (Simulated)" <?php echo $selected_method === 'Card (Simulated)' ? 'checked' : ''; ?>>
                            <strong>Debit / Credit Card (Demo Simulation)</strong>
                        </div>
                        <div class="payment-subpanel">
                            <p style="font-size:0.82rem;color:var(--burgundy);margin-bottom:12px;">
                                University demo mode: Card numbers and CVVs are never transmitted or stored in our database. Only a simulated transaction reference is recorded.
                            </p>
                            <div class="form-group">
                                <label class="form-label">NAME ON CARD *</label>
                                <input type="text" class="form-input" placeholder="Claire Moreau" autocomplete="off" data-lpignore="true" data-required="true" data-label="Name on card">
                            </div>
                            <div class="form-group">
                                <label class="form-label">DEMO CARD NUMBER * (numbers only)</label>
                                <input type="tel" inputmode="numeric" class="form-input" placeholder="4242 4242 4242 4242" maxlength="19" autocomplete="off" data-lpignore="true" data-card-number="true" data-required="true" data-label="Card number">
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label class="form-label">EXPIRY (MM/YY) *</label>
                                    <input type="tel" inputmode="numeric" class="form-input" placeholder="09/28" maxlength="5" autocomplete="off" data-lpignore="true" data-card-expiry="true" data-required="true" data-label="Expiry">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label class="form-label">CVC / CVV * (3–4 digits)</label>
                                    <input type="password" inputmode="numeric" class="form-input" placeholder="123" maxlength="4" autocomplete="new-password" data-lpignore="true" data-card-cvv="true" data-required="true" data-label="CVC">
                                </div>
                            </div>
                        </div>
                    </label>
                </div>

                <!-- Right: Order Summary -->
                <div class="luxury-card" data-reveal>
                    <span class="eyebrow-label">YOUR ORDER</span>
                    <h2 style="font-size:1.7rem;margin:6px 0 18px;">Bag Summary</h2>

                    <?php foreach ($verified_items as $vi): ?>
                        <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border-light);">
                            <div>
                                <div style="font-family:var(--font-serif);font-size:1.08rem;"><?php echo e($vi['name']); ?></div>
                                <div style="font-size:0.76rem;color:var(--text-muted);">
                                    <?php echo e($vi['brand']); ?> &middot; <?php echo e($vi['size']); ?> &times; <?php echo (int)$vi['quantity']; ?>
                                </div>
                            </div>
                            <strong><?php echo format_price($vi['price'] * $vi['quantity']); ?></strong>
                        </div>
                    <?php endforeach; ?>

                    <div style="margin-top:18px;display:flex;justify-content:space-between;margin-bottom:8px;">
                        <span>Subtotal</span>
                        <span><?php echo format_price($subtotal); ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;margin-bottom:14px;color:var(--text-muted);">
                        <span>Shipping</span>
                        <span><?php echo $shipping == 0 ? 'FREE' : format_price($shipping); ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding-top:14px;border-top:1px solid var(--border-light);font-size:1.25rem;margin-bottom:24px;">
                        <strong>Total</strong>
                        <strong><?php echo format_price($grand_total); ?></strong>
                    </div>

                    <button type="submit" class="btn btn-burgundy btn-block" data-loading-text="PLACING ORDER...">
                        PLACE ORDER &rarr;
                    </button>
                </div>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
