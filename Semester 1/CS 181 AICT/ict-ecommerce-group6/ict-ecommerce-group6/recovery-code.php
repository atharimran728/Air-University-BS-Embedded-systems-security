<?php

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/password_recovery.php';

require_login('recovery-code.php');
header('Cache-Control: no-store');
if (!$password_recovery_available) {
    database_setup_error(
        'Password recovery needs a database update. Select group6_store in phpMyAdmin and import setup/add-password-recovery.sql.'
    );
}

$error = '';
$code = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['current_password'] ?? '';
    if (!is_recovery_submission_valid() || !is_string($password) || $password === '') {
        $error = 'Enter your current password and try again.';
    } else {
        try {
            $pdo->beginTransaction();
            $user = recovery_user($pdo, 'user_id', (int)$_SESSION['user_id']);
            if (!$user || !password_verify($password, $user['password'])) {
                $pdo->rollBack();
                $error = 'The current password is incorrect.';
            } else {
                $code = strtoupper(bin2hex(random_bytes(16)));
                $stmt = $pdo->prepare(
                    'INSERT INTO password_recovery (user_id, code_hash) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE code_hash = VALUES(code_hash), created_at = CURRENT_TIMESTAMP'
                );
                $stmt->execute([$user['user_id'], hash('sha256', $code)]);
                $pdo->commit();
                unset($_SESSION['recovery_token']);
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $code = null;
            error_log('PARFUMANTO recovery setup: ' . $exception->getMessage());
            $error = 'Could not generate a recovery code right now. Try again.';
        }
    }
}

$page_title = 'Password Recovery Code';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container"><h1>Password Recovery Code</h1></div>
</section>
<section class="section-pad">
    <div class="container" style="max-width:560px;">
        <div class="luxury-card">
            <?php if ($code !== null): ?>
                <h2>Your new recovery code</h2>
                <p style="overflow-wrap:anywhere;"><strong><?php echo e(implode('-', str_split($code, 8))); ?></strong></p>
                <p>Save this code somewhere private. It is shown once and can be used once. Your previous code has been replaced.</p>
            <?php else: ?>
                <h2>Generate a recovery code</h2>
                <p>Save a code before you need to reset your password. This local site uses a saved code for password recovery.</p>
                <?php if ($error !== ''): ?>
                    <p role="alert" class="flash-banner flash-error"><?php echo e($error); ?></p>
                <?php endif; ?>
                <form action="<?php echo BASE_URL; ?>/recovery-code.php" method="post" data-validate="true">
                    <input type="hidden" name="recovery_token" value="<?php echo e(recovery_token()); ?>">
                    <div class="form-group">
                        <label class="form-label" for="recoveryCurrentPassword">Current password</label>
                        <div class="password-field-wrap">
                            <input class="form-input" id="recoveryCurrentPassword" name="current_password" type="password" autocomplete="current-password" data-required="true" data-label="Current password">
                            <button class="password-toggle-btn" type="button" aria-label="Show password" aria-pressed="false" aria-controls="recoveryCurrentPassword">Show</button>
                        </div>
                    </div>
                    <button class="btn btn-burgundy" type="submit">Generate recovery code</button>
                </form>
            <?php endif; ?>
            <p style="margin-top:16px;"><a href="<?php echo BASE_URL; ?>/account.php">Back to my account</a></p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
