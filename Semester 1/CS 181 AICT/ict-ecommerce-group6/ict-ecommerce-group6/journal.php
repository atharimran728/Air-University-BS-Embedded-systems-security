<?php
/**
 * Journal (Editorial Blog) Page (journal.php)
 * Displays all fragrance stories from the 'posts' database table.
 */

$page_title = 'Journal';
$active_nav = 'journal';
require_once __DIR__ . '/includes/header.php';

$posts = $pdo->query('SELECT * FROM posts ORDER BY post_date DESC, post_id DESC')->fetchAll();
?>

<!-- Page Title Banner -->
<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-2.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">OLFACTORY NOTES &amp; ESSAYS</span>
        <h1>The Parfumanto Journal</h1>
        <p>Stories on raw ingredients, fragrance layering, concentration craft, and modern perfumery.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <div class="section-heading-wrap" data-reveal>
            <span class="section-heading-line"></span>
            <h2 class="section-heading">RECENT ESSAYS</h2>
            <span class="section-heading-line"></span>
        </div>

        <?php if (empty($posts)): ?>
            <p style="text-align:center;color:var(--text-muted);">No journal entries have been published yet.</p>
        <?php else: ?>
            <div class="journal-grid">
                <?php foreach ($posts as $idx => $post): ?>
                    <article class="journal-card" data-reveal data-delay="<?php echo ($idx % 3) * 100; ?>">
                        <a href="<?php echo BASE_URL; ?>/post.php?id=<?php echo (int)$post['post_id']; ?>" class="journal-card-media">
                            <img src="<?php echo e(asset_url($post['image'])); ?>" alt="<?php echo e($post['title']); ?>">
                        </a>
                        <div class="journal-card-body">
                            <span class="eyebrow-label" style="margin-bottom:8px;">
                                <?php echo date('F j, Y', strtotime($post['post_date'])); ?>
                            </span>
                            <h3 style="font-size:1.45rem;margin-bottom:10px;">
                                <a href="<?php echo BASE_URL; ?>/post.php?id=<?php echo (int)$post['post_id']; ?>">
                                    <?php echo e($post['title']); ?>
                                </a>
                            </h3>
                            <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:18px;">
                                <?php echo e(mb_strimwidth($post['description'], 0, 150, '...')); ?>
                            </p>
                            <div style="margin-top:auto;">
                                <a href="<?php echo BASE_URL; ?>/post.php?id=<?php echo (int)$post['post_id']; ?>" class="btn btn-outline btn-sm">
                                    READ ARTICLE &rarr;
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
