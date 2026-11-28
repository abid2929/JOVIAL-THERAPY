<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/seo.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /data/\nDisallow: /order.php\nDisallow: /thanks.php\n\nSitemap: " . jv_site_url() . "/sitemap.xml\n";
