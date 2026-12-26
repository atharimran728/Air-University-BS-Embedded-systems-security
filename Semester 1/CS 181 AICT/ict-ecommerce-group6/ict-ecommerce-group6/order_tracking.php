<?php
/**
 * Order Tracking Timeline Page (order_tracking.php?order_id=...)
 * Driven by the real status in the 'orders' and 'order_tracking' database tables.
 * Also allows the customer to cancel an order before it ships.
 */

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$user_id  = (int)$_SESSION['user_id'];

// Handle customer order cancellation from the tracking page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    if (cancel_order($pdo, $order_id, $user_id)) {
        set_flash('info', 'Order #' . $order_id . ' has been cancelled.');
    } else {
        set_flash('error', 'This order could not be cancelled. Its status may have changed.');
    }

    header('Location: ' . BASE_URL . '/order_tracking.php?order_id=' . $order_id);
    exit;
}

// Allow admin to view any order, or customer to view their own order
if (is_admin()) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ?');
    $stmt->execute([$order_id]);
} else {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
    $stmt->execute([$order_id, $user_id]);
}
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found.');
    header('Location: ' . BASE_URL . '/orders.php');
    exit;
}

// Fetch tracking log entries
$t_stmt = $pdo->prepare('SELECT status, updated_at FROM order_tracking WHERE order_id = ? ORDER BY updated_at ASC');
$t_stmt->execute([$order_id]);
$tracking_rows = $t_stmt->fetchAll();

$timestamps_by_status = [];
foreach ($tracking_rows as $tr) {
    $timestamps_by_status[$tr['status']] = $tr['updated_at'];
}

$steps        = get_order_steps();
$is_cancelled = ($order['status'] === 'Cancelled');
$can_cancel   = !$is_cancelled && ((int)$order['user_id'] === $user_id) && in_array($order['status'], ['Order placed', 'Processing'], true);
$current_idx  = array_search($order['status'], $steps, true);
if ($current_idx === false) {
    $current_idx = 0;
}

$page_title = 'Track Order #' . $order_id;
$active_nav = 'orders';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-2.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">DELIVERY PROGRESS</span>
        <h1>Order #<?php echo $order_id; ?></h1>
        <p>Current Status: <strong><?php echo e($order['status']); ?></strong> &middot; Payment: <?php echo e($order['payment_status']); ?></p>
    </div>
</section>

<section class="section-pad">
    <div class="container" style="max-width:900px;">
        <div class="luxury-card" data-reveal>
            <h2 style="font-size:1.75rem;margin-bottom:6px;">Shipment Timeline</h2>
            <p style="color:var(--text-muted);font-size:0.88rem;margin-bottom:24px;">
                Shipping to: <?php echo e($order['address']); ?>
            </p>

            <?php if ($is_cancelled): ?>
                <div class="flash-banner flash-error" style="padding:16px 18px;margin-bottom:24px;">
                    <strong>Order Cancelled</strong>
                    <?php if (!empty($timestamps_by_status['Cancelled'])): ?>
                        &mdash; Cancelled on <?php echo date('M j, Y \a\t g:i A', strtotime($timestamps_by_status['Cancelled'])); ?>.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- 5-Step Progress Timeline driven by Database status -->
                <div class="tracking-timeline">
                    <?php foreach ($steps as $idx => $step_name): ?>
                        <?php
                            $step_class = '';
                            if ($idx < $current_idx || ($idx === $current_idx && $order['status'] === 'Delivered')) {
                                $step_class = 'is-done';
                            } elseif ($idx === $current_idx) {
                                $step_class = 'is-current';
                            }
                            $step_time = $timestamps_by_status[$step_name] ?? null;
                        ?>
                        <div class="tracking-step <?php echo $step_class; ?>">
                            <div class="tracking-dot">
                                <?php echo ($idx <= $current_idx) ? '&#10003;' : ($idx + 1); ?>
                            </div>
                            <div>
                                <div class="tracking-label"><?php echo e($step_name); ?></div>
                                <div style="font-size:0.74rem;color:var(--text-muted);margin-top:4px;">
                                    <?php echo $step_time ? date('M j, g:i A', strtotime($step_time)) : 'Pending'; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="margin-top:26px;padding-top:18px;border-top:1px solid var(--border-light);display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;align-items:center;">
                <a href="<?php echo BASE_URL; ?>/orders.php" class="btn btn-outline btn-sm">&larr; ALL ORDERS</a>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <?php if ($can_cancel): ?>
                        <form action="<?php echo BASE_URL; ?>/order_tracking.php?order_id=<?php echo $order_id; ?>" method="POST" onsubmit="return confirm('Are you sure you want to cancel Order #<?php echo $order_id; ?>?');">
                            <button type="submit" name="cancel_order" value="1" class="btn btn-outline btn-sm" style="border-color:#8f1d2c;color:#8f1d2c;">
                                CANCEL ORDER
                            </button>
                        </form>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-burgundy btn-sm">CONTINUE SHOPPING</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
