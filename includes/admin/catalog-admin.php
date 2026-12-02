<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(403);
    exit('Forbidden');
}

const ADMIN_IMAGE_MAX_BYTES = 2097152;   // 2 MB
const ADMIN_IMAGE_MAX_DIM   = 4000;      // pixels, each side

/** Message is safe to show to the admin (unlike PDOException, which extends RuntimeException). */
final class AdminUserError extends RuntimeException
{
}

/** Call at the top of every POST handler: must be logged in, with a valid CSRF token. */
function admin_post_guard(string $backTo): void
{
    if (!is_admin_logged_in()) {
        require_admin();   // redirects to the login page
    }
    if (!csrf_verify(csrf_request_token())) {
        flash_set('error', 'Your session expired, or the upload was too large. Please try again.');
        redirect($backTo);
    }
}

function admin_rollback(): void
{
    if (db()->inTransaction()) {
        db()->rollBack();
    }
}

/* ---------------- Categories ---------------- */

function admin_slugify(string $text): string
{
    $t = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($text))) ?? '', '-');
    return $t !== '' ? substr($t, 0, 55) : 'category';
}

function admin_unique_category_slug(string $name): string
{
    $base = admin_slugify($name);
    $slug = $base;
    $i    = 2;
    while (db_select_one('SELECT id FROM categories WHERE slug = :s', ['s' => $slug]) !== null) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

/** @return array<int, array<string, mixed>> all categories (active or not) with product counts */
function admin_get_categories(): array
{
    return db_select_all(
        'SELECT c.id, c.slug, c.name, c.subtitle, c.image, c.sort_order, c.is_active,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
         FROM categories c ORDER BY c.sort_order, c.name'
    );
}

function admin_get_category(int $id): ?array
{
    return db_select_one('SELECT id, slug, name, subtitle, image, sort_order, is_active FROM categories WHERE id = :id', ['id' => $id]);
}

/* ---------------- Products ---------------- */

/** @return array<int, array<string, mixed>> */
function admin_list_products(string $search, int $categoryId, string $availability): array
{
    $where  = ['1 = 1'];
    $params = [];
    if ($search !== '') {
        $where[]      = 'p.name LIKE :s';
        $params['s']  = '%' . addcslashes($search, '%_\\') . '%';
    }
    if ($categoryId > 0) {
        $where[]      = 'p.category_id = :c';
        $params['c']  = $categoryId;
    }
    if ($availability === 'in') {
        $where[] = 'p.in_stock = 1';
    } elseif ($availability === 'out') {
        $where[] = 'p.in_stock = 0';
    }

    return db_select_all(
        'SELECT p.id, p.name, p.price, p.image, p.in_stock, p.is_featured, c.name AS category_name
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE ' . implode(' AND ', $where) . ' ORDER BY p.name ASC LIMIT 500',
        $params
    );
}

function admin_get_product(int $id): ?array
{
    return db_select_one('SELECT * FROM products WHERE id = :id', ['id' => $id]);
}

/** @return array<int, array{id:int|string, image:string, sort_order:int|string}> */
function admin_product_images(int $productId): array
{
    return db_select_all('SELECT id, image, sort_order FROM product_images WHERE product_id = :p ORDER BY sort_order, id', ['p' => $productId]);
}

/* ---------------- Image uploads ---------------- */

/** Flattens $_FILES[$field] (single or multiple) into a list of file arrays, skipping empty slots. */
function admin_uploaded_files(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!is_array($f) || !isset($f['name'])) {
        return [];
    }
    $out = [];
    if (is_array($f['name'])) {
        foreach (array_keys($f['name']) as $i) {
            if ((int) ($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
    } elseif ((int) $f['error'] !== UPLOAD_ERR_NO_FILE) {
        $out[] = $f;
    }
    return $out;
}

/**
 * Validates and stores one uploaded image. Returns the relative path (uploads/products/<random>.ext).
 * Checks: upload status, size, real MIME type (not the file name), dimensions; re-encodes with GD
 * (strips metadata/hidden payloads); random file name. Throws AdminUserError with a safe message.
 */
//function admin_store_image(array $file): string becomes
//edit later:
function admin_store_image(array $file, string $folder = 'products'): string
//ends here






{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new AdminUserError('An image is larger than the 2 MB limit.');
    }
    if ($err !== UPLOAD_ERR_OK) {
        throw new AdminUserError('An image could not be uploaded. Please try again.');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new AdminUserError('Invalid upload.');
    }
    if ((int) filesize($tmp) > ADMIN_IMAGE_MAX_BYTES) {
        throw new AdminUserError('An image is larger than the 2 MB limit.');
    }

    $types = [
        'image/jpeg' => ['jpg', 'imagecreatefromjpeg'],
        'image/png'  => ['png', 'imagecreatefrompng'],
        'image/webp' => ['webp', 'imagecreatefromwebp'],
    ];
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!isset($types[$mime])) {
        throw new AdminUserError('Only JPG, PNG or WebP images are allowed.');
    }

    $size = @getimagesize($tmp);
    if ($size === false || $size[0] < 1 || $size[1] < 1) {
        throw new AdminUserError('That file is not a valid image.');
    }
    if ($size[0] > ADMIN_IMAGE_MAX_DIM || $size[1] > ADMIN_IMAGE_MAX_DIM) {
        throw new AdminUserError('Images can be at most ' . ADMIN_IMAGE_MAX_DIM . ' x ' . ADMIN_IMAGE_MAX_DIM . ' pixels.');
    }

    // $dir = UPLOADS_PATH . '/products'; becomes
// edit later
        $folder = $folder === 'gallery' ? 'gallery' : 'products';
    $dir    = UPLOADS_PATH . '/' . $folder;
//ends here


    if (!is_dir($dir) || !is_writable($dir)) {
        throw new AdminUserError('The uploads folder is missing or not writable.');
    }

    [$ext, $loader] = $types[$mime];
    // $relative       = 'uploads/products/' . bin2hex(random_bytes(16)) . '.' . $ext; becomes

    //edit later:
        $relative       = 'uploads/' . $folder . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
    //ends here


    $dest           = ROOT_PATH . '/' . $relative;

    if (function_exists($loader)) {
        $img = @$loader($tmp);
        if ($img === false) {
            throw new AdminUserError('That file is not a valid image.');
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {   // keep phone photos upright
            $exif  = @exif_read_data($tmp);
            $angle = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
            if ($angle !== 0) {
                $rot = imagerotate($img, $angle, 0);
                if ($rot !== false) {
                    $img = $rot;
                }
            }
        }
        if ($mime !== 'image/jpeg') {
            imagealphablending($img, false);
            imagesavealpha($img, true);
        }
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($img, $dest, 88),
            'image/png'  => imagepng($img, $dest, 6),
            default      => function_exists('imagewebp') && imagewebp($img, $dest, 85),
        };
    } else {
        $ok = move_uploaded_file($tmp, $dest);   // GD not available: store the validated file as is
    }

    if (!$ok) {
        if (is_file($dest)) {
            @unlink($dest);
        }
        throw new AdminUserError('The image could not be saved.');
    }
    @chmod($dest, 0644);
    return $relative;
}

/** Deletes a file only if it is one of our own random upload names (never sample or other files). */
function admin_delete_image_file(string $relative): void
{
    //if (!preg_match('#^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$#', $relative)) { becomes

    //edit later
            if (!preg_match('#^uploads/(products|gallery)/[a-f0-9]{32}\.(jpg|png|webp)$#', $relative)) {
    //ends here


        return;
    }
    $full = ROOT_PATH . '/' . $relative;
    if (is_file($full)) {
        @unlink($full);
    }
}