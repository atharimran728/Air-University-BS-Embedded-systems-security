<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

require_login('account.php');

$user_id = (int) $_SESSION['user_id'];
$errors = [];

$stmt = $pdo->prepare(
    'SELECT user_id, name, email, phone, address
     FROM users WHERE user_id = ?'
);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: ' . BASE_URL . '/logout.php');
    exit;
}

$name = (string) $user['name'];
$phone = (string) ($user['phone'] ?? '');
$address = (string) ($user['address'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = is_string($_POST['name'] ?? null)
        ? trim($_POST['name']) : '';

    $phone = is_string($_POST['phone'] ?? null)
        ? $_POST['phone'] : '';

    $address = is_string($_POST['address'] ?? null)
        ? trim($_POST['address']) : '';

    $new_password = is_string($_POST['new_password'] ?? null)
        ? $_POST['new_password'] : '';

    if ($name === '') {
        $errors[] = 'Full name is required.';
    }

    // Exactly 11 characters locally or 13 with +92.
    // Spaces, letters, extra digits and other prefixes are rejected.
    if (!preg_match('/\A(?:03[0-9]{9}|\+923[0-9]{9})\z/', $phone)) {
        $errors[] =
            'Phone number is required.';
    }

    if ($new_password !== '' && !valid_new_password($new_password)) {
        $errors[] = 'New password must be between 6 and 72 characters.';
    }

    if (empty($errors)) {
        if ($new_password !== '') {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);

            $update = $pdo->prepare(
                'UPDATE users
                 SET name = ?, phone = ?, address = ?, password = ?
                 WHERE user_id = ?'
            );
            $update->execute([
                $name, $phone, $address, $hash, $user_id
            ]);

            $_SESSION['password_version'] = hash('sha256', $hash);
        } else {
            $update = $pdo->prepare(
                'UPDATE users SET name = ?, phone = ?, address = ?
                 WHERE user_id = ?'
            );
            $update->execute([$name, $phone, $address, $user_id]);
        }

        $_SESSION['user_name'] = $name;

        set_flash('success', 'Your profile details have been updated.');
        header('Location: ' . BASE_URL . '/account.php');
        exit;
    }
}

$page_title = 'My Account';
$active_nav = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <img
        src="<?php echo BASE_URL; ?>/assets/images/hero-1.jpg"
        alt=""
        class="page-banner-bg"
        aria-hidden="true"
    >
    <div class="container">
        <span class="eyebrow-label">PRIVATE CLIENTELE</span>
        <h1>Welcome, <?php echo e($user['name']); ?></h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <div class="shop-layout">
            <aside class="shop-sidebar">
                <div class="filter-group">
                    <h4>MY PARFUMANTO</h4>
                    <div class="filter-list">
                        <a href="<?php echo BASE_URL; ?>/account.php">
                            <strong>Profile Details</strong>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/orders.php">
                            Order History &amp; Tracking
                        </a>
                        <a href="<?php echo BASE_URL; ?>/wishlist.php">
                            Saved Wishlist
                        </a>
                        <a href="<?php echo BASE_URL; ?>/recovery-code.php">
                            Password recovery code
                        </a>
                        <?php if (is_admin()): ?>
                            <a href="<?php echo BASE_URL; ?>/admin/dashboard.php">
                                Admin Dashboard
                            </a>
                        <?php endif; ?>
                        <a href="<?php echo BASE_URL; ?>/logout.php">
                            Sign Out
                        </a>
                    </div>
                </div>
            </aside>

            <div class="luxury-card">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:24px;">
                    <h2 style="font-size:1.8rem;margin:0;">
                        Edit Profile
                    </h2>
                    <a
                        href="<?php echo BASE_URL; ?>/logout.php"
                        class="btn btn-outline btn-sm"
                    >SIGN OUT</a>
                </div>

                <?php if (!empty($errors)): ?>
                    <div
                        class="flash-banner flash-error"
                        role="alert"
                        style="padding:14px;margin-bottom:20px;"
                    >
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form
                    id="profileEditForm"
                    action="<?php echo BASE_URL; ?>/account.php"
                    method="post"
                >
                    <div class="form-group">
                        <label for="profileName" class="form-label">
                            FULL NAME *
                        </label>
                        <input
                            id="profileName"
                            name="name"
                            type="text"
                            class="form-input"
                            value="<?php echo e($name); ?>"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="profileEmail" class="form-label">
                            EMAIL ADDRESS
                        </label>
                        <input
                            id="profileEmail"
                            type="email"
                            class="form-input"
                            value="<?php echo e($user['email']); ?>"
                            disabled
                        >
                    </div>

                    <div class="form-group">
                        <label for="profilePhone" class="form-label">
                            PHONE / WHATSAPP NUMBER *
                        </label>
                        <input
                            id="profilePhone"
                            name="phone"
                            type="tel"
                            class="form-input"
                            value="<?php echo e($phone); ?>"
                            autocomplete="tel"
                            inputmode="tel"
                            pattern="(?:03[0-9]{9}|\+923[0-9]{9})"
                            minlength="11"
                            maxlength="13"
                            placeholder=""
                            aria-describedby="profilePhoneHelp"
                            required
                        >
                        <small id="profilePhoneHelp">
                            Spaces and letters are not allowed.
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="profileAddress" class="form-label">
                            DEFAULT SHIPPING ADDRESS
                        </label>
                        <textarea
                            id="profileAddress"
                            name="address"
                            rows="3"
                            class="form-textarea"
                            autocomplete="street-address"
                        ><?php echo e($address); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="profilePassword" class="form-label">
                            NEW PASSWORD
                        </label>
                        <input
                            id="profilePassword"
                            name="new_password"
                            type="password"
                            class="form-input"
                            autocomplete="new-password"
                            minlength="6"
                            placeholder="Leave blank to keep your current password"
                        >
                        <label style="display:flex;align-items:center;gap:8px;margin-top:10px;">
                            <input id="profileShowPassword" type="checkbox">
                            Show password
                        </label>
                    </div>

                    <button type="submit" class="btn btn-burgundy">
                        SAVE CHANGES
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    'use strict';

    var phone = document.getElementById('profilePhone');
    var password = document.getElementById('profilePassword');
    var showPassword = document.getElementById('profileShowPassword');
    var form = document.getElementById('profileEditForm');

    function validatePhone() {
        var valid = /^(?:03[0-9]{9}|\+923[0-9]{9})$/.test(phone.value);

        phone.setCustomValidity(
            valid
                ? ''
                : 'Phone number is required.'
        );
    }

    phone.addEventListener('input', validatePhone);
    phone.addEventListener('change', validatePhone);
    validatePhone();

    showPassword.addEventListener('change', function () {
        password.type = showPassword.checked ? 'text' : 'password';
    });

    form.addEventListener('submit', function (event) {
        validatePhone();

        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
        }
    });
}());
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
