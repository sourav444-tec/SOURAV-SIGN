<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(403);
    exit('Forbidden');
}

// The sample data is gone. This file is kept so existing pages keep working unchanged.
require_once __DIR__ . '/catalog-data.php';