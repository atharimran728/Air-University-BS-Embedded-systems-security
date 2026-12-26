<?php
/**
 * Admin catalog management.
 */
require_once __DIR__ . '/auth_check.php';

$_SESSION['catalog_token'] ??= bin2hex(random_bytes(32));
$catalog_url = BASE_URL . '/admin/products.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirect = $catalog_url . '#catalog';
    $new_image = null;
    try {
        $token = $_POST['catalog_token'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['catalog_token'], $token)) {
            throw new DomainException('This form expired. Refresh the page and try again.');
        }

        $category_action = $_POST['category_action'] ?? '';
        $action = $_POST['product_action'] ?? '';
        if ($category_action !== '') {
            $category_id = (int)($_POST['category_id'] ?? 0);
            $name = trim((string)($_POST['category_name'] ?? ''));
            $redirect = $catalog_url . '#categories';
            if ($category_action === 'add' || $category_action === 'rename') {
                if ($name === '' || mb_strlen($name) > 100) {
                    throw new DomainException('Enter a category name of up to 100 characters.');
                }
                if ($category_action === 'add') {
                    $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
                    $stmt->execute([$name]);
                } else {
                    $stmt = $pdo->prepare('UPDATE categories SET name = ? WHERE category_id = ?');
                    $stmt->execute([$name, $category_id]);
                }
                set_flash('success', 'Category saved.');
            } elseif ($category_action === 'delete') {
                $stmt = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
                $stmt->execute([$category_id]);
                set_flash('info', $stmt->rowCount() ? 'Category deleted.' : 'Category not found.');
            } else {
                throw new DomainException('Choose a valid category action.');
            }
        } else {
            $product_id = (int)($_POST['product_id'] ?? 0);
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 2147483647],
            ]);

            if ($action === 'delete') {
                $stmt = $pdo->prepare('DELETE FROM products WHERE product_id = ?');
                $stmt->execute([$product_id]);
                set_flash('info', $stmt->rowCount() ? 'Product deleted.' : 'Product not found.');
            } elseif ($action === 'stock') {
                if ($product_id < 1 || $stock === false) {
                    throw new DomainException('Enter a whole stock quantity of zero or greater.');
                }
                $stmt = $pdo->prepare('UPDATE products SET stock = ? WHERE product_id = ?');
                $stmt->execute([$stock, $product_id]);
                set_flash('success', 'Stock saved.');
            } elseif ($action === 'save') {
                $redirect = $catalog_url . ($product_id > 0 ? '?edit=' . $product_id : '') . '#product-editor';
                $name = trim((string)($_POST['name'] ?? ''));
                $brand = trim((string)($_POST['brand'] ?? ''));
                $description = trim((string)($_POST['description'] ?? ''));
                $family = trim((string)($_POST['fragrance_type'] ?? ''));
                $notes = trim((string)($_POST['notes'] ?? ''));
                $price = trim((string)($_POST['price'] ?? ''));
                $category_id = (int)($_POST['category_id'] ?? 0);
                $featured = isset($_POST['featured']) ? 1 : 0;
                if (
                    $name === '' || mb_strlen($name) > 150 || $brand === '' || mb_strlen($brand) > 100
                    || $family === '' || mb_strlen($family) > 80 || $description === '' || $notes === ''
                ) {
                    throw new DomainException('Enter a name, brand, family, description and notes. Check the field lengths.');
                }
                if (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $price) || (float)$price <= 0) {
                    throw new DomainException('Enter a positive price with up to two decimal places.');
                }
                if ($stock === false || $category_id < 1) {
                    throw new DomainException('Choose a category and enter a whole stock quantity of zero or greater.');
                }

                $image = 'assets/images/product-coco-mademoiselle.jpg';
                if ($product_id > 0) {
                    $stmt = $pdo->prepare('SELECT image FROM products WHERE product_id = ?');
                    $stmt->execute([$product_id]);
                    $saved_image = $stmt->fetchColumn();
                    if ($saved_image === false) {
                        throw new DomainException('This product no longer exists.');
                    }
                    $image = $saved_image;
                }

                if (($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $upload = validate_uploaded_image($_FILES['image_file'], 'products', 'prod_');
                    if (!$upload['success']) {
                        throw new DomainException($upload['error']);
                    }
                    $new_image = $image = $upload['path'];
                }

                $values = [$name, $brand, $description, $family, $notes, $price, $stock, $image, $category_id, $featured];
                if ($product_id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE products SET name = ?, brand = ?, description = ?, fragrance_type = ?, notes = ?,
                         price = ?, stock = ?, image = ?, category_id = ?, featured = ? WHERE product_id = ?'
                    );
                    $stmt->execute([...$values, $product_id]);
                    set_flash('success', 'Product updated successfully.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO products (name, brand, description, fragrance_type, notes, price, stock, image, category_id, featured)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute($values);
                    set_flash('success', 'New fragrance added to the collection.');
                }
                $redirect = $catalog_url . '#catalog';
            } else {
                throw new DomainException('Choose a valid product action.');
            }
        }
    } catch (DomainException $exception) {
        set_flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        if ($new_image !== null) {
            $stored_file = dirname(__DIR__) . '/' . $new_image;
            if (is_file($stored_file)) {
                unlink($stored_file);
            }
        }
        $code = (int)($exception->errorInfo[1] ?? 0);
        if ($code === 1062 && $category_action !== '') {
            set_flash('error', 'A category with that name already exists.');
        } elseif ($code === 1451) {
            set_flash('error', 'This record is still in use and cannot be deleted.');
        } elseif ($code === 1452 && $action === 'save') {
            set_flash('error', 'That category is no longer available. Choose another category.');
        } else {
            error_log('PARFUMANTO catalog: ' . $exception->getMessage());
            set_flash('error', 'The catalog change could not be saved. Please try again.');
        }
    }
    header('Location: ' . $redirect);
    exit;
}

$edit_product = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit_product = $stmt->fetch();
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$search = trim((string)($_GET['q'] ?? ''));
$category_filter = (int)($_GET['category'] ?? 0);
$stock_filter = $_GET['inventory'] ?? '';
$conditions = [];
$params = [];
if ($search !== '') {
    $conditions[] = '(p.name LIKE ? OR p.brand LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($category_filter > 0) {
    $conditions[] = 'p.category_id = ?';
    $params[] = $category_filter;
}
if ($stock_filter === 'low') {
    $conditions[] = 'p.stock BETWEEN 1 AND ?';
    $params[] = LOW_STOCK_LIMIT;
} elseif ($stock_filter === 'out') {
    $conditions[] = 'p.stock = 0';
} elseif ($stock_filter === 'featured') {
    $conditions[] = 'p.featured = 1';
}

$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id'
    . $where . ' ORDER BY p.product_id DESC'
);
$stmt->execute($params);
$products = $stmt->fetchAll();

$page_title = 'Admin Products';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow-label">CATALOG MANAGEMENT</span>
        <h1>Products &amp; Categories</h1>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php render_admin_nav('products'); ?>

        <div class="admin-catalog-shortcuts">
            <a class="btn btn-burgundy" href="#catalog">Find or edit a product</a>
            <a class="btn btn-outline" href="<?php echo e($catalog_url); ?>#product-editor">Add a product</a>
            <a class="btn btn-outline" href="#categories">Manage categories</a>
        </div>

        <div class="product-detail-grid admin-editor-grid">
            <!-- Add / Edit Product Form -->
            <div class="luxury-card" id="product-editor">
                <h2 style="font-size:1.6rem;margin-bottom:16px;">
                    <?php echo $edit_product ? 'Edit ' . e($edit_product['name']) : 'Add New Fragrance'; ?>
                </h2>

                <form action="<?php echo BASE_URL; ?>/admin/products.php" method="POST" enctype="multipart/form-data" data-validate="true">
                    <input type="hidden" name="catalog_token" value="<?php echo e($_SESSION['catalog_token']); ?>">
                    <input type="hidden" name="product_action" value="save">
                    <input type="hidden" name="product_id" value="<?php echo (int)($edit_product['product_id'] ?? 0); ?>">

                    <div class="form-group">
                        <label class="form-label" for="product-name">PERFUME NAME *</label>
                        <input type="text" id="product-name" name="name" maxlength="150" class="form-input" value="<?php echo e($edit_product['name'] ?? ''); ?>" data-required="true" data-label="Perfume name">
                    </div>

                    <div class="admin-fields admin-fields-two">
                        <div class="form-group">
                            <label class="form-label" for="product-brand">BRAND / HOUSE *</label>
                            <input type="text" id="product-brand" name="brand" maxlength="100" class="form-input" value="<?php echo e($edit_product['brand'] ?? ''); ?>" data-required="true" data-label="Brand">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="product-category_id">CATEGORY *</label>
                            <select id="product-category_id" name="category_id" class="form-select">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int)$cat['category_id']; ?>" <?php echo ((int)($edit_product['category_id'] ?? 1) === (int)$cat['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo e($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="admin-fields admin-fields-three">
                        <div class="form-group">
                            <label class="form-label" for="product-price">PRICE (USD) *</label>
                            <input type="number" min="0.01" max="99999999.99" step="0.01" id="product-price" name="price" class="form-input" value="<?php echo e($edit_product['price'] ?? '150.00'); ?>" data-required="true" data-label="Price">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="product-stock">STOCK *</label>
                            <input type="number" min="0" step="1" id="product-stock" name="stock" class="form-input" value="<?php echo e($edit_product['stock'] ?? '15'); ?>" data-required="true" data-label="Stock">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="product-fragrance_type">FAMILY *</label>
                            <input type="text" id="product-fragrance_type" name="fragrance_type" maxlength="80" class="form-input" value="<?php echo e($edit_product['fragrance_type'] ?? 'Floral'); ?>" data-required="true" data-label="Fragrance family">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="product-notes">OLFACTORY NOTES *</label>
                        <input type="text" id="product-notes" name="notes" class="form-input" value="<?php echo e($edit_product['notes'] ?? ''); ?>" placeholder="Top: ... | Heart: ... | Base: ..." data-required="true" data-label="Notes">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="product-description">DESCRIPTION *</label>
                        <textarea id="product-description" name="description" rows="3" class="form-textarea" data-required="true" data-label="Description"><?php echo e($edit_product['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="product-image_file">BOTTLE IMAGE (JPG/PNG/WEBP, max 5MB)</label>
                        <input type="file" id="product-image_file" name="image_file" accept="image/jpeg,image/png,image/webp" class="form-input">
                    </div>

                    <div class="form-group">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" name="featured" value="1" <?php echo !empty($edit_product['featured']) ? 'checked' : ''; ?>>
                            <span>Feature in Home Page Best Sellers</span>
                        </label>
                    </div>

                    <div class="admin-catalog-actions">
                        <button type="submit" class="btn btn-burgundy"><?php echo $edit_product ? 'SAVE CHANGES' : 'ADD PRODUCT'; ?></button>
                        <?php if ($edit_product): ?>
                            <a href="<?php echo BASE_URL; ?>/admin/products.php" class="btn btn-outline">CANCEL</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="luxury-card" id="categories">
                <h2>Categories</h2>
                <form action="<?php echo e($catalog_url); ?>" method="post" class="admin-category-form">
                    <input type="hidden" name="catalog_token" value="<?php echo e($_SESSION['catalog_token']); ?>">
                    <input type="hidden" name="category_action" value="add">
                    <input type="text" name="category_name" class="form-input" placeholder="New category name" aria-label="New category name" maxlength="100" required>
                    <button type="submit" class="btn btn-burgundy btn-sm">Add category</button>
                </form>

                <ul class="admin-category-list">
                    <?php foreach ($categories as $cat): ?>
                        <li>
                            <form action="<?php echo e($catalog_url); ?>" method="post" class="admin-category-form">
                                <input type="hidden" name="catalog_token" value="<?php echo e($_SESSION['catalog_token']); ?>">
                                <input type="hidden" name="category_action" value="rename">
                                <input type="hidden" name="category_id" value="<?php echo (int)$cat['category_id']; ?>">
                                <input type="text" name="category_name" class="form-input" value="<?php echo e($cat['name']); ?>" aria-label="Rename <?php echo e($cat['name']); ?>" maxlength="100" required>
                                <button type="submit" class="btn btn-outline btn-sm">Rename</button>
                            </form>
                            <form action="<?php echo e($catalog_url); ?>" method="post" onsubmit="return confirm('Delete this unused category?');">
                                <input type="hidden" name="catalog_token" value="<?php echo e($_SESSION['catalog_token']); ?>">
                                <input type="hidden" name="category_action" value="delete">
                                <input type="hidden" name="category_id" value="<?php echo (int)$cat['category_id']; ?>">
                                <button type="submit" class="btn btn-outline btn-sm">Delete</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <section id="catalog" aria-labelledby="catalog-heading">
        <h2 id="catalog-heading">Catalog (<?php echo count($products); ?>)</h2>
        <form action="<?php echo e($catalog_url); ?>#catalog" method="get" class="admin-catalog-filters">
            <div>
                <label for="catalog-search" class="form-label">Search name or brand</label>
                <input id="catalog-search" name="q" class="form-input" value="<?php echo e($search); ?>">
            </div>
            <div>
                <label for="catalog-category" class="form-label">Category</label>
                <select id="catalog-category" name="category" class="form-select">
                    <option value="0">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int)$cat['category_id']; ?>" <?php echo $category_filter === (int)$cat['category_id'] ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="catalog-inventory" class="form-label">Inventory</label>
                <select id="catalog-inventory" name="inventory" class="form-select">
                    <option value="">All products</option>
                    <option value="low" <?php echo $stock_filter === 'low' ? 'selected' : ''; ?>>Low stock (1–<?php echo LOW_STOCK_LIMIT; ?>)</option>
                    <option value="out" <?php echo $stock_filter === 'out' ? 'selected' : ''; ?>>Out of stock</option>
                    <option value="featured" <?php echo $stock_filter === 'featured' ? 'selected' : ''; ?>>Featured</option>
                </select>
            </div>
            <div class="admin-catalog-actions">
                <button class="btn btn-burgundy btn-sm" type="submit">Filter</button>
                <a class="btn btn-outline btn-sm" href="<?php echo e($catalog_url); ?>#catalog">Clear</a>
            </div>
        </form>
        <?php if (!$products): ?>
            <p>No products match these filters.</p>
        <?php else: ?>
        <div class="table-wrap admin-catalog-wrap">
            <table class="luxury-table admin-catalog-table" role="table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name &amp; Brand</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Featured</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <td class="catalog-image"><img src="<?php echo e(asset_url($prod['image'])); ?>" alt="" style="width:48px;height:48px;object-fit:cover;background:var(--beige);"></td>
                            <td class="catalog-name">
                                <strong><?php echo e($prod['name']); ?></strong><br>
                                <span style="font-size:0.8rem;color:var(--text-muted);"><?php echo e($prod['brand']); ?></span>
                            </td>
                            <td data-label="Category"><?php echo e($prod['category_name']); ?></td>
                            <td data-label="Price"><?php echo format_price($prod['price']); ?></td>
                            <td data-label="Stock">
                                <form action="<?php echo e($catalog_url); ?>" method="post" class="admin-stock-form">
                                    <input type="hidden" name="catalog_token" value="<?php echo e($_SESSION['catalog_token']); ?>">
                                    <input type="hidden" name="product_action" value="stock">
                                    <input type="hidden" name="product_id" value="<?php echo (int)$prod['product_id']; ?>">
                                    <input type="number" name="stock" class="form-input" min="0" max="2147483647" step="1" required value="<?php echo (int)$prod['stock']; ?>" aria-label="Stock for <?php echo e($prod['name']); ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">Save stock</button>
                                </form>
                            </td>
                            <td data-label="Featured"><?php echo $prod['featured'] ? 'Yes' : 'No'; ?></td>
                            <td class="catalog-actions">
                                <div class="admin-catalog-actions">
                                    <a href="<?php echo BASE_URL; ?>/admin/products.php?edit=<?php echo (int)$prod['product_id']; ?>#product-editor" class="btn btn-outline btn-sm">Edit</a>
                                    <form action="<?php echo BASE_URL; ?>/admin/products.php" method="POST" onsubmit="return confirm('Delete this fragrance?');">
                                        <input type="hidden" name="catalog_token" value="<?php echo e($_SESSION['catalog_token']); ?>">
                                        <input type="hidden" name="product_action" value="delete">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$prod['product_id']; ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">DELETE</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        </section>
    </div>
</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
