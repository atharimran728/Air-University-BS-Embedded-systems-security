<?php
/**
 * Admin Registered Users View (admin/users.php)
 */

require_once __DIR__ . '/auth_check.php';

$users = $pdo->query('SELECT user_id, name, email, phone, address, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();

$page_title = 'Admin Users';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow-label">ACCOUNTS</span>
        <h1>Registered Users</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php render_admin_nav('users'); ?>

        <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table class="luxury-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo (int)$u['user_id']; ?></td>
                            <td><strong><?php echo e($u['name']); ?></strong></td>
                            <td><?php echo e($u['email']); ?></td>
                            <td><?php echo e($u['phone']); ?></td>
                            <td><span class="status-badge"><?php echo e($u['role']); ?></span></td>
                            <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
