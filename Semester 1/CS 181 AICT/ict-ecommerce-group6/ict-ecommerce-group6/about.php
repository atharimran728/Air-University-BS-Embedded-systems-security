<?php
/**
 * About Us Page (about.php)
 * Presents Parfumanto's boutique story, mission & vision in the signature split-section style,
 * plus the ICT Group 6 team names.
 */

$page_title = 'About Us';
$active_nav = 'about';
require_once __DIR__ . '/includes/header.php';

// ICT Group 6 member names
$team_members = [
    'Zainab Abbas',
    'Athar Imran',
    'Shahzar Ali',
    'Sanaullah Kakar',
    'Ammara Basharat',
    'Ammara Sultan',
    'Pirah Qureshi',
];
?>

<!-- Page Title Banner -->
<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-1.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">OUR MAISON</span>
        <h1>The Spirit of Parfumanto</h1>
        <p>Founded on the belief that scent is memory made tangible&mdash;quiet, enduring, and deeply personal.</p>
    </div>
</section>

<!-- Split Section Story (matches Home page split layout) -->
<section class="split-feature" style="margin-top:0;">
    <div class="split-grid">
        <div class="split-content" data-reveal>
            <span class="eyebrow-label">OUR STORY</span>
            <h2>Crafted for quiet distinction.</h2>
            <p>
                Parfumanto began as an intimate salon dedicated to independent houses and iconic classic flacons alike.
                We select only authentic, small-batch and heritage creations that unfold with grace across hours rather than minutes.
            </p>
            <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-ivory">DISCOVER THE ARCHIVE &rarr;</a>
        </div>
        <div class="split-media" data-reveal="image">
            <img src="<?php echo BASE_URL; ?>/assets/images/split-flower.jpg" alt="Ivory peony bloom on burgundy silk">
        </div>
    </div>
</section>

<!-- Mission & Vision -->
<section class="section-pad">
    <div class="container">
        <div class="section-heading-wrap" data-reveal>
            <span class="section-heading-line"></span>
            <h2 class="section-heading">MISSION &amp; VISION</h2>
            <span class="section-heading-line"></span>
        </div>

        <div class="product-detail-grid" style="gap:32px;">
            <div class="luxury-card" data-reveal data-delay="0">
                <span class="eyebrow-label">OUR MISSION</span>
                <h3 style="font-size:1.7rem;margin:10px 0 12px;">Authenticity in Every Drop</h3>
                <p style="color:var(--text-muted);">
                    To bring discerning collectors 100% genuine luxury fragrances sourced directly from authorized ateliers,
                    paired with thoughtful editorial guidance and effortless concierge service.
                </p>
            </div>
            <div class="luxury-card" data-reveal data-delay="120">
                <span class="eyebrow-label">OUR VISION</span>
                <h3 style="font-size:1.7rem;margin:10px 0 12px;">A Slower Way to Wear Scent</h3>
                <p style="color:var(--text-muted);">
                    We envision a sanctuary free from clutter&mdash;where selecting a perfume feels like visiting a private library
                    of botanicals, resins, and timeless craftsmanship.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- ICT Group 6 members (names only) -->
<section class="section-pad" style="background-color:var(--cream);border-top:1px solid var(--border-light);">
    <div class="container">
        <div class="section-heading-wrap" data-reveal>
            <span class="section-heading-line"></span>
            <h2 class="section-heading">GROUP 6</h2>
            <span class="section-heading-line"></span>
        </div>

        <div class="group-project">
            <p>PARFUMANTO is a Group 6 project for <strong>ICT (CS181)</strong> at <strong>Air University</strong>.</p>
            <p>BS Embedded Systems Security<br>National Cyber Security Academy</p>
            <h3>Project members</h3>
            <ul class="group-members">
                <?php foreach ($team_members as $member): ?>
                    <li><?php echo e($member); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
