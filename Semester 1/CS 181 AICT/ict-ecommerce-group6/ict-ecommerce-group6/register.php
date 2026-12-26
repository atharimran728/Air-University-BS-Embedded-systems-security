<?php
/**
 * Customer Registration Page (register.php)
 * Creates a new customer account using password_hash() and prepared statements.
 * Includes show/hide password eye toggle and numeric/+ phone validation.
 */

// Load database and helpers BEFORE outputting HTML so header() redirects work without warnings
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

$redirect = trim($_GET['redirect'] ?? '');

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/account.php');
    exit;
}

$errors  = [];
$name    = '';
$email   = '';
$phone   = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $redirect = trim($_POST['redirect'] ?? '');

    if ($name === '') {
        $errors[] = 'Full name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    // Phone accepts only digits and an optional leading + (for WhatsApp / international numbers)
    if ($phone !== '' && !preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
        $errors[] = 'Phone number must contain only numbers (7–15 digits) and an optional leading + sign.';
    }
    if (!valid_new_password($password)) {
        $errors[] = 'Password must be between 6 and 72 bytes.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        // Check if email already exists
        $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (name, email, password, phone, address, role) VALUES (?, ?, ?, ?, ?, "customer")');
            $ins->execute([$name, $email, $hashed, $phone, $address]);

            $new_id = (int)$pdo->lastInsertId();
            session_regenerate_id(true);
            $_SESSION['user_id']    = $new_id;
            $_SESSION['user_name']  = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role']  = 'customer';
            $_SESSION['password_version'] = hash('sha256', $hashed);

            set_flash('success', 'Your Parfumanto account has been created. Welcome!');
            if ($redirect !== '' && strpos($redirect, 'http') !== 0) {
                header('Location: ' . BASE_URL . '/' . ltrim($redirect, '/'));
            } else {
                header('Location: ' . BASE_URL . '/account.php');
            }
            exit;
        }
    }
}

$page_title = 'Create Account';
$active_nav = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <img src="<?php echo BASE_URL; ?>/assets/images/hero-1.jpg" alt="" class="page-banner-bg" aria-hidden="true">
    <div class="container">
        <span class="eyebrow-label">JOIN PARFUMS PRIV&Eacute;</span>
        <h1>Create Account</h1>
        <p>Receive private invitations, track orders, and curate your fragrance wishlist.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container" style="max-width:540px;">
        <div class="luxury-card" data-reveal>
            <h2 style="font-size:1.85rem;margin-bottom:6px;">Personal Details</h2>
            <p style="color:var(--text-muted);font-size:0.88rem;margin-bottom:22px;">Complete the form below to register.</p>

            <?php if (!empty($errors)): ?>
                <div class="flash-banner flash-error" style="padding:12px 14px;margin-bottom:18px;">
                    <?php foreach ($errors as $err): ?>
                        <div><?php echo e($err); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="<?php echo BASE_URL; ?>/register.php" method="POST" data-validate="true">
                <input type="hidden" name="redirect" value="<?php echo e($redirect); ?>">

                <div class="form-group">
                    <label for="regName" class="form-label">FULL NAME *</label>
                    <input type="text" id="regName" name="name" class="form-input" value="<?php echo e($name); ?>" data-required="true" data-label="Full name">
                </div>

                <div class="form-group">
                    <label for="regEmail" class="form-label">EMAIL ADDRESS *</label>
                    <input type="email" id="regEmail" name="email" class="form-input" value="<?php echo e($email); ?>" data-required="true" data-label="Email address">
                </div>

                <div class="form-group">
                    <label for="regPhone" class="form-label">PHONE / WHATSAPP NUMBER (numbers &amp; + only)</label>
                    <input type="tel" id="regPhone" name="phone" class="form-input" value="<?php echo e($phone); ?>" inputmode="tel" pattern="^\+?[0-9]{7,15}$" data-phone="true" data-label="Phone number" placeholder="+923001234567" maxlength="16">
                </div>

                <div class="form-group">
                    <label for="regAddress" class="form-label">SHIPPING ADDRESS</label>
                    <textarea id="regAddress" name="address" rows="2" class="form-textarea" placeholder="House / Street, Islamabad"><?php echo e($address); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="regPassword" class="form-label">PASSWORD * (min. 6 characters)</label>
                    <div class="password-field-wrap">
                        <input type="password" id="regPassword" name="password" class="form-input" data-required="true" data-minlength="6" data-label="Password">
                        <button type="button" class="password-toggle-btn" aria-label="Show password" aria-pressed="false">
                            <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" style="display:none;">
                                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.8 21.8 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 7 11 7a21.8 21.8 0 0 1-2.16 3.19"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="regConfirm" class="form-label">CONFIRM PASSWORD *</label>
                    <div class="password-field-wrap">
                        <input type="password" id="regConfirm" name="confirm_password" class="form-input" data-required="true" data-label="Confirm password">
                        <button type="button" class="password-toggle-btn" aria-label="Show confirm password" aria-pressed="false">
                            <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" style="display:none;">
                                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.8 21.8 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 7 11 7a21.8 21.8 0 0 1-2.16 3.19"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-burgundy btn-block">CREATE ACCOUNT &rarr;</button>
            </form>

            <p style="margin-top:20px;text-align:center;font-size:0.86rem;color:var(--text-muted);">
                Already a member?
                <a href="<?php echo BASE_URL; ?>/login.php" style="text-decoration:underline;color:var(--burgundy);">Sign in here</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
