<?php
require __DIR__ . '/inc/core.php';
require __DIR__ . '/inc/track.php';
$isAjax = (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json');
function out(array $r, bool $ajax): void {
    if ($ajax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }
    if ($r['ok']) { header('Location: ' . jv_base() . '/thanks.php?id=' . rawurlencode($r['id'])); exit; }
    http_response_code(400); echo '<p style="font:16px sans-serif;padding:30px">' . htmlspecialchars($r['error']) . ' <a href="javascript:history.back()">Go back</a></p>'; exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . jv_base() . '/'); exit; }

$name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 80));
$phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
if (strpos($phone, '880') === 0) $phone = substr($phone, 2);
$address = trim(mb_substr((string)($_POST['address'] ?? ''), 0, 400));
$zone = ($_POST['zone'] ?? '') === 'outside' ? 'outside' : 'dhaka';
$note = trim(mb_substr((string)($_POST['note'] ?? ''), 0, 300));
$qty = is_array($_POST['qty'] ?? null) ? $_POST['qty'] : [];

if ($name === '') out(['ok' => false, 'error' => 'Please write your name.'], $isAjax);
if (!preg_match('/^01[3-9]\d{8}$/', $phone)) out(['ok' => false, 'error' => 'Please give a correct 11 digit mobile number (01XXXXXXXXX).'], $isAjax);
if (mb_strlen($address) < 6) out(['ok' => false, 'error' => 'Please write your full address.'], $isAjax);

$s = jv_settings(); $items = []; $sub = 0;
foreach (jv_products(true) as $p) {
    $q = max(0, min(20, (int)($qty[$p['slug']] ?? 0)));
    if ($q > 0) { $items[] = ['slug' => $p['slug'], 'name' => $p['name'], 'size' => $p['size'], 'price' => (int)$p['price'], 'qty' => $q]; $sub += $q * (int)$p['price']; }
}
if (!$items) out(['ok' => false, 'error' => 'Please choose at least one product.'], $isAjax);
$ship = (int)($zone === 'dhaka' ? $s['ship_dhaka'] : $s['ship_outside']);
foreach (jv_products(true) as $p) if (!empty($p['free_ship']) && (int)($qty[$p['slug']] ?? 0) > 0) $ship = 0; // free delivery product in the order

$vsrc = json_decode((string)($_COOKIE['jv_src'] ?? ''), true); if (!is_array($vsrc)) $vsrc = ['Direct', ''];
// lock, load, append, save
$lock = fopen(JV_DATA . '/.lock', 'c'); flock($lock, LOCK_EX);
$orders = jv_orders();
foreach (array_slice($orders, 0, 20) as $o) { // same phone + same total within 10 min = double tap
    if ($o['phone'] === $phone && (int)$o['total'] === $sub + $ship && time() - strtotime($o['created']) < 600) { flock($lock, LOCK_UN); out(['ok' => true, 'id' => $o['id'], 'total' => $o['total'], 'dup' => 1], $isAjax); }
}
$max = 1000; foreach ($orders as $o) $max = max($max, (int)substr($o['id'], 3));
$order = [
    'id' => 'JV-' . ($max + 1), 'created' => date('Y-m-d H:i:s'), 'status' => 'new',
    'name' => $name, 'phone' => $phone, 'address' => $address, 'zone' => $zone, 'note' => $note,
    'items' => $items, 'subtotal' => $sub, 'shipping' => $ship, 'total' => $sub + $ship,
    'source' => preg_replace('/[^a-z0-9-]/', '', (string)($_POST['src'] ?? '')), 'vsrc' => $vsrc[0] ?? 'Direct', 'vdetail' => mb_substr((string)($vsrc[1] ?? ''), 0, 120), 'vid' => preg_replace('/[^a-f0-9]/', '', (string)($_COOKIE['jv_vid'] ?? '')), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'admin_note' => '',
];
array_unshift($orders, $order);
jv_save('orders', $orders);
flock($lock, LOCK_UN);

// answer the customer first (WhatsApp opens at once), then send email + Facebook in the background
$resp = ['ok' => true, 'id' => $order['id'], 'total' => $order['total'], 'items' => $items, 'shipping' => $ship];
if ($isAjax) {
    ignore_user_abort(true);
    $body = json_encode($resp, JSON_UNESCAPED_UNICODE);
    header('Content-Type: application/json; charset=utf-8'); header('Content-Length: ' . strlen($body)); header('Connection: close');
    echo $body;
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    else { while (ob_get_level() > 0) @ob_end_flush(); @flush(); }
}
// private default order email (data/notify.php, not in the public repo) when none is set in admin
if (empty($s['order_email']) && is_file(JV_DATA . '/notify.php')) $s['order_email'] = (string)(include JV_DATA . '/notify.php');
if (!empty($s['order_email']) && filter_var($s['order_email'], FILTER_VALIDATE_EMAIL)) {
    $lines = array_map(fn($i) => $i['qty'] . ' x ' . $i['name'] . ' = ' . ($i['qty'] * $i['price']) . ' tk', $items);
    @mail($s['order_email'], 'New order ' . $order['id'] . ' - ' . $order['total'] . ' tk',
        "Name: $name\nPhone: $phone\nAddress: $address\nArea: " . ($zone === 'dhaka' ? 'Inside Dhaka' : 'Outside Dhaka') . "\nNote: $note\n\n" . implode("\n", $lines) . "\nDelivery: $ship tk\nTOTAL: {$order['total']} tk\n",
        "Content-Type: text/plain; charset=utf-8\r\nFrom: Jovial Therapy <noreply@" . preg_replace('/^www\./', '', preg_replace('/[^a-z0-9.-]/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? 'jovialtherapy.com')))) . ">");
}
jv_capi('Purchase', ['phone' => $phone, 'name' => $name, 'city' => $zone === 'dhaka' ? 'dhaka' : ''], ['currency' => 'BDT', 'value' => $order['total'], 'content_type' => 'product',
    'content_ids' => array_column($items, 'slug'), 'num_items' => array_sum(array_column($items, 'qty')), 'order_id' => $order['id']], $order['id'], (string)($_SERVER['HTTP_REFERER'] ?? ''));
if (!$isAjax) out($resp, false);
