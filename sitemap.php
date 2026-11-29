<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/seo.php';
header('Content-Type: application/xml; charset=utf-8');
$u = jv_site_url(); $d = date('Y-m-d');
$urls = [[$u . '/', '1.0'], [$u . '/shop/', '0.9'], [$u . '/ingredients/', '0.6'], [$u . '/how-to-order/', '0.6'], [$u . '/faq/', '0.5']];
foreach (jv_products(true) as $p) $urls[] = [jv_abs(jv_url($p['slug'])) . '/', '0.9'];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
foreach ($urls as [$l, $pr]) echo "  <url><loc>" . htmlspecialchars($l) . "</loc><lastmod>$d</lastmod><changefreq>weekly</changefreq><priority>$pr</priority></url>\n";
echo "</urlset>\n";
