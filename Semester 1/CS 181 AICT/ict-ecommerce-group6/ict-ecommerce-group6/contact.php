<?php
/**
 * Contact Us Page (contact.php)
 * Saves inquiries to the 'messages' table with client + server validation,
 * and shows boutique address, opening hours, and embedded Google Map.
 */

$page_title = 'Contact Us';
$active_nav = 'contact';
require_once __DIR__ . '/includes/header.php';

$errors  = [];
$success = '';
$name    = '';
$email   = '';
$phone   = '';
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($phone !== '' && !preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
        $errors[] = 'Phone number must contain only numbers (7–15 digits) and an optional leading + sign.';
    }
    if ($subject === '') {
        $errors[] = 'Please provide a subject.';
    }
    if (strlen($message) < 10) {
        $errors[] = 'Your message must be at least 10 characters.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $phone, $subject, $message]);
        $success = 'Thank you for writing to Parfumanto. Our concierge will respond within 24 hours.';
        $name = $email = $phone = $subject = $message = '';
    }
}
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-1.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">CLIENT CONCIERGE</span>
        <h1>Visit or Write to Us</h1>
        <p>Private consultations, bespoke gifting inquiries, or order assistance from our fragrance specialists.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <div class="product-detail-grid" style="gap:40px;">
            <!-- Left: Contact Form -->
            <div class="luxury-card" data-reveal>
                <span class="eyebrow-label">SEND A MESSAGE</span>
                <h2 style="font-size:1.9rem;margin:8px 0 18px;">Concierge Inquiry</h2>

                <?php if ($success !== ''): ?>
                    <div class="flash-banner flash-success" style="padding:14px 16px;margin-bottom:18px;">
                        <?php echo e($success); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="flash-banner flash-error" style="padding:14px 16px;margin-bottom:18px;">
                        <?php foreach ($errors as $err): ?>
                            <div><?php echo e($err); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="<?php echo BASE_URL; ?>/contact.php" method="POST" data-validate="true">
                    <div class="form-group">
                        <label for="contactName" class="form-label">FULL NAME *</label>
                        <input type="text" id="contactName" name="name" class="form-input" value="<?php echo e($name); ?>" data-required="true" data-label="Full name">
                    </div>

                    <div class="form-group">
                        <label for="contactEmail" class="form-label">EMAIL ADDRESS *</label>
                        <input type="email" id="contactEmail" name="email" class="form-input" value="<?php echo e($email); ?>" data-required="true" data-label="Email address">
                    </div>

                    <div class="form-group">
                        <label for="contactPhone" class="form-label">PHONE / WHATSAPP NUMBER (numbers &amp; + only)</label>
                        <input type="tel" id="contactPhone" name="phone" class="form-input" value="<?php echo e($phone); ?>" inputmode="tel" pattern="^\+?[0-9]{7,15}$" data-phone="true" data-label="Phone number" placeholder="+923001234567" maxlength="16">
                    </div>

                    <div class="form-group">
                        <label for="contactSubject" class="form-label">SUBJECT *</label>
                        <input type="text" id="contactSubject" name="subject" class="form-input" value="<?php echo e($subject); ?>" data-required="true" data-label="Subject">
                    </div>

                    <div class="form-group">
                        <label for="contactMessage" class="form-label">MESSAGE *</label>
                        <textarea id="contactMessage" name="message" rows="5" class="form-textarea" data-required="true" data-minlength="10" data-label="Message"><?php echo e($message); ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-burgundy btn-block">SEND MESSAGE &rarr;</button>
                </form>
            </div>

            <!-- Right: Boutique Info & Map -->
            <div data-reveal>
                <div class="luxury-card" style="margin-bottom:24px;">
                    <span class="eyebrow-label">FLAGSHIP SALON</span>
                    <h3 style="font-size:1.7rem;margin:8px 0 14px;">Parfumanto Atelier</h3>
                    <p style="margin-bottom:10px;"><strong>Address:</strong> NCSA AU, E9, Islamabad, Pakistan</p>
                    <p style="margin-bottom:10px;"><strong>Telephone:</strong> +92 000 000 0000</p>
                    <p style="margin-bottom:16px;"><strong>Email:</strong> email@email.com</p>

                    <span class="eyebrow-label">OPENING HOURS</span>
                    <p style="margin-top:6px;color:var(--text-muted);font-size:0.92rem;">
                        Monday &ndash; Friday: 10:00 AM &ndash; 7:00 PM<br>
                        Saturday: 11:00 AM &ndash; 6:00 PM<br>
                        Sunday: 12:00 PM &ndash; 5:00 PM
                    </p>
                </div>

                <!-- Embedded Google Map -->
                <div style="border:1px solid var(--border-light);background-color:var(--cream);">
                    <iframe
                        title="Parfumanto Boutique Location — NCSA AU, E9, Islamabad, Pakistan"
                        src="https://www.google.com/maps?q=National+Cyber+Security+Academy,Air+University,E-9,Islamabad,Pakistan&output=embed"
                        width="100%"
                        height="300"
                        style="border:0;display:block;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
