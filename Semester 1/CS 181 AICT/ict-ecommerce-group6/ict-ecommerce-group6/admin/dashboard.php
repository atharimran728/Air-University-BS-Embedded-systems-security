<?php
/**
 * Admin Dashboard (admin/dashboard.php)
 * Shows key store metrics and recent orders overview.
 */

require_once __DIR__ . '/auth_check.php';

$total_products    = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$total_orders      = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$total_revenue     = (float)$pdo->query('SELECT COALESCE(SUM(total_amount), 0) FROM orders')->fetchColumn();
$total_customers   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$pending_receipts  = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'Pending Verification'")->fetchColumn();
$total_messages    = (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$total_posts       = (int)$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$total_subscribers = (int)$pdo->query('SELECT COUNT(*) FROM newsletter')->fetchColumn();

$inventory_stmt = $pdo->prepare('SELECT
    COALESCE(SUM(stock BETWEEN 1 AND ?), 0) AS low_count,
    COALESCE(SUM(stock = 0), 0) AS out_count
    FROM products');
$inventory_stmt->execute([LOW_STOCK_LIMIT]);
$inventory = $inventory_stmt->fetch();

$recent_orders = $pdo->query('
    SELECT o.*, u.name AS customer_name
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    ORDER BY o.order_date DESC
    LIMIT 6
')->fetchAll();

$page_title = 'Admin Dashboard';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-1.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">PARFUMANTO MANAGEMENT</span>
        <h1>Admin Dashboard</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php render_admin_nav('dashboard'); ?>

        <div class="stats-grid">
            <div class="stat-card">
                <span class="eyebrow-label">TOTAL REVENUE</span>
                <div class="stat-num"><?php echo format_price($total_revenue); ?></div>
            </div>
            <div class="stat-card">
                <span class="eyebrow-label">ORDERS</span>
                <div class="stat-num"><?php echo $total_orders; ?></div>
            </div>
            <div class="stat-card">
                <span class="eyebrow-label">PRODUCTS</span>
                <div class="stat-num"><?php echo $total_products; ?></div>
            </div>
            <div class="stat-card">
                <span class="eyebrow-label">CUSTOMERS</span>
                <div class="stat-num"><?php echo $total_customers; ?></div>
            </div>
            <div class="stat-card">
                <span class="eyebrow-label">PENDING RECEIPTS</span>
                <div class="stat-num"><?php echo $pending_receipts; ?></div>
            </div>
            <div class="stat-card">
                <span class="eyebrow-label">MESSAGES</span>
                <div class="stat-num"><?php echo $total_messages; ?></div>
            </div>
            <div class="stat-card">
                <span class="eyebrow-label">JOURNAL POSTS</span>
                <div class="stat-num"><?php echo $total_posts; ?></div>
            </div>
            <div class="stat-card">
                <span class="eyebrow-label">SUBSCRIBERS</span>
                <div class="stat-num"><?php echo $total_subscribers; ?></div>
            </div>
        </div>

        <h2>Inventory alerts</h2>
        <div class="admin-catalog-shortcuts">
            <a class="btn btn-outline" href="<?php echo BASE_URL; ?>/admin/products.php?inventory=low#catalog">Low stock (<?php echo (int)$inventory['low_count']; ?>)</a>
            <a class="btn btn-outline" href="<?php echo BASE_URL; ?>/admin/products.php?inventory=out#catalog">Out of stock (<?php echo (int)$inventory['out_count']; ?>)</a>
        </div>

        <h2 style="font-size:1.7rem;margin-bottom:16px;">Recent Orders</h2>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table class="luxury-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $ro): ?>
                        <tr>
                            <td><strong>#<?php echo (int)$ro['order_id']; ?></strong></td>
                            <td><?php echo e($ro['customer_name']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($ro['order_date'])); ?></td>
                            <td><?php echo e($ro['payment_method']); ?> (<?php echo e($ro['payment_status']); ?>)</td>
                            <td><span class="status-badge"><?php echo e($ro['status']); ?></span></td>
                            <td><strong><?php echo format_price($ro['total_amount']); ?></strong></td>
                            <td><a href="<?php echo BASE_URL; ?>/admin/orders.php" class="btn btn-outline btn-sm">MANAGE</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
