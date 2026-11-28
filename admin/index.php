<?php
require_once dirname(__DIR__) . '/inc/core.php';
require_once dirname(__DIR__) . '/inc/track.php';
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
function go(string $q = '', string $msg = ''): void { if ($msg) $_SESSION['flash'] = $msg; header('Location: ' . jv_base() . '/admin/' . ($q ? '?' . $q : '')); exit; }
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
    if (!ok_csrf()) go('p=' . $p, 'Session expired, try again. / আবার চেষ্টা করুন।');
    $do = $_POST['do'] ?? '';
    if ($do === 'order') {
        $lock = fopen(JV_DATA . '/.lock', 'c'); flock($lock, LOCK_EX);
        $os = jv_orders();
        foreach ($os as $k => $o) if ($o['id'] === ($_POST['id'] ?? '')) {
            if (!empty($_POST['delete'])) { unset($os[$k]); $msg = 'Order deleted. / অর্ডার ডিলিট হয়েছে।'; break; }
            if (isset(jv_statuses()[$_POST['status'] ?? ''])) $os[$k]['status'] = $_POST['status'];
            $os[$k]['admin_note'] = mb_substr(trim((string)($_POST['admin_note'] ?? '')), 0, 500);
            $msg = 'Order ' . $o['id'] . ' saved. / সেভ হয়েছে।';
        }
        jv_save('orders', array_values($os)); flock($lock, LOCK_UN);
        go('p=orders&s=' . urlencode($_GET['s'] ?? '') . '&q=' . urlencode($_GET['q'] ?? ''), $msg ?? '');
    }
    if ($do === 'product') {
        $ps = jv_products(); $slug = $_POST['slug'] ?? '';
        foreach ($ps as $k => $x) if ($x['slug'] === $slug) {
            foreach (['name', 'size', 'badge', 'tagline', 'desc', 'benefits', 'ingredients', 'howto'] as $f) $ps[$k][$f] = trim((string)($_POST[$f] ?? ''));
            $ps[$k]['price'] = max(0, (int)($_POST['price'] ?? 0));
            $ps[$k]['old_price'] = max(0, (int)($_POST['old_price'] ?? 0));
            $ps[$k]['active'] = empty($_POST['active']) ? 0 : 1;
            if (!empty($_POST['remove_photo'])) $ps[$k]['image'] = '';
            if (!empty($_FILES['photo']['tmp_name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
                $r = jv_upload($_FILES['photo']['tmp_name'], $slug);
                if ($r === null) go('p=products&e=' . urlencode($slug), 'Photo must be JPG, PNG or WEBP (max 8 MB). / ছবি JPG/PNG/WEBP হতে হবে।');
                $ps[$k]['image'] = $r;
            }
            if ($ps[$k]['name'] === '') $ps[$k]['name'] = $x['name'];
        }
        jv_save('products', $ps);
        go('p=products', 'Product saved. / প্রোডাক্ট সেভ হয়েছে।');
    }
    if ($do === 'settings') {
        $ch = [];
        foreach (['phone', 'whatsapp', 'facebook', 'instagram', 'notice', 'followers', 'fb_pixel', 'order_email', 'fb_capi_token', 'fb_test_code', 'ga4_id', 'gsc_verify', 'site_url'] as $f) $ch[$f] = trim((string)($_POST[$f] ?? ''));
        $ch['ship_dhaka'] = max(0, (int)($_POST['ship_dhaka'] ?? 60));
        $ch['ship_outside'] = max(0, (int)($_POST['ship_outside'] ?? 130));
        $ch['fb_pixel'] = preg_replace('/\D/', '', $ch['fb_pixel']);
        $ch['ga4_id'] = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $ch['ga4_id']));
        if (preg_match('/content="([^"]+)"/', $ch['gsc_verify'], $m)) $ch['gsc_verify'] = $m[1]; // pasted the whole meta tag
        $ch['gsc_verify'] = preg_replace('/[^A-Za-z0-9_-]/', '', $ch['gsc_verify']);
        $ch['site_url'] = filter_var($ch['site_url'], FILTER_VALIDATE_URL) ? rtrim($ch['site_url'], '/') : '';
        if ($ch['fb_capi_token'] === '********') unset($ch['fb_capi_token']); // unchanged
        save_settings($ch);
        go('p=settings', 'Settings saved. / সেটিংস সেভ হয়েছে।');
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

function jv_upload(string $tmp, string $slug): ?string {
    if (filesize($tmp) > 8 * 1024 * 1024) return null;
    $info = @getimagesize($tmp); if (!$info) return null;
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null;
    if (!$ext) return null;
    if (!is_dir(JV_ROOT . '/uploads')) @mkdir(JV_ROOT . '/uploads', 0755, true);
    $name = 'uploads/' . $slug . '-' . date('ymdHis') . '.jpg';
    $dest = JV_ROOT . '/' . $name;
    if (function_exists('imagecreatefromstring')) {
        $src = @imagecreatefromstring((string)file_get_contents($tmp));
        if ($src) {
            $w = imagesx($src); $hh = imagesy($src); $max = 1400; $sc = min(1, $max / max($w, $hh));
            $nw = (int)round($w * $sc); $nh = (int)round($hh * $sc);
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $hh);
            imagejpeg($dst, $dest, 86);
            return $name;
        }
    }
    $name = 'uploads/' . $slug . '-' . date('ymdHis') . '.' . $ext;
    return move_uploaded_file($tmp, JV_ROOT . '/' . $name) ? $name : null;
}

$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
$orders = jv_orders(); $stat = jv_statuses();
$newCount = count(array_filter($orders, fn($o) => $o['status'] === 'new'));
$menu = ['dash' => ['Dashboard', 'ড্যাশবোর্ড'], 'orders' => ['Orders', 'অর্ডার'], 'visitors' => ['Visitors', 'ভিজিটর'], 'products' => ['Products', 'প্রোডাক্ট'], 'settings' => ['Settings', 'সেটিংস'], 'backup' => ['Backup', 'ব্যাকআপ']];
if (!isset($menu[$p])) $p = 'dash';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= h($menu[$p][0]) ?> · Jovial Admin</title><link rel="icon" href="<?= $B ?>/assets/img/favicon.png">
<link rel="stylesheet" href="<?= $B ?>/assets/css/site.css?v=<?= jv_asset_v("assets/css/site.css") ?>"><link rel="stylesheet" href="<?= $B ?>/admin/admin.css?v=<?= jv_asset_v("admin/admin.css") ?>"></head><body>
<header class="top">
  <div class="top-in">
    <a class="logo" href="<?= $A ?>"><img src="<?= $B ?>/assets/img/logo-round.png" alt="" width="38" height="38"><span><b>Jovial</b> Admin</span></a>
    <nav class="menu">
      <?php foreach ($menu as $k => $m): ?><a href="<?= $A ?>?p=<?= $k ?>" class="<?= $p === $k ? 'on' : '' ?>"><?= $m[0] ?><?php if ($k === 'orders' && $newCount): ?> <em><?= $newCount ?></em><?php endif; ?><small><?= $m[1] ?></small></a><?php endforeach; ?>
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
  $list = array_filter($orders, function ($o) use ($sf, $q) {
      if ($sf && $o['status'] !== $sf) return false;
      if ($q !== '' && stripos($o['id'] . ' ' . $o['name'] . ' ' . $o['phone'] . ' ' . $o['address'], $q) === false) return false;
      return true;
  });
?>
  <div class="h-row"><h1>Orders <small>অর্ডার</small></h1><a class="b b-line" href="<?= $A ?>?a=csv">⬇ Excel (CSV)</a></div>
  <form class="filters" method="get"><input type="hidden" name="p" value="orders">
    <input name="q" value="<?= h($q) ?>" placeholder="Search name, phone, ID / খুঁজুন">
    <select name="s" onchange="this.form.submit()"><option value="">All / সব (<?= count($orders) ?>)</option>
      <?php foreach ($stat as $k => $v): $c = count(array_filter($orders, fn($o) => $o['status'] === $k)); ?><option value="<?= $k ?>" <?= $sf === $k ? 'selected' : '' ?>><?= $v[0] ?> / <?= $v[1] ?> (<?= $c ?>)</option><?php endforeach; ?>
    </select><button class="b">Search</button></form>
  <?php if (!$list): ?><div class="box muted">No orders found. / কোনো অর্ডার পাওয়া যায়নি।</div><?php endif; ?>
  <?php foreach ($list as $o): $wa = preg_replace('/^0/', '880', $o['phone']); ?>
  <div class="order st-b-<?= $o['status'] ?>">
    <div class="o-top"><b><?= h($o['id']) ?></b><em class="tag st-<?= $o['status'] ?>"><?= $stat[$o['status']][0] ?> · <?= $stat[$o['status']][1] ?></em><span class="muted"><?= date('d M Y, h:i A', strtotime($o['created'])) ?></span><?php if (!empty($o['vsrc'])): ?><em class="tag src" title="<?= h($o['vdetail'] ?? '') ?>">from <?= h($o['vsrc']) ?></em><?php endif; ?><b class="o-total"><?= tk($o['total']) ?></b></div>
    <div class="o-grid">
      <div><div class="o-name"><?= h($o['name']) ?></div>
        <div class="o-ph"><a href="tel:<?= h($o['phone']) ?>">📞 <?= h($o['phone']) ?></a> <a href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('Hello ' . $o['name'] . ', this is Jovial Therapy about your order ' . $o['id'] . ' (' . $o['total'] . ' tk).') ?>" target="_blank" class="wa">WhatsApp</a></div>
        <div class="o-ad">📍 <?= h($o['address']) ?> <em class="tag gray"><?= $o['zone'] === 'dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' ?></em></div>
        <?php if ($o['note']): ?><div class="o-note">💬 <?= h($o['note']) ?></div><?php endif; ?>
      </div>
      <div class="o-items"><?php foreach ($o['items'] as $i): ?><div><span><?= (int)$i['qty'] ?> × <?= h($i['name']) ?></span><b><?= tk($i['qty'] * $i['price']) ?></b></div><?php endforeach; ?>
        <div class="muted"><span>Delivery / ডেলিভারি</span><b><?= tk($o['shipping']) ?></b></div><div class="o-sum"><span>Total / মোট</span><b><?= tk($o['total']) ?></b></div></div>
    </div>
    <form method="post" class="o-form" action="<?= $A ?>?p=orders&s=<?= urlencode($sf) ?>&q=<?= urlencode($q) ?>">
      <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="order"><input type="hidden" name="id" value="<?= h($o['id']) ?>">
      <select name="status"><?php foreach ($stat as $k => $v): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= $v[0] ?> / <?= $v[1] ?></option><?php endforeach; ?></select>
      <input name="admin_note" value="<?= h($o['admin_note'] ?? '') ?>" placeholder="Admin note (courier, tracking…) / নোট">
      <button class="b b-pink">Save <small>সেভ</small></button>
      <button class="b b-del" name="delete" value="1" onclick="return confirm('Delete this order? / অর্ডারটি ডিলিট করবেন?')">Delete</button>
    </form>
  </div>
  <?php endforeach; ?>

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
        <div class="ph-prev"><?= jv_visual($x) ?></div>
        <label class="f"><span>Product photo <small>প্রোডাক্টের ছবি (JPG/PNG)</small></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <?php if ($x['image']): ?><label class="chk"><input type="checkbox" name="remove_photo" value="1"> Remove photo <small>ছবি মুছে ফেলুন</small></label><?php endif; ?>
        <?php if (strpos($x['image'], 'assets/img/') === 0 && $x['image'] !== 'assets/img/hair-oil.jpg'): ?><p class="alert" style="font-size:13px">Sample photo. Upload the real product photo here. / এটা নমুনা ছবি, আসল প্রোডাক্টের ছবি আপলোড করুন।</p><?php endif; ?>
        <p class="muted tiny">Square photo looks best (1:1). / বর্গাকার ছবি সবচেয়ে সুন্দর দেখায়।</p>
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
        </div>
        <label class="f"><span>Short line <small>ছোট লাইন</small></span><input name="tagline" value="<?= h($x['tagline']) ?>"></label>
        <label class="f"><span>Description <small>বিবরণ</small></span><textarea name="desc" rows="4"><?= h($x['desc']) ?></textarea></label>
        <label class="f"><span>Benefits, one per line <small>উপকারিতা, প্রতি লাইনে একটা</small></span><textarea name="benefits" rows="4"><?= h($x['benefits']) ?></textarea></label>
        <label class="f"><span>Ingredients / what's inside, one per line <small>উপাদান</small></span><textarea name="ingredients" rows="4"><?= h($x['ingredients']) ?></textarea></label>
        <label class="f"><span>How to use, one step per line <small>ব্যবহারের নিয়ম</small></span><textarea name="howto" rows="4"><?= h($x['howto']) ?></textarea></label>
        <button class="b b-pink b-lg">Save product <small>সেভ করুন</small></button>
      </div>
    </div>
  </form>
  <?php else: ?>
  <div class="pgrid">
    <?php foreach (jv_products() as $x): ?>
    <div class="pcard"><?= jv_visual($x) ?><div class="pc-b"><b><?= h($x['name']) ?></b><span class="muted"><?= h($x['size']) ?></span><span class="price"><?= tk($x['price']) ?></span>
      <?= $x['active'] ? '<em class="tag st-delivered">Visible · দেখাচ্ছে</em>' : '<em class="tag gray">Hidden · লুকানো</em>' ?>
      <a class="b b-pink b-block" href="<?= $A ?>?p=products&e=<?= h($x['slug']) ?>">Edit <small>এডিট</small></a></div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

<?php elseif ($p === 'settings'): ?>
  <h1>Settings <small>সেটিংস</small></h1>
  <form class="box" method="post" action="<?= $A ?>?p=settings"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="settings">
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
    <h2>Ads & alerts <small>অ্যাড ও নোটিফিকেশন</small></h2>
    <div class="row2">
      <label class="f"><span>Facebook Pixel ID <small>ফেসবুক পিক্সেল আইডি (শুধু নম্বর)</small></span><input name="fb_pixel" value="<?= h($S['fb_pixel']) ?>" placeholder="e.g. 123456789012345"></label>
      <label class="f"><span>Email for new orders (private) <small>নতুন অর্ডারের ইমেইল (সাইটে দেখাবে না)</small></span><input name="order_email" type="email" value="<?= h($S['order_email']) ?>"></label>
    </div>
    <h2>Facebook Conversions API <small>ফেসবুক সার্ভার ট্র্যাকিং (অ্যাড ভালো চলে)</small></h2>
    <p class="muted tiny">Sends every order to Facebook from the server too, so ads track sales even when the browser blocks the Pixel. Facebook Events Manager → your Pixel → Settings → Conversions API → Generate access token. / প্রতিটা অর্ডার সার্ভার থেকেও ফেসবুকে যায়।</p>
    <div class="row2">
      <label class="f"><span>CAPI access token <small>অ্যাক্সেস টোকেন</small></span><input name="fb_capi_token" type="password" autocomplete="off" value="<?= $S['fb_capi_token'] ? '********' : '' ?>" placeholder="EAAG..."></label>
      <label class="f"><span>Test event code (optional) <small>টেস্ট কোড, কাজ শেষে মুছে দিন</small></span><input name="fb_test_code" value="<?= h($S['fb_test_code']) ?>" placeholder="TEST12345"></label>
    </div>
    <h2>Google <small>গুগল</small></h2>
    <div class="row2">
      <label class="f"><span>Google Analytics 4 ID <small>GA4 মেজারমেন্ট আইডি</small></span><input name="ga4_id" value="<?= h($S['ga4_id']) ?>" placeholder="G-XXXXXXXXXX"></label>
      <label class="f"><span>Google Search Console code <small>সার্চ কনসোল ভেরিফিকেশন কোড (পুরো মেটা ট্যাগও দিতে পারেন)</small></span><input name="gsc_verify" value="<?= h($S['gsc_verify']) ?>" placeholder="abc123..."></label>
      <label class="f"><span>Website address (for Google) <small>ওয়েবসাইট লিংক, যেমন https://jovialtherapy.com</small></span><input name="site_url" value="<?= h($S['site_url']) ?>" placeholder="https://yourdomain.com"></label>
    </div>
    <button class="b b-pink b-lg">Save settings <small>সেভ করুন</small></button>
  </form>
  <?php $clog = jv_load('capi_log', []); if ($S['fb_pixel'] && $S['fb_capi_token']): ?>
  <form class="box" method="post" action="<?= $A ?>?p=settings"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="capi_test">
    <h2>Facebook tracking log <small>ফেসবুকে পাঠানো ইভেন্ট</small></h2>
    <button class="b">Send test event <small>টেস্ট পাঠান</small></button>
    <?php foreach (array_slice($clog, 0, 8) as $l): ?><div class="mini-row"><b><?= h($l['event']) ?></b><span><?= h($l['id']) ?> · <?= h($l['t']) ?></span><em class="tag <?= $l['ok'] ? 'st-delivered' : 'st-cancelled' ?>"><?= $l['ok'] ? 'OK ✓' : 'Failed' ?></em></div><?php endforeach; ?>
  </form>
  <?php endif; ?>
  <form class="box" method="post" action="<?= $A ?>?p=settings"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="do" value="password">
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
  <div class="sig">Designed &amp; developed by
    <a href="https://www.linkedin.com/in/abid-islam-a926ab2b5/" target="_blank" rel="noopener"><span class="sg-i sg-li"><svg viewBox="0 0 24 24"><path fill="#fff" d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9h4v12H3zM9 9h3.8v1.7h.1c.5-1 1.8-2 3.7-2 4 0 4.7 2.6 4.7 6V21h-4v-5.6c0-1.3 0-3-1.9-3s-2.1 1.4-2.1 2.9V21H9z"/></svg></span><b>Abid Islam</b></a>
    <a href="https://boostnixmedia.com/" target="_blank" rel="noopener"><span class="sg-i sg-bx">B</span><b>Boostnix Media</b></a>
  </div>
</footer>
</body></html>
