<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * ====================================================================
 * TEMPORARY SAMPLE DATA for the admin UI preview. No database is used.
 * Replace with MySQL versions (same function names) in the backend phase.
 * Products and categories come from includes/sample-data.php.
 * ====================================================================
 */
require_once INCLUDES_PATH . '/sample-data.php';

/** @return array<string, string> */
function admin_order_statuses(): array
{
    return ['pending' => 'Pending', 'processing' => 'Processing', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
}

/**
 * Sample orders, newest first. items = [name, quantity, unit price].
 *
 * @return array<int, array<string, mixed>>
 */
function admin_sample_orders(): array
{
    $addr = 'Sample address line (placeholder)';
    return [
        ['id' => 1, 'number' => '#001', 'customer' => 'Rohan Das',    'phone' => '98XXX XXXXX', 'city' => 'Serampore', 'address' => $addr, 'status' => 'pending',    'date' => '2026-11-25', 'items' => [['Self Inking Stamp', 1, 450]]],
        ['id' => 2, 'number' => '#002', 'customer' => 'Priya Mondal', 'phone' => '98XXX XXXXX', 'city' => 'Hooghly',   'address' => $addr, 'status' => 'completed',  'date' => '2026-11-24', 'items' => [['Name Plate (Acrylic)', 1, 350]]],
        ['id' => 3, 'number' => '#003', 'customer' => 'Amit Sarkar',  'phone' => '98XXX XXXXX', 'city' => 'Serampore', 'address' => $addr, 'status' => 'completed',  'date' => '2026-11-23', 'items' => [['Rubber Stamp', 1, 250]]],
        ['id' => 4, 'number' => '#004', 'customer' => 'Suman Roy',    'phone' => '98XXX XXXXX', 'city' => 'Chandannagar', 'address' => $addr, 'status' => 'pending', 'date' => '2026-11-22', 'items' => [['Sign Board', 1, 1200]]],
        ['id' => 5, 'number' => '#005', 'customer' => 'Debojit Paul', 'phone' => '98XXX XXXXX', 'city' => 'Serampore', 'address' => $addr, 'status' => 'completed',  'date' => '2026-11-21', 'items' => [['Stamp Pad', 1, 150]]],
        ['id' => 6, 'number' => '#006', 'customer' => 'Rohan Das',    'phone' => '98XXX XXXXX', 'city' => 'Serampore', 'address' => $addr, 'status' => 'processing', 'date' => '2026-11-18', 'items' => [['Date Stamp', 2, 400], ['Stamp Pad', 1, 150]]],
        ['id' => 7, 'number' => '#007', 'customer' => 'Anita Ghosh',  'phone' => '98XXX XXXXX', 'city' => 'Hooghly',   'address' => $addr, 'status' => 'completed',  'date' => '2026-11-15', 'items' => [['Company Seal (Round)', 1, 550]]],
        ['id' => 8, 'number' => '#008', 'customer' => 'Priya Mondal', 'phone' => '98XXX XXXXX', 'city' => 'Hooghly',   'address' => $addr, 'status' => 'cancelled',  'date' => '2026-11-10', 'items' => [['Self Inking Stamp', 2, 450]]],
    ];
}

function admin_order_total(array $order): float
{
    $total = 0.0;
    foreach ($order['items'] as $item) {
        $total += $item[1] * $item[2];
    }
    return $total;
}

function admin_order_summary(array $order): string
{
    $first = (string) $order['items'][0][0];
    $more  = count($order['items']) - 1;
    return $more > 0 ? $first . ' +' . $more . ' more' : $first;
}

function admin_get_order(int $id): ?array
{
    foreach (admin_sample_orders() as $order) {
        if ($order['id'] === $id) {
            return $order;
        }
    }
    return null;
}

/** Customers derived from the sample orders. */
function admin_sample_customers(): array
{
    $list = [];
    foreach (admin_sample_orders() as $o) {
        $k = $o['customer'];
        if (!isset($list[$k])) {
            $list[$k] = ['name' => $k, 'phone' => $o['phone'], 'city' => $o['city'], 'orders' => 0, 'spent' => 0.0, 'last' => $o['date']];
        }
        $list[$k]['orders']++;
        if ($o['status'] !== 'cancelled') {
            $list[$k]['spent'] += admin_order_total($o);
        }
        if ($o['date'] > $list[$k]['last']) {
            $list[$k]['last'] = $o['date'];
        }
    }
    return array_values($list);
}

function admin_sample_stats(): array
{
    $revenue = 0.0;
    foreach (admin_sample_orders() as $o) {
        if ($o['status'] === 'completed') {
            $revenue += admin_order_total($o);
        }
    }
    return [
        ['label' => 'Total Products',  'value' => (string) count(get_products()),            'icon' => 'package',   'tone' => 'blue'],
        ['label' => 'Total Orders',    'value' => (string) count(admin_sample_orders()),     'icon' => 'clipboard', 'tone' => 'green'],
        ['label' => 'Total Customers', 'value' => (string) count(admin_sample_customers()),  'icon' => 'users',     'tone' => 'purple'],
        ['label' => 'Total Revenue',   'value' => format_price($revenue),                    'icon' => 'rupee',     'tone' => 'gold'],
    ];
}

/** Sample weekly sales for the dashboard chart. */
function admin_sample_sales(): array
{
    return ['Mon' => 800, 'Tue' => 1200, 'Wed' => 1000, 'Thu' => 2000, 'Fri' => 1700, 'Sat' => 2400, 'Sun' => 1400];
}

/** Sample gallery photos (files do not exist yet; placeholders are shown). */
function admin_sample_gallery(): array
{
    $titles = ['Store front', 'Inside the shop', 'Stamp display', 'Sign board work', 'Name plates', 'Company seals', 'Stamp accessories', 'Workshop'];
    $items  = [];
    foreach ($titles as $i => $title) {
        $items[] = ['id' => $i + 1, 'title' => $title, 'file' => 'uploads/gallery/sample-' . ($i + 1) . '.jpg'];
    }
    return $items;
}