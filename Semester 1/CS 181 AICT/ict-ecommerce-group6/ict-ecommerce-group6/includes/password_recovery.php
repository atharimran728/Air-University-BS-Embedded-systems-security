<?php

function recovery_token(): string {
    if (!isset($_SESSION['recovery_token'])) {
        $_SESSION['recovery_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['recovery_token'];
}

function is_recovery_submission_valid(): bool {
    $token = $_POST['recovery_token'] ?? null;
    return is_string($token)
        && isset($_SESSION['recovery_token'])
        && hash_equals($_SESSION['recovery_token'], $token);
}

function recovery_user(PDO $pdo, string $field, $value): ?array {
    $sql = $field === 'email'
        ? 'SELECT user_id, password FROM users WHERE email = ? FOR UPDATE'
        : 'SELECT user_id, password FROM users WHERE user_id = ? FOR UPDATE';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$value]);
    return $stmt->fetch() ?: null;
}
