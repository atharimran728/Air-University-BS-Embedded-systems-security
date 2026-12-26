<?php

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/password_recovery.php';

header('Cache-Control: no-store');
if (!$password_recovery_available) {
    database_setup_error(
        'Password recovery needs a database update. Select group6_store in phpMyAdmin and import setup/add-password-recovery.sql.'
    );
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $raw_code = $_POST['code'] ?? '';
    $code = is_string($raw_code) ? strtoupper(str_replace([' ', '-'], '', trim($raw_code))) : '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!is_recovery_submission_valid()) {
        $error = 'The form expired. Please try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/\A[0-9A-F]{32}\z/', $code)) {
        $error = 'Enter the account email and a valid recovery code.';
    } elseif (!valid_new_password($password) || $password !== $confirm) {
        $error = 'Enter matching passwords of 6 to 72 bytes.';
    } else {
        try {
            $pdo->beginTransaction();
            $user = recovery_user($pdo, 'email', $email);
            $stmt = $pdo->prepare('SELECT code_hash FROM password_recovery WHERE user_id = ? FOR UPDATE');
            $stmt->execute([$user['user_id'] ?? 0]);
            $stored_hash = $stmt->fetchColumn();
            if (!$user || !$stored_hash || !hash_equals($stored_hash, hash('sha256', $code))) {
                $pdo->rollBack();
                $error = 'The email or recovery code is incorrect.';
            } else {
                $update = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
                $update->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
                $delete = $pdo->prepare('DELETE FROM password_recovery WHERE user_id = ?');
                $delete->execute([$user['user_id']]);
                $pdo->commit();
                $_SESSION = [];
                session_regenerate_id(true);
                set_flash('success', 'Password reset. Sign in with your new password, then generate a new recovery code.');
                header('Location: ' . BASE_URL . '/login.php');
                exit;
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('PARFUMANTO password reset: ' . $exception->getMessage());
            $error = 'Could not reset the password right now. Try again.';
        }
    }
}

$page_title = 'Forgot Password';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container"><h1>Forgot Password</h1></div>
</section>
<section class="section-pad">
    <div class="container" style="max-width:560px;">
        <div class="luxury-card">
            <h2>Reset your password</h2>
            <p>Use the recovery code you saved from My Account. If you have no saved code, contact the person who manages this local installation.</p>
            <?php if ($error !== ''): ?>
                <p role="alert" class="flash-banner flash-error"><?php echo e($error); ?></p>
            <?php endif; ?>
            <form action="<?php echo BASE_URL; ?>/forgot-password.php" method="post" data-validate="true">
                <input type="hidden" name="recovery_token" value="<?php echo e(recovery_token()); ?>">
                <div class="form-group">
                    <label class="form-label" for="resetEmail">Email address</label>
                    <input class="form-input" id="resetEmail" name="email" type="email" value="<?php echo e($email); ?>" autocomplete="email" maxlength="150" data-required="true" data-label="Email address">
                </div>
                <div class="form-group">
                    <label class="form-label" for="resetCode">Recovery code</label>
                    <input class="form-input" id="resetCode" name="code" type="text" autocomplete="off" maxlength="40" data-required="true" data-label="Recovery code">
                </div>
                <div class="form-group">
                    <label class="form-label" for="resetPassword">New password</label>
                    <div class="password-field-wrap">
                        <input class="form-input" id="resetPassword" name="password" type="password" autocomplete="new-password" data-required="true" data-minlength="6" data-label="New password">
                        <button class="password-toggle-btn" type="button" aria-label="Show password" aria-pressed="false" aria-controls="resetPassword">Show</button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="resetConfirm">Confirm new password</label>
                    <div class="password-field-wrap">
                        <input class="form-input" id="resetConfirm" name="confirm_password" type="password" autocomplete="new-password" data-required="true" data-label="Confirm new password">
                        <button class="password-toggle-btn" type="button" aria-label="Show password" aria-pressed="false" aria-controls="resetConfirm">Show</button>
                    </div>
                </div>
                <button class="btn btn-burgundy" type="submit">Reset password</button>
            </form>
            <p style="margin-top:16px;"><a href="<?php echo BASE_URL; ?>/login.php">Back to sign in</a></p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
