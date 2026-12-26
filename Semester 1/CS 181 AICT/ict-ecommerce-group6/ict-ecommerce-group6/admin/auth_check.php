<?php
/**
 * Admin Authentication & Role Guard (admin/auth_check.php)
 * Included at the top of every admin page to ensure only logged-in admins can enter.
 */

require_once dirname(__DIR__) . '/includes/db_connect.php';
require_once dirname(__DIR__) . '/includes/functions.php';

require_admin();

const LOW_STOCK_LIMIT = 5;

/**
 * Render the shared Admin navigation bar so all admin pages match seamlessly.
 */
function render_admin_nav($current_tab = 'dashboard') {
    $tabs = [
        'dashboard' => ['label' => 'Dashboard',         'file' => 'dashboard.php'],
        'products'  => ['label' => 'Products & Categories', 'file' => 'products.php'],
        'orders'    => ['label' => 'Orders & Receipts', 'file' => 'orders.php'],
        'posts'     => ['label' => 'Journal Posts',     'file' => 'posts.php'],
        'messages'  => ['label' => 'Messages & Newsletter', 'file' => 'messages.php'],
        'users'     => ['label' => 'Users',             'file' => 'users.php'],
    ];

    echo '<nav class="admin-nav" aria-label="Admin navigation">';
    foreach ($tabs as $key => $tab) {
        $cls = ($current_tab === $key) ? 'btn btn-burgundy btn-sm' : 'btn btn-outline btn-sm';
        $current = $current_tab === $key ? ' aria-current="page"' : '';
        echo '<a href="' . BASE_URL . '/admin/' . $tab['file'] . '" class="' . $cls . '"' . $current . '>' . e($tab['label']) . '</a>';
    }
    echo '</nav>';
}
