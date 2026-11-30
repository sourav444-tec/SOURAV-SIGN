<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * POST guard for cart actions. Returns the safe "go back" URL.
 * Non-POST requests are sent away; a bad CSRF token shows a message and goes back.
 */
function cart_guard(string $defaultPath): string
{
    $back = safe_redirect_target(post_text('back', 300), $defaultPath);
    if (!is_post()) {
        redirect(url($defaultPath));
    }
    if (!csrf_verify(csrf_request_token())) {
        flash_set('error', 'Your session expired. Please try again.');
        redirect($back);
    }
    return $back;
}

/**
 * Cart lines with REAL data from MySQL (prices are never taken from the browser).
 * Products that no longer exist or whose category is hidden are dropped from the session cart.
 * Out-of-stock products stay as unavailable lines (shown, but not counted or orderable).
 *
 * @return array{lines: array<int, array<string, mixed>>, subtotal: float, item_count: int, unavailable: int, removed: int}
 */
function cart_detail(): array
{
    $out   = ['lines' => [], 'subtotal' => 0.0, 'item_count' => 0, 'unavailable' => 0, 'removed' => 0];
    $items = cart_items();
    if ($items === []) {
        return $out;
    }

    $ids  = array_map('intval', array_keys($items));
    $rows = db_select_all(
        'SELECT p.id, p.name, p.price, p.image, p.in_stock, c.name AS category_name
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE c.is_active = 1 AND p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
        $ids
    );
    $byId = [];
    foreach ($rows as $r) {
        $byId[(int) $r['id']] = $r;
    }

    foreach ($items as $id => $qty) {
        if (!isset($byId[$id])) {
            cart_remove((int) $id);
            $out['removed']++;
            continue;
        }
        $p         = $byId[$id];
        $available = (bool) $p['in_stock'];
        $unit      = (float) $p['price'];
        $line      = $unit * $qty;

        $out['lines'][] = [
            'product'    => ['id' => (int) $p['id'], 'name' => (string) $p['name'], 'image' => (string) $p['image'], 'category_name' => (string) $p['category_name']],
            'quantity'   => $qty,
            'unit_price' => $unit,
            'line_total' => $line,
            'available'  => $available,
        ];
        if ($available) {
            $out['subtotal']   += $line;
            $out['item_count'] += $qty;
        } else {
            $out['unavailable']++;
        }
    }
    return $out;
}