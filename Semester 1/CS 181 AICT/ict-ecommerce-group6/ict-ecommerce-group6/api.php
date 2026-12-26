<?php
/**
 * Local PHP helper for the website (api.php)
 *
 * This file is NOT an internet API and it does not download products or images.
 * Product names, prices, notes, and photos all live in MySQL (database.sql)
 * and in the assets/images folder.
 *
 * The browser only talks to this file on the same site for:
 *  - Search suggestions (reads the products table)
 *  - Shopping cart (saves the bag in the PHP session)
 *  - Wishlist heart (requires login)
 *  - Newsletter form
 */

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

// ------------------------------------------------------------------
// 1. LIVE SEARCH SUGGESTIONS
// ------------------------------------------------------------------
if ($action === 'search') {
    $q = trim($_GET['q'] ?? '');
    if ($q === '') {
        echo json_encode(['items' => []]);
        exit;
    }

    $like = '%' . $q . '%';
    $stmt = $pdo->prepare('
        SELECT product_id, name, brand, price, image
        FROM products
        WHERE name LIKE ? OR brand LIKE ? OR notes LIKE ? OR fragrance_type LIKE ?
        ORDER BY featured DESC, name ASC
        LIMIT 6
    ');
    $stmt->execute([$like, $like, $like, $like]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['image_url'] = asset_url($row['image']);
        $row['price_formatted'] = format_price($row['price']);
        $row['url'] = BASE_URL . '/product.php?id=' . (int)$row['product_id'];
    }

    echo json_encode(['items' => $rows]);
    exit;
}

// ------------------------------------------------------------------
// 2. CART SESSION ACTIONS
// ------------------------------------------------------------------
if ($action === 'cart_get') {
    $cart = $_SESSION['cart'] ?? [];
    echo json_encode(['success' => true, 'cart' => array_values($cart)]);
    exit;
}

if ($action === 'cart_add') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity   = max(1, (int)($_POST['quantity'] ?? 1));
    $size       = $_POST['size'] ?? '50ml';
    if (!in_array($size, ['30ml', '50ml', '100ml'], true)) {
        $size = '50ml';
    }

    $stmt = $pdo->prepare('SELECT product_id, name, brand, price, stock, image FROM products WHERE product_id = ?');
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
        exit;
    }

    if ((int)$product['stock'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'This fragrance is currently out of stock.']);
        exit;
    }

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Unique cart key combines product ID and bottle size
    $key = $product_id . '_' . $size;
    $unit_price = calculate_size_price($product['price'], $size);

    if (isset($_SESSION['cart'][$key])) {
        $new_qty = $_SESSION['cart'][$key]['quantity'] + $quantity;
        $_SESSION['cart'][$key]['quantity'] = min((int)$product['stock'], $new_qty);
    } else {
        $_SESSION['cart'][$key] = [
            'key'        => $key,
            'product_id' => (int)$product['product_id'],
            'name'       => $product['name'],
            'brand'      => $product['brand'],
            'size'       => $size,
            'price'      => $unit_price,
            'quantity'   => min((int)$product['stock'], $quantity),
            'image_url'  => asset_url($product['image']),
        ];
    }

    echo json_encode([
        'success' => true,
        'cart'    => array_values($_SESSION['cart']),
        'count'   => get_session_cart_count()
    ]);
    exit;
}

if ($action === 'cart_update') {
    $key = $_POST['key'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 1);

    update_bag_quantity($pdo, $key, $quantity);

    echo json_encode([
        'success' => true,
        'cart'    => array_values($_SESSION['cart'] ?? []),
        'count'   => get_session_cart_count()
    ]);
    exit;
}

if ($action === 'cart_remove') {
    $key = $_POST['key'] ?? '';
    if (isset($_SESSION['cart'][$key])) {
        unset($_SESSION['cart'][$key]);
    }

    echo json_encode([
        'success' => true,
        'cart'    => array_values($_SESSION['cart'] ?? []),
        'count'   => get_session_cart_count()
    ]);
    exit;
}

// ------------------------------------------------------------------
// 3. WISHLIST TOGGLE
// ------------------------------------------------------------------
if ($action === 'wishlist_toggle') {
    if (!is_logged_in()) {
        echo json_encode([
            'success'      => false,
            'auth_required'=> true,
            'message'      => 'Please sign in to save fragrances to your wishlist.'
        ]);
        exit;
    }

    $product_id = (int)($_POST['product_id'] ?? 0);
    $user_id    = (int)$_SESSION['user_id'];

    $check = $pdo->prepare('SELECT wishlist_id FROM wishlist WHERE user_id = ? AND product_id = ?');
    $check->execute([$user_id, $product_id]);
    $existing = $check->fetch();

    if ($existing) {
        $del = $pdo->prepare('DELETE FROM wishlist WHERE wishlist_id = ?');
        $del->execute([$existing['wishlist_id']]);
        echo json_encode(['success' => true, 'wishlisted' => false, 'message' => 'Removed from wishlist.']);
    } else {
        $ins = $pdo->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)');
        $ins->execute([$user_id, $product_id]);
        echo json_encode(['success' => true, 'wishlisted' => true, 'message' => 'Added to your wishlist.']);
    }
    exit;
}

// ------------------------------------------------------------------
// 4. NEWSLETTER SUBSCRIPTION
// ------------------------------------------------------------------
if ($action === 'newsletter_subscribe') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }

    // Check if email is already subscribed
    $check = $pdo->prepare('SELECT subscriber_id FROM newsletter WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetch()) {
        echo json_encode(['success' => true, 'message' => 'You are already on our private list.']);
        exit;
    }

    $ins = $pdo->prepare('INSERT INTO newsletter (email) VALUES (?)');
    $ins->execute([$email]);
    echo json_encode(['success' => true, 'message' => 'Thank you. You are subscribed to Parfumanto updates.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
