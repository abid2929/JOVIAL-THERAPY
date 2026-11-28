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
foreach (jv_products(true) as $p) {
    @mkdir("$out/product/{$p['slug']}", 0755, true);
    file_put_contents("$out/product/{$p['slug']}/index.html", rel(render('product.php', ['p' => $p['slug']], $S), $S, '../../'));
}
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
    $orders[] = ['id' => 'JV-' . ($n - $k), 'created' => date('Y-m-d H:i:s', time() - $k * 26000), 'status' => $x[3], 'name' => $x[0], 'phone' => '0170000000' . $k, 'address' => 'House 1, ' . $x[1], 'zone' => $x[2], 'note' => $k === 0 ? 'Please call before delivery' : '', 'items' => $items, 'subtotal' => $sub, 'shipping' => $ship, 'total' => $sub + $ship, 'source' => 'demo', 'ip' => '', 'admin_note' => $x[3] === 'shipped' ? 'Steadfast courier' : ''];
}
jv_save('orders', $orders);
@mkdir("$out/admin", 0755, true);
$pages = ['index' => [], 'orders' => ['p' => 'orders'], 'products' => ['p' => 'products'], 'settings' => ['p' => 'settings'], 'backup' => ['p' => 'backup']];
foreach (jv_products() as $pp) $pages['edit-' . $pp['slug']] = ['p' => 'products', 'e' => $pp['slug']];
$demoJs = '<div class="demo-bar">Demo · sample data · ডেমো</div><style>.demo-bar{position:fixed;left:12px;bottom:12px;background:#1b1a1c;color:#fff;font-size:12px;padding:7px 12px;border-radius:999px;z-index:99;opacity:.92;pointer-events:none}</style><script>document.addEventListener("submit",function(e){e.preventDefault();alert("Demo only. On your real website this will save. / ডেমো, আসল সাইটে সেভ হবে।")},true);document.querySelectorAll("a[href=\'#demo\']").forEach(function(a){a.addEventListener("click",function(e){e.preventDefault();alert("Demo only. / ডেমো")})});</script>';
foreach ($pages as $file => $get) {
    $html = (string)shell_exec('php ' . escapeshellarg(__DIR__ . '/render-admin.php') . ' ' . escapeshellarg(json_encode($get)) . ' 2>/dev/null');
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\?p=products&(amp;)?e=([a-z0-9-]+)~', 'edit-$2.html', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\?p=orders&(amp;)?q=[^"]*~', 'orders.html', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\?p=orders&(amp;)?s=[^"]*~', 'orders.html', $html);
    foreach (['orders', 'products', 'settings', 'backup', 'dash'] as $pg) $html = str_replace($S . '/admin/?p=' . $pg . '"', ($pg === 'dash' ? 'index' : $pg) . '.html"', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/admin/\?a=[a-z]+~', '#demo', $html);
    $html = str_replace($S . '/admin/"', 'index.html"', $html);
    $html = str_replace('abid2929.github.io' . $S . '/', 'abid2929.github.io/JOVIAL-THERAPY/', $html);
    $html = preg_replace('~' . preg_quote($S, '~') . '/product/([a-z0-9-]+)(?=["#?])~', $S . '/product/$1/', $html);
    $html = str_replace($S . '/', '../', $html);
    $html = str_replace('</body>', $demoJs . '</body>', $html);
    file_put_contents("$out/admin/$file.html", $html);
}
copy($root . "/admin/admin.css", "$out/admin/admin.css");
@unlink(jv_file("orders"));
echo "built demo admin\n";
