<?php
define('JV_ADMIN', 1);
require_once dirname(__DIR__) . '/inc/core.php';
require_once dirname(__DIR__) . '/inc/track.php';
require_once dirname(__DIR__) . '/inc/social.php';
require_once dirname(__DIR__) . '/inc/seo.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_name('jvadmin');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']); }
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (!headers_sent()) header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$B = jv_base(); $S = jv_settings(); $A = $B . '/admin/';

// Forgot password: upload an empty file named reset-admin.txt into the site folder, then open /admin
foreach ([JV_ROOT . '/reset-admin.txt', JV_DATA . '/reset-admin.txt'] as $rf) {
    if (is_file($rf)) { $st = jv_load('settings', []); $st['password_hash'] = ''; jv_save('settings', $st); @unlink($rf); $S = jv_settings(); session_destroy(); session_start(); }
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
function ok_csrf(): bool { return hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? '')); }
function go(string $q = '', string $msg = ''): void { if ($msg) $_SESSION['flash'] = $msg; if ($q === 'p=settings' && !empty($_GET['s'])) $q .= '&s=' . preg_replace('/[^a-z]/', '', (string)$_GET['s']); header('Location: ' . jv_base() . '/admin/' . ($q ? '?' . $q : '')); exit; }
function save_settings(array $ch): void { $st = jv_load('settings', []); jv_save('settings', array_merge($st, $ch)); }

if (defined('JV_DEMO')) { $_SESSION['ok'] = 1; $S['password_hash'] = 'demo'; }
$needSetup = empty($S['password_hash']);
$authed = !empty($_SESSION['ok']) && !$needSetup;

/* ---------- login / setup ---------- */
if (!$authed) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ok_csrf()) {
        $pw = (string)($_POST['pw'] ?? '');
        if ($needSetup) {
            if (strlen($pw) < 6) $err = 'Password must be at least 6 characters. / পাসওয়ার্ড কমপক্ষে ৬ অক্ষর।';
            elseif ($pw !== (string)($_POST['pw2'] ?? '')) $err = 'Passwords do not match. / দুইটা পাসওয়ার্ড মিলেনি।';
            else { save_settings(['password_hash' => password_hash($pw, PASSWORD_DEFAULT)]); session_regenerate_id(true); $_SESSION['ok'] = 1; go('', 'Password saved. Welcome! / পাসওয়ার্ড সেভ হয়েছে।'); }
        } else {
            $_SESSION['tries'] = ($_SESSION['tries'] ?? 0) + 1;
            if ($_SESSION['tries'] > 8) { sleep(2); }
            if (password_verify($pw, $S['password_hash'])) { session_regenerate_id(true); $_SESSION['ok'] = 1; $_SESSION['tries'] = 0; go(); }
            $err = 'Wrong password. / পাসওয়ার্ড ভুল।';
        }
    }
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Admin login · Jovial</title>
<link rel="icon" href="<?= $B ?>/assets/img/favicon.png"><link rel="stylesheet" href="<?= $B ?>/assets/css/site.css?v=<?= jv_asset_v("assets/css/site.css") ?>"><link rel="stylesheet" href="<?= $B ?>/admin/admin.css?v=<?= jv_asset_v("admin/admin.css") ?>"></head>
<body class="login"><form method="post" class="login-card">
<img src="<?= $B ?>/assets/img/logo-round.png" alt="" width="84" height="84">
<h1><?= $needSetup ? 'Create admin password' : 'Admin login' ?></h1>
<p class="bn"><?= $needSetup ? 'প্রথমবার: একটা পাসওয়ার্ড বানান' : 'অ্যাডমিন লগইন' ?></p>
<?php if ($err): ?><div class="alert bad"><?= h($err) ?></div><?php endif; ?>
<input type="hidden" name="csrf" value="<?= $csrf ?>">
<label class="pw"><input type="password" name="pw" placeholder="Password / পাসওয়ার্ড" required autofocus autocomplete="<?= $needSetup ? 'new-password' : 'current-password' ?>"><button type="button" class="eye" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password'">👁</button></label>
<?php if ($needSetup): ?><label class="pw"><input type="password" name="pw2" placeholder="Password again / আবার লিখুন" required autocomplete="new-password"><button type="button" class="eye" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password'">👁</button></label><?php endif; ?>
<button class="b b-pink b-block"><?= $needSetup ? 'Save & enter / সেভ করুন' : 'Login / লগইন' ?></button>
</form></body></html><?php
    exit;
}

/* ---------- actions ---------- */
$p = $_GET['p'] ?? 'dash';
if (($_GET['a'] ?? '') === 'logout') { session_destroy(); header('Location: ' . $A); exit; }

if (($_GET['a'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="jovial-orders-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Order ID', 'Date', 'Status', 'Name', 'Phone', 'Address', 'Area', 'Products', 'Subtotal', 'Delivery', 'Total', 'Customer note', 'Admin note']);
    foreach (jv_orders() as $r) fputcsv($o, [$r['id'], $r['created'], $r['status'], $r['name'], $r['phone'], $r['address'], $r['zone'] === 'dhaka' ? 'Inside Dhaka' : 'Outside Dhaka',
        implode('; ', array_map(fn($i) => $i['qty'] . ' x ' . $i['name'], $r['items'])), $r['subtotal'], $r['shipping'], $r['total'], $r['note'], $r['admin_note'] ?? '']);
    exit;
}

if (($_GET['a'] ?? '') === 'invoice') {
    $o = null; foreach (jv_orders() as $x) if ($x['id'] === ($_GET['id'] ?? '')) $o = $x;
    if (!$o) go('p=orders', 'Order not found.');
    ?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Invoice <?= h($o['id']) ?></title>
<style>body{font:14px/1.5 system-ui,sans-serif;color:#1b1a1c;max-width:720px;margin:24px auto;padding:0 16px}.hd{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #e4007c;padding-bottom:12px}.hd img{width:64px;height:64px;border-radius:50%}
h1{margin:0;font-size:22px}table{width:100%;border-collapse:collapse;margin:16px 0}td,th{padding:9px 6px;border-bottom:1px solid #eee;text-align:left}th{background:#faf3f7}.r{text-align:right}.tot td{font-weight:700;font-size:16px;border-top:2px solid #1b1a1c}
.box{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:14px}.muted{color:#776d75}.cod{display:inline-block;background:#e4007c;color:#fff;padding:4px 12px;border-radius:999px;font-weight:700}
@media print{.np{display:none}body{margin:0}}</style></head><body>
<p class="np"><button onclick="print()" style="padding:10px 18px;font-weight:700;background:#e4007c;color:#fff;border:0;border-radius:10px">🖨 Print / প্রিন্ট</button> <a href="<?= $A ?>?p=orders">← Back</a></p>
<div class="hd"><div style="display:flex;gap:12px;align-items:center"><img src="<?= $B ?>/assets/img/logo-round.png" alt=""><div><h1><?= h($S['brand']) ?></h1><div class="muted">📞 <?= h($S['phone']) ?> · <?= h(preg_replace('~^https?://(www\.)?~', '', $S['facebook'])) ?></div></div></div><div class="r"><b>INVOICE</b><br><?= h($o['id']) ?><br><span class="muted"><?= date('d M Y', strtotime($o['created'])) ?></span></div></div>
<div class="box"><div><b>Deliver to</b><br><?= h($o['name']) ?><br><?= h($o['phone']) ?><br><?= nl2br(h($o['address'])) ?><br><span class="muted"><?= $o['zone'] === 'dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' ?></span></div><div class="r"><span class="cod">Cash on Delivery</span><br><br><b>Collect: <?= number_format(($o['paid'] ?? 'due') === 'paid' ? 0 : $o['total']) ?> tk</b><?php if ($o['note']): ?><br><span class="muted">Note: <?= h($o['note']) ?></span><?php endif; ?></div></div>
<table><tr><th>Product</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Amount</th></tr>
<?php foreach ($o['items'] as $i): ?><tr><td><?= h($i['name']) ?> <?= h($i['size'] ?? '') ?></td><td class="r"><?= (int)$i['qty'] ?></td><td class="r"><?= number_format($i['price']) ?></td><td class="r"><?= number_format($i['qty'] * $i['price']) ?></td></tr><?php endforeach; ?>
<tr><td colspan="3" class="r">Subtotal</td><td class="r"><?= number_format($o['subtotal']) ?></td></tr><?php if (!empty($o['discount'])): ?><tr><td colspan="3" class="r">Discount</td><td class="r">− <?= number_format($o['discount']) ?></td></tr><?php endif; ?><tr><td colspan="3" class="r">Delivery</td><td class="r"><?= number_format($o['shipping']) ?></td></tr>
<tr class="tot"><td colspan="3" class="r">Total (tk)</td><td class="r"><?= number_format($o['total']) ?></td></tr></table>
<p class="muted" style="text-align:center">Thank you for choosing Jovial Therapy! 💖 / জোভিয়াল থেরাপি বেছে নেওয়ার জন্য ধন্যবাদ।</p></body></html><?php exit;
}

if (($_GET['a'] ?? '') === 'backup' && ok_csrf()) {
    if (!class_exists('ZipArchive')) go('p=backup', 'ZipArchive is not on this server. Ask hosting to enable "zip". / সার্ভারে zip চালু নেই।');
    $full = !empty($_POST['full']);
    $tmp = tempnam(sys_get_temp_dir(), 'jvb');
    $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
    $root = realpath(JV_ROOT);
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
        if (strpos($rel, '.lock') !== false || substr($rel, -4) === '.tmp') continue;
        if (!$full && !preg_match('~^(data|uploads)/~', $rel)) continue;
        $z->addFile($f->getPathname(), $rel);
    }
    $z->close();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="jovial-' . ($full ? 'full-site' : 'data') . '-backup-' . date('Y-m-d-Hi') . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp); @unlink($tmp); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bigMsg = 'The photo/video file is too big for your hosting, so it was NOT saved. Use a smaller file (under 2 MB) or ask hosting to raise "upload_max_filesize". / ফাইল অনেক বড়, তাই সেভ হয়নি। ছোট ছবি দিন।';
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) go('p=' . $p . (isset($_GET['e']) ? '&e=' . urlencode((string)$_GET['e']) : ''), $bigMsg);
    if (!ok_csrf()) go('p=' . $p, 'Session expired, try again. / আবার চেষ্টা করুন।');
    foreach ($_FILES as $f) if (in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) go('p=' . $p . (!empty($_POST['slug']) ? '&e=' . urlencode((string)$_POST['slug']) : ''), $bigMsg);
    elseif (in_array($f['error'] ?? 0, [UPLOAD_ERR_PARTIAL, UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE], true)) go('p=' . $p, 'Upload failed, please try again. / আপলোড হয়নি, আবার চেষ্টা করুন।');
    $do = $_POST['do'] ?? '';
    if ($do === 'order_set') {
        $lock = fopen(JV_DATA . '/.lock', 'c'); flock($lock, LOCK_EX);
        $os = jv_orders();
        foreach ($os as $k => $o) if ($o['id'] === ($_POST['id'] ?? '')) {
            if (isset(jv_statuses()[$_POST['status'] ?? ''])) $os[$k]['status'] = $_POST['status'];
            if (in_array($_POST['paid'] ?? '', ['due', 'paid'], true)) $os[$k]['paid'] = $_POST['paid'];
            $msg = 'Order ' . $o['id'] . ' saved. / সেভ হয়েছে।';
        }
        jv_save('orders', array_values($os)); flock($lock, LOCK_UN);
        go('p=orders&s=' . urlencode($_GET['s'] ?? '') . '&q=' . urlencode($_GET['q'] ?? ''), $msg ?? '');
    }
    if ($do === 'trash_restore' || $do === 'trash_kill') {
        $lock = fopen(JV_DATA . '/.lock', 'c'); flock($lock, LOCK_EX);
        $tr = jv_load('order_trash', []); $os = jv_orders();
        foreach ($tr as $k => $o) if ($o['id'] === ($_POST['id'] ?? '')) {
            unset($tr[$k]);
            if ($do === 'trash_restore') { unset($o['deleted_at']); $os[] = $o; usort($os, fn($a, $b) => strcmp($b['created'], $a['created'])); jv_save('orders', array_values($os)); $msg = 'Order ' . $o['id'] . ' restored. / অর্ডার ফেরত এসেছে।'; }
            else $msg = 'Deleted forever. / চিরতরে মুছে ফেলা হয়েছে।';
        }
        jv_save('order_trash', array_values($tr)); flock($lock, LOCK_UN);
        go('p=orders&trash=1', $msg ?? '');
    }
    if ($do === 'order_set') {
        $lock = fopen(JV_DATA . '/.lock', 'c'); flock($lock, LOCK_EX);
        $os = jv_orders();
        foreach ($os as $k => $o) if ($o['id'] === ($_POST['id'] ?? '')) {
            if (isset(jv_statuses()[$_POST['status'] ?? ''])) $os[$k]['status'] = $_POST['status'];
            if (in_array($_POST['paid'] ?? '', ['due', 'paid'], true)) $os[$k]['paid'] = $_POST['paid'];
            $msg = 'Order ' . $o['id'] . ' saved. / সেভ হয়েছে।';
        }
        jv_save('orders', array_values($os)); flock($lock, LOCK_UN);
        go('p=orders&s=' . urlencode($_GET['s'] ?? '') . '&q=' . urlencode($_GET['q'] ?? ''), $msg ?? '');
    }
    if ($do === 'order') {
        $lock = fopen(JV_DATA . '/.lock', 'c'); flock($lock, LOCK_EX);
        $os = jv_orders();
        foreach ($os as $k => $o) if ($o['id'] === ($_POST['id'] ?? '')) {
            if (!empty($_POST['delete'])) { $tr = jv_load('order_trash', []); $o['deleted_at'] = date('c'); array_unshift($tr, $o); jv_save('order_trash', $tr); unset($os[$k]); $msg = 'Moved to Trash (auto-deletes after 3 days). / ট্র্যাশে গেছে, ৩ দিন পর নিজে মুছে যাবে।'; break; }
            if (isset(jv_statuses()[$_POST['status'] ?? ''])) $os[$k]['status'] = $_POST['status'];
            $os[$k]['admin_note'] = mb_substr(trim((string)($_POST['admin_note'] ?? '')), 0, 500);
            $msg = 'Order ' . $o['id'] . ' saved. / সেভ হয়েছে।';
        }
        jv_save('orders', array_values($os)); flock($lock, LOCK_UN);
        go('p=orders&s=' . urlencode($_GET['s'] ?? '') . '&q=' . urlencode($_GET['q'] ?? ''), $msg ?? '');
    }
    if ($do === 'order_edit' || $do === 'order_new') {
        $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 80)); $phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? '')); if (strpos($phone, '880') === 0) $phone = substr($phone, 2);
        $address = trim(mb_substr((string)($_POST['address'] ?? ''), 0, 400)); $zone = ($_POST['zone'] ?? '') === 'outside' ? 'outside' : 'dhaka';
        $back = $do === 'order_new' ? 'p=orders&new=1' : 'p=orders&q=' . urlencode((string)($_POST['id'] ?? ''));
        if ($name === '' || !preg_match('/^01[3-9]\d{8}$/', $phone) || mb_strlen($address) < 3) go($back, 'Name, a correct 11 digit phone and the address are needed. / নাম, সঠিক ফোন নম্বর ও ঠিকানা দিন।');
        $items = []; $sub = 0; $free = false; $qty = (array)($_POST['qty'] ?? []); $old = [];
        if ($do === 'order_edit') foreach (jv_orders() as $o) if ($o['id'] === ($_POST['id'] ?? '')) foreach ($o['items'] as $i) $old[$i['slug']] = $i;
        foreach (jv_products() as $pp) { $q = max(0, min(99, (int)($qty[$pp['slug']] ?? 0))); if (!$q) continue;
            $price = isset($old[$pp['slug']]) ? (int)$old[$pp['slug']]['price'] : (int)$pp['price'];
            if (!empty($pp['free_ship'])) $free = true;
            $items[] = ['slug' => $pp['slug'], 'name' => $pp['name'], 'size' => $pp['size'], 'price' => $price, 'qty' => $q]; $sub += $q * $price; }
        if (!$items) go($back, 'Choose at least one product. / অন্তত একটা প্রোডাক্ট দিন।');
        $disc = max(0, (int)($_POST['extra_disc'] ?? 0));
        $ship = !isset($_POST['shipping']) || $_POST['shipping'] === '' ? ($free ? 0 : (int)($zone === 'dhaka' ? $S['ship_dhaka'] : $S['ship_outside'])) : max(0, (int)$_POST['shipping']);
        $lock = fopen(JV_DATA . '/.lock', 'c'); flock($lock, LOCK_EX); $os = jv_orders();
        $data = ['name' => $name, 'phone' => $phone, 'address' => $address, 'zone' => $zone, 'note' => trim(mb_substr((string)($_POST['note'] ?? ''), 0, 300)),
            'items' => $items, 'subtotal' => $sub, 'discount' => $disc, 'extra_disc' => $disc, 'shipping' => $ship, 'total' => max(0, $sub - $disc + $ship)];
        if ($do === 'order_new') {
            $max = 1000; foreach ($os as $o) $max = max($max, (int)preg_replace('/\D/', '', $o['id']));
            $id = 'JV-' . ($max + 1);
            array_unshift($os, array_merge(['id' => $id, 'created' => date('Y-m-d H:i:s'), 'status' => isset(jv_statuses()[$_POST['status'] ?? '']) ? $_POST['status'] : 'confirmed', 'source' => 'admin', 'vsrc' => in_array($_POST['vsrc'] ?? '', ['Phone', 'Facebook', 'WhatsApp', 'Shop'], true) ? $_POST['vsrc'] : 'Phone', 'vdetail' => 'Added by admin', 'admin_note' => ''], $data));
            $msg = "Order $id added. / অর্ডার যোগ হয়েছে।";
        } else {
            foreach ($os as $k => $o) if ($o['id'] === ($_POST['id'] ?? '')) { $os[$k] = array_merge($o, $data); $os[$k]['edited'] = date('Y-m-d H:i'); $id = $o['id']; $msg = "Order {$o['id']} updated. / অর্ডার আপডেট হয়েছে।"; }
        }
        jv_save('orders', array_values($os)); flock($lock, LOCK_UN);
        go('p=orders&q=' . urlencode($id ?? ''), $msg ?? '');
    }
    if ($do === 'product') {
        $ps = jv_products(); $slug = $_POST['slug'] ?? '';
        foreach ($ps as $k => $x) if ($x['slug'] === $slug) {
            foreach (['name', 'size', 'badge', 'tagline', 'desc', 'benefits', 'ingredients', 'howto'] as $f) $ps[$k][$f] = trim((string)($_POST[$f] ?? ''));
            foreach (JV_BN_FIELDS as $f) { $v = trim(str_replace("\r", '', (string)($_POST[$f . '_bn'] ?? ''))); $ps[$k][$f . '_bn'] = ($v === trim(jv_pbn(array_diff_key($ps[$k], [$f . '_bn' => 1]), $f))) ? '' : $v; }
            $ps[$k]['price'] = max(0, (int)($_POST['price'] ?? 0));
            $ps[$k]['old_price'] = max(0, (int)($_POST['old_price'] ?? 0));
            $ps[$k]['active'] = empty($_POST['active']) ? 0 : 1;
            $ps[$k]['free_ship'] = empty($_POST['free_ship']) ? 0 : 1;
            $ps[$k]['img_pos'] = preg_match('/^\d{1,3}% \d{1,3}%$/', (string)($_POST['img_pos'] ?? '')) ? $_POST['img_pos'] : '50% 50%';
            $ps[$k]['img_fit'] = ($_POST['img_fit'] ?? '') === 'contain' ? 'contain' : 'cover';
            $ps[$k]['img_zoom'] = max(1, min(2.5, round((float)($_POST['img_zoom'] ?? 1), 2)));
            if (!empty($_POST['remove_photo'])) $ps[$k]['image'] = '';
            if (!empty($_POST['orig_photo'])) foreach (jv_default_products() as $d) if ($d['slug'] === $slug) { $ps[$k]['image'] = $d['image']; $ps[$k]['img_pos'] = '50% 50%'; $ps[$k]['img_zoom'] = 1; $ps[$k]['img_fit'] = 'cover'; }
            if (!empty($_FILES['photo']['tmp_name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
                $r = jv_upload($_FILES['photo']['tmp_name'], $slug);
                if ($r === null) go('p=products&e=' . urlencode($slug), 'Photo must be JPG, PNG or WEBP (max 8 MB). / ছবি JPG/PNG/WEBP হতে হবে।');
                $ps[$k]['image'] = $r; // frame values come from the form (set while previewing the new photo)
            }
            if ($ps[$k]['name'] === '') $ps[$k]['name'] = $x['name'];
        }
        jv_save('products', $ps);
        go('p=products', 'Product saved. / প্রোডাক্ট সেভ হয়েছে।');
    }
    if ($do === 'settings') {
        $ch = [];
        foreach (['phone', 'whatsapp', 'facebook', 'instagram', 'notice', 'followers', 'fb_pixel', 'order_email', 'fb_capi_token', 'fb_test_code', 'ga4_id', 'gsc_verify', 'site_url', 'fb_domain_verify'] as $f) $ch[$f] = trim((string)($_POST[$f] ?? ''));
        $ch['lp_more'] = empty($_POST['lp_more']) ? 0 : 1;
        $ch['ship_dhaka'] = max(0, (int)($_POST['ship_dhaka'] ?? 60));
        $ch['ship_outside'] = max(0, (int)($_POST['ship_outside'] ?? 130));
        $ch['fb_pixel'] = preg_replace('/\D/', '', $ch['fb_pixel']);
        $ch['ga4_id'] = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $ch['ga4_id']));
        if (preg_match('/content="([^"]+)"/', $ch['gsc_verify'], $m)) $ch['gsc_verify'] = $m[1]; // pasted the whole meta tag
        $ch['gsc_verify'] = preg_replace('/[^A-Za-z0-9_-]/', '', $ch['gsc_verify']);
        if (preg_match('/content="([^"]+)"/', $ch['fb_domain_verify'], $m)) $ch['fb_domain_verify'] = $m[1]; // pasted the whole meta tag
        $ch['fb_domain_verify'] = preg_replace('/[^A-Za-z0-9_-]/', '', $ch['fb_domain_verify']);
        $ch['site_url'] = filter_var($ch['site_url'], FILTER_VALIDATE_URL) ? rtrim($ch['site_url'], '/') : '';
        if ($ch['fb_capi_token'] === '********') unset($ch['fb_capi_token']); // unchanged
        save_settings($ch);
        go('p=settings', 'Settings saved. / সেটিংস সেভ হয়েছে।');
    }
    if ($do === 'review_set') {
        $all = jv_load('reviews', []); $id = (string)($_POST['id'] ?? '');
        foreach ($all as $k => $r) if ($r['id'] === $id) {
            if (!empty($_POST['delete'])) { if (!empty($r['photo']) && strpos($r['photo'], 'uploads/') === 0) @unlink(JV_ROOT . '/' . $r['photo']); unset($all[$k]); $msg = 'Review deleted. / রিভিউ ডিলিট হয়েছে।'; }
            elseif (in_array($_POST['status'] ?? '', ['approved', 'pending', 'hidden'], true)) { $all[$k]['status'] = $_POST['status']; $msg = $_POST['status'] === 'approved' ? 'Review is now on the website. / রিভিউ সাইটে দেখাচ্ছে।' : 'Review hidden. / রিভিউ লুকানো হয়েছে।'; }
        }
        jv_save('reviews', array_values($all)); go('p=reviews', $msg ?? '');
    }
    if ($do === 'review_add') {
        $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 40)); $text = trim(mb_substr((string)($_POST['text'] ?? ''), 0, 1200));
        if ($name === '' || mb_strlen($text) < 3 || !jv_product((string)($_POST['product'] ?? ''))) go('p=reviews', 'Name, product and review text are needed. / নাম, প্রোডাক্ট ও রিভিউ লিখুন।');
        $photo = (!empty($_FILES['photo']['tmp_name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) ? (string)jv_image_save($_FILES['photo']['tmp_name'], 'review', 1000) : '';
        $all = jv_load('reviews', []);
        $all[] = ['id' => 'R' . date('ymdHis') . bin2hex(random_bytes(2)), 'product' => $_POST['product'], 'name' => $name, 'area' => trim(mb_substr((string)($_POST['area'] ?? ''), 0, 40)),
            'rating' => max(1, min(5, (int)($_POST['rating'] ?? 5))), 'text' => $text, 'photo' => $photo, 'status' => 'approved',
            'source' => in_array($_POST['source'] ?? '', ['facebook', 'whatsapp', 'site', 'phone'], true) ? $_POST['source'] : 'site',
            'created' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['date'] ?? '')) ? $_POST['date'] . ' 12:00:00' : date('Y-m-d H:i:s')];
        jv_save('reviews', $all); go('p=reviews', 'Review added to the website. / রিভিউ যোগ হয়েছে।');
    }
    if ($do === 'video_save') {
        $vs = jv_videos(); $id = (string)($_POST['id'] ?? '');
        foreach ($vs as $k => $v) if ($v['id'] === $id) {
            if (!empty($_POST['delete'])) { foreach (['file', 'poster'] as $ff) if (strpos($v[$ff], 'uploads/') === 0) @unlink(JV_ROOT . '/' . $v[$ff]); unset($vs[$k]); $msg = 'Video removed. / ভিডিও মুছে ফেলা হয়েছে।'; break; }
            $vs[$k]['title'] = trim(mb_substr((string)($_POST['title'] ?? ''), 0, 60)) ?: $v['title'];
            $vs[$k]['label'] = trim(mb_substr((string)($_POST['label'] ?? ''), 0, 24));
            $vs[$k]['kind'] = ($_POST['kind'] ?? '') === 'brand' ? 'brand' : 'review';
            $vs[$k]['active'] = empty($_POST['active']) ? 0 : 1;
            $sel = array_values(array_filter((array)($_POST['products'] ?? []), fn($x) => (bool)jv_product((string)$x)));
            $vs[$k]['products'] = in_array('__all', (array)($_POST['products'] ?? []), true) ? '' : implode(',', $sel);
            if (!empty($_FILES['poster']['tmp_name']) && is_uploaded_file($_FILES['poster']['tmp_name']) && ($pp = jv_image_save($_FILES['poster']['tmp_name'], 'poster', 900))) $vs[$k]['poster'] = $pp;
            $msg = 'Video saved. / ভিডিও সেভ হয়েছে।';
        }
        jv_save('videos', array_values($vs)); go('p=videos', $msg ?? '');
    }
    if ($do === 'video_add') {
        $file = '';
        if (!empty($_FILES['video']['tmp_name']) && is_uploaded_file($_FILES['video']['tmp_name'])) {
            $ext = strtolower(pathinfo((string)$_FILES['video']['name'], PATHINFO_EXTENSION));
            $mime = function_exists('mime_content_type') ? (string)mime_content_type($_FILES['video']['tmp_name']) : 'video/mp4';
            if (!in_array($ext, ['mp4', 'webm', 'mov'], true) || strpos($mime, 'video/') !== 0) go('p=videos', 'Video must be MP4. / ভিডিও MP4 হতে হবে।');
            if (!is_dir(JV_ROOT . '/uploads')) @mkdir(JV_ROOT . '/uploads', 0755, true);
            $file = 'uploads/video-' . date('ymdHis') . '.' . ($ext === 'mov' ? 'mp4' : $ext);
            if (!move_uploaded_file($_FILES['video']['tmp_name'], JV_ROOT . '/' . $file)) go('p=videos', 'Upload failed. / আপলোড হয়নি।');
        } elseif (preg_match('~^https://[^\s"<>]+\.(mp4|webm)(\?[^\s"<>]*)?$~i', trim((string)($_POST['url'] ?? '')))) $file = trim($_POST['url']);
        else go('p=videos', 'Choose an MP4 file (or paste a direct .mp4 link). If upload fails, the file may be too big for the server: make it smaller in CapCut. / MP4 ফাইল দিন।');
        $poster = (!empty($_FILES['poster']['tmp_name']) && is_uploaded_file($_FILES['poster']['tmp_name'])) ? (string)jv_image_save($_FILES['poster']['tmp_name'], 'poster', 900) : '';
        $vs = jv_videos(); $vs[] = ['id' => 'v' . date('ymdHis'), 'kind' => ($_POST['kind'] ?? '') === 'brand' ? 'brand' : 'review', 'title' => trim(mb_substr((string)($_POST['title'] ?? 'Customer video review'), 0, 60)) ?: 'Customer video review',
            'label' => trim(mb_substr((string)($_POST['label'] ?? 'Real review'), 0, 24)), 'file' => $file, 'poster' => $poster, 'products' => '', 'active' => 1];
        jv_save('videos', $vs); go('p=videos', 'Video added. / ভিডিও যোগ হয়েছে।');
    }
    if ($do === 'product_add') {
        $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 60));
        if ($name === '') go('p=products', 'Write the product name. / প্রোডাক্টের নাম লিখুন।');
        $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'product'; $slug = $base; $n = 2;
        while (jv_product($slug)) $slug = $base . '-' . $n++;
        $img = '';
        if (!empty($_FILES['photo']['tmp_name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
            $img = (string)jv_upload($_FILES['photo']['tmp_name'], $slug);
            if ($img === '') go('p=products', 'Photo must be JPG, PNG or WEBP (max 8 MB). / ছবি JPG/PNG/WEBP হতে হবে।');
        }
        $ps = jv_products(); $ps[] = ['slug' => $slug, 'name' => $name, 'size' => trim(mb_substr((string)($_POST['size'] ?? ''), 0, 40)), 'price' => max(0, (int)($_POST['price'] ?? 0)), 'old_price' => 0, 'badge' => '', 'active' => empty($_POST['active']) ? 0 : 1, 'image' => $img,
            'tagline' => trim(mb_substr((string)($_POST['tagline'] ?? ''), 0, 120)), 'desc' => trim(mb_substr((string)($_POST['desc'] ?? ''), 0, 3000)), 'benefits' => '', 'ingredients' => '', 'howto' => ''];
        jv_save('products', $ps); go('p=products&e=' . urlencode($slug), 'Product added' . (empty($_POST['active']) ? ' (hidden for now)' : ' and showing on the website') . '. You can add more details below. / প্রোডাক্ট যোগ হয়েছে, নিচে আরও তথ্য দিতে পারেন।');
    }
    if ($do === 'product_quick') {
        $ps = jv_products(); $slug = (string)($_POST['slug'] ?? ''); $act = (string)($_POST['act'] ?? '');
        foreach ($ps as $k => $x) if ($x['slug'] === $slug) {
            if ($act === 'toggle') { $ps[$k]['active'] = $x['active'] ? 0 : 1; $msg = $ps[$k]['active'] ? 'Now showing on the website. / এখন সাইটে দেখাচ্ছে।' : 'Hidden from the website. / সাইট থেকে লুকানো হয়েছে।'; }
            if ($act === 'up' && $k > 0) { [$ps[$k - 1], $ps[$k]] = [$ps[$k], $ps[$k - 1]]; $msg = 'Moved up. / উপরে সরানো হয়েছে।'; }
            if ($act === 'down' && $k < count($ps) - 1) { [$ps[$k + 1], $ps[$k]] = [$ps[$k], $ps[$k + 1]]; $msg = 'Moved down. / নিচে সরানো হয়েছে।'; }
            break;
        }
        jv_save('products', array_values($ps)); go('p=products', $msg ?? '');
    }
    if ($do === 'product_delete') {
        $slug = (string)($_POST['slug'] ?? ''); $ps = array_values(array_filter(jv_products(), fn($x) => $x['slug'] !== $slug));
        if (count($ps) < 1) go('p=products', 'Keep at least one product. / অন্তত একটা প্রোডাক্ট রাখুন।');
        jv_save('products', $ps); go('p=products', 'Product deleted. Old orders are kept. / প্রোডাক্ট ডিলিট হয়েছে, পুরানো অর্ডার থাকবে।');
    }
    if ($do === 'texts') {
        $tl = ($_POST['tl'] ?? '') === 'bn' ? 'bn' : 'en';
        $def = []; foreach (jv_text_groups() as $g) foreach ($g as $k => $f) $def[$k] = $f[2];
        if ($tl === 'bn') foreach (jv_text_bn_defaults() as $k => $v) if (isset($def[$k])) $def[$k] = $v;
        $t = [];
        foreach ($def as $k => $d) { $v = trim(str_replace("\r", '', (string)($_POST['t'][$k] ?? ''))); if ($v !== '' && $v !== $d) $t[$k] = mb_substr($v, 0, 5000); }
        jv_save($tl === 'bn' ? 'texts_bn' : 'texts', $t);
        save_settings(['hero_pos' => preg_match('/^\d{1,3}% \d{1,3}%$/', (string)($_POST['hero_pos'] ?? '')) ? $_POST['hero_pos'] : '']);
        if (!empty($_POST['hero_reset'])) save_settings(['hero_image' => '', 'hero_pos' => '']);
        if (!empty($_FILES['hero']['tmp_name']) && is_uploaded_file($_FILES['hero']['tmp_name'])) {
            $r = jv_upload($_FILES['hero']['tmp_name'], 'hero', false);
            if ($r === null) go('p=texts', 'Photo must be JPG, PNG or WEBP (max 8 MB). / ছবি JPG/PNG/WEBP হতে হবে।');
            save_settings(['hero_image' => $r]);
        }
        go('p=texts' . ($tl === 'bn' ? '&tl=bn' : ''), 'Website text saved. / সাইটের লেখা সেভ হয়েছে।');
    }
    if ($do === 'capi_test') {
        jv_capi('PageView', [], [], 'test-' . time(), jv_site_url() . '/');
        $l = jv_load('capi_log', []); $ok = $l && $l[0]['ok'];
        go('p=settings', $ok ? 'Facebook received the test event ✓ / ফেসবুক টেস্ট পেয়েছে ✓' : 'Test failed. Check Pixel ID and token. / টেস্ট হয়নি, পিক্সেল আইডি ও টোকেন দেখুন।');
    }
    if ($do === 'password') {
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['old'] ?? ''), $S['password_hash'])) go('p=settings', 'Old password is wrong. / পুরানো পাসওয়ার্ড ভুল।');
        if (strlen($new) < 6) go('p=settings', 'New password: at least 6 characters. / কমপক্ষে ৬ অক্ষর।');
        save_settings(['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
        go('p=settings', 'Password changed. / পাসওয়ার্ড বদলানো হয়েছে।');
    }
}

function jv_upload(string $tmp, string $slug, bool $square = false): ?string {
    if (filesize($tmp) > 12 * 1024 * 1024) return null;
    $info = @getimagesize($tmp); if (!$info) return null;
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null;
    if (!$ext) return null;
    if (!is_dir(JV_ROOT . '/uploads')) @mkdir(JV_ROOT . '/uploads', 0755, true);
    $name = 'uploads/' . $slug . '-' . date('ymdHis') . '.jpg';
    $dest = JV_ROOT . '/' . $name;
    if (function_exists('imagecreatefromstring')) {
        $src = @imagecreatefromstring((string)file_get_contents($tmp));
        if ($src) {
            if (function_exists('exif_read_data') && $ext === 'jpg') { // phone photos: fix sideways
                $o = (int)(@exif_read_data($tmp)['Orientation'] ?? 1);
                if ($o === 3) $src = imagerotate($src, 180, 0); elseif ($o === 6) $src = imagerotate($src, -90, 0); elseif ($o === 8) $src = imagerotate($src, 90, 0);
            }
            $w = imagesx($src); $hh = imagesy($src); $r = $w / max(1, $hh);
            if ($square && ($r < 0.6 || $r > 1.67)) {
                // very wide/tall (banner-like): show the WHOLE photo sharp in the middle, fill the sides with a soft blurred copy
                $n = (int)min(1600, max(800, max($w, $hh)));
                $dst = imagecreatetruecolor($n, $n);
                $sm = imagecreatetruecolor(48, 48); imagecopyresampled($sm, $src, 0, 0, (int)max(0, ($w - min($w, $hh)) / 2), (int)max(0, ($hh - min($w, $hh)) / 2), 48, 48, min($w, $hh), min($w, $hh));
                for ($i = 0; $i < 3; $i++) imagefilter($sm, IMG_FILTER_GAUSSIAN_BLUR);
                $md = imagecreatetruecolor(240, 240); imagecopyresampled($md, $sm, 0, 0, 0, 0, 240, 240, 48, 48);
                for ($i = 0; $i < 25; $i++) imagefilter($md, IMG_FILTER_GAUSSIAN_BLUR);
                imagecopyresampled($dst, $md, 0, 0, 0, 0, $n, $n, 240, 240);
                imagefilter($dst, IMG_FILTER_BRIGHTNESS, 18);
                $sc = min($n / $w, $n / $hh); $nw = (int)round($w * $sc); $nh = (int)round($hh * $sc);
                imagecopyresampled($dst, $src, (int)(($n - $nw) / 2), (int)(($n - $nh) / 2), 0, 0, $nw, $nh, $w, $hh);
            } else {
                $max = 1800; $sc = min(1, $max / max($w, $hh));
                $nw = (int)round($w * $sc); $nh = (int)round($hh * $sc);
                $dst = imagecreatetruecolor($nw, $nh);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $hh);
            }
            imageinterlace($dst, true);
            imagejpeg($dst, $dest, 90);
            return $name;
        }
    }
    $name = 'uploads/' . $slug . '-' . date('ymdHis') . '.' . $ext;
    return move_uploaded_file($tmp, JV_ROOT . '/' . $name) ? $name : null;
}

// order form used for "New order" and "Edit order"
function jv_order_editor(?array $o, array $S): void {
    $q = []; foreach ($o['items'] ?? [] as $i) $q[$i['slug']] = (int)$i['qty']; ?>
    <div class="row2">
      <label class="f"><span>Name <small>নাম</small></span><input name="name" value="<?= h($o['name'] ?? '') ?>" required></label>
      <label class="f"><span>Phone <small>ফোন</small></span><input name="phone" value="<?= h($o['phone'] ?? '') ?>" inputmode="tel" required placeholder="01XXXXXXXXX"></label>
    </div>
    <label class="f"><span>Address <small>ঠিকানা</small></span><textarea name="address" rows="2" required><?= h($o['address'] ?? '') ?></textarea></label>
    <div class="row3">
      <label class="f"><span>Area <small>এলাকা</small></span><select name="zone"><option value="dhaka">Inside Dhaka / ঢাকার ভিতরে</option><option value="outside" <?= ($o['zone'] ?? '') === 'outside' ? 'selected' : '' ?>>Outside Dhaka / ঢাকার বাইরে</option></select></label>
      <label class="f"><span>Delivery charge ৳ <small>খালি = সেটিংস অনুযায়ী</small></span><input type="number" min="0" name="shipping" value="<?= $o ? (int)$o['shipping'] : '' ?>" placeholder="auto"></label>
      <label class="f"><span>Discount ৳ <small>ছাড় (না থাকলে 0)</small></span><input type="number" min="0" name="extra_disc" value="<?= (int)($o['extra_disc'] ?? 0) ?>"></label>
    </div>
    <div class="oe-items"><b>Products <small>প্রোডাক্ট ও পরিমাণ</small></b>
      <?php foreach (jv_products() as $p): ?><label class="oe-it<?= !empty($q[$p['slug']]) ? ' on' : '' ?>"><?php if ($p['image']): ?><img src="<?= h(jv_img($p['image'])) ?>" alt="" width="40" height="40" loading="lazy"><?php endif; ?><span><?= h($p['name']) ?> <small><?= h($p['size']) ?> · <?= tk($p['price']) ?></small></span><input type="number" min="0" max="99" name="qty[<?= h($p['slug']) ?>]" value="<?= (int)($q[$p['slug']] ?? 0) ?>" oninput="this.parentNode.classList.toggle('on',this.value>0)"></label><?php endforeach; ?>
    </div>
    <label class="f"><span>Customer note <small>কাস্টমারের নোট</small></span><input name="note" value="<?= h($o['note'] ?? '') ?>"></label>
    <?php if ($o): ?><p class="tiny muted">Old prices stay for products already in the order. / অর্ডারে আগে থেকে থাকা প্রোডাক্টের দাম আগের মতোই থাকবে।</p><?php endif; ?>
<?php }

$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
$orders = jv_orders(); $stat = jv_statuses();
$newCount = count(array_filter($orders, fn($o) => $o['status'] === 'new'));
$pendRv = count(jv_reviews('pending'));
$menu = ['dash' => ['Dashboard', 'ড্যাশবোর্ড'], 'orders' => ['Orders', 'অর্ডার'], 'customers' => ['Customers', 'কাস্টমার'], 'visitors' => ['Visitors', 'ভিজিটর'], 'products' => ['Products', 'প্রোডাক্ট'], 'texts' => ['Site text', 'সাইটের লেখা'], 'reviews' => ['Reviews', 'রিভিউ'], 'videos' => ['Videos', 'ভিডিও'], 'settings' => ['Settings', 'সেটিংস'], 'backup' => ['Backup', 'ব্যাকআপ']];
if (!isset($menu[$p])) $p = 'dash';
$ssets = ['contact' => ['Contact & delivery', 'যোগাযোগ ও ডেলিভারি'], 'orders' => ['Orders & product page', 'অর্ডার ও প্রোডাক্ট পেজ'], 'pixel' => ['Facebook Pixel & alerts', 'ফেসবুক পিক্সেল ও নোটিফিকেশন'], 'google' => ['Google & SEO', 'গুগল'], 'password' => ['Password', 'পাসওয়ার্ড']];
$ss = (string)($_GET['s'] ?? 'contact'); if (!isset($ssets[$ss])) $ss = 'contact';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= h($menu[$p][0]) ?> · Jovial Admin</title><link rel="icon" href="<?= $B ?>/assets/img/favicon.png">
<link rel="stylesheet" href="<?= $B ?>/assets/css/site.css?v=<?= jv_asset_v("assets/css/site.css") ?>"><link rel="stylesheet" href="<?= $B ?>/admin/admin.css?v=<?= jv_asset_v("admin/admin.css") ?>"></head><body>
<header class="top">
  <div class="top-in">
    <a class="logo" href="<?= $A ?>"><img src="<?= $B ?>/assets/img/logo-round.png" alt="" width="38" height="38"><span><b>Jovial</b> Admin</span></a>
    <nav class="menu">
      <?php foreach ($menu as $k => $m): ?><?php if ($k === 'settings'): ?><div class="mdd"><a href="<?= $A ?>?p=settings" class="<?= $p === $k ? 'on' : '' ?>"><?= $m[0] ?> ▾<small><?= $m[1] ?></small></a><div class="mdd-list"><?php foreach ($ssets as $sk => $sv): ?><a href="<?= $A ?>?p=settings&amp;s=<?= $sk ?>" class="<?= $p === 'settings' && $ss === $sk ? 'cur' : '' ?>"><?= $sv[0] ?><small><?= $sv[1] ?></small></a><?php endforeach; ?></div></div><?php continue; endif; ?><a href="<?= $A ?>?p=<?= $k ?>" class="<?= $p === $k ? 'on' : '' ?>"><?= $m[0] ?><?php if ($k === 'orders' && $newCount): ?> <em><?= $newCount ?></em><?php endif; ?><?php if ($k === 'reviews' && $pendRv): ?> <em><?= $pendRv ?></em><?php endif; ?><small><?= $m[1] ?></small></a><?php endforeach; ?>
    </nav>
    <div class="top-r"><a href="<?= $B ?>/" target="_blank" class="ghost">View site <small>সাইট দেখুন</small></a><a href="<?= $A ?>?a=logout" class="ghost">Logout <small>লগআউট</small></a></div>
  </div>
</header>
<main class="wrap">
<?php if ($flash): ?><div class="alert"><?= h($flash) ?></div><?php endif; ?>

<?php if ($p === 'dash'):
  $today = date('Y-m-d'); $tOrders = array_filter($orders, fn($o) => strpos($o['created'], $today) === 0 && $o['status'] !== 'cancelled');
  $month = date('Y-m'); $mOrders = array_filter($orders, fn($o) => strpos($o['created'], $month) === 0 && $o['status'] !== 'cancelled');
  $delivered = array_filter($orders, fn($o) => $o['status'] === 'delivered');
?>
  <h1>Dashboard <small>ড্যাশবোর্ড</small></h1>
  <div class="stats">
    <a class="stat pink" href="<?= $A ?>?p=orders&s=new"><b><?= $newCount ?></b><span>New orders<small>নতুন অর্ডার</small></span></a>
    <div class="stat"><b><?= count($tOrders) ?></b><span>Orders today<small>আজকের অর্ডার</small></span></div>
    <div class="stat"><b><?= tk(array_sum(array_column($mOrders, 'total'))) ?></b><span>This month<small>এই মাসের বিক্রি</small></span></div>
    <div class="stat green"><b><?= tk(array_sum(array_column($delivered, 'total'))) ?></b><span>Delivered total<small>ডেলিভারি হওয়া মোট</small></span></div>
  </div>
  <?php $tv = []; foreach (jv_visits(1) as $v) $tv[$v['v']] = 1;
    $d14 = []; for ($i = 13; $i >= 0; $i--) $d14[date('Y-m-d', strtotime("-$i day"))] = ['o' => 0, 's' => 0];
    foreach ($orders as $o) { $dd = substr($o['created'], 0, 10); if (isset($d14[$dd]) && $o['status'] !== 'cancelled') { $d14[$dd]['o']++; $d14[$dd]['s'] += $o['total']; } }
    $maxS = max(1, max(array_column($d14, 's')));
    $top = []; foreach ($orders as $o) if ($o['status'] !== 'cancelled') foreach ($o['items'] as $i) { $top[$i['name']] = $top[$i['name']] ?? [0, 0]; $top[$i['name']][0] += $i['qty']; $top[$i['name']][1] += $i['qty'] * $i['price']; }
    uasort($top, fn($a, $b) => $b[0] <=> $a[0]); ?>
  <div class="stats s3">
    <a class="stat" href="<?= $A ?>?p=visitors&d=1"><b><?= count($tv) ?></b><span>Visitors today<small>আজকের ভিজিটর →</small></span></a>
    <?php foreach (['confirmed', 'shipped'] as $k): ?><a class="stat" href="<?= $A ?>?p=orders&s=<?= $k ?>"><b><?= count(array_filter($orders, fn($o) => $o['status'] === $k)) ?></b><span><?= $stat[$k][0] ?><small><?= $stat[$k][1] ?></small></span></a><?php endforeach; ?>
  </div>
  <div class="box">
    <h2>Sales, last 14 days <small>গত ১৪ দিনের বিক্রি</small></h2>
    <div class="bars sales"><?php $bi = 0; foreach ($d14 as $dd => $x): $lbl = ($bi++ % 2 === 0); ?><div class="bar" title="<?= $dd ?>: <?= $x['o'] ?> orders, <?= $x['s'] ?> tk"><i style="height:<?= round($x['s'] / $maxS * 100) ?>%"></i><small><?= $lbl ? date('d M', strtotime($dd)) : '&nbsp;' ?></small><b><?= $x['o'] ?: '' ?></b></div><?php endforeach; ?></div>
  </div>
  <?php if ($top): ?><div class="box"><h2>Best selling <small>সবচেয়ে বেশি বিক্রি</small></h2>
    <?php foreach ($top as $n => $x): ?><div class="mini-row"><b><?= h($n) ?></b><span><?= $x[0] ?> pcs / পিস</span><span><?= tk($x[1]) ?></span></div><?php endforeach; ?></div><?php endif; ?>
  <div class="box">
    <h2>Product links for Facebook ads <small>ফেসবুক অ্যাডের জন্য লিংক</small></h2>
    <p class="muted">Each product has its own landing page. Copy the link and use it in your ad. / প্রতিটা প্রোডাক্টের আলাদা লিংক, কপি করে অ্যাডে দিন।</p>
    <?php $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http'; foreach (jv_products() as $x): $u = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . jv_url($x['slug']); ?>
    <div class="link-row"><span><b><?= h($x['name']) ?></b><?= $x['active'] ? '' : ' <em class="tag gray">Hidden</em>' ?><code><?= h($u) ?></code></span>
      <span class="lr-btns"><button class="b b-sm" onclick="navigator.clipboard.writeText('<?= h($u) ?>');this.textContent='Copied ✓'">Copy <small>কপি</small></button><a class="b b-sm b-line" href="<?= h($u) ?>" target="_blank">Open</a></span></div>
    <?php endforeach; ?>
  </div>
  <div class="box">
    <h2>Latest orders <small>সর্বশেষ অর্ডার</small></h2>
    <?php if (!$orders): ?><p class="muted">No orders yet. / এখনো কোনো অর্ডার নেই।</p><?php endif; ?>
    <?php foreach (array_slice($orders, 0, 6) as $o): ?>
      <a class="mini-row" href="<?= $A ?>?p=orders&q=<?= urlencode($o['id']) ?>"><b><?= h($o['id']) ?></b><span><?= h($o['name']) ?> · <?= h($o['phone']) ?></span><span><?= tk($o['total']) ?></span><em class="tag st-<?= $o['status'] ?>"><?= $stat[$o['status']][0] ?></em></a>
    <?php endforeach; ?>
  </div>

<?php elseif ($p === 'orders'):
  $sf = $_GET['s'] ?? ''; $q = trim((string)($_GET['q'] ?? ''));
  $trash = jv_load('order_trash', []); $keep = array_values(array_filter($trash, fn($o) => strtotime($o['deleted_at'] ?? 'now') > time() - 3 * 86400)); if (count($keep) !== count($trash)) { jv_save('order_trash', $keep); } $trash = $keep;
  if (!empty($_GET['trash'])): ?>
  <div class="ph"><h1>🗑 Trash <small>ট্র্যাশ</small></h1><a class="b b-line" href="<?= $A ?>?p=orders">← Back to orders <small>অর্ডারে ফিরুন</small></a></div>
  <p class="muted">Deleted orders stay here for 3 days, then delete by themselves. / ডিলিট করা অর্ডার এখানে ৩ দিন থাকে, তারপর নিজে মুছে যায়।</p>
  <div class="box"><?php if (!$trash): ?><p class="muted">Trash is empty. / ট্র্যাশ খালি।</p><?php endif; ?>
  <?php foreach ($trash as $o): $left = max(0, (int)ceil((strtotime($o['deleted_at']) + 3 * 86400 - time()) / 86400)); ?>
    <div class="tr-row"><div><b><?= h($o['id']) ?></b> · <?= h($o['name']) ?> · <?= h($o['phone']) ?><br><small class="muted"><?= h(implode(', ', array_map(fn($i) => $i['qty'] . ' × ' . $i['name'], $o['items']))) ?> · <?= tk($o['total']) ?></small><br><small class="tr-left"><?= jv_bn_num($left) ?> দিন পর মুছে যাবে · auto-delete in <?= $left ?> day<?= $left === 1 ? '' : 's' ?></small></div>
      <div class="tr-btns"><form method="post" action="<?= $A ?>?p=orders&amp;trash=1"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="trash_restore"><input type="hidden" name="id" value="<?= h($o['id']) ?>"><button class="b b-pink">↩ Restore <small>ফেরত আনুন</small></button></form>
      <form method="post" action="<?= $A ?>?p=orders&amp;trash=1" onsubmit="return confirm('Delete forever? / চিরতরে মুছবেন?')"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="trash_kill"><input type="hidden" name="id" value="<?= h($o['id']) ?>"><button class="b b-line">✖ Delete forever <small>চিরতরে মুছুন</small></button></form></div></div>
  <?php endforeach; ?></div>
  <?php else:
  $sf = $_GET['s'] ?? ''; $q = trim((string)($_GET['q'] ?? ''));
  $dr = (string)($_GET['d'] ?? ''); $dFrom = ['today' => strtotime('today'), 'yday' => strtotime('yesterday'), '7d' => strtotime('-6 days today'), 'month' => strtotime(date('Y-m-01'))][$dr] ?? 0; $dTo = $dr === 'yday' ? strtotime('today') : PHP_INT_MAX;
  $list = array_filter($orders, function ($o) use ($sf, $q, $dFrom, $dTo) {
      $ct = strtotime($o['created']); if ($ct < $dFrom || $ct >= $dTo) return false;
      if ($sf && $o['status'] !== $sf) return false;
      if ($q !== '' && stripos($o['id'] . ' ' . $o['name'] . ' ' . $o['phone'] . ' ' . $o['address'], $q) === false) return false;
      return true;
  });
?>
  <div class="h-row"><h1>Orders <small>অর্ডার</small></h1><span class="h-btns"><a class="b b-pink" href="<?= $A ?>?p=orders&new=1#newo">+ New order <small>নতুন অর্ডার</small></a><a class="b b-line" href="<?= $A ?>?p=orders&amp;trash=1">🗑 Trash<?= $trash ? ' (' . count($trash) . ')' : '' ?> <small>ট্র্যাশ</small></a><a class="b b-line" href="<?= $A ?>?a=csv">⬇ Excel (CSV)</a></span></div>
  <?php if (!empty($_GET['new'])): ?>
  <form class="box oedit" id="newo" method="post" action="<?= $A ?>?p=orders"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="order_new">
    <div class="h-row"><h2>➕ New order <small>ফোন / ফেসবুকে আসা অর্ডার এখানে যোগ করুন</small></h2><a class="b b-line" href="<?= $A ?>?p=orders">✕ Close</a></div>
    <?php jv_order_editor(null, $S); ?>
    <div class="row2"><label class="f"><span>Order came from <small>অর্ডার কোথা থেকে</small></span><select name="vsrc"><option>Phone</option><option>Facebook</option><option>WhatsApp</option><option>Shop</option></select></label>
      <label class="f"><span>Status <small>স্ট্যাটাস</small></span><select name="status"><?php foreach ($stat as $k => $v): ?><option value="<?= $k ?>" <?= $k === 'confirmed' ? 'selected' : '' ?>><?= $v[1] ?> (<?= $v[0] ?>)</option><?php endforeach; ?></select></label></div>
    <button class="b b-pink b-lg">Save order <small>অর্ডার সেভ করুন</small></button>
  </form>
  <?php endif; ?>
  <form class="filters" method="get"><input type="hidden" name="p" value="orders"><?php if ($dr): ?><input type="hidden" name="d" value="<?= h($dr) ?>"><?php endif; ?>
    <input name="q" value="<?= h($q) ?>" placeholder="Search name, phone, ID / খুঁজুন">
    <select name="s" onchange="this.form.submit()"><option value="">All / সব (<?= count($orders) ?>)</option>
      <?php foreach ($stat as $k => $v): $c = count(array_filter($orders, fn($o) => $o['status'] === $k)); ?><option value="<?= $k ?>" <?= $sf === $k ? 'selected' : '' ?>><?= $v[0] ?> / <?= $v[1] ?> (<?= $c ?>)</option><?php endforeach; ?>
    </select><button class="b">Search</button></form>
  <?php if (!$list): ?><div class="box muted">No orders found. / কোনো অর্ডার পাওয়া যায়নি।</div><?php endif; ?>
  <?php
  $pimg = []; foreach (jv_products() as $pp) $pimg[$pp['slug']] = $pp['image'] ?? '';
  $hist = []; foreach ($orders as $o) { $k = preg_replace('/\D/', '', $o['phone']); $hist[$k] = $hist[$k] ?? ['d' => 0, 'x' => 0]; if ($o['status'] === 'delivered') $hist[$k]['d']++; if ($o['status'] === 'cancelled') $hist[$k]['x']++; }
  $serial = count($orders); $ser = []; foreach (array_reverse($orders) as $i => $o) $ser[$o['id']] = $i + 1;
  $sico = ['new' => '⏳', 'confirmed' => '✔', 'shipped' => '🚚', 'delivered' => '✅', 'cancelled' => '✖'];
  ?>
  <?php $dayN = []; $dayT = []; foreach ($list as $o) { $dk = date('Y-m-d', strtotime($o['created'])); $dayN[$dk] = ($dayN[$dk] ?? 0) + 1; if ($o['status'] !== 'cancelled') $dayT[$dk] = ($dayT[$dk] ?? 0) + (int)$o['total']; }
  $dayLbl = function (string $dk): string { $d = (int)round((strtotime('today') - strtotime($dk)) / 86400); return $d === 0 ? 'আজ · Today' : ($d === 1 ? 'গতকাল · Yesterday' : date('l', strtotime($dk))); };
  $all7 = []; foreach (jv_load('orders', []) as $o) { $dk = date('Y-m-d', strtotime($o['created'])); $all7[$dk] = ($all7[$dk] ?? 0) + 1; } $curDay = ''; ?>
  <?php $rng = function ($f, $t) use ($orders) { $n = 0; $m = 0; foreach ($orders as $o) { $c = strtotime($o['created']); if ($c >= $f && $c < $t) { $n++; if ($o['status'] !== 'cancelled') $m += (int)$o['total']; } } return [$n, $m]; };
  [$tn, $tm] = $rng(strtotime('today'), PHP_INT_MAX); [$yn, $ym] = $rng(strtotime('yesterday'), strtotime('today')); [$wn, $wm] = $rng(strtotime('-6 days today'), PHP_INT_MAX); [$mn, $mm] = $rng(strtotime(date('Y-m-01')), PHP_INT_MAX);
  $qs = '&s=' . urlencode($sf) . '&q=' . urlencode($q); ?>
  <div class="sumrow"><div class="dsum">
    <a class="ds<?= $dr === 'today' ? ' on' : '' ?> big" href="<?= $A ?>?p=orders&amp;d=today<?= h($qs) ?>"><small>আজকের অর্ডার · Today</small><b><?= jv_bn_num($tn) ?>টা</b><span><?= tk($tm) ?></span></a>
    <a class="ds<?= $dr === 'yday' ? ' on' : '' ?>" href="<?= $A ?>?p=orders&amp;d=yday<?= h($qs) ?>"><small>গতকাল</small><b><?= jv_bn_num($yn) ?>টা</b><span><?= tk($ym) ?></span></a>
    <a class="ds<?= $dr === '7d' ? ' on' : '' ?>" href="<?= $A ?>?p=orders&amp;d=7d<?= h($qs) ?>"><small>৭ দিন</small><b><?= jv_bn_num($wn) ?>টা</b><span><?= tk($wm) ?></span></a>
    <a class="ds<?= $dr === 'month' ? ' on' : '' ?>" href="<?= $A ?>?p=orders&amp;d=month<?= h($qs) ?>"><small>এই মাস</small><b><?= jv_bn_num($mn) ?>টা</b><span><?= tk($mm) ?></span></a>
    <a class="ds<?= $dr === '' ? ' on' : '' ?>" href="<?= $A ?>?p=orders<?= h($qs) ?>"><small>সব অর্ডার · All</small><b><?= jv_bn_num(count($orders)) ?>টা</b><span>&nbsp;</span></a>
  </div>
  <div class="days7"><?php for ($i = 0; $i < 7; $i++): $dk = date('Y-m-d', strtotime("-$i day")); $n = $all7[$dk] ?? 0; ?><div class="d7<?= $i === 0 ? ' today' : '' ?><?= $n ? '' : ' zero' ?>"><small><?= $i === 0 ? 'আজ' : ($i === 1 ? 'গতকাল' : date('D, d M', strtotime($dk))) ?></small><b><?= jv_bn_num($n) ?></b><span>টা অর্ডার</span></div><?php endfor; ?></div></div>
  <?php if ($list): ?><div class="ol">
  <div class="ol-h"><span>Order ID</span><span>Product</span><span>Customer <small>কাস্টমার</small></span><span>Phone <small>ফোন</small></span><span>Amount <small>টাকা</small></span><span>Date <small>তারিখ</small></span><span>Status <small>স্ট্যাটাস</small></span><span>Action</span></div>
  <?php endif; ?>
  <?php foreach ($list as $o): $wa = preg_replace('/^0/', '880', preg_replace('/\D/', '', $o['phone'])); $hk = preg_replace('/\D/', '', $o['phone']); $hh = $hist[$hk] ?? ['d' => 0, 'x' => 0]; $done = $hh['d'] + $hh['x'];
    $first = $o['items'][0] ?? null; $img = $first ? ($pimg[$first['slug'] ?? ''] ?? '') : ''; $more = count($o['items']) - 1; $paid = ($o['paid'] ?? 'due') === 'paid';
    $fid = 'f' . preg_replace('/\W/', '', $o['id']); $act = $A . '?p=orders&s=' . urlencode($sf) . '&q=' . urlencode($q);
    $parcel = "Name: {$o['name']}\nPhone: {$o['phone']}\nAddress: {$o['address']}\nCOD: " . ($paid ? 0 : $o['total']) . " tk\nItems: " . implode(', ', array_map(fn($i) => $i['qty'] . ' x ' . $i['name'], $o['items'])) . "\nOrder: {$o['id']}"; ?>
  <?php $dk = date('Y-m-d', strtotime($o['created'])); if ($dk !== $curDay): $curDay = $dk; ?><div class="day-h"><b><?= $dayLbl($dk) ?></b><span><?= date('d M Y', strtotime($dk)) ?></span><em><?= jv_bn_num($dayN[$dk]) ?>টা অর্ডার · <?= tk($dayT[$dk] ?? 0) ?></em></div><?php endif; ?>
  <div class="or st-b-<?= $o['status'] ?>">
    <form id="<?= $fid ?>" method="post" action="<?= $act ?>"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="order_set"><input type="hidden" name="id" value="<?= h($o['id']) ?>"></form>
    <div class="or-id"><b><?= h($o['id']) ?></b><em>#<?= $ser[$o['id']] ?? '' ?></em><?php if (!empty($o['vsrc'])): ?><small class="tag src" title="<?= h($o['vdetail'] ?? '') ?>"><?= h($o['vsrc']) ?></small><?php endif; ?></div>
    <div class="or-img"><?php if ($img): ?><img src="<?= h(jv_img($img)) ?>" alt="" loading="lazy"><?php else: ?><span>🛍</span><?php endif; ?><?php if ($more > 0): ?><i>+<?= $more ?></i><?php endif; ?></div>
    <div class="or-cu"><b><?= h($o['name']) ?></b><span title="<?= h($o['address']) ?>">📍 <?= h($o['address']) ?></span><small class="muted"><?= h(implode(', ', array_map(fn($i) => $i['qty'] . ' × ' . $i['name'], $o['items']))) ?></small></div>
    <div class="or-ph"><b><?= h($o['phone']) ?></b><span><a class="chat" target="_blank" href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('Hello ' . $o['name'] . ', this is Jovial Therapy about your order ' . $o['id'] . ' (' . $o['total'] . ' tk).') ?>">💬 Chat</a><a class="call" href="tel:<?= h($o['phone']) ?>">📞 Call</a></span><?php if ($done): $pc = (int)round($hh['d'] / $done * 100); ?><em class="rate <?= $pc >= 80 ? 'ok' : ($pc >= 50 ? 'mid' : 'bad') ?>" title="Delivered <?= $hh['d'] ?> of <?= $done ?> / ডেলিভারি হয়েছে"><?= $pc ?>%</em><?php else: ?><em class="rate new" title="First order / প্রথম অর্ডার">New</em><?php endif; ?></div>
    <div class="or-amt"><b><?= tk($o['total']) ?></b><em class="pay <?= $paid ? 'paid' : '' ?>"><?= $paid ? '✔ Paid' : '💵 COD' ?></em>
      <select name="paid" form="<?= $fid ?>" onchange="this.form.submit()"><option value="due" <?= $paid ? '' : 'selected' ?>>বকেয়া (COD)</option><option value="paid" <?= $paid ? 'selected' : '' ?>>পরিশোধিত (Paid)</option></select></div>
    <?php $ot = strtotime($o['created']); $dd = (int)floor((strtotime('today') - strtotime(date('Y-m-d', $ot))) / 86400); $ago = time() - $ot; $rel = $ago < 3600 ? jv_bn_num(max(1, (int)floor($ago / 60))) . ' মিনিট আগে' : ($dd === 0 ? ($ago < 86400 ? jv_bn_num((int)floor($ago / 3600)) . ' ঘণ্টা আগে' : 'আজ · Today') : ($dd === 1 ? 'গতকাল' : jv_bn_num($dd) . ' দিন আগে')); ?>
    <div class="or-dt<?= $dd === 0 ? ' today' : '' ?>"><em class="dt-rel"><?= $rel ?></em><b class="dt-time"><?= date('h:i A', $ot) ?></b><small><?= date('d M Y', $ot) ?></small></div>
    <div class="or-st"><em class="tag st-<?= $o['status'] ?>"><?= $sico[$o['status']] ?? '' ?> <?= $stat[$o['status']][1] ?></em>
      <select name="status" form="<?= $fid ?>" onchange="this.form.submit()"><?php foreach ($stat as $k => $v): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= $v[1] ?> (<?= $v[0] ?>)</option><?php endforeach; ?></select></div>
    <div class="or-act">
      <button type="button" class="ib" title="View / দেখুন" onclick="this.closest('.or').classList.toggle('open')">👁</button>
      <button type="button" class="ib green" title="Copy for courier / কুরিয়ারের জন্য কপি" data-parcel="<?= h($parcel) ?>" onclick="navigator.clipboard.writeText(this.dataset.parcel).then(()=>{this.textContent='✔';setTimeout(()=>this.textContent='🚚',1500)})">🚚</button>
      <a class="ib" title="Print invoice / প্রিন্ট" href="<?= $A ?>?a=invoice&id=<?= urlencode($o['id']) ?>" target="_blank">🖨</a>
      <button type="button" class="ib" title="Edit / এডিট" onclick="var r=this.closest('.or');r.classList.add('open');var d=r.querySelector('details.o-edit');if(d){d.open=true;d.scrollIntoView({behavior:'smooth',block:'center'})}">✏️</button>
      <form method="post" action="<?= $act ?>" onsubmit="return confirm('Move this order to Trash? / অর্ডারটা ট্র্যাশে পাঠাবেন?')"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="order"><input type="hidden" name="id" value="<?= h($o['id']) ?>"><input type="hidden" name="delete" value="1"><button class="ib del" title="Delete / ডিলিট">🗑</button></form>
    </div>
    <div class="or-more">
      <div class="o-items"><?php foreach ($o['items'] as $i): ?><div><span><?= (int)$i['qty'] ?> × <?= h($i['name']) ?></span><b><?= tk($i['qty'] * $i['price']) ?></b></div><?php endforeach; ?>
        <?php if (!empty($o['discount'])): ?><div class="muted"><span>Discount / ছাড়</span><b>− <?= tk($o['discount']) ?></b></div><?php endif; ?>
        <div class="muted"><span>Delivery / ডেলিভারি (<?= $o['zone'] === 'dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' ?>)</span><b><?= tk($o['shipping']) ?></b></div><div class="o-sum"><span>Total / মোট</span><b><?= tk($o['total']) ?></b></div></div>
      <div><div class="o-ad">📍 <?= h($o['address']) ?></div><?php if ($o['note']): ?><div class="o-note">💬 <?= h($o['note']) ?></div><?php endif; ?>
      <details class="o-edit"><summary class="b b-sm b-line">✏️ Edit order <small>অর্ডার এডিট</small></summary>
        <form method="post" action="<?= $act ?>" class="oedit"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="order_edit"><input type="hidden" name="id" value="<?= h($o['id']) ?>">
          <?php jv_order_editor($o, $S); ?>
          <button class="b b-pink">💾 Save changes <small>সেভ করুন</small></button></form></details>
      <form method="post" class="o-form" action="<?= $act ?>">
        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="order"><input type="hidden" name="id" value="<?= h($o['id']) ?>"><input type="hidden" name="status" value="<?= h($o['status']) ?>">
        <input name="admin_note" value="<?= h($o['admin_note'] ?? '') ?>" placeholder="Admin note (courier, tracking…) / নোট">
        <button class="b b-pink">Save note <small>সেভ</small></button>
        <button class="b b-del" name="delete" value="1" onclick="return confirm('Move this order to Trash? / অর্ডারটা ট্র্যাশে পাঠাবেন?')">🗑 Delete</button>
      </form></div>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if ($list): ?></div><?php endif; ?>
<?php endif; ?>

<?php elseif ($p === 'customers'):
  $q = trim((string)($_GET['q'] ?? '')); $cs = [];
  foreach ($orders as $o) {
      $k = preg_replace('/\D/', '', $o['phone']); if ($k === '') continue;
      if (!isset($cs[$k])) $cs[$k] = ['name' => $o['name'], 'phone' => $o['phone'], 'address' => $o['address'], 'n' => 0, 'spent' => 0, 'last' => $o['created'], 'first' => $o['created'], 'items' => []];
      $c = &$cs[$k]; $c['n']++;
      if ($o['status'] !== 'cancelled') $c['spent'] += $o['total'];
      if ($o['created'] > $c['last']) { $c['last'] = $o['created']; $c['name'] = $o['name']; $c['address'] = $o['address']; }
      if ($o['created'] < $c['first']) $c['first'] = $o['created'];
      foreach ($o['items'] as $i) $c['items'][$i['name']] = 1; unset($c);
  }
  if ($q !== '') $cs = array_filter($cs, fn($c) => stripos($c['name'] . ' ' . $c['phone'] . ' ' . $c['address'], $q) !== false);
  uasort($cs, fn($a, $b) => strcmp($b['last'], $a['last']));
  $rep = count(array_filter($cs, fn($c) => $c['n'] > 1));
?>
  <h1>Customers <small>কাস্টমার</small></h1>
  <div class="stats s3">
    <div class="stat pink"><b><?= count($cs) ?></b><span>Customers<small>মোট কাস্টমার</small></span></div>
    <div class="stat green"><b><?= $rep ?></b><span>Ordered again<small>আবার কিনেছে</small></span></div>
    <div class="stat"><b><?= tk(count($cs) ? (int)round(array_sum(array_column($cs, 'spent')) / count($cs)) : 0) ?></b><span>Average spent<small>গড় কেনাকাটা</small></span></div>
  </div>
  <form class="filters" method="get"><input type="hidden" name="p" value="customers"><input name="q" value="<?= h($q) ?>" placeholder="Search name, phone, area / খুঁজুন"><button class="b">Search</button></form>
  <?php if (!$cs): ?><div class="box muted">No customers yet. Every order adds the customer here. / এখনো কাস্টমার নেই, অর্ডার এলে এখানে দেখাবে।</div><?php endif; ?>
  <div class="clist">
  <?php foreach ($cs as $c): $wa = preg_replace('/^0/', '880', preg_replace('/\D/', '', $c['phone'])); ?>
    <div class="ccard">
      <div class="cc-top"><span class="cc-av"><?= h(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span><span class="cc-nm"><b><?= h($c['name']) ?></b><small><?= h($c['phone']) ?></small></span><?php if ($c['n'] > 1): ?><em class="tag st-delivered">Repeat · আবার</em><?php endif; ?></div>
      <div class="cc-ad">📍 <?= h($c['address']) ?></div>
      <div class="cc-st"><span><b><?= $c['n'] ?></b>orders<small>অর্ডার</small></span><span><b><?= tk($c['spent']) ?></b>spent<small>কিনেছে</small></span><span><b><?= date('d M', strtotime($c['last'])) ?></b>last order<small>শেষ অর্ডার</small></span></div>
      <div class="cc-it muted"><?= h(implode(', ', array_keys($c['items']))) ?></div>
      <div class="cc-btns"><a class="b b-sm" href="tel:<?= h($c['phone']) ?>">📞 Call</a><a class="b b-sm wa-b" target="_blank" href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('Hello ' . $c['name'] . ', this is Jovial Therapy.') ?>">WhatsApp</a><a class="b b-sm b-line" href="<?= $A ?>?p=orders&q=<?= urlencode($c['phone']) ?>">Orders <small>অর্ডার</small></a></div>
    </div>
  <?php endforeach; ?>
  </div>

<?php elseif ($p === 'visitors'):
  $rd = (int)($_GET['d'] ?? 7); if (!in_array($rd, [1, 7, 30, 90], true)) $rd = 7;
  $vs = jv_visits($rd); $since = date('Y-m-d', strtotime('-' . ($rd - 1) . ' day'));
  $uniq = []; $newV = []; foreach ($vs as $v) { $uniq[$v['v']] = 1; if (!empty($v['n'])) $newV[$v['v']] = 1; }
  $rOrders = array_filter($orders, fn($o) => substr($o['created'], 0, 10) >= $since && $o['status'] !== 'cancelled');
  $conv = count($uniq) ? round(count($rOrders) / count($uniq) * 100, 1) : 0;
  $bySrc = [];
  foreach ($vs as $v) { $k = $v['s']; $bySrc[$k] = $bySrc[$k] ?? ['v' => [], 'n' => 0, 'o' => 0, 'sales' => 0]; $bySrc[$k]['v'][$v['v']] = 1; if (!empty($v['n'])) $bySrc[$k]['n']++; }
  foreach ($rOrders as $o) { $k = $o['vsrc'] ?? 'Direct'; $bySrc[$k] = $bySrc[$k] ?? ['v' => [], 'n' => 0, 'o' => 0, 'sales' => 0]; $bySrc[$k]['o']++; $bySrc[$k]['sales'] += $o['total']; }
  uasort($bySrc, fn($a, $b) => count($b['v']) <=> count($a['v']) ?: $b['o'] <=> $a['o']);
  $days = []; for ($i = $rd - 1; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = ['v' => [], 'o' => 0];
  foreach ($vs as $v) { $dd = substr($v['t'], 0, 10); if (isset($days[$dd])) $days[$dd]['v'][$v['v']] = 1; }
  foreach ($rOrders as $o) { $dd = substr($o['created'], 0, 10); if (isset($days[$dd])) $days[$dd]['o']++; }
  $maxV = max(1, max(array_map(fn($x) => count($x['v']), $days)));
  $pname = function ($pg) { if (preg_match('~^/product/([a-z0-9-]+)~', $pg, $m)) { $x = jv_product($m[1]); return $x ? $x['name'] : $m[1]; } return ['/' => 'Home page', '/shop' => 'Shop page', '/shop/' => 'Shop page'][$pg] ?? $pg; };
  $pages = []; foreach ($vs as $v) { $k = $pname(rtrim($v['p'], '/') ?: '/'); $pages[$k] = ($pages[$k] ?? 0) + 1; } arsort($pages);
  $dev = []; foreach ($vs as $v) $dev[$v['dev']] = ($dev[$v['dev']] ?? 0) + 1; arsort($dev);
?>
  <div class="h-row"><h1>Visitors <small>ভিজিটর</small></h1>
    <div class="seg"><?php foreach ([1 => ['Today', 'আজ'], 7 => ['7 days', '৭ দিন'], 30 => ['30 days', '৩০ দিন'], 90 => ['90 days', '৯০ দিন']] as $k => $l): ?><a href="<?= $A ?>?p=visitors&d=<?= $k ?>" class="<?= $rd === $k ? 'on' : '' ?>"><?= $l[0] ?><small><?= $l[1] ?></small></a><?php endforeach; ?></div></div>
  <div class="stats">
    <div class="stat pink"><b><?= count($uniq) ?></b><span>Visitors<small>ভিজিটর</small></span></div>
    <div class="stat"><b><?= count($newV) ?></b><span>New<small>নতুন</small></span></div>
    <div class="stat"><b><?= max(0, count($uniq) - count($newV)) ?></b><span>Came back<small>আবার এসেছে</small></span></div>
    <div class="stat green"><b><?= count($rOrders) ?></b><span>Orders (<?= $conv ?>%)<small>অর্ডার (কত % কিনেছে)</small></span></div>
  </div>
  <?php if (!$vs): ?><div class="box muted">No visits yet in this time. Visits are counted when people open the website. / এই সময়ে কোনো ভিজিট নেই।</div><?php endif; ?>
  <div class="box">
    <h2>Where visitors came from <small>কোথা থেকে এসেছে</small></h2>
    <div class="tbl srcs"><div class="tr th"><span>Source / উৎস</span><span>Visitors</span><span>New</span><span>Orders</span><span>Sales</span></div>
    <?php foreach ($bySrc as $k => $x): ?><div class="tr"><span><b><?= h($k) ?></b></span><span><?= count($x['v']) ?></span><span><?= (int)$x['n'] ?></span><span><?= (int)$x['o'] ?></span><span><?= tk($x['sales']) ?></span></div><?php endforeach; ?>
    </div>
  </div>
  <div class="box">
    <h2>Every day <small>প্রতিদিন</small> <span class="lg"><i class="lv"></i>Visitors <i class="lo"></i>Orders</span></h2>
    <div class="bars"><?php $bi = 0; $step = (int)ceil(count($days) / 7); foreach ($days as $dd => $x): $c = count($x['v']); $lbl = ($bi++ % $step === 0); ?><div class="bar" title="<?= $dd ?>: <?= $c ?> visitors, <?= $x['o'] ?> orders"><i style="height:<?= round($c / $maxV * 100) ?>%"><?php if ($x['o']): ?><em><?= $x['o'] ?></em><?php endif; ?></i><small><?= $lbl ? date('d M', strtotime($dd)) : '&nbsp;' ?></small><b><?= $c ?></b></div><?php endforeach; ?></div>
  </div>
  <div class="row2">
    <div class="box"><h2>Pages opened <small>কোন পেজ দেখেছে</small></h2><?php foreach (array_slice($pages, 0, 8, true) as $k => $c): ?><div class="kv"><b><?= h($k) ?></b><span><?= $c ?></span></div><?php endforeach; ?></div>
    <div class="box"><h2>Device <small>ডিভাইস</small></h2><?php foreach ($dev as $k => $c): ?><div class="kv"><b><?= ['Phone' => '📱 Phone', 'Computer' => '💻 Computer', 'Tablet' => '📲 Tablet'][$k] ?? h($k) ?></b><span><?= $c ?> (<?= round($c / max(1, count($vs)) * 100) ?>%)</span></div><?php endforeach; ?></div>
  </div>
  <div class="box">
    <h2>Latest visits <small>সর্বশেষ ভিজিট</small></h2>
    <div class="tbl last"><div class="tr th"><span>Time</span><span>Source</span><span>Page</span><span>Device</span><span></span></div>
    <?php $lv = $vs; usort($lv, fn($a, $b) => strcmp($b['t'], $a['t'])); foreach (array_slice($lv, 0, 50) as $v): ?><div class="tr"><span><?= date('d M, h:i A', strtotime($v['t'])) ?></span><span><b><?= h($v['s']) ?></b><?php if ($v['d'] !== ''): ?><small class="blk"><?= h($v['d']) ?></small><?php endif; ?></span><span><?= h($pname(rtrim($v['p'], '/') ?: '/')) ?></span><span><?= h($v['dev']) ?></span><span><?= !empty($v['n']) ? '<em class="tag st-new">New</em>' : '<em class="tag gray">Again</em>' ?></span></div><?php endforeach; ?>
    </div>
  </div>
  <div class="box">
    <h2>Facebook ad link setting <small>ফেসবুক অ্যাডে এটা দিন</small></h2>
    <p class="muted">In Ads Manager → your ad → <b>URL parameters</b>, paste this. Then this page shows which campaign and ad brought each visitor and order. / অ্যাড ম্যানেজারে অ্যাডের "URL parameters" বক্সে এটা পেস্ট করুন, তাহলে কোন অ্যাড থেকে কত ভিজিটর ও অর্ডার এসেছে দেখা যাবে।</p>
    <?php $utm = 'utm_source=facebook&utm_medium=paid&utm_campaign={{campaign.name}}&utm_content={{ad.name}}'; ?>
    <div class="link-row"><span><code><?= h($utm) ?></code></span><span class="lr-btns"><button class="b b-sm" onclick="navigator.clipboard.writeText(<?= h(json_encode($utm)) ?>);this.textContent='Copied ✓'">Copy <small>কপি</small></button></span></div>
  </div>

<?php elseif ($p === 'products'): $edit = $_GET['e'] ?? ''; ?>
  <h1>Products <small>প্রোডাক্ট</small></h1>
  <?php if ($edit && ($x = jv_product($edit))): ?>
  <form class="box pform" method="post" enctype="multipart/form-data" action="<?= $A ?>?p=products">
    <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="product"><input type="hidden" name="slug" value="<?= h($x['slug']) ?>">
    <div class="h-row"><h2>Edit: <?= h($x['name']) ?></h2><a class="b b-line" href="<?= $A ?>?p=products">← Back / ফিরে যান</a></div>
    <div class="pf-grid">
      <div class="pf-photo">
        <?php $hasImg = $x['image'] !== ''; [$px, $py] = array_map('intval', explode(' ', str_replace('%', '', $x['img_pos'] ?? '50% 50%')) + [50, 50]); $zz = (float)($x['img_zoom'] ?? 1); $ff = ($x['img_fit'] ?? '') === 'contain' ? 'contain' : 'cover'; ?>
        <div class="pe-frame" id="peFrame"><img id="peImg" src="<?= $hasImg ? h(jv_img($x['image'])) : '' ?>" alt="" draggable="false" style="object-position:<?= $px ?>% <?= $py ?>%;scale:<?= $zz ?>;transform-origin:<?= $px ?>% <?= $py ?>%;object-fit:<?= $ff ?>"<?= $hasImg ? '' : ' hidden' ?>><span class="pe-empty" id="peEmpty"<?= $hasImg ? ' hidden' : '' ?>>📷<b>No photo yet</b><small>ছবি নেই</small></span><span class="pe-hint" id="peHint"<?= $hasImg ? '' : ' hidden' ?>>✋ Drag to move · টেনে সরান</span></div>
        <input type="hidden" name="img_pos" id="imgPos" value="<?= $px ?>% <?= $py ?>%"><input type="hidden" name="img_fit" id="imgFit" value="<?= $ff ?>">
        <label class="b b-pink b-block pe-pick">📷 <?= $hasImg ? 'Change photo' : 'Add photo' ?> <small>ছবি দিন</small><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" hidden></label>
        <div class="pe-ctl" id="peCtl"<?= $hasImg ? '' : ' hidden' ?>>
          <label class="pe-zoom"><span>➖</span><input type="range" name="img_zoom" id="imgZoom" min="1" max="2.5" step="0.05" value="<?= $zz ?>"><span>➕</span></label>
          <div class="pe-btns"><button type="button" class="b b-sm b-line" id="peWhole"><?= $ff === 'contain' ? 'Fill frame · ফ্রেম ভরে' : 'Whole photo · পুরো ছবি' ?></button><button type="button" class="b b-sm b-line" id="peReset">↺ Reset</button></div>
        </div>
        <script>(function(){var fr=document.getElementById('peFrame'),im=document.getElementById('peImg'),pos=document.getElementById('imgPos'),fit=document.getElementById('imgFit'),zm=document.getElementById('imgZoom'),wb=document.getElementById('peWhole');
          var p=pos.value.split(' ').map(parseFloat);
          function apply(){var v=p[0].toFixed(0)+'% '+p[1].toFixed(0)+'%';pos.value=v;im.style.objectPosition=v;im.style.transformOrigin=v;im.style.scale=zm.value;im.style.objectFit=fit.value;im.style.background=fit.value==='contain'?'#fff':'';wb.textContent=fit.value==='contain'?'Fill frame · ফ্রেম ভরে':'Whole photo · পুরো ছবি'}
          var drag=null;fr.addEventListener('pointerdown',function(e){if(im.hidden)return;drag={x:e.clientX,y:e.clientY,p0:p.slice()};fr.setPointerCapture(e.pointerId);fr.classList.add('dragging')});
          fr.addEventListener('pointermove',function(e){if(!drag)return;var r=fr.getBoundingClientRect(),z=parseFloat(zm.value),nw=im.naturalWidth||1,nh=im.naturalHeight||1,s=Math.max(r.width/nw,r.height/nh),ex=Math.max(1,nw*s-r.width/z),ey=Math.max(1,nh*s-r.height/z);
            p[0]=Math.max(0,Math.min(100,drag.p0[0]-(e.clientX-drag.x)/z/ex*100*1));p[1]=Math.max(0,Math.min(100,drag.p0[1]-(e.clientY-drag.y)/z/ey*100*1));apply()});
          function end(){drag=null;fr.classList.remove('dragging')}fr.addEventListener('pointerup',end);fr.addEventListener('pointercancel',end);
          zm.addEventListener('input',apply);wb.addEventListener('click',function(){fit.value=fit.value==='contain'?'cover':'contain';apply()});
          function reset(){p=[50,50];zm.value=1;fit.value='cover';apply()}document.getElementById('peReset').addEventListener('click',reset);
          document.querySelector('.pe-pick input').addEventListener('change',function(){var f=this.files&&this.files[0];if(!f)return;im.src=URL.createObjectURL(f);im.hidden=false;
            ['peEmpty'].forEach(function(i){document.getElementById(i).hidden=true});document.getElementById('peHint').hidden=false;document.getElementById('peCtl').hidden=false;reset()});
          apply()})();</script>
      </div>
      <div class="pf-fields">
        <label class="f"><span>Name <small>নাম</small></span><input name="name" value="<?= h($x['name']) ?>" required></label>
        <div class="row3">
          <label class="f"><span>Price ৳ <small>দাম</small></span><input name="price" type="number" min="0" value="<?= (int)$x['price'] ?>"></label>
          <label class="f"><span>Old price ৳ <small>আগের দাম (ঐচ্ছিক)</small></span><input name="old_price" type="number" min="0" value="<?= (int)$x['old_price'] ?>"></label>
          <label class="f"><span>Size <small>সাইজ</small></span><input name="size" value="<?= h($x['size']) ?>"></label>
        </div>
        <div class="row2">
          <label class="f"><span>Badge <small>ব্যাজ (যেমন Best Seller)</small></span><input name="badge" value="<?= h($x['badge']) ?>"></label>
          <label class="chk big"><input type="checkbox" name="active" value="1" <?= $x['active'] ? 'checked' : '' ?>> Show on website <small>সাইটে দেখাবে</small></label>
          <label class="chk big"><input type="checkbox" name="free_ship" value="1" <?= empty($x['free_ship']) ? '' : 'checked' ?>> Free delivery <small>ডেলিভারি চার্জ ফ্রি</small></label>
        </div>
        <label class="f"><span>Short line <small>ছোট লাইন</small></span><input name="tagline" value="<?= h($x['tagline']) ?>"></label>
        <label class="f"><span>Description <small>বিবরণ</small></span><textarea name="desc" rows="4"><?= h($x['desc']) ?></textarea></label>
        <label class="f"><span>Benefits, one per line <small>উপকারিতা, প্রতি লাইনে একটা</small></span><textarea name="benefits" rows="4"><?= h($x['benefits']) ?></textarea></label>
        <label class="f"><span>Ingredients / what's inside, one per line <small>উপাদান</small></span><textarea name="ingredients" rows="4"><?= h($x['ingredients']) ?></textarea></label>
        <label class="f"><span>How to use, one step per line <small>ব্যবহারের নিয়ম</small></span><textarea name="howto" rows="4"><?= h($x['howto']) ?></textarea></label>
        <details class="bn-box"><summary><b>বাংলা লেখা</b> <small>Bangla text (the site opens in Bangla). খালি রাখলে English লেখা দেখাবে।</small></summary>
          <div class="row2"><label class="f"><span>সাইজ <small>Size</small></span><input name="size_bn" value="<?= h(jv_pbn($x, 'size')) ?>"></label><label class="f"><span>ব্যাজ <small>Badge</small></span><input name="badge_bn" value="<?= h(jv_pbn($x, 'badge')) ?>"></label></div>
          <label class="f"><span>ছোট লাইন <small>Short line</small></span><input name="tagline_bn" value="<?= h(jv_pbn($x, 'tagline')) ?>"></label>
          <label class="f"><span>বিবরণ <small>Description</small></span><textarea name="desc_bn" rows="4"><?= h(jv_pbn($x, 'desc')) ?></textarea></label>
          <label class="f"><span>উপকারিতা, প্রতি লাইনে একটা <small>Benefits</small></span><textarea name="benefits_bn" rows="4"><?= h(jv_pbn($x, 'benefits')) ?></textarea></label>
          <label class="f"><span>উপাদান <small>Ingredients</small></span><textarea name="ingredients_bn" rows="4"><?= h(jv_pbn($x, 'ingredients')) ?></textarea></label>
          <label class="f"><span>ব্যবহারের নিয়ম <small>How to use</small></span><textarea name="howto_bn" rows="4"><?= h(jv_pbn($x, 'howto')) ?></textarea></label>
        </details>
        <div class="save-bar"><button class="b b-pink b-lg">💾 Save product <small>সেভ করুন</small></button><a class="b b-line" href="<?= h(jv_url($x['slug'])) ?>" target="_blank" rel="noopener">👁 View on site <small>সাইটে দেখুন</small></a></div>
      </div>
    </div>
  </form>
  <form class="del-p" method="post" action="<?= $A ?>?p=products" onsubmit="return confirm('Delete <?= h(addslashes($x['name'])) ?>? Its page will stop working. To only hide it, untick Show on website. / প্রোডাক্ট ডিলিট করবেন? শুধু লুকাতে চাইলে টিক তুলে দিন।')"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="product_delete"><input type="hidden" name="slug" value="<?= h($x['slug']) ?>">
    <button class="b b-del">Delete product <small>প্রোডাক্ট ডিলিট</small></button></form>
  <?php else: ?>
  <p class="alert tip">✏️ To change a product's name, photo, price or details, tap its photo or the pink <b>Edit</b> button. ↑ ↓ changes the order on the website, Hide removes it from the site without deleting. / বদলাতে ছবিতে বা গোলাপি <b>Edit</b> বাটনে চাপ দিন। ↑ ↓ দিয়ে সাইটে আগে-পরে সাজান, Hide দিলে ডিলিট না করে লুকানো যায়।</p>
  <div class="pgrid">
    <?php $plist = jv_products(); $last = count($plist) - 1; foreach ($plist as $i => $x): ?>
    <div class="pcard"><a href="<?= $A ?>?p=products&e=<?= h($x['slug']) ?>" class="pc-img"><?= jv_visual($x) ?><span class="pc-ed">✏️ Edit</span></a><div class="pc-b"><b><?= h($x['name']) ?></b><span class="muted"><?= h($x['size']) ?: '&nbsp;' ?></span><span class="price"><?= tk($x['price']) ?></span>
      <?= $x['active'] ? '<em class="tag st-delivered">Visible · দেখাচ্ছে</em>' : '<em class="tag gray">Hidden · লুকানো</em>' ?>
      <a class="b b-pink b-block" href="<?= $A ?>?p=products&e=<?= h($x['slug']) ?>">✏️ Edit <small>এডিট</small></a>
      <form class="pc-q" method="post" action="<?= $A ?>?p=products"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="product_quick"><input type="hidden" name="slug" value="<?= h($x['slug']) ?>">
        <button name="act" value="toggle" class="b b-sm b-line" title="Show / hide"><?= $x['active'] ? '🙈 Hide <small>লুকান</small>' : '👁 Show <small>দেখান</small>' ?></button>
        <button name="act" value="up" class="b b-sm b-line" title="Move up / আগে আনুন" <?= $i === 0 ? 'disabled' : '' ?>>↑</button><button name="act" value="down" class="b b-sm b-line" title="Move down / পরে নিন" <?= $i === $last ? 'disabled' : '' ?>>↓</button>
        <a class="b b-sm b-line" href="<?= h(jv_url($x['slug'])) ?>" target="_blank" rel="noopener" title="View on site / সাইটে দেখুন">↗</a></form></div></div>
    <?php endforeach; ?>
  </div>
  <form class="box add-p" method="post" enctype="multipart/form-data" action="<?= $A ?>?p=products"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="product_add">
    <h2>➕ Add new product <small>নতুন প্রোডাক্ট যোগ করুন</small></h2>
    <div class="ap-grid">
      <label class="ap-ph"><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-prev><span class="ap-ph-in">📷<b>Add photo</b><small>ছবি দিন</small></span></label>
      <div>
        <div class="ap-row"><label class="f"><span>Name <small>নাম</small></span><input name="name" required maxlength="60" placeholder="e.g. Hair Serum"></label>
          <label class="f"><span>Price ৳ <small>দাম</small></span><input name="price" type="number" min="0" required placeholder="500"></label>
          <label class="f"><span>Size <small>সাইজ</small></span><input name="size" maxlength="40" placeholder="100 ml"></label></div>
        <label class="f"><span>Short line <small>ছোট এক লাইন</small></span><input name="tagline" maxlength="120" placeholder="e.g. Light serum for shiny hair"></label>
        <label class="f"><span>Description <small>বিবরণ</small></span><textarea name="desc" rows="3" placeholder="A few lines about the product / প্রোডাক্ট নিয়ে কয়েক লাইন"></textarea></label>
        <div class="ap-end"><label class="chk big"><input type="checkbox" name="active" value="1" checked> Show on website now <small>এখনই সাইটে দেখাবে</small></label><button class="b b-pink b-lg">+ Add product <small>যোগ করুন</small></button></div>
      </div>
    </div>
    <p class="muted tiny">Benefits, ingredients and how-to can be added on the next page. / উপকারিতা, উপাদান, ব্যবহারের নিয়ম পরের পেজে দেওয়া যাবে।</p>
  </form>
  <?php endif; ?>

<?php elseif ($p === 'reviews'):
  $rall = jv_reviews(null); $rf = $_GET['s'] ?? '';
  usort($rall, fn($a, $b) => ($a['status'] === 'pending' ? 0 : 1) <=> ($b['status'] === 'pending' ? 0 : 1) ?: strcmp($b['created'], $a['created']));
  $cnt = ['pending' => 0, 'approved' => 0, 'hidden' => 0]; foreach ($rall as $r) $cnt[$r['status']] = ($cnt[$r['status']] ?? 0) + 1;
  if (isset($cnt[$rf])) $rall = array_values(array_filter($rall, fn($r) => $r['status'] === $rf));
  $rvSt = ['pending' => ['Waiting', 'অপেক্ষায়', 'st-new'], 'approved' => ['On website', 'সাইটে আছে', 'st-delivered'], 'hidden' => ['Hidden', 'লুকানো', 'gray']];
?>
  <div class="h-row"><h1>Reviews <small>রিভিউ</small></h1><a class="b b-pink" href="#addrv">+ Add review <small>রিভিউ যোগ</small></a></div>
  <p class="muted">Customers write reviews on the website. They show only after you press <b>Approve</b>. / কাস্টমার সাইটে রিভিউ লিখলে এখানে আসে, Approve চাপলে সাইটে দেখাবে।</p>
  <div class="seg rv-seg"><a href="<?= $A ?>?p=reviews" class="<?= isset($cnt[$rf]) ? '' : 'on' ?>">All<small>সব <?= array_sum($cnt) ?></small></a><?php foreach ($rvSt as $k => $l): ?><a href="<?= $A ?>?p=reviews&s=<?= $k ?>" class="<?= $rf === $k ? 'on' : '' ?>"><?= $l[0] ?><small><?= $l[1] ?> <?= $cnt[$k] ?></small></a><?php endforeach; ?></div>
  <?php if (!$rall): ?><div class="box muted">No reviews here yet. / এখানে এখনো রিভিউ নেই।</div><?php endif; ?>
  <div class="rlist">
  <?php foreach ($rall as $r): $pp = jv_product($r['product']); ?>
    <div class="rcard rs-<?= h($r['status']) ?>">
      <div class="rc-top"><b><?= h($r['name']) ?></b><span class="rc-st"><?= str_repeat('★', (int)$r['rating']) ?><i><?= str_repeat('★', 5 - (int)$r['rating']) ?></i></span><em class="tag <?= $rvSt[$r['status']][2] ?>"><?= $rvSt[$r['status']][0] ?> · <?= $rvSt[$r['status']][1] ?></em></div>
      <div class="muted tiny"><?= h($r['area'] ?: '-') ?> · <?= date('d M Y', strtotime($r['created'])) ?> · <?= h($pp['name'] ?? $r['product']) ?><?= ($r['source'] ?? '') && $r['source'] !== 'site' ? ' · from ' . h(ucfirst($r['source'])) : '' ?></div>
      <p><?= nl2br(h($r['text'])) ?></p>
      <?php if (!empty($r['photo'])): ?><a href="<?= h(jv_img($r['photo'])) ?>" target="_blank"><img class="rc-ph" src="<?= h(jv_img($r['photo'])) ?>" alt=""></a><?php endif; ?>
      <form method="post" class="rc-btns" action="<?= $A ?>?p=reviews"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="review_set"><input type="hidden" name="id" value="<?= h($r['id']) ?>">
        <?php if ($r['status'] !== 'approved'): ?><button class="b b-sm b-pink" name="status" value="approved">✓ Approve <small>সাইটে দেখাও</small></button><?php endif; ?>
        <?php if ($r['status'] !== 'hidden'): ?><button class="b b-sm b-line" name="status" value="hidden">Hide <small>লুকাও</small></button><?php endif; ?>
        <button class="b b-sm b-del" name="delete" value="1" onclick="return confirm('Delete this review? / রিভিউ ডিলিট করবেন?')">Delete</button>
      </form>
    </div>
  <?php endforeach; ?>
  </div>
  <form class="box" id="addrv" method="post" enctype="multipart/form-data" action="<?= $A ?>?p=reviews"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="review_add">
    <h2>Add a real review <small>আসল রিভিউ যোগ করুন</small></h2>
    <p class="muted tiny">For reviews customers sent on Facebook, WhatsApp or phone. Please add only real ones, with the customer's OK. / ফেসবুক/হোয়াটসঅ্যাপে পাওয়া আসল রিভিউ এখানে দিন। বানানো রিভিউ দেবেন না।</p>
    <div class="row3">
      <label class="f"><span>Customer name <small>নাম</small></span><input name="name" required maxlength="40"></label>
      <label class="f"><span>Area <small>এলাকা</small></span><input name="area" maxlength="40" placeholder="Mirpur, Dhaka"></label>
      <label class="f"><span>Product <small>প্রোডাক্ট</small></span><select name="product"><?php foreach (jv_products() as $x): ?><option value="<?= h($x['slug']) ?>"><?= h($x['name']) ?></option><?php endforeach; ?></select></label>
      <label class="f"><span>Stars <small>স্টার</small></span><select name="rating"><?php for ($n = 5; $n >= 1; $n--): ?><option value="<?= $n ?>"><?= str_repeat('★', $n) ?> (<?= $n ?>)</option><?php endfor; ?></select></label>
      <label class="f"><span>Where from <small>কোথা থেকে</small></span><select name="source"><option value="facebook">Facebook</option><option value="whatsapp">WhatsApp</option><option value="phone">Phone / ফোন</option><option value="site">Website</option></select></label>
      <label class="f"><span>Date <small>তারিখ</small></span><input type="date" name="date" value="<?= date('Y-m-d') ?>"></label>
    </div>
    <label class="f"><span>Review text <small>রিভিউ</small></span><textarea name="text" rows="3" required maxlength="1200"></textarea></label>
    <label class="f"><span>Photo or screenshot (optional) <small>ছবি/স্ক্রিনশট</small></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
    <button class="b b-pink b-lg">Add review <small>যোগ করুন</small></button>
  </form>

<?php elseif ($p === 'videos'): $vids = jv_videos(); $allP = jv_products(); ?>
  <h1>Videos <small>ভিডিও</small></h1>
  <p class="muted">These videos show on the home page and product pages. All videos play when tapped. / এই ভিডিওগুলো সাইটে দেখায়।</p>
  <?php if (!$vids): ?><div class="box muted">No videos. Add one below. / কোনো ভিডিও নেই।</div><?php endif; ?>
  <div class="vlist">
  <?php foreach ($vids as $v): $vsrc = preg_match('~^https?://~', $v['file']) ? $v['file'] : $B . '/' . $v['file']; $vp = $v['products'] === '' ? [] : explode(',', $v['products']); ?>
    <form class="vcard" method="post" enctype="multipart/form-data" action="<?= $A ?>?p=videos"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="video_save"><input type="hidden" name="id" value="<?= h($v['id']) ?>">
      <video src="<?= h($vsrc) ?>" <?= $v['poster'] ? 'poster="' . h(jv_img($v['poster'])) . '"' : '' ?> controls preload="none" playsinline></video>
      <div class="vc-b">
        <div class="vc-h"><?= $v['active'] ? '<em class="tag st-delivered">Showing · দেখাচ্ছে</em>' : '<em class="tag gray">Hidden · লুকানো</em>' ?><em class="tag"><?= $v['kind'] === 'brand' ? 'Brand ad' : 'Review' ?></em></div>
        <label class="f"><span>Title <small>শিরোনাম</small></span><input name="title" value="<?= h($v['title']) ?>" maxlength="60"></label>
        <div class="row2">
          <label class="f"><span>Small label <small>ছোট লেখা</small></span><input name="label" value="<?= h($v['label']) ?>" maxlength="24"></label>
          <label class="f"><span>Type <small>ধরন</small></span><select name="kind"><option value="review" <?= $v['kind'] === 'review' ? 'selected' : '' ?>>Customer review</option><option value="brand" <?= $v['kind'] === 'brand' ? 'selected' : '' ?>>Brand ad</option></select></label>
        </div>
        <div class="f"><span>Show on <small>কোথায় দেখাবে</small></span>
          <div class="vc-p"><label class="chk"><input type="checkbox" name="products[]" value="__all" <?= !$vp ? 'checked' : '' ?>> All pages <small>সব পেজ</small></label>
          <?php foreach ($allP as $x): ?><label class="chk"><input type="checkbox" name="products[]" value="<?= h($x['slug']) ?>" <?= in_array($x['slug'], $vp, true) ? 'checked' : '' ?>> <?= h($x['name']) ?></label><?php endforeach; ?></div>
          <small class="muted tiny">Home page always shows all videos. / হোম পেজে সব ভিডিও দেখায়।</small></div>
        <label class="f"><span>Cover photo (optional) <small>কভার ছবি</small></span><input type="file" name="poster" accept="image/jpeg,image/png,image/webp"></label>
        <label class="chk"><input type="checkbox" name="active" value="1" <?= $v['active'] ? 'checked' : '' ?>> Show on website <small>সাইটে দেখাবে</small></label>
        <div class="vc-btns"><button class="b b-pink">Save <small>সেভ</small></button><button class="b b-del" name="delete" value="1" onclick="return confirm('Remove this video? / ভিডিও মুছবেন?')">Delete</button></div>
      </div>
    </form>
  <?php endforeach; ?>
  </div>
  <form class="box" method="post" enctype="multipart/form-data" action="<?= $A ?>?p=videos"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="video_add">
    <h2>Add a video <small>নতুন ভিডিও যোগ করুন</small></h2>
    <p class="muted tiny">MP4, vertical (9:16) is best. Keep it small (under 30 MB) so it loads fast on phones. / MP4 ভিডিও, ৩০ MB এর কম হলে ভালো।</p>
    <div class="row2">
      <label class="f"><span>Video file (MP4) <small>ভিডিও ফাইল</small></span><input type="file" name="video" accept="video/mp4,video/webm,video/quicktime"></label>
      <label class="f"><span>Or a direct .mp4 link <small>অথবা .mp4 লিংক</small></span><input name="url" placeholder="https://.../video.mp4"></label>
      <label class="f"><span>Title <small>শিরোনাম</small></span><input name="title" value="Customer video review" maxlength="60"></label>
      <label class="f"><span>Small label <small>ছোট লেখা</small></span><input name="label" value="Real review" maxlength="24"></label>
      <label class="f"><span>Type <small>ধরন</small></span><select name="kind"><option value="review">Customer review</option><option value="brand">Brand ad</option></select></label>
      <label class="f"><span>Cover photo (optional) <small>কভার ছবি</small></span><input type="file" name="poster" accept="image/jpeg,image/png,image/webp"></label>
    </div>
    <button class="b b-pink b-lg">Upload video <small>আপলোড</small></button>
  </form>

<?php elseif ($p === 'texts'): $tl = ($_GET['tl'] ?? '') === 'bn' ? 'bn' : 'en'; $T = jv_texts($tl); $TD = $tl === 'bn' ? jv_text_bn_defaults() : []; $hero = $S['hero_image'] ?: 'assets/img/hero.jpg'; ?>
  <h1>Website text <small>সাইটের লেখা</small></h1>
  <p class="muted">Change any text on the website here and press Save. Leave a box empty to get the original text back. <code>{phone}</code> <code>{dhaka}</code> <code>{outside}</code> <code>{followers}</code> fill in by themselves from Settings. / এখানে সাইটের যেকোনো লেখা বদলান, তারপর Save চাপুন। বক্স খালি রাখলে আগের লেখা ফিরে আসবে।</p>
  <p class="muted tiny">Products, prices and photos: <a href="<?= $A ?>?p=products">Products</a> · Phone, WhatsApp, delivery charge: <a href="<?= $A ?>?p=settings">Settings</a> · Reviews: <a href="<?= $A ?>?p=reviews">Reviews</a> · Videos: <a href="<?= $A ?>?p=videos">Videos</a></p>
  <div class="lang-tabs"><a class="b <?= $tl === 'bn' ? 'b-pink' : 'b-line' ?>" href="<?= $A ?>?p=texts&tl=bn">বাংলা লেখা</a><a class="b <?= $tl === 'en' ? 'b-pink' : 'b-line' ?>" href="<?= $A ?>?p=texts">English text</a></div>
  <p class="muted tiny"><?= $tl === 'bn' ? 'Now editing the BANGLA website (the site opens in Bangla). / এখন বাংলা সাইটের লেখা বদলাচ্ছেন।' : 'Now editing the ENGLISH website (when visitors tap EN). / এখন English সাইটের লেখা বদলাচ্ছেন।' ?></p>
  <form method="post" enctype="multipart/form-data" action="<?= $A ?>?p=texts<?= $tl === 'bn' ? '&tl=bn' : '' ?>" class="txf"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="texts"><input type="hidden" name="tl" value="<?= $tl ?>">
    <div class="box">
      <h2>Home page big photo <small>হোম পেজের বড় ছবি</small></h2>
      <div class="hero-pick"><div class="hp-f" id="hpF"><img src="<?= h(jv_img($hero)) ?>" alt="" id="hpImg" style="object-position:<?= h($S['hero_pos'] ?: '50% 50%') ?>"><i class="ph-dot" id="hpDot" style="left:<?= h(explode(' ', $S['hero_pos'] ?: '50% 50%')[0]) ?>;top:<?= h(explode(' ', $S['hero_pos'] ?: '50% 50%')[1] ?? '50%') ?>"></i></div><div>
        <input type="hidden" name="hero_pos" id="hpPos" value="<?= h($S['hero_pos'] ?: '50% 50%') ?>"><p class="tiny muted">Tap the photo on the part that must always show. / ছবির যে অংশ সবসময় দেখাবে সেখানে চাপ দিন।</p>
        <script>(function(){var f=document.getElementById('hpF'),i=document.getElementById('hpImg'),d=document.getElementById('hpDot'),p=document.getElementById('hpPos');f.addEventListener('click',function(e){var r=f.getBoundingClientRect(),x=Math.round(Math.max(0,Math.min(1,(e.clientX-r.left)/r.width))*100)+'%',y=Math.round(Math.max(0,Math.min(1,(e.clientY-r.top)/r.height))*100)+'%';p.value=x+' '+y;i.style.objectPosition=p.value;d.style.left=x;d.style.top=y})})();</script>
        <label class="f"><span>New photo <small>নতুন ছবি (চৌকো বা খাড়া ছবি ভালো)</small></span><input type="file" name="hero" accept="image/jpeg,image/png,image/webp"></label>
        <?php if ($S['hero_image']): ?><label class="chk"><input type="checkbox" name="hero_reset" value="1"> Use the Hair Oil photo again <small>আগের ছবি ফেরত</small></label><?php endif; ?></div></div>
    </div>
    <?php foreach (jv_text_groups() as $gname => $fields): [$ge, $gb] = array_map('trim', explode('/', $gname, 2)); ?>
    <details class="box txg" <?= $gname === array_key_first(jv_text_groups()) ? 'open' : '' ?>>
      <summary><h2><?= h($ge) ?> <small><?= h($gb) ?></small></h2></summary>
      <?php foreach ($fields as $k => $f): $val = $T[$k]; $rows = $f[3] === 'faq' ? 18 : ($f[3] === 'list' ? max(4, substr_count($val, "\n") + 2) : 3); ?>
      <label class="f"><span><?= h($f[0]) ?> <small><?= h($f[1]) ?></small></span>
        <?php if ($f[3] === 'line'): ?><input name="t[<?= $k ?>]" value="<?= h($val) ?>" placeholder="<?= h($TD[$k] ?? $f[2]) ?>"><?php else: ?><textarea name="t[<?= $k ?>]" rows="<?= $rows ?>" placeholder="<?= h($TD[$k] ?? $f[2]) ?>"><?= h($val) ?></textarea><?php endif; ?></label>
      <?php endforeach; ?>
    </details>
    <?php endforeach; ?>
    <div class="save-bar"><button class="b b-pink b-lg">Save all text <small>সব সেভ করুন</small></button><a class="b b-line" href="<?= $B ?>/" target="_blank">View site <small>সাইট দেখুন</small></a></div>
  </form>

<?php elseif ($p === 'settings'): ?>
  <h1><?= h($ssets[$ss][0]) ?> <small><?= h($ssets[$ss][1]) ?></small></h1>
  <nav class="subnav"><?php foreach ($ssets as $sk => $sv): ?><a href="<?= $A ?>?p=settings&amp;s=<?= $sk ?>" class="<?= $ss === $sk ? 'cur' : '' ?>"><?= h($sv[0]) ?></a><?php endforeach; ?></nav>
  <form class="box<?= $ss === 'password' ? ' sset' : '' ?>" method="post" action="<?= $A ?>?p=settings&amp;s=<?= $ss ?>"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="settings">
<div class="sset<?= $ss === 'contact' ? ' on' : '' ?>">
    <h2>Contact & delivery <small>যোগাযোগ ও ডেলিভারি</small></h2>
    <div class="row2">
      <label class="f"><span>Phone <small>ফোন নম্বর</small></span><input name="phone" value="<?= h($S['phone']) ?>"></label>
      <label class="f"><span>WhatsApp number <small>হোয়াটসঅ্যাপ নম্বর</small></span><input name="whatsapp" value="<?= h($S['whatsapp']) ?>"></label>
      <label class="f"><span>Facebook page link <small>ফেসবুক পেজ</small></span><input name="facebook" value="<?= h($S['facebook']) ?>"></label>
      <label class="f"><span>Instagram link <small>ইনস্টাগ্রাম</small></span><input name="instagram" value="<?= h($S['instagram']) ?>"></label>
      <label class="f"><span>Delivery inside Dhaka ৳ <small>ঢাকার ভিতরে</small></span><input type="number" min="0" name="ship_dhaka" value="<?= (int)$S['ship_dhaka'] ?>"></label>
      <label class="f"><span>Delivery outside Dhaka ৳ <small>ঢাকার বাইরে</small></span><input type="number" min="0" name="ship_outside" value="<?= (int)$S['ship_outside'] ?>"></label>
      <label class="f"><span>Top notice line <small>উপরের নোটিশ লাইন</small></span><input name="notice" value="<?= h($S['notice']) ?>"></label>
      <label class="f"><span>Facebook followers text <small>ফলোয়ার সংখ্যা</small></span><input name="followers" value="<?= h($S['followers']) ?>"></label>
    </div>
</div>
<div class="sset<?= $ss === 'orders' ? ' on' : '' ?>">
    <h2>How orders come <small>অর্ডার কিভাবে আসে</small></h2>
    <p class="muted">Every order is saved here in Orders first (new ones in yellow), then WhatsApp opens for the customer with all the order details. / প্রতিটা অর্ডার আগে এই অ্যাডমিনে সেভ হয় (নতুনগুলো হলুদ), তারপর কাস্টমারের WhatsApp-এ সব তথ্যসহ মেসেজ খুলে যায়।</p>
    <h2>Product pages <small>প্রোডাক্ট পেজ</small></h2>
    <label class="chk big"><input type="checkbox" name="lp_more" value="1" <?= !empty($S['lp_more']) ? 'checked' : '' ?>> Show extra sections under the product (videos, ingredients, benefits, reviews, FAQ) <small>প্রোডাক্টের নিচে ভিডিও, উপাদান, রিভিউ, প্রশ্নোত্তর দেখাবে। টিক না দিলে পেজে শুধু প্রোডাক্ট থাকবে।</small></label>
</div>
<div class="sset<?= $ss === 'pixel' ? ' on' : '' ?>">
    <h2>Ads & alerts <small>অ্যাড ও নোটিফিকেশন</small></h2>
    <div class="row2">
      <label class="f"><span>Facebook Pixel ID <small>ফেসবুক পিক্সেল আইডি (শুধু নম্বর)</small></span><input name="fb_pixel" value="<?= h($S['fb_pixel']) ?>" placeholder="e.g. 123456789012345"></label>
      <label class="f"><span>Facebook domain verification code <small>ফেসবুক ডোমেইন ভেরিফিকেশন কোড (পুরো মেটা ট্যাগও দিতে পারেন)</small></span><input name="fb_domain_verify" value="<?= h($S['fb_domain_verify'] ?? '') ?>" placeholder="abc123xyz..."></label>
      <label class="f"><span>Email for new orders (private) <small>নতুন অর্ডারের ইমেইল (সাইটে দেখাবে না)</small></span><input name="order_email" type="email" value="<?= h($S['order_email'] ?: (!defined('JV_DEMO') && is_file(JV_DATA . '/notify.php') ? (string)(include JV_DATA . '/notify.php') : '')) ?>"></label>
    </div>
    <h2>Facebook Conversions API <small>ফেসবুক সার্ভার ট্র্যাকিং (অ্যাড ভালো চলে)</small></h2>
    <p class="muted tiny">Sends every order to Facebook from the server too, so ads track sales even when the browser blocks the Pixel. Facebook Events Manager → your Pixel → Settings → Conversions API → Generate access token. / প্রতিটা অর্ডার সার্ভার থেকেও ফেসবুকে যায়।</p>
    <div class="row2">
      <label class="f"><span>CAPI access token <small>অ্যাক্সেস টোকেন</small></span><input name="fb_capi_token" type="password" autocomplete="off" value="<?= $S['fb_capi_token'] ? '********' : '' ?>" placeholder="EAAG..."></label>
      <label class="f"><span>Test event code (optional) <small>টেস্ট কোড, কাজ শেষে মুছে দিন</small></span><input name="fb_test_code" value="<?= h($S['fb_test_code']) ?>" placeholder="TEST12345"></label>
    </div>
</div>
<div class="sset<?= $ss === 'google' ? ' on' : '' ?>">
    <h2>Google <small>গুগল</small></h2>
    <div class="row2">
      <label class="f"><span>Google Analytics 4 ID <small>GA4 মেজারমেন্ট আইডি</small></span><input name="ga4_id" value="<?= h($S['ga4_id']) ?>" placeholder="G-XXXXXXXXXX"></label>
      <label class="f"><span>Google Search Console code <small>সার্চ কনসোল ভেরিফিকেশন কোড (পুরো মেটা ট্যাগও দিতে পারেন)</small></span><input name="gsc_verify" value="<?= h($S['gsc_verify']) ?>" placeholder="abc123..."></label>
      <label class="f"><span>Website address (for Google) <small>ওয়েবসাইট লিংক, যেমন https://jovialtherapy.com</small></span><input name="site_url" value="<?= h($S['site_url']) ?>" placeholder="https://yourdomain.com"></label>
    </div>
</div>
    <button class="b b-pink b-lg">Save settings <small>সেভ করুন</small></button>
  </form>
  <?php $clog = jv_load('capi_log', []); if ($S['fb_pixel'] && $S['fb_capi_token']): ?>
  <form class="box<?= $ss === 'pixel' ? '' : ' sset' ?>" method="post" action="<?= $A ?>?p=settings&amp;s=<?= $ss ?>"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="capi_test">
    <h2>Facebook tracking log <small>ফেসবুকে পাঠানো ইভেন্ট</small></h2>
    <button class="b">Send test event <small>টেস্ট পাঠান</small></button>
    <?php foreach (array_slice($clog, 0, 8) as $l): ?><div class="mini-row"><b><?= h($l['event']) ?></b><span><?= h($l['id']) ?> · <?= h($l['t']) ?></span><em class="tag <?= $l['ok'] ? 'st-delivered' : 'st-cancelled' ?>"><?= $l['ok'] ? 'OK ✓' : 'Failed' ?></em></div><?php endforeach; ?>
  </form>
  <?php endif; ?>
  <form class="box<?= $ss === 'password' ? '' : ' sset' ?>" method="post" action="<?= $A ?>?p=settings&amp;s=<?= $ss ?>"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="password">
    <h2>Change password <small>পাসওয়ার্ড বদলান</small></h2>
    <div class="row2">
      <label class="f"><span>Old password <small>পুরানো পাসওয়ার্ড</small></span><input type="password" name="old" required autocomplete="current-password"></label>
      <label class="f"><span>New password <small>নতুন পাসওয়ার্ড</small></span><input type="password" name="new" required minlength="6" autocomplete="new-password"></label>
    </div>
    <button class="b">Change password <small>বদলান</small></button>
    <p class="muted tiny">Forgot password? Upload an empty file named <code>reset-admin.txt</code> to the website folder and open /admin again. / পাসওয়ার্ড ভুলে গেলে <code>reset-admin.txt</code> নামে খালি ফাইল আপলোড করে /admin খুলুন।</p>
  </form>

<?php elseif ($p === 'backup'): ?>
  <h1>Backup <small>ব্যাকআপ</small></h1>
  <div class="box">
    <h2>Download all data <small>সব ডেটা ডাউনলোড</small></h2>
    <p class="muted">Orders, products, settings and uploaded photos in one zip. Keep it safe on your computer or Google Drive. / অর্ডার, প্রোডাক্ট, সেটিংস আর ছবি এক জিপে।</p>
    <form method="post" action="<?= $A ?>?a=backup" class="inline"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button class="b b-pink b-lg">⬇ Download data backup <small>ডেটা ব্যাকআপ</small></button></form>
    <form method="post" action="<?= $A ?>?a=backup" class="inline"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="full" value="1"><button class="b b-line b-lg">⬇ Full website backup <small>পুরো সাইট</small></button></form>
    <p class="muted tiny">To restore: upload the zip to the website folder in cPanel and Extract. / ফেরত আনতে: cPanel এ জিপ আপলোড করে Extract করুন।</p>
  </div>
  <div class="box"><h2>Orders in Excel <small>এক্সেলে অর্ডার</small></h2><a class="b b-line" href="<?= $A ?>?a=csv">⬇ Download orders (CSV)</a></div>
<?php endif; ?>
</main>
<footer class="foot">
  <div class="copy-line">© <?= date('Y') ?> Jovial Therapy by Essha · Admin v<?= JV_VER ?></div>
  <div class="sig"><span class="sg-lbl">Designed &amp; developed by</span><span class="sg-names">
    <a href="https://www.linkedin.com/in/abid-islam-a926ab2b5/" target="_blank" rel="noopener"><span class="sg-i sg-li"><svg viewBox="0 0 24 24"><path fill="#fff" d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9h4v12H3zM9 9h3.8v1.7h.1c.5-1 1.8-2 3.7-2 4 0 4.7 2.6 4.7 6V21h-4v-5.6c0-1.3 0-3-1.9-3s-2.1 1.4-2.1 2.9V21H9z"/></svg></span><b>Abid Islam</b></a>
    <a href="https://boostnixmedia.com/" target="_blank" rel="noopener"><span class="sg-i sg-bx">B</span><b>Boostnix Media</b></a></span>
  </div>
</footer>
<script>document.querySelectorAll('input[type=file][data-prev]').forEach(function(inp){inp.addEventListener('change',function(){var f=inp.files&&inp.files[0];if(!f)return;var u=URL.createObjectURL(f),box=inp.closest('.ap-ph');
  if(box){box.style.backgroundImage='url('+u+')';box.classList.add('has');return}
  var pv=document.getElementById('phPrev');if(pv){pv.innerHTML='<div class="vis"><img src="'+u+'" alt="" style="object-fit:contain;background:#fff"></div><span class="new-ph">New photo, press Save / নতুন ছবি, Save চাপুন</span>';var a=document.querySelector('.ph-adj');if(a)a.style.display='none'}})});</script>
<script>/* shrink big photos in the browser before upload, so hosting size limits never block them */
document.querySelectorAll('input[type=file][accept^="image"]').forEach(function(inp){inp.addEventListener('change',function(){var f=inp.files&&inp.files[0];if(!f||!window.DataTransfer||f.size<900000&&f.type==='image/jpeg')return;
  var img=new Image();img.onload=function(){var m=1800,s=Math.min(1,m/Math.max(img.naturalWidth,img.naturalHeight)),c=document.createElement('canvas');c.width=Math.round(img.naturalWidth*s);c.height=Math.round(img.naturalHeight*s);var x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(img,0,0,c.width,c.height);
    c.toBlob(function(b){if(!b)return;var dt=new DataTransfer();dt.items.add(new File([b],(f.name.replace(/\.[^.]+$/,'')||'photo')+'.jpg',{type:'image/jpeg'}));inp.files=dt.files;},'image/jpeg',0.9)};img.src=URL.createObjectURL(f)})});</script>
</body></html>
