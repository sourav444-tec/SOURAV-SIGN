<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * All saved website settings as [key => value]. Returns [] when the table or database is unavailable,
 * so callers fall back to safe defaults. Loaded early by config/config.php (needs only the db_* helpers).
 *
 * @return array<string, string>
 */
function site_settings(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        foreach (db_select_all('SELECT setting_key, setting_value FROM settings') as $r) {
            $cache[(string) $r['setting_key']] = (string) ($r['setting_value'] ?? '');
        }
    } catch (Throwable $e) {
        error_log('[SETTINGS] ' . $e->getMessage());
    }
    return $cache;
}

/** Saves several settings atomically (insert or update). @param array<string, string> $values */
function settings_save(array $values): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($values as $key => $value) {
            db_run(
                'INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                ['k' => (string) $key, 'v' => (string) $value]
            );
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Active gallery photos as [['file' => path, 'alt' => text], ...]. With no photos (or no database)
 * the original placeholder list is returned so the page layout stays the same.
 *
 * @return array<int, array{file:string, alt:string}>
 */
function get_gallery_photos(int $limit = 4): array
{
    $limit  = max(1, min($limit, 24));
    $photos = [];
    try {
        $rows = db_select_all('SELECT title, image FROM gallery WHERE is_active = 1 AND image <> \'\' ORDER BY sort_order, id LIMIT ' . $limit);
        foreach ($rows as $i => $r) {
            $title    = trim((string) $r['title']);
            $photos[] = ['file' => (string) $r['image'], 'alt' => $title !== '' ? $title : 'Store photo ' . ($i + 1)];
        }
    } catch (Throwable $e) {
        error_log('[GALLERY] ' . $e->getMessage());
    }
    if ($photos === []) {
        for ($i = 1; $i <= 4; $i++) {
            $photos[] = ['file' => 'assets/images/store/store-' . $i . '.jpg', 'alt' => 'Store photo ' . $i . ' of 4'];
        }
    }
    return $photos;
}