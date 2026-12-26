<?php
/**
 * Customer Order History Page (orders.php)
 * Lists all orders placed by the logged-in user with links to tracking
 * and an option to cancel orders that have not yet shipped.
 */

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

require_login('orders.php');

$user_id = (int)$_SESSION['user_id'];

// Handle customer order cancellation BEFORE outputting HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order_id'])) {
    $cancel_id = (int)$_POST['cancel_order_id'];

    if (cancel_order($pdo, $cancel_id, $user_id)) {
        set_flash('info', 'Order #' . $cancel_id . ' cancelled. Stock was restored.');
    } else {
        set_flash('error', 'This order could not be cancelled. Its status may have changed.');
    }

    header('Location: ' . BASE_URL . '/orders.php');
    exit;
}

$stmt = $pdo->prepare('
    SELECT * FROM orders
    WHERE user_id = ?
    ORDER BY order_date DESC, order_id DESC
');
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

$page_title = 'My Orders';
$active_nav = 'orders';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-1.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">CLIENT ARCHIVE</span>
        <h1>Order History</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <p style="font-size:0.84rem;color:var(--text-muted);margin-bottom:18px;">
            Signed in as <strong><?php echo e($_SESSION['user_email'] ?? ''); ?></strong>
        </p>
        <?php if (empty($orders)): ?>
            <div class="luxury-card" style="text-align:center;padding:52px 24px;">
                <h2 style="font-size:1.7rem;margin-bottom:10px;">No Orders Yet</h2>
                <p style="color:var(--text-muted);margin-bottom:22px;">Once you place an order, you can follow its progress here.</p>
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-burgundy">EXPLORE COLLECTION</a>
            </div>
        <?php else: ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
                <table class="luxury-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Payment Method</th>
                            <th>Payment Status</th>
                            <th>Fulfillment Status</th>
                            <th>Total</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $ord): ?>
                            <?php $can_cancel = in_array($ord['status'], ['Order placed', 'Processing'], true); ?>
                            <tr>
                                <td><strong>#<?php echo (int)$ord['order_id']; ?></strong></td>
                                <td><?php echo date('M j, Y', strtotime($ord['order_date'])); ?></td>
                                <td><?php echo e($ord['payment_method']); ?></td>
                                <td><span class="status-badge"><?php echo e($ord['payment_status']); ?></span></td>
                                <td><span class="status-badge"><?php echo e($ord['status']); ?></span></td>
                                <td><strong><?php echo format_price($ord['total_amount']); ?></strong></td>
                                <td>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                        <a href="<?php echo BASE_URL; ?>/order_tracking.php?order_id=<?php echo (int)$ord['order_id']; ?>" class="btn btn-outline btn-sm">
                                            TRACK &rarr;
                                        </a>
                                        <?php if ($can_cancel): ?>
                                            <form action="<?php echo BASE_URL; ?>/orders.php" method="POST" onsubmit="return confirm('Cancel Order #<?php echo (int)$ord['order_id']; ?>?');">
                                                <input type="hidden" name="cancel_order_id" value="<?php echo (int)$ord['order_id']; ?>">
                                                <button type="submit" class="btn btn-outline btn-sm" style="border-color:#8f1d2c;color:#8f1d2c;">
                                                    CANCEL
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
