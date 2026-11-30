<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/catalog-admin.php';

$self = url('admin/products.php');

// ---- Delete ----
if (is_post()) {
    admin_post_guard($self);
    $id = (int) post_int('id', 0);
    try {
        $row = admin_get_product($id);
        if ($row === null) {
            flash_set('error', 'Product not found.');
        } else {
            $images = array_column(admin_product_images($id), 'image');
            db_run('DELETE FROM products WHERE id = :id', ['id' => $id]);   // product_images rows cascade
            foreach (array_merge([(string) $row['image']], $images) as $path) {
                admin_delete_image_file((string) $path);
            }
            flash_set('success', '“' . $row['name'] . '” was deleted.');
        }
    } catch (Throwable $e) {
        error_log('[PRODUCTS] ' . $e->getMessage());
        flash_set('error', 'Could not delete the product. Please try again.');
    }
    redirect($self);
}

// ---- List ----
$search = get_text('q', 100);
$catId  = (int) get_int('category', 0);
$avail  = get_text('availability', 3);
if (!in_array($avail, ['in', 'out'], true)) {
    $avail = '';
}

$products   = admin_list_products($search, $catId, $avail);
$categories = admin_get_categories();
$filtered   = $search !== '' || $catId > 0 || $avail !== '';

$pageTitle   = 'Manage Products';
$adminActive = 'products';
$extraCss    = ['css/admin-crud.css'];
$extraJs     = ['js/admin-crud.js'];
require_once INCLUDES_PATH . '/admin/header.php';
?>
<div class="admin-page-head">
    <p class="admin-page-desc">Add, edit or remove the products shown on your website.</p>
    <a class="btn btn-primary" href="<?= e(url('admin/product-form.php')) ?>"><?= icon('plus') ?> Add New Product</a>
</div>

<section class="admin-card">
    <div class="admin-toolbar">
        <form class="admin-filter" action="<?= e($self) ?>" method="get">
            <label class="visually-hidden" for="product-search">Search products</label>
            <input class="form-control admin-search" type="search" id="product-search" name="q" value="<?= e($search) ?>" placeholder="Search products..." maxlength="100">

            <label class="visually-hidden" for="filter-category">Category</label>
            <select class="form-control form-select" id="filter-category" name="category">
                <option value="0">All categories</option>
<?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= $catId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
<?php endforeach; ?>
            </select>

            <label class="visually-hidden" for="filter-availability">Availability</label>
            <select class="form-control form-select" id="filter-availability" name="availability">
                <option value="">Any availability</option>
                <option value="in"<?= $avail === 'in' ? ' selected' : '' ?>>In stock</option>
                <option value="out"<?= $avail === 'out' ? ' selected' : '' ?>>Out of stock</option>
            </select>

            <button type="submit" class="btn btn-outline">Filter</button>
<?php if ($filtered): ?>
            <a class="link-arrow" href="<?= e($self) ?>">Clear</a>
<?php endif; ?>
        </form>
        <a class="link-arrow" href="<?= e(url('admin/categories.php')) ?>">Manage categories <?= icon('arrow-right') ?></a>
    </div>

<?php if ($products === []): ?>
    <p class="empty-state-text"><?= $filtered ? 'No products match your filters.' : 'No products yet. Add your first product.' ?></p>
<?php else: ?>
    <div class="table-wrap">
        <table class="admin-table" id="products-table">
            <thead>
                <tr><th scope="col">Image</th><th scope="col">Name</th><th scope="col">Category</th><th scope="col" class="num">Price</th><th scope="col">Availability</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
<?php foreach ($products as $p):
    $name = (string) $p['name'];
?>
                <tr>
                    <td><span class="admin-thumb"><?= image_or_placeholder((string) $p['image'], $name, 'admin-thumb-img', '') ?></span></td>
                    <td><?= e($name) ?><?= !empty($p['is_featured']) ? ' <span class="status status-processing">Featured</span>' : '' ?></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td class="num"><?= e(format_price($p['price'])) ?></td>
                    <td><?= !empty($p['in_stock']) ? '<span class="status status-active">In stock</span>' : '<span class="status status-inactive">Out of stock</span>' ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="icon-btn" href="<?= e(url('admin/product-form.php?id=' . (int) $p['id'])) ?>" title="Edit" aria-label="Edit <?= e($name) ?>"><?= admin_icon('edit') ?></a>
                            <form class="inline-form" action="<?= e($self) ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="icon-btn icon-btn-danger" title="Delete" aria-label="Delete <?= e($name) ?>"
                                        data-confirm="Delete “<?= e($name) ?>” and its images? This cannot be undone."><?= icon('trash') ?></button>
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
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>