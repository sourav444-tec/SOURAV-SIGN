<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/catalog-admin.php';

const PRODUCT_MAX_EXTRA_IMAGES = 4;

$productId = (int) get_int('id', 0);
$isEdit    = $productId > 0;
$self      = url('admin/product-form.php' . ($isEdit ? '?id=' . $productId : ''));
$listUrl   = url('admin/products.php');
$product   = $isEdit ? admin_get_product($productId) : null;

if (is_post()) {
    admin_post_guard($self);
    if ($isEdit && $product === null) {
        flash_set('error', 'Product not found.');
        redirect($listUrl);
    }
    $action = post_text('action', 10);

    /* ---------- Image actions: delete / make main ---------- */
    if ($action === 'image' && $product !== null) {
        $op      = post_text('op', 30);
        $current = (string) $product['image'];
        try {
            if ($op === 'delete_primary') {
                $extra = db_select_one('SELECT id, image FROM product_images WHERE product_id = :p ORDER BY sort_order, id LIMIT 1', ['p' => $productId]);
                db()->beginTransaction();
                if ($extra !== null) {
                    db_run('UPDATE products SET image = :i WHERE id = :p', ['i' => $extra['image'], 'p' => $productId]);
                    db_run('DELETE FROM product_images WHERE id = :id', ['id' => $extra['id']]);
                } else {
                    db_run("UPDATE products SET image = '' WHERE id = :p", ['p' => $productId]);
                }
                db()->commit();
                admin_delete_image_file($current);
                flash_set('success', 'Main image removed.');
            } elseif (preg_match('/^(delete|primary):(\d+)$/', $op, $m) === 1) {
                $img = db_select_one('SELECT id, image FROM product_images WHERE id = :id AND product_id = :p', ['id' => (int) $m[2], 'p' => $productId]);
                if ($img === null) {
                    throw new AdminUserError('Image not found.');
                }
                if ($m[1] === 'delete') {
                    db_run('DELETE FROM product_images WHERE id = :id', ['id' => $img['id']]);
                    admin_delete_image_file((string) $img['image']);
                    flash_set('success', 'Image deleted.');
                } else {
                    db()->beginTransaction();
                    db_run('UPDATE products SET image = :i WHERE id = :p', ['i' => $img['image'], 'p' => $productId]);
                    if ($current !== '') {   // the old main image takes the extra image's place
                        db_run('UPDATE product_images SET image = :i WHERE id = :id', ['i' => $current, 'id' => $img['id']]);
                    } else {
                        db_run('DELETE FROM product_images WHERE id = :id', ['id' => $img['id']]);
                    }
                    db()->commit();
                    flash_set('success', 'Main image changed.');
                }
            } else {
                throw new AdminUserError('Unknown image action.');
            }
        } catch (AdminUserError $e) {
            admin_rollback();
            flash_set('error', $e->getMessage());
        } catch (Throwable $e) {
            admin_rollback();
            error_log('[PRODUCT-IMAGE] ' . $e->getMessage());
            flash_set('error', 'Could not update the image. Please try again.');
        }
        redirect($self);
    }

    /* ---------- Save product ---------- */
    if ($action === 'save') {
        $name       = post_text('name', 120);
        $categoryId = (int) post_int('category_id', 0);
        $priceRaw   = post_text('price', 12);
        $short      = post_text('short_description', 200);
        $desc       = post_text('description', 2000, true);
        $inStock    = post_text('availability', 4) !== 'out';
        $featured   = isset($_POST['featured']);
        $popularity = max(0, min(1000, (int) post_int('popularity', 0)));

        $lines = [];
        foreach (explode("\n", post_text('features', 1500, true)) as $line) {
            $line = mb_substr(trim($line), 0, 120, 'UTF-8');
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        $features = implode("\n", array_slice($lines, 0, 12));

        $errors = [];
        if (mb_strlen($name, 'UTF-8') < 2) {
            $errors[] = 'Please enter the product name.';
        }
        if ($categoryId < 1 || db_select_one('SELECT id FROM categories WHERE id = :id', ['id' => $categoryId]) === null) {
            $errors[] = 'Please choose a category.';
        }
        if (preg_match('/^\d{1,8}(\.\d{1,2})?$/', $priceRaw) !== 1) {
            $errors[] = 'Enter a valid price, for example 450 or 450.50.';
        }

        $newExtras = admin_uploaded_files('gallery');
        $existing  = $isEdit ? count(admin_product_images($productId)) : 0;
        if ($existing + count($newExtras) > PRODUCT_MAX_EXTRA_IMAGES) {
            $errors[] = 'A product can have at most ' . PRODUCT_MAX_EXTRA_IMAGES . ' extra images (you already have ' . $existing . ').';
        }

        if ($errors !== []) {
            $_SESSION['_old_product'] = [
                'name' => $name, 'category_id' => (string) $categoryId, 'price' => $priceRaw, 'short_description' => $short,
                'description' => $desc, 'features' => $features, 'availability' => $inStock ? 'in' : 'out',
                'featured' => $featured ? '1' : '', 'popularity' => (string) $popularity,
            ];
            foreach ($errors as $msg) {
                flash_set('error', $msg);
            }
            redirect($self);
        }

        $stored   = [];   // files written during this request (removed again if something fails)
        $replaced = '';
        try {
            $currentImage = $product !== null ? (string) $product['image'] : '';
            $mainPath     = '';
            $mainFiles    = admin_uploaded_files('image');
            if ($mainFiles !== []) {
                $mainPath = $stored[] = admin_store_image($mainFiles[0]);
            }
            $extraPaths = [];
            foreach ($newExtras as $file) {
                $extraPaths[] = $stored[] = admin_store_image($file);
            }
            if ($mainPath === '' && $currentImage === '' && $extraPaths !== []) {
                $mainPath = array_shift($extraPaths);   // no main image yet: the first extra becomes the main image
            }
            if ($mainPath !== '' && $currentImage !== '') {
                $replaced = $currentImage;
            }
            $image = $mainPath !== '' ? $mainPath : $currentImage;

            $params = [
                'c' => $categoryId, 'n' => $name, 'p' => number_format((float) $priceRaw, 2, '.', ''), 's' => $short,
                'd' => $desc, 'f' => $features, 'i' => $image, 'st' => $inStock ? 1 : 0, 'ft' => $featured ? 1 : 0, 'pop' => $popularity,
            ];

            db()->beginTransaction();
            if ($isEdit) {
                $params['id'] = $productId;
                db_run('UPDATE products SET category_id = :c, name = :n, price = :p, short_description = :s, description = :d,
                        features = :f, image = :i, in_stock = :st, is_featured = :ft, popularity = :pop WHERE id = :id', $params);
                $savedId = $productId;
            } else {
                db_run('INSERT INTO products (category_id, name, price, short_description, description, features, image, in_stock, is_featured, popularity)
                        VALUES (:c, :n, :p, :s, :d, :f, :i, :st, :ft, :pop)', $params);
                $savedId = (int) db()->lastInsertId();
            }
            if ($extraPaths !== []) {
                $order = (int) (db_select_one('SELECT COALESCE(MAX(sort_order), 0) AS m FROM product_images WHERE product_id = :p', ['p' => $savedId])['m'] ?? 0);
                foreach ($extraPaths as $path) {
                    db_run('INSERT INTO product_images (product_id, image, sort_order) VALUES (:p, :i, :o)', ['p' => $savedId, 'i' => $path, 'o' => ++$order]);
                }
            }
            db()->commit();

            if ($replaced !== '') {
                admin_delete_image_file($replaced);
            }
            flash_set('success', $isEdit ? 'Product saved.' : '“' . $name . '” was added.');
            redirect($isEdit ? $self : $listUrl);
        } catch (AdminUserError $e) {
            admin_rollback();
            array_map('admin_delete_image_file', $stored);
            flash_set('error', $e->getMessage());
        } catch (Throwable $e) {
            admin_rollback();
            array_map('admin_delete_image_file', $stored);
            error_log('[PRODUCT-SAVE] ' . $e->getMessage());
            flash_set('error', 'Could not save the product. Please try again.');
        }
        $_SESSION['_old_product'] = [
            'name' => $name, 'category_id' => (string) $categoryId, 'price' => $priceRaw, 'short_description' => $short,
            'description' => $desc, 'features' => $features, 'availability' => $inStock ? 'in' : 'out',
            'featured' => $featured ? '1' : '', 'popularity' => (string) $popularity,
        ];
        redirect($self);
    }

    redirect($self);
}

/* ---------- Page (GET) ---------- */
if ($isEdit && $product === null) {
    http_response_code(404);
}

$pageTitle   = $isEdit ? 'Edit Product' : 'Add New Product';
$adminActive = 'products';
$extraCss    = ['css/admin-crud.css'];
$extraJs     = ['js/admin-crud.js'];
require_once INCLUDES_PATH . '/admin/header.php';

if ($isEdit && $product === null): ?>
<div class="empty-state">
    <h2 class="empty-state-title">Product not found</h2>
    <p class="empty-state-text">This product does not exist.</p>
    <a class="btn btn-primary" href="<?= e($listUrl) ?>">Back to Products</a>
</div>
<?php
    require_once INCLUDES_PATH . '/admin/footer.php';
    return;
endif;

$categories = admin_get_categories();
$images     = $isEdit ? admin_product_images($productId) : [];
$mainImage  = $product !== null ? (string) $product['image'] : '';

$f = [
    'name'              => (string) ($product['name'] ?? ''),
    'category_id'       => (string) ($product['category_id'] ?? ''),
    'price'             => isset($product['price']) ? rtrim(rtrim((string) $product['price'], '0'), '.') : '',
    'short_description' => (string) ($product['short_description'] ?? ''),
    'description'       => (string) ($product['description'] ?? ''),
    'features'          => (string) ($product['features'] ?? ''),
    'availability'      => ($product === null || !empty($product['in_stock'])) ? 'in' : 'out',
    'featured'          => !empty($product['is_featured']) ? '1' : '',
    'popularity'        => (string) ($product['popularity'] ?? '0'),
];
if (isset($_SESSION['_old_product']) && is_array($_SESSION['_old_product'])) {
    foreach ($f as $k => $_) {
        if (isset($_SESSION['_old_product'][$k]) && is_scalar($_SESSION['_old_product'][$k])) {
            $f[$k] = (string) $_SESSION['_old_product'][$k];
        }
    }
}
unset($_SESSION['_old_product']);
?>
<div class="admin-page-head">
    <a class="link-arrow" href="<?= e($listUrl) ?>"><?= icon('arrow-left') ?> Back to Products</a>
</div>

<form class="admin-grid admin-form" action="<?= e($self) ?>" method="post" enctype="multipart/form-data" data-once>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">

    <div class="admin-stack">
        <section class="admin-card">
            <h2 class="admin-card-title">Product Details</h2>

            <div class="form-group">
                <label class="form-label" for="pf-name">Product Name <span class="required" aria-hidden="true">*</span></label>
                <input class="form-control" type="text" id="pf-name" name="name" value="<?= e($f['name']) ?>" required maxlength="120">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="pf-category">Category <span class="required" aria-hidden="true">*</span></label>
                    <select class="form-control form-select" id="pf-category" name="category_id" required>
                        <option value="">Select category</option>
<?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"<?= $f['category_id'] === (string) $cat['id'] ? ' selected' : '' ?>><?= e($cat['name']) ?><?= empty($cat['is_active']) ? ' (hidden)' : '' ?></option>
<?php endforeach; ?>
                    </select>
<?php if ($categories === []): ?>
                    <p class="form-hint">No categories yet. <a href="<?= e(url('admin/categories.php')) ?>">Add a category first</a>.</p>
<?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="pf-price">Price (₹) <span class="required" aria-hidden="true">*</span></label>
                    <input class="form-control" type="number" id="pf-price" name="price" value="<?= e($f['price']) ?>" required min="0" step="0.01" inputmode="decimal">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="pf-short">Short Description</label>
                <input class="form-control" type="text" id="pf-short" name="short_description" value="<?= e($f['short_description']) ?>" maxlength="200">
            </div>
            <div class="form-group">
                <label class="form-label" for="pf-description">Full Description</label>
                <textarea class="form-control" id="pf-description" name="description" rows="5" maxlength="2000"><?= e($f['description']) ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label" for="pf-features">Key Features</label>
                <textarea class="form-control" id="pf-features" name="features" rows="4"><?= e($f['features']) ?></textarea>
                <p class="form-hint">One feature per line (up to 12).</p>
            </div>
        </section>
    </div>

    <div class="admin-stack">
        <section class="admin-card">
            <h2 class="admin-card-title">Images</h2>

<?php if ($isEdit): ?>
            <div class="image-manager">
                <div>
                    <h3 class="image-manager-title">Main image</h3>
<?php if ($mainImage !== ''): ?>
                    <div class="image-tile">
                        <span class="image-tile-media"><?= image_or_placeholder($mainImage, $f['name'] . ' main image', 'admin-thumb-img', 'Main') ?></span>
                        <span class="image-tile-actions">
                            <span class="tile-badge">Main</span>
                            <button type="submit" form="image-actions-form" name="op" value="delete_primary" class="btn-text btn-text-danger"
                                    data-confirm="Remove the main image?">Remove</button>
                        </span>
                    </div>
<?php else: ?>
                    <p class="form-hint">No main image yet.</p>
<?php endif; ?>
                </div>

<?php if ($images !== []): ?>
                <div>
                    <h3 class="image-manager-title">Extra images</h3>
                    <div class="image-tiles">
<?php foreach ($images as $i => $img): ?>
                        <div class="image-tile">
                            <span class="image-tile-media"><?= image_or_placeholder((string) $img['image'], $f['name'] . ' image ' . ($i + 1), 'admin-thumb-img', (string) ($i + 1)) ?></span>
                            <span class="image-tile-actions">
                                <button type="submit" form="image-actions-form" name="op" value="primary:<?= (int) $img['id'] ?>" class="btn-text">Make main</button>
                                <button type="submit" form="image-actions-form" name="op" value="delete:<?= (int) $img['id'] ?>" class="btn-text btn-text-danger"
                                        data-confirm="Delete this image?">Delete</button>
                            </span>
                        </div>
<?php endforeach; ?>
                    </div>
                </div>
<?php endif; ?>
            </div>
<?php endif; ?>

            <label class="upload-zone">
                <?= admin_icon('upload', 'icon-lg') ?>
                <span class="upload-zone-title"><?= $mainImage !== '' ? 'Replace main image' : 'Main product image' ?></span>
                <span class="upload-zone-hint">JPG, PNG or WebP, up to 2 MB</span>
                <input class="visually-hidden" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-preview="#pf-preview-main">
            </label>
            <div class="upload-preview" id="pf-preview-main" aria-live="polite"></div>

            <label class="upload-zone">
                <?= admin_icon('image', 'icon-lg') ?>
                <span class="upload-zone-title">Add more images (optional)</span>
                <span class="upload-zone-hint">Up to <?= (int) PRODUCT_MAX_EXTRA_IMAGES ?> extra images in total, 2 MB each</span>
                <input class="visually-hidden" type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple data-image-preview="#pf-preview-gallery">
            </label>
            <div class="upload-preview" id="pf-preview-gallery" aria-live="polite"></div>
        </section>

        <section class="admin-card">
            <h2 class="admin-card-title">Visibility</h2>
            <div class="form-group">
                <label class="form-label" for="pf-availability">Availability</label>
                <select class="form-control form-select" id="pf-availability" name="availability">
                    <option value="in"<?= $f['availability'] === 'in' ? ' selected' : '' ?>>In stock</option>
                    <option value="out"<?= $f['availability'] === 'out' ? ' selected' : '' ?>>Out of stock</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="pf-popularity">Popularity score</label>
                <input class="form-control" type="number" id="pf-popularity" name="popularity" value="<?= e($f['popularity']) ?>" min="0" max="1000" step="1" inputmode="numeric">
                <p class="form-hint">0 to 1000. Higher numbers are shown first.</p>
            </div>
            <label class="check-field">
                <input type="checkbox" name="featured" value="1"<?= $f['featured'] === '1' ? ' checked' : '' ?>>
                Show as a featured product on the homepage
            </label>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-lg">Save Product</button>
            <a class="btn btn-outline btn-lg" href="<?= e($listUrl) ?>">Cancel</a>
        </div>
    </div>
</form>

<?php if ($isEdit): ?>
<!-- Image buttons above belong to this form through their form="" attribute -->
<form id="image-actions-form" action="<?= e($self) ?>" method="post" hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="image">
</form>
<?php endif; ?>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>