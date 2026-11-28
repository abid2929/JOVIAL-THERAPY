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
foreach (jv_products(true) as $p) {
    @mkdir("$out/product/{$p['slug']}", 0755, true);
    file_put_contents("$out/product/{$p['slug']}/index.html", rel(render('product.php', ['p' => $p['slug']], $S), $S, '../../'));
}
exec('rm -rf ' . escapeshellarg("$out/assets") . ' && cp -r ' . escapeshellarg("$root/assets") . ' ' . escapeshellarg("$out/"));
file_put_contents("$out/.nojekyll", '');
echo "built $out\n";
