<?php
/**
 * Admin Customer Messages & Newsletter Subscribers (admin/messages.php)
 */

require_once __DIR__ . '/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message_id'])) {
    $del = $pdo->prepare('DELETE FROM messages WHERE message_id = ?');
    $del->execute([(int)$_POST['delete_message_id']]);
    set_flash('info', 'Message deleted.');
    header('Location: ' . BASE_URL . '/admin/messages.php');
    exit;
}

$messages    = $pdo->query('SELECT * FROM messages ORDER BY sent_at DESC')->fetchAll();
$subscribers = $pdo->query('SELECT * FROM newsletter ORDER BY subscribed_at DESC')->fetchAll();

$page_title = 'Admin Messages';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow-label">CLIENT INQUIRIES</span>
        <h1>Messages &amp; Subscribers</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php render_admin_nav('messages'); ?>

        <h2 style="font-size:1.7rem;margin-bottom:16px;">Contact Messages (<?php echo count($messages); ?>)</h2>
        <div class="table-wrap" style="margin-bottom:44px;">
            <table class="luxury-table">
                <thead>
                    <tr>
                        <th>Sender</th>
                        <th>Subject &amp; Message</th>
                        <th>Received</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $m): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($m['name']); ?></strong><br>
                                <span style="font-size:0.82rem;color:var(--text-muted);"><?php echo e($m['email']); ?></span><br>
                                <span style="font-size:0.82rem;color:var(--text-muted);"><?php echo e($m['phone']); ?></span>
                            </td>
                            <td>
                                <strong><?php echo e($m['subject']); ?></strong>
                                <p style="margin-top:4px;font-size:0.88rem;color:var(--text-muted);"><?php echo e($m['message']); ?></p>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($m['sent_at'])); ?></td>
                            <td>
                                <form action="<?php echo BASE_URL; ?>/admin/messages.php" method="POST" onsubmit="return confirm('Delete this message?');">
                                    <button type="submit" name="delete_message_id" value="<?php echo (int)$m['message_id']; ?>" class="btn btn-outline btn-sm">DELETE</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2 style="font-size:1.7rem;margin-bottom:16px;">Newsletter Subscribers (<?php echo count($subscribers); ?>)</h2>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table class="luxury-table">
                <thead>
                    <tr><th>ID</th><th>Email Address</th><th>Subscribed On</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($subscribers as $sub): ?>
                        <tr>
                            <td><?php echo (int)$sub['subscriber_id']; ?></td>
                            <td><?php echo e($sub['email']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($sub['subscribed_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
