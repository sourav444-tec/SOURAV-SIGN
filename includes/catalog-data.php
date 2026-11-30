<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(403);
    exit('Forbidden');
}

/** Customer-facing catalog data from MySQL (active categories only). Same function names as the old sample data. */

/** @return string[] */
function catalog_features(?string $text): array
{
    $lines = preg_split('/\R/', (string) $text) ?: [];
    return array_values(array_filter(array_map('trim', $lines), static fn (string $l): bool => $l !== ''));
}

function catalog_select(): string
{
    return 'SELECT p.id, p.category_id, c.slug AS category_slug, p.name, p.price, p.short_description, p.description,
                   p.features, p.image, p.in_stock, p.is_featured, p.popularity, p.created_at
            FROM products p JOIN categories c ON c.id = p.category_id';
}

/** @param array<string, mixed> $r */
function catalog_map_product(array $r): array
{
    return [
        'id'                => (int) $r['id'],
        'category_id'       => (int) $r['category_id'],
        'category'          => (string) $r['category_slug'],
        'name'              => (string) $r['name'],
        'price'             => (float) $r['price'],
        'short_description' => (string) $r['short_description'],
        'description'       => (string) ($r['description'] ?? ''),
        'features'          => catalog_features($r['features'] ?? ''),
        'image'             => (string) $r['image'],
        'in_stock'          => (bool) $r['in_stock'],
        'popularity'        => (int) $r['popularity'],
        'featured'          => (bool) $r['is_featured'],
        'added'             => (string) $r['created_at'],
    ];
}

/** Active categories keyed by slug. */
function get_categories(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    foreach (db_select_all('SELECT id, slug, name, subtitle, image FROM categories WHERE is_active = 1 ORDER BY sort_order, name') as $r) {
        $cache[(string) $r['slug']] = [
            'id' => (int) $r['id'], 'slug' => (string) $r['slug'], 'name' => (string) $r['name'],
            'subtitle' => (string) $r['subtitle'], 'image' => (string) $r['image'],
        ];
    }
    return $cache;
}

function get_category(string $slug): ?array
{
    return get_categories()[$slug] ?? null;
}

/**
 * Filters: 'category' (slug), 'search', 'sort' = popularity|price-asc|price-desc|newest|name
 *
 * @param array<string, mixed> $filters
 * @return array<int, array<string, mixed>>
 */
function get_products(array $filters = []): array
{
    $where  = ['c.is_active = 1'];
    $params = [];

    $category = (string) ($filters['category'] ?? '');
    if ($category !== '') {
        $where[]        = 'c.slug = :cat';
        $params['cat']  = $category;
    }

    $search = trim((string) ($filters['search'] ?? ''));
    if ($search !== '') {
        $where[]      = '(p.name LIKE :s1 OR p.short_description LIKE :s2)';
        $like         = '%' . addcslashes($search, '%_\\') . '%';
        $params['s1'] = $like;
        $params['s2'] = $like;
    }

    $order = match ((string) ($filters['sort'] ?? 'popularity')) {
        'price-asc'  => 'p.price ASC, p.id ASC',
        'price-desc' => 'p.price DESC, p.id ASC',
        'newest'     => 'p.created_at DESC, p.id DESC',
        'name'       => 'p.name ASC',
        default      => 'p.popularity DESC, p.id ASC',
    };

    $rows = db_select_all(catalog_select() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order, $params);
    return array_map('catalog_map_product', $rows);
}

/** One product. 'gallery' (main image first, then extras) is set only when extra images exist. */
function get_product(int $id): ?array
{
    $row = db_select_one(catalog_select() . ' WHERE p.id = :id AND c.is_active = 1', ['id' => $id]);
    if ($row === null) {
        return null;
    }
    $product = catalog_map_product($row);

    $extras = db_select_all('SELECT image FROM product_images WHERE product_id = :id ORDER BY sort_order, id', ['id' => $id]);
    if ($extras !== [] && $product['image'] !== '') {
        $product['gallery'] = array_merge([$product['image']], array_column($extras, 'image'));
    }
    return $product;
}

function get_featured_products(int $limit = 4): array
{
    $limit = max(0, min($limit, 24));
    $rows  = db_select_all(catalog_select() . ' WHERE c.is_active = 1 AND p.is_featured = 1 ORDER BY p.popularity DESC, p.id ASC LIMIT ' . $limit);
    return array_map('catalog_map_product', $rows);
}

/** Same category first, then other popular products. */
function get_related_products(int $productId, int $limit = 4): array
{
    $current = get_product($productId);
    if ($current === null) {
        return [];
    }
    $limit = max(0, min($limit, 24));
    $rows  = db_select_all(
        catalog_select() . ' WHERE c.is_active = 1 AND p.id <> :id
         ORDER BY (p.category_id = :cid) DESC, p.popularity DESC, p.id ASC LIMIT ' . $limit,
        ['id' => $productId, 'cid' => $current['category_id']]
    );
    return array_map('catalog_map_product', $rows);
}