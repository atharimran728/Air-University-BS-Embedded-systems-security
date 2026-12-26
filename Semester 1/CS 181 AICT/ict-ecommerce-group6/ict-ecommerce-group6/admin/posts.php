<?php
/**
 * Admin Journal Posts Manager (admin/posts.php)
 * Add, edit, and delete blog posts in the 'posts' table.
 */

require_once __DIR__ . '/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['post_action'] ?? '';

    if ($action === 'delete') {
        $pid = (int)($_POST['post_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM posts WHERE post_id = ?');
        $del->execute([$pid]);
        set_flash('info', 'Journal post deleted.');
        header('Location: ' . BASE_URL . '/admin/posts.php');
        exit;
    }

    if ($action === 'save') {
        $pid            = (int)($_POST['post_id'] ?? 0);
        $title          = trim($_POST['title'] ?? '');
        $description    = trim($_POST['description'] ?? '');
        $existing_image = trim($_POST['existing_image'] ?? 'assets/images/journal-1.svg');

        if ($title === '' || $description === '') {
            set_flash('error', 'Title and article content are required.');
            header('Location: ' . BASE_URL . '/admin/posts.php');
            exit;
        }

        $image_path = $existing_image;
        if (!empty($_FILES['image_file']['name'])) {
            $up = validate_uploaded_image($_FILES['image_file'], 'products', 'post_');
            if (!$up['success']) {
                set_flash('error', $up['error']);
                header('Location: ' . BASE_URL . '/admin/posts.php');
                exit;
            }
            $image_path = $up['path'];
        }

        if ($pid > 0) {
            $upd = $pdo->prepare('UPDATE posts SET title = ?, description = ?, image = ? WHERE post_id = ?');
            $upd->execute([$title, $description, $image_path, $pid]);
            set_flash('success', 'Journal post updated.');
        } else {
            $ins = $pdo->prepare('INSERT INTO posts (title, description, image) VALUES (?, ?, ?)');
            $ins->execute([$title, $description, $image_path]);
            set_flash('success', 'New journal post published.');
        }
        header('Location: ' . BASE_URL . '/admin/posts.php');
        exit;
    }
}

$edit_post = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM posts WHERE post_id = ?');
    $s->execute([(int)$_GET['edit']]);
    $edit_post = $s->fetch();
}

$posts = $pdo->query('SELECT * FROM posts ORDER BY post_date DESC, post_id DESC')->fetchAll();

$page_title = 'Admin Journal Posts';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow-label">EDITORIAL MANAGEMENT</span>
        <h1>Journal Posts</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php render_admin_nav('posts'); ?>

        <div class="luxury-card" style="margin-bottom:36px;">
            <h2 style="font-size:1.6rem;margin-bottom:16px;"><?php echo $edit_post ? 'Edit Article' : 'Publish New Article'; ?></h2>
            <form action="<?php echo BASE_URL; ?>/admin/posts.php" method="POST" enctype="multipart/form-data" data-validate="true">
                <input type="hidden" name="post_action" value="save">
                <input type="hidden" name="post_id" value="<?php echo (int)($edit_post['post_id'] ?? 0); ?>">
                <input type="hidden" name="existing_image" value="<?php echo e($edit_post['image'] ?? 'assets/images/journal-1.svg'); ?>">

                <div class="form-group">
                    <label class="form-label">ARTICLE TITLE *</label>
                    <input type="text" name="title" class="form-input" value="<?php echo e($edit_post['title'] ?? ''); ?>" data-required="true" data-label="Article title">
                </div>

                <div class="form-group">
                    <label class="form-label">COVER IMAGE (optional)</label>
                    <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="form-input">
                </div>

                <div class="form-group">
                    <label class="form-label">ARTICLE CONTENT *</label>
                    <textarea name="description" rows="5" class="form-textarea" data-required="true" data-label="Article content"><?php echo e($edit_post['description'] ?? ''); ?></textarea>
                </div>

                <div style="display:flex;gap:10px;">
                    <button type="submit" class="btn btn-burgundy"><?php echo $edit_post ? 'UPDATE POST' : 'PUBLISH POST'; ?></button>
                    <?php if ($edit_post): ?>
                        <a href="<?php echo BASE_URL; ?>/admin/posts.php" class="btn btn-outline">CANCEL</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table class="luxury-table">
                <thead>
                    <tr><th>ID</th><th>Title</th><th>Date</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $p): ?>
                        <tr>
                            <td><?php echo (int)$p['post_id']; ?></td>
                            <td><strong><?php echo e($p['title']); ?></strong></td>
                            <td><?php echo date('M j, Y', strtotime($p['post_date'])); ?></td>
                            <td>
                                <div style="display:flex;gap:8px;">
                                    <a href="<?php echo BASE_URL; ?>/admin/posts.php?edit=<?php echo (int)$p['post_id']; ?>" class="btn btn-outline btn-sm">EDIT</a>
                                    <form action="<?php echo BASE_URL; ?>/admin/posts.php" method="POST" onsubmit="return confirm('Delete this post?');">
                                        <input type="hidden" name="post_action" value="delete">
                                        <input type="hidden" name="post_id" value="<?php echo (int)$p['post_id']; ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">DELETE</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
