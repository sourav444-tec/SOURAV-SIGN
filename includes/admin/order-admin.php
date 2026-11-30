<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(403);
    exit('Forbidden');
}

/** Status values exactly as in the orders.status ENUM => label. */
function admin_order_status_labels(): array
{
    return ['pending' => 'Pending', 'processing' => 'Processing', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
}

/** "d M Y, h:i A" from a DB timestamp. */
function admin_datetime(string $ts): string
{
    $t = strtotime($ts);
    return $t === false ? $ts : date('d M Y, h:i A', $t);
}

/**
 * wa.me link to chat WITH THE CUSTOMER (saved Indian number). Returns '' if the number is unusable.
 * The admin must click it; nothing is sent automatically.
 */
function admin_customer_whatsapp_url(string $phone, string $message): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    }
    if (!preg_match('/^\d{11,15}$/', $digits)) {
        return '';
    }
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}