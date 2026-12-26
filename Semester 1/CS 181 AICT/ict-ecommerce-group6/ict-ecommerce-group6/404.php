<?php
/**
 * Custom 404 Not Found Page (404.php)
 */

http_response_code(404);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$page_title = 'Page Not Found';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-pad">
    <div class="container" style="max-width:640px;text-align:center;">
        <span class="eyebrow-label">ERROR 404</span>
        <h1 style="font-size:3rem;margin:10px 0 14px;">Lost in the Archive</h1>
        <p style="color:var(--text-muted);margin-bottom:28px;">
            The fragrance or page you are looking for could not be found. Let us guide you back to our curated collection.
        </p>
        <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;">
            <a href="<?php echo BASE_URL; ?>/index.php" class="btn btn-outline">RETURN HOME</a>
            <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-burgundy">EXPLORE COLLECTION &rarr;</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
