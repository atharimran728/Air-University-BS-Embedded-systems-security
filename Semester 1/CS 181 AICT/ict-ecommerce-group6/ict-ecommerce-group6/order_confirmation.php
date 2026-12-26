<?php
/**
 * Order Confirmation Page (order_confirmation.php?order_id=...)
 * Shown immediately after a successful checkout.
 */

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$stmt = $pdo->prepare('
    SELECT o.*, p.reference, p.status AS pay_status
    FROM orders o
    LEFT JOIN payments p ON o.order_id = p.order_id
    WHERE o.order_id = ? AND o.user_id = ?
');
$stmt->execute([$order_id, (int)$_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order could not be found.');
    header('Location: ' . BASE_URL . '/orders.php');
    exit;
}

$items_stmt = $pdo->prepare('
    SELECT oi.*, pr.name, pr.brand
    FROM order_items oi
    JOIN products pr ON oi.product_id = pr.product_id
    WHERE oi.order_id = ?
');
$items_stmt->execute([$order_id]);
$order_items = $items_stmt->fetchAll();

$page_title = 'Order Confirmed';
$active_nav = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-pad">
    <div class="container" style="max-width:680px;">
        <div class="luxury-card" style="text-align:center;padding:44px 30px;" data-reveal>
            <div class="checkmark-circle" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            <span class="eyebrow-label">THANK YOU FOR YOUR ORDER</span>
            <h1 style="font-size:2.3rem;margin:10px 0 8px;">Order #<?php echo (int)$order['order_id']; ?> Confirmed</h1>
            <p style="color:var(--text-muted);margin-bottom:24px;">
                Payment Method: <strong><?php echo e($order['payment_method']); ?></strong> &middot;
                Reference: <strong><?php echo e($order['reference'] ?? 'N/A'); ?></strong>
            </p>

            <div style="text-align:left;border-top:1px solid var(--border-light);border-bottom:1px solid var(--border-light);padding:18px 0;margin-bottom:24px;">
                <?php foreach ($order_items as $oi): ?>
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                        <span><?php echo e($oi['name']); ?> (<?php echo e($oi['brand']); ?>) &times; <?php echo (int)$oi['quantity']; ?></span>
                        <strong><?php echo format_price($oi['price'] * $oi['quantity']); ?></strong>
                    </div>
                <?php endforeach; ?>
                <div style="display:flex;justify-content:space-between;margin-top:12px;padding-top:12px;border-top:1px solid var(--border-light);font-size:1.1rem;">
                    <strong>Total Paid / Due</strong>
                    <strong><?php echo format_price($order['total_amount']); ?></strong>
                </div>
            </div>

            <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:12px;">
                <a href="<?php echo BASE_URL; ?>/order_tracking.php?order_id=<?php echo (int)$order['order_id']; ?>" class="btn btn-burgundy">
                    TRACK ORDER &rarr;
                </a>
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-outline">
                    CONTINUE SHOPPING
                </a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
