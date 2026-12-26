<?php
/**
 * Journal Post Detail Page (post.php?id=...)
 * Displays a single full editorial post from the 'posts' table.
 */

$page_title = 'Journal Essay';
$active_nav = 'journal';
require_once __DIR__ . '/includes/header.php';

$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM posts WHERE post_id = ?');
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    echo '<section class="section-pad"><div class="container" style="text-align:center;">';
    echo '<h1 style="font-size:2.2rem;margin-bottom:12px;">Article Not Found</h1>';
    echo '<a href="' . BASE_URL . '/journal.php" class="btn btn-outline">RETURN TO JOURNAL</a>';
    echo '</div></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$other_stmt = $pdo->prepare('SELECT * FROM posts WHERE post_id != ? ORDER BY post_date DESC LIMIT 3');
$other_stmt->execute([$post_id]);
$other_posts = $other_stmt->fetchAll();
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-2.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label"><?php echo date('F j, Y', strtotime($post['post_date'])); ?></span>
        <h1 style="max-width:780px;margin:0 auto;"><?php echo e($post['title']); ?></h1>
    </div>
</section>

<section class="section-pad">
    <div class="container" style="max-width:820px;">
        <div style="margin-bottom:28px;" data-reveal="image">
            <img src="<?php echo e(asset_url($post['image'])); ?>" alt="<?php echo e($post['title']); ?>" style="width:100%;max-height:460px;object-fit:cover;border:1px solid var(--border-light);">
        </div>

        <article class="luxury-card" data-reveal>
            <p style="font-size:1.05rem;line-height:1.85;white-space:pre-line;color:var(--text-dark);">
                <?php echo e($post['description']); ?>
            </p>
            <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--border-light);display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <a href="<?php echo BASE_URL; ?>/journal.php" class="btn btn-outline btn-sm">&larr; BACK TO JOURNAL</a>
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-burgundy btn-sm">EXPLORE FRAGRANCES &rarr;</a>
            </div>
        </article>

        <?php if (!empty($other_posts)): ?>
            <div style="margin-top:56px;">
                <div class="section-heading-wrap">
                    <span class="section-heading-line"></span>
                    <h2 class="section-heading" style="font-size:1.25rem;">MORE FROM THE JOURNAL</h2>
                    <span class="section-heading-line"></span>
                </div>
                <div class="journal-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(220px, 100%),1fr));">
                    <?php foreach ($other_posts as $op): ?>
                        <a href="<?php echo BASE_URL; ?>/post.php?id=<?php echo (int)$op['post_id']; ?>" class="luxury-card" style="padding:18px;">
                            <span class="eyebrow-label"><?php echo date('M j, Y', strtotime($op['post_date'])); ?></span>
                            <h4 style="font-size:1.15rem;margin-top:6px;"><?php echo e($op['title']); ?></h4>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
