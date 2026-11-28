<?php
// Build a static copy for GitHub Pages: php tools/build-pages.php /REPO-NAME OUTDIR
// Orders on the static copy go to WhatsApp (no PHP there). Admin works only on cPanel.
$base = rtrim($argv[1] ?? '', '/'); $out = rtrim($argv[2] ?? 'docs', '/');
define('JV_DEMO', 1);
$root = dirname(__DIR__);
function render(string $file, array $get, string $base): string {
    $_GET = $get; $_SERVER['SCRIPT_NAME'] = $base . '/' . $file; $_SERVER['HTTP_HOST'] = '';
    ob_start(); include $GLOBALS['root'] . '/' . $file; return ob_get_clean();
}
@mkdir($out, 0755, true);
require_once $root . '/inc/core.php';
file_put_contents("$out/index.html", render('index.php', [], $base));
foreach (jv_products(true) as $p) { @mkdir("$out/product/{$p['slug']}", 0755, true); file_put_contents("$out/product/{$p['slug']}/index.html", render('product.php', ['p' => $p['slug']], $base)); }
exec('cp -r ' . escapeshellarg("$root/assets") . ' ' . escapeshellarg("$out/"));
file_put_contents("$out/.nojekyll", '');
echo "built $out\n";
