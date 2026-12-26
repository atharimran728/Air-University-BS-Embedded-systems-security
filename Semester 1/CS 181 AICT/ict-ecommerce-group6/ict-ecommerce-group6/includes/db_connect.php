<?php
/**
 * Local XAMPP connection and database setup check.
 */

$db_host = 'localhost';
$db_port = filter_var(
    getenv('DB_PORT') ?: '3306',
    FILTER_VALIDATE_INT,
    ['options' => [
        'min_range' => 1,
        'max_range' => 65535
    ]]
);

if ($db_port === false) {
    $db_port = 3306;
}
$db_name = 'group6_store';
$db_user = 'root';
$db_pass = '';

$dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

function database_setup_error(string $message): void {
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Retry-After: 60');
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'api.php') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $message]);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo "PARFUMANTO database setup\n\n" . $message;
    }
    exit;
}

if (!extension_loaded('pdo_mysql')) {
    database_setup_error(
        'The PDO MySQL extension is unavailable. '
        . 'Enable pdo_mysql in php.ini and restart Apache.'
    );
}

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
    $requiredTables = [
        'users', 'categories', 'products', 'orders', 'order_items', 'order_tracking',
        'payments', 'wishlist', 'reviews', 'posts', 'messages', 'newsletter',
    ];
    $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missingTables = array_diff($requiredTables, $existingTables);
    if ($missingTables) {
        database_setup_error(
            'The database "' . $db_name . '" is missing: ' . implode(', ', $missingTables)
            . '. See the README for a clean import. Export any existing data before repairing this database.'
        );
    }

    // Earlier Group 6 installs pre-date password recovery. Add its table without
    // touching existing users or orders. Restricted database accounts can use
    // the separate migration through an administrator.
    $password_recovery_available = in_array('password_recovery', $existingTables, true);
    if (!$password_recovery_available) {
        try {
            $migration_path = __DIR__ . '/../setup/add-password-recovery.sql';
            if (!is_readable($migration_path)) {
            error_log('PARFUMANTO: Password recovery migration file is missing or unreadable.' );
            }
            if (is_readable($migration_path)) {
                $migration = file_get_contents($migration_path);
                if ($migration !== false) {
                    $pdo->exec($migration);

                    $updatedTables = $pdo->query('SHOW TABLES')
                    ->fetchAll(PDO::FETCH_COLUMN);

                    $password_recovery_available = in_array('password_recovery', $updatedTables, true);
                }
            }
        } catch (PDOException $exception) {
            error_log('PARFUMANTO password recovery upgrade: ' . $exception->getMessage());
        }
    }
} catch (PDOException $exception) {
    error_log('PARFUMANTO database connection: ' . $exception->getMessage());
    database_setup_error(
        'Cannot connect to "' . $db_name . '". Start MySQL in XAMPP, import the included database.sql, '
        . 'and check the host, port and credentials in includes/db_connect.php.'
    );
}
