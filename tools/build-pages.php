<?php
// Build a static copy for GitHub Pages: php tools/build-pages.php [OUTDIR]
// All links are relative, so it works at any URL (repo name case does not matter).
// Orders on the static copy go to WhatsApp (no PHP there). Admin works only on cPanel.
$out = rtrim($argv[1] ?? 'docs', '/');
define('JV_DEMO', 1);
$root = dirname(__DIR__);
$S = '/__JVB__';
function render(string $file, array $get, string $base): string {
    $_GET = $get; $_SERVER['SCRIPT_NAME'] = $base . '/' . $file; $_SERVER['HTTP_HOST'] = '';
    ob_start(); include $GLOBALS['root'] . '/' . $file; return ob_get_clean();
}
function rel(string $html, string $S, string $up): string {
    $html = preg_replace('~' . preg_quote($S, '~') . '/product/([a-z0-9-]+)(?=["#?])~', $S . '/product/$1/', $html);
    $html = str_replace('"\\/__JVB__"', '"' . $S . '"', $html);
    $html = str_replace('"' . $S . '"', '"' . ($up === '' ? '.' : rtrim($up, '/')) . '"', $html); // JV.base
    $html = str_replace($S . '/', $up === '' ? './' : $up, $html);
    return $html;
}
@mkdir($out, 0755, true);
require_once $root . '/inc/core.php';
file_put_contents("$out/index.html", rel(render('index.php', [], $S), $S, ''));
@mkdir("$out/shop", 0755, true);
file_put_contents("$out/shop/index.html", rel(render('shop.php', [], $S), $S, '../'));
foreach (['ingredients' => 'ingredients.php', 'how-to-order' => 'how.php', 'faq' => 'faq.php'] as $d => $f) { @mkdir("$out/$d", 0755, true); file_put_contents("$out/$d/index.html", rel(render($f, [], $S), $S, '../')); }
foreach (jv_products(true) as $p) {
    @mkdir("$out/product/{$p['slug']}", 0755, true);
    file_put_contents("$out/product/{$p['slug']}/index.html", rel(render('product.php', ['p' => $p['slug']], $S), $S, '../../'));
}
// order page last: it sets noindex + checkout flags
@mkdir("$out/order", 0755, true);
file_put_contents("$out/order/index.html", rel(render('checkout.php', [], $S), $S, '../'));
ob_start(); include $root . '/sitemap.php'; file_put_contents("$out/sitemap.xml", ob_get_clean());
ob_start(); include $root . '/robots.php'; file_put_contents("$out/robots.txt", ob_get_clean());
exec('rm -rf ' . escapeshellarg("$out/assets") . ' && cp -r ' . escapeshellarg("$root/assets") . ' ' . escapeshellarg("$out/"));
file_put_contents("$out/.nojekyll", '');
echo "built $out\n";

/* ---------- demo admin (static, fake data, no password) ---------- */
$_SERVER['HTTP_HOST'] = 'abid2929.github.io'; $_SERVER['HTTPS'] = 'on';
$names = [['Nusrat Jahan', 'Bashundhara R/A, Dhaka', 'dhaka', 'new', [['therapy-hair-oil', 2]]], ['Farhana Akter', 'Mirpur 10, Dhaka', 'dhaka', 'confirmed', [['hair-care-combo', 1]]],
  ['Sumaiya Islam', 'Agrabad, Chattogram', 'outside', 'shipped', [['therapy-hair-oil', 1], ['herbal-hair-pack', 1]]], ['Tania Rahman', 'Uttara Sector 7, Dhaka', 'dhaka', 'delivered', [['jovial-coconut-oil', 1]]],
  ['Rafiq Ahmed', 'Zindabazar, Sylhet', 'outside', 'delivered', [['therapy-hair-oil', 1]]], ['Mim Chowdhury', 'Dhanmondi 27, Dhaka', 'dhaka', 'cancelled', [['herbal-hair-pack', 2]]]];
$S0 = jv_settings(); $orders = []; $n = 1006;
foreach ($names as $k => $x) {
    $items = []; $sub = 0;
    foreach ($x[4] as [$slug, $q]) { $pp = jv_product($slug); $items[] = ['slug' => $slug, 'name' => $pp['name'], 'size' => $pp['size'], 'price' => $pp['price'], 'qty' => $q]; $sub += $pp['price'] * $q; }
    $ship = $x[2] === 'dhaka' ? $S0['ship_dhaka'] : $S0['ship_outside'];
    $vsrcs = ['Facebook Ads', 'Facebook Ads', 'Google Search', 'Facebook', 'Direct', 'Facebook Ads'];
    $orders[] = ['vsrc' => $vsrcs[$k], 'vdetail' => $vsrcs[$k] === 'Facebook Ads' ? 'Hair Oil Nov · Video 1' : '', 'id' => 'JV-' . ($n - $k), 'created' => date('Y-m-d H:i:s', time() - $k * 26000), 'status' => $x[3], 'name' => $x[0], 'phone' => '0170000000' . $k, 'address' => 'House 1, ' . $x[1], 'zone' => $x[2], 'note' => $k === 0 ? 'Please call before delivery' : '', 'items' => $items, 'subtotal' => $sub, 'shipping' => $ship, 'total' => $sub + $ship, 'source' => 'demo', 'ip' => '', 'admin_note' => $x[3] === 'shipped' ? 'Steadfast courier' : ''];
}
jv_save('orders', $orders);
// fake visits for the demo Visitors page
require_once $root . '/inc/track.php';
mt_srand(7); $vd = jv_visits_dir(); @mkdir($vd, 0755, true);
$srcW = [['Facebook Ads', 'Hair Oil Nov · Video 1', 46], ['Facebook Ads', 'Combo Offer · Carousel', 18], ['Facebook', '', 14], ['Direct', '', 10], ['Google Search', '', 7], ['Instagram', '', 3], ['WhatsApp', '', 2]];
$pgs = ['/product/therapy-hair-oil', '/product/therapy-hair-oil', '/product/hair-care-combo', '/', '/shop/', '/product/herbal-hair-pack', '/product/jovial-coconut-oil'];
for ($i = 13; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i day")); $f = "$vd/$day.log.php"; $txt = "<?php http_response_code(404); exit; ?>\n";
    $cnt = 25 + mt_rand(0, 40) + (13 - $i) * 2;
    for ($j = 0; $j < $cnt; $j++) {
        $r = mt_rand(1, 100); $acc = 0; foreach ($srcW as $sw) { $acc += $sw[2]; if ($r <= $acc) break; }
        $t = $day . ' ' . sprintf('%02d:%02d:%02d', mt_rand(8, 23), mt_rand(0, 59), mt_rand(0, 59)); if ($i === 0 && $t > date('Y-m-d H:i:s')) $t = date('Y-m-d H:i:s', time() - mt_rand(60, 20000));
        $txt .= json_encode(['t' => $t, 'v' => substr(md5("$day-$j"), 0, 16), 'n' => mt_rand(1, 100) <= 78 ? 1 : 0, 's' => $sw[0], 'd' => $sw[1], 'p' => $pgs[mt_rand(0, 6)], 'dev' => mt_rand(1, 100) <= 88 ? 'Phone' : 'Computer'], JSON_UNESCAPED_SLASHES) . "\n";
    }
    file_put_contents($f, $txt);
}
@mkdir("$out/admin", 0755, true);
$pages = ['index' => [], 'orders' => ['p' => 'orders'], 'visitors' => ['p' => 'visitors', 'd' => '30'], 'products' => ['p' => 'products'], 'customers' => ['p' => 'customers'], 'reviews' => ['p' => 'reviews'], 'videos' => ['p' => 'videos'], 'texts' => ['p' => 'texts'], 'settings' => ['p' => 'settings'], 'backup' => ['p' => 'backup']];
foreach (jv_products() as $pp) $pages['edit-' . $pp['slug']] = ['p' => 'products', 'e' => $pp['slug']];
$demoJs = '<div class="demo-bar">Demo · sample data · ডেমো</div><style>.demo-bar{position:fixed;left:12px;bottom:12px;background:#1b1a1c;color:#fff;font-size:12px;padding:7px 12px;border-radius:999px;z-index:99;opacity:.92;pointer-events:none}</style><script>document.addEventListener("submit",function(e){e.preventDefault();alert("Demo only. On your real website this will save. / ডেমো, আসল সাইটে সেভ হবে।")},true);document.querySelectorAll("a[href=\'#demo\']").forEach(function(a){a.addEventListener("click",function(e){e.preventDefault();alert("Demo only. / ডেমো")})});</script>';
foreach ($pages as $file => $get) {
    $html = (string)shell_exec('php ' . escapeshellarg(__DIR__ . '/render-admin.php') . ' ' . escapeshellarg(json_encode($get)) . ' 2>/dev/null');
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\?p=products&(amp;)?e=([a-z0-9-]+)~', 'edit-$2.html', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\?p=orders&(amp;)?q=[^"]*~', 'orders.html', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\?p=orders&(amp;)?s=[^"]*~', 'orders.html', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\\?p=visitors&(amp;)?d=\\d+~', 'visitors.html', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\?p=(customers|reviews)&(amp;)?[^"]*~', '$1.html', $html);
    foreach (['orders', 'visitors', 'products', 'customers', 'reviews', 'videos', 'texts', 'settings', 'backup', 'dash'] as $pg) $html = str_replace($S . '/admin/?p=' . $pg . '"', ($pg === 'dash' ? 'index' : $pg) . '.html"', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\?a=[a-z]+~', '#demo', $html);
    $html = str_replace($S . '/admin/"', 'index.html"', $html);
    $html = str_replace('abid2929.github.io' . $S . '/', 'abid2929.github.io/JOVIAL-THERAPY/', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/product/([a-z0-9-]+)(?=["#?])~', $S . '/product/$1/', $html);
    $html = str_replace($S . '/', '../', $html);
    $html = str_replace('</body>', $demoJs . '</body>', $html);
    file_put_contents("$out/admin/$file.html", $html);
}
copy($root . "/admin/admin.css", "$out/admin/admin.css");
@unlink(jv_file("orders")); exec("rm -rf " . escapeshellarg($vd));
echo "built demo admin\n";
