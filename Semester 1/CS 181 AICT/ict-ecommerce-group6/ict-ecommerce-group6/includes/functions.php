<?php
/**
 * Shared Helper Functions for PARFUMANTO
 * Plain procedural PHP functions with comments for easy understanding.
 */

// The project folder is placed directly inside XAMPP's htdocs.
define('BASE_URL', '/' . rawurlencode(basename(dirname(__DIR__))));

if (session_status() === PHP_SESSION_NONE) {
    // Isolate this store's login and bag from older copies on localhost.
    session_name('PARFUMANTO_GROUP6');
    session_set_cookie_params(['path' => BASE_URL . '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Validate stored login sessions against the current password hash.
if (isset($pdo, $_SESSION['user_id'])) {
    $session_check = $pdo->prepare('SELECT password, role FROM users WHERE user_id = ?');
    $session_check->execute([(int)$_SESSION['user_id']]);
    $session_user = $session_check->fetch();
    if (!$session_user || !hash_equals(
        (string)($_SESSION['password_version'] ?? ''),
        hash('sha256', $session_user['password'])
    )) {
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $_SESSION['user_role'] = $session_user['role'];
    }
}

function valid_new_password($password): bool {
    return is_string($password) && strlen($password) >= 6
        && strlen($password) <= 72 && strpos($password, "\0") === false;
}

/**
 * Safely escape text for HTML output to prevent XSS attacks.
 */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Store a one-time flash message in the session (success, error, or info).
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

/**
 * Display and clear the current flash message if one exists.
 */
function display_flash() {
    if (!empty($_SESSION['flash'])) {
        $type = e($_SESSION['flash']['type']);
        $msg  = e($_SESSION['flash']['message']);
        unset($_SESSION['flash']);
        echo "<div class=\"flash-banner flash-{$type}\" role=\"alert\">";
        echo "  <div class=\"container flash-inner\">";
        echo "    <span>{$msg}</span>";
        echo "    <button type=\"button\" class=\"flash-close\" aria-label=\"Close notification\">&times;</button>";
        echo "  </div>";
        echo "</div>";
    }
}

/**
 * Check if a user is currently logged in.
 */
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

/**
 * Check if the logged-in user has the 'admin' role.
 */
function is_admin() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Require a logged-in user to access a page; otherwise redirect to login.php.
 */
function require_login($redirect_after = '') {
    if (!is_logged_in()) {
        set_flash('error', 'Please sign in to continue.');
        $target = BASE_URL . '/login.php';
        if ($redirect_after !== '') {
            $target .= '?redirect=' . urlencode($redirect_after);
        }
        header('Location: ' . $target);
        exit;
    }
}

/**
 * Require an admin user to access an admin page.
 */
function require_admin() {
    if (!is_admin()) {
        set_flash('error', 'Administrator access is required.');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Format a numeric amount as USD currency (e.g. $158.00).
 */
function format_price($amount) {
    return '$' . number_format((float)$amount, 2);
}

/**
 * Calculate bottle price based on selected size (30ml, 50ml standard, 100ml).
 * Keeps pricing consistent on both client display and server checkout.
 */
function calculate_size_price($base_price, $size = '50ml') {
    $base = (float)$base_price;
    if ($size === '30ml') {
        return round($base * 0.75, 2);
    }
    if ($size === '100ml') {
        return round($base * 1.45, 2);
    }
    return round($base, 2); // Default 50ml
}

/**
 * Fetch average star rating and total review count for a product from the database.
 */
function get_product_rating($pdo, $product_id) {
    $stmt = $pdo->prepare('SELECT AVG(rating) AS avg_rating, COUNT(*) AS review_count FROM reviews WHERE product_id = ?');
    $stmt->execute([(int)$product_id]);
    $row = $stmt->fetch();

    $count = (int)($row['review_count'] ?? 0);
    $avg   = $count > 0 ? round((float)$row['avg_rating'], 1) : 5.0;

    return [
        'avg'   => $avg,
        'count' => $count
    ];
}

/**
 * Render 5 inline SVG stars filled according to the numeric rating.
 */
function render_stars($rating) {
    $rounded = (int)round((float)$rating);
    $html = '<span class="star-row" aria-label="Rated ' . e($rating) . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $filled = ($i <= $rounded) ? 'star-filled' : 'star-empty';
        $html .= '<svg class="star-icon ' . $filled . '" viewBox="0 0 20 20" width="12" height="12" aria-hidden="true">';
        $html .= '<path d="M10 1.5l2.57 5.21 5.75.84-4.16 4.05.98 5.72L10 14.62l-5.14 2.7.98-5.72-4.16-4.05 5.75-.84L10 1.5z"/>';
        $html .= '</svg>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Return the ordered list of statuses for the order tracking timeline.
 */
function get_order_steps() {
    return [
        'Order placed',
        'Processing',
        'Shipped',
        'Out for delivery',
        'Delivered'
    ];
}

/**
 * Cancel an unshipped order and restore its stock exactly once.
 * Pass the customer ID for customer requests. Admin requests may omit it.
 */
function cancel_order(PDO $pdo, int $order_id, ?int $user_id = null): bool {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT user_id, status, payment_status FROM orders WHERE order_id = ? FOR UPDATE');
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();
        if (
            !$order
            || ($user_id !== null && (int)$order['user_id'] !== $user_id)
            || !in_array($order['status'], ['Order placed', 'Processing'], true)
        ) {
            $pdo->rollBack();
            return false;
        }

        $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? ORDER BY product_id');
        $items->execute([$order_id]);
        $restore = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?');
        foreach ($items->fetchAll() as $item) {
            $restore->execute([(int)$item['quantity'], (int)$item['product_id']]);
        }

        $payment_status = $order['payment_status'] === 'Paid' ? 'Refund Pending' : 'Cancelled';
        $update = $pdo->prepare('UPDATE orders SET status = ?, payment_status = ? WHERE order_id = ?');
        $update->execute(['Cancelled', $payment_status, $order_id]);
        $payment = $pdo->prepare('UPDATE payments SET status = ? WHERE order_id = ?');
        $payment->execute([$payment_status, $order_id]);
        $tracking = $pdo->prepare('INSERT INTO order_tracking (order_id, status) VALUES (?, ?)');
        $tracking->execute([$order_id, 'Cancelled']);
        $pdo->commit();
        return true;
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('PARFUMANTO cancellation: ' . $exception->getMessage());
        return false;
    }
}

/**
 * Get the user's wishlist product IDs as an array of integers.
 */
function get_user_wishlist_ids($pdo) {
    if (!is_logged_in()) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT product_id FROM wishlist WHERE user_id = ?');
    $stmt->execute([(int)$_SESSION['user_id']]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Validate and save an uploaded image securely (type and size checks).
 * Returns ['success' => true, 'path' => 'uploads/...'] or ['success' => false, 'error' => '...'].
 */
function validate_uploaded_image($file, $target_subdir = 'products', $prefix = 'img_') {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'Please select an image file to upload.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload failed. Please try again.'];
    }

    // Maximum file size: 5 MB
    $max_bytes = 5 * 1024 * 1024;
    if ($file['size'] > $max_bytes) {
        return ['success' => false, 'error' => 'Image file must be smaller than 5 MB.'];
    }

    // Check real MIME type using fileinfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowed_mimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed_mimes[$mime])) {
        return ['success' => false, 'error' => 'Only JPG, PNG, and WEBP image files are allowed.'];
    }

    $ext = $allowed_mimes[$mime];
    $safe_name = $prefix . uniqid('', true) . '.' . $ext;
    $relative_path = 'uploads/' . $target_subdir . '/' . $safe_name;
    $absolute_dir  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $target_subdir;

    if (!is_dir($absolute_dir)) {
        mkdir($absolute_dir, 0755, true);
    }

    $absolute_path = $absolute_dir . DIRECTORY_SEPARATOR . $safe_name;
    if (!move_uploaded_file($file['tmp_name'], $absolute_path)) {
        return ['success' => false, 'error' => 'Could not save the uploaded image on the server.'];
    }

    return ['success' => true, 'path' => $relative_path];
}

/**
 * Update an existing bag line and recheck inventory.
 * Returns the quantity kept in the bag.
 */
function update_bag_quantity(PDO $pdo, string $key, int $quantity): int {
    $item = $_SESSION['cart'][$key] ?? null;
    if (!$item) {
        return 0;
    }
    if ($quantity > 0) {
        $stmt = $pdo->prepare('SELECT stock FROM products WHERE product_id = ?');
        $stmt->execute([$item['product_id']]);
        $quantity = min($quantity, (int)$stmt->fetchColumn());
    }
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$key]);
        return 0;
    }

    $_SESSION['cart'][$key]['quantity'] = $quantity;
    return $quantity;
}

/**
 * Count total items currently stored in the PHP session cart.
 */
function get_session_cart_count() {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += (int)($item['quantity'] ?? 0);
    }
    return $total;
}

/**
 * Resolve an image path to a browser-usable URL with fallback.
 */
function asset_url($path) {
    // Always point to a file inside this project (never an outside website)
    if (empty($path)) {
        return BASE_URL . '/assets/images/product-coco-mademoiselle.jpg';
    }
    return BASE_URL . '/' . ltrim($path, '/');
}
